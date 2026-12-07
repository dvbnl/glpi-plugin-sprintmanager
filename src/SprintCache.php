<?php

namespace GlpiPlugin\Sprint;

use CommonDBTM;

/**
 * Request-scoped memo table for the list renderers, which resolve the same
 * linked GLPI object and the same user names once per column per row.
 * Nothing survives the request. Write-then-rerender paths call forget().
 */
final class SprintCache
{
    /** @var array<string, CommonDBTM|null> keyed "Itemtype#id"; null memoizes a miss */
    private static array $objects = [];

    /** @var array<int, string> */
    private static array $userNames = [];

    /** GLPI objects a sprint item can link to: these are loaded per list, not per row. */
    private const LINKED_TYPES = ['Ticket', 'Change', 'Problem', 'ProjectTask'];

    /** Seconds a rights verdict is kept in the session, see canUpdate(). */
    private const ACL_TTL = 300;

    /** @var array<string, true> keys loaded in bulk: fields only, post_getFromDB() not run */
    private static array $light = [];

    /** @var array<string, bool> canUpdate() verdicts of this request */
    private static array $acl = [];

    /** The returned instance is shared — read-only. */
    public static function getObject(string $itemtype, int $itemsId): ?CommonDBTM
    {
        if ($itemtype === '' || $itemsId <= 0 || !class_exists($itemtype)) {
            return null;
        }

        $key = $itemtype . '#' . $itemsId;
        if (!\array_key_exists($key, self::$objects) && \in_array($itemtype, self::LINKED_TYPES, true)) {
            self::preloadSiblings($itemtype, $itemsId);
        }
        if (!\array_key_exists($key, self::$objects)) {
            $object = new $itemtype();
            if (!($object instanceof CommonDBTM) || !$object->getFromDB($itemsId)) {
                $object = null;
            }
            self::$objects[$key] = $object;
        }

        return self::$objects[$key];
    }

    /**
     * Load many objects of one type with a single query, so the getObject()
     * calls that follow cost nothing. Ids that do not exist are memoized as
     * a miss. Ids already known are left alone.
     *
     * With $light the objects carry their fields only, which is all the list
     * renderers read. canUpdate() reloads one in full before asking GLPI.
     *
     * @param int[] $ids
     */
    public static function preload(string $itemtype, array $ids, bool $light = false): void
    {
        global $DB;

        if ($itemtype === '' || !class_exists($itemtype) || !is_a($itemtype, CommonDBTM::class, true)) {
            return;
        }
        $wanted = [];
        foreach ($ids as $id) {
            $id = (int)$id;
            if ($id > 0 && !\array_key_exists($itemtype . '#' . $id, self::$objects)) {
                $wanted[$id] = true;
            }
        }
        if (!$wanted) {
            return;
        }
        foreach (array_chunk(array_keys($wanted), 1000) as $chunk) {
            foreach ($DB->request(['FROM' => $itemtype::getTable(), 'WHERE' => ['id' => $chunk]]) as $row) {
                $object = new $itemtype();
                $key    = $itemtype . '#' . (int)$row['id'];
                if ($light) {
                    // Fields only: post_getFromDB() costs a query per object
                    // on some types (the team of a project task).
                    $object->fields    = $row;
                    self::$objects[$key] = $object;
                    self::$light[$key]   = true;
                } elseif ($object->getFromResultSet($row)) {
                    self::$objects[$key] = $object;
                }
            }
        }
        foreach (array_keys($wanted) as $id) {
            self::$objects[$itemtype . '#' . $id] ??= null;
        }
    }

    /** Drop-in for getUserName(), memoized — same result for every input. */
    public static function userName(int $usersId): string
    {
        if (!isset(self::$userNames[$usersId])) {
            self::$userNames[$usersId] = (string)\getUserName($usersId);
        }
        return self::$userNames[$usersId];
    }

    public static function forget(string $itemtype, int $itemsId): void
    {
        $key = $itemtype . '#' . $itemsId;
        unset(self::$objects[$key], self::$light[$key], self::$acl[$key]);
    }

    /**
     * A list asks for its linked objects one row at a time. On the first miss
     * load every object of that type linked from the same sprint (or from the
     * backlog) at once: one lookup and one load instead of a query per row.
     */
    private static function preloadSiblings(string $itemtype, int $itemsId): void
    {
        global $DB;

        $table = SprintItem::getTable();
        $ids   = [];
        foreach ($DB->request([
            'SELECT'     => ['b.items_id'],
            'DISTINCT'   => true,
            'FROM'       => $table . ' AS a',
            'INNER JOIN' => [
                $table . ' AS b' => [
                    'ON' => [
                        'a' => 'plugin_sprint_sprints_id',
                        'b' => 'plugin_sprint_sprints_id',
                        ['AND' => ['b.itemtype' => $itemtype]],
                    ],
                ],
            ],
            'WHERE'      => ['a.itemtype' => $itemtype, 'a.items_id' => $itemsId],
            'LIMIT'      => 2000,
        ]) as $row) {
            $ids[] = (int)$row['items_id'];
        }
        if (\count($ids) > 1) {
            self::preload($itemtype, $ids, true);
        }
    }

    /**
     * $object->canUpdateItem() for a linked GLPI object, as the list renderers
     * need it for the quick-edit pencil. GLPI answers it with several queries
     * per ticket, so the verdict is kept in the session for ACL_TTL seconds,
     * per profile and entity, and dropped as soon as the object changes
     * (date_mod). It only decides whether the pencil shows: the save itself
     * asks GLPI again (ajax/updatelinkedquick.php).
     */
    public static function canUpdate(string $itemtype, int $itemsId): bool
    {
        $key = $itemtype . '#' . $itemsId;
        if (isset(self::$acl[$key])) {
            return self::$acl[$key];
        }
        $object = self::getObject($itemtype, $itemsId);
        if ($object === null) {
            return self::$acl[$key] = false;
        }

        $stamp = (string)($object->fields['date_mod'] ?? '');
        $slot  = $key . '@' . (int)($_SESSION['glpiactiveprofile']['id'] ?? 0)
            . '@' . (int)($_SESSION['glpiactive_entity'] ?? 0)
            . '@' . (int)\Session::getLoginUserID();
        $now   = time();
        $hit   = $_SESSION['plugin_sprint_acl'][$slot] ?? null;
        if (\is_array($hit) && ($hit[1] ?? null) === $stamp && (int)($hit[2] ?? 0) > $now) {
            return self::$acl[$key] = (bool)$hit[0];
        }

        if (isset(self::$light[$key])) {
            // GLPI's check reads what a bulk load leaves out.
            $full = new $itemtype();
            if (!$full->getFromDB($itemsId)) {
                self::$objects[$key] = null;
                unset(self::$light[$key]);
                return self::$acl[$key] = false;
            }
            self::$objects[$key] = $object = $full;
            unset(self::$light[$key]);
        }
        $verdict = (bool)$object->canUpdateItem();

        if (!isset($_SESSION['plugin_sprint_acl']) || \count($_SESSION['plugin_sprint_acl']) > 3000) {
            $_SESSION['plugin_sprint_acl'] = [];
        }
        $_SESSION['plugin_sprint_acl'][$slot] = [$verdict, $stamp, $now + self::ACL_TTL];

        return self::$acl[$key] = $verdict;
    }
}
