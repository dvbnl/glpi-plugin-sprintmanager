<?php

/**
 * AJAX handler for batch edits on the backlog board: one change (proposed
 * sprint, owner, estimate, parked, blocked or an extra tag) applied to a
 * selection of backlog items.
 *
 * Every item goes through SprintItem::update(), so the rules of the single
 * quick edit (ajax/updateitemquick.php) hold for each of them: the same
 * rights, the same validation, the same locks. An item that cannot take the
 * change is skipped and reported by name, the others are still saved.
 * Nothing here assigns to a sprint: a proposal stays a proposal.
 */

if (!defined('GLPI_ROOT')) {
    include(dirname(__DIR__, 3) . '/inc/includes.php');
}

use GlpiPlugin\Sprint\Config;
use GlpiPlugin\Sprint\Profile;
use GlpiPlugin\Sprint\Sprint;
use GlpiPlugin\Sprint\SprintItem;

header('Content-Type: application/json');

Session::checkCSRF($_POST);
Session::checkRight('plugin_sprint_item', READ);

$ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])), static fn(int $id): bool => $id > 0)));
if (!$ids || count($ids) > 200) {
    echo json_encode(['success' => false, 'message' => __('Select at least one item.', 'sprint')]);
    return;
}

// --- The one change to apply ----------------------------------------------
$fields = [];
foreach (['proposed_sprints_id', 'users_id', 'is_parked', 'is_blocked'] as $field) {
    if (array_key_exists($field, $_POST)) {
        $fields[$field] = max(0, (int)$_POST[$field]);
    }
}
if (array_key_exists('capacity', $_POST)) {
    $fields['capacity'] = (string)$_POST['capacity'];
}
$addTag = '';
if (array_key_exists('add_tag', $_POST)) {
    foreach (Config::getDefinedTags() as $tag) {
        if (mb_strtolower($tag) === mb_strtolower(trim((string)$_POST['add_tag']))) {
            $addTag = $tag;
        }
    }
    if ($addTag === '') {
        echo json_encode(['success' => false, 'message' => __('Unknown tag', 'sprint')]);
        return;
    }
}
if (!$fields && $addTag === '') {
    echo json_encode(['success' => false, 'message' => __('Request failed', 'sprint')]);
    return;
}

// A proposal only points at a sprint that can still be planned and that the
// user may see.
$sprintId = (int)($fields['proposed_sprints_id'] ?? 0);
if ($sprintId > 0) {
    $sprint = new Sprint();
    if (
        !$sprint->getFromDB($sprintId)
        || !$sprint->can($sprintId, READ)
        || !in_array($sprint->fields['status'], [Sprint::STATUS_ACTIVE, Sprint::STATUS_PLANNED], true)
    ) {
        echo json_encode(['success' => false, 'message' => __('This sprint cannot be planned.', 'sprint')]);
        return;
    }
}

$hasFullUpdate = Session::haveRight('plugin_sprint_item', UPDATE);
$hasOwnOnly    = !$hasFullUpdate && Session::haveRight('plugin_sprint_item', Profile::RIGHT_OWN_ITEMS);
$userId        = (int)Session::getLoginUserID();

// Messages queued by update() belong to the item they were raised for.
$drain = static function (): array {
    $out = [];
    if (isset($_SESSION['MESSAGE_AFTER_REDIRECT']) && is_array($_SESSION['MESSAGE_AFTER_REDIRECT'])) {
        foreach ($_SESSION['MESSAGE_AFTER_REDIRECT'] as $msgs) {
            foreach ((array)$msgs as $m) {
                $out[] = trim(strip_tags((string)$m));
            }
        }
        $_SESSION['MESSAGE_AFTER_REDIRECT'] = [];
    }
    return array_values(array_filter($out, static fn(string $m): bool => $m !== ''));
};
$drain();

$updated = [];
$skipped = [];
foreach ($ids as $id) {
    $item = new SprintItem();
    if (!$item->getFromDB($id) || !$item->hasEntityAccess()) {
        $skipped[] = ['id' => $id, 'name' => '#' . $id, 'message' => __('Item not found', 'sprint')];
        continue;
    }
    $name = (string)$item->fields['name'];
    $skip = static function (string $message) use (&$skipped, $id, $name): void {
        $skipped[] = ['id' => $id, 'name' => plugin_sprint_text($name), 'message' => $message];
    };

    if ((int)($item->fields['plugin_sprint_sprints_id'] ?? 0) !== 0) {
        $skip(__('Already in a sprint', 'sprint'));
        continue;
    }
    if (!$hasFullUpdate && !($hasOwnOnly && (int)$item->fields['users_id'] === $userId)) {
        $skip(__('You can only change your own items', 'sprint'));
        continue;
    }

    $update = ['id' => $id] + $fields;
    if ($addTag !== '') {
        $tags = array_values(SprintItem::getTagsForItem($id));
        if (!in_array(mb_strtolower($addTag), array_map('mb_strtolower', $tags), true)) {
            $tags[] = $addTag;
        }
        $update['_tags'] = $tags;
    }

    // Above the maximum per item the planner gives a reason: that is a
    // question for one item, not for a batch.
    if (SprintItem::capacityJustificationGate($item->fields, $update, []) !== null) {
        $skip(__('This estimate needs a reason. Set it on the card itself.', 'sprint'));
        continue;
    }

    $ok       = $item->update($update);
    $messages = $drain();
    if (!$ok) {
        $skip($messages ? implode(' ', $messages) : __('Could not save the changes.', 'sprint'));
        continue;
    }
    $updated[] = $id;
}

echo json_encode([
    'success' => true,
    'updated' => $updated,
    'skipped' => $skipped,
    // Parked and blocked items live in their own list: the page follows.
    'tier'    => isset($fields['is_parked']) || isset($fields['is_blocked']),
]);
