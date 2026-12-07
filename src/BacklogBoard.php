<?php

namespace GlpiPlugin\Sprint;

use Html;
use Plugin;
use Session;

/**
 * Backlog cockpit: a kanban with "Unplanned" on the left and one column per
 * active or planned sprint. Cards are grouped per GLPI project, and each
 * project block says how much of the project is done, planned or still open.
 *
 * collect() is the single data model, shared with BacklogExport so the board
 * and the export can never disagree. Dropping a card only PROPOSES a sprint
 * (proposed_sprints_id): the real assignment stays the Scrum Master's step,
 * through the same flow as the list view.
 */
class BacklogBoard
{
    public const BUCKET_DONE      = 'done';
    public const BUCKET_INSPRINT  = 'insprint';
    public const BUCKET_PROPOSED  = 'proposed';
    public const BUCKET_UNPLANNED = 'unplanned';

    /** Group keys inside a column, next to the "p<projectId>" ones. */
    private const GROUP_NONE   = 'none';
    private const GROUP_PARKED = 'parked';

    /**
     * Everything the board and the export need, in a handful of batch
     * queries (never one per card).
     *
     * @return array{
     *   sprints: array<int,array>, sprintNames: array<int,string>,
     *   projects: array<int,array>, columns: array<int,array<string,list<array>>>,
     *   cards: list<array>, tags: array<int,array>, stats: array<string,int>,
     *   groups: array<string,array>, groupBy: string
     * }
     */
    /**
     * @param bool $withActive also give running sprints a column. The board
     *                         plans ahead, so it shows planned sprints only.
     *                         The forecast and the export report on the
     *                         running sprint as well.
     */
    public static function collect(string $groupBy = 'project', bool $withActive = false): array
    {
        global $DB;

        // The export always reads the project grouping. The board follows
        // the user's choice (UserPref::backlogGroup()).
        if (!in_array($groupBy, UserPref::BACKLOG_GROUPS, true)) {
            $groupBy = 'project';
        }

        // --- Columns: the planned sprints the user may see (and the running
        // ones when asked for). $liveIds keeps every active or planned sprint
        // whatever the columns are: a task in a running sprint stays "in a
        // sprint" in the project progress.
        $sprints = [];
        $liveIds = [];
        foreach ((new Sprint())->find(
            ['status' => [Sprint::STATUS_ACTIVE, Sprint::STATUS_PLANNED]]
            + getEntitiesRestrictCriteria(Sprint::getTable(), '', '', true)
        ) as $s) {
            $liveIds[(int)$s['id']] = true;
            if ($withActive || (string)$s['status'] === Sprint::STATUS_PLANNED) {
                $sprints[(int)$s['id']] = $s;
            }
        }
        uasort($sprints, static function (array $a, array $b): int {
            $da = (string)($a['date_start'] ?? '');
            $db = (string)($b['date_start'] ?? '');
            if ($da !== '' && $db !== '' && $da !== $db) {
                return strcmp($da, $db);
            }
            $na = (int)($a['sprint_number'] ?? 0);
            $nb = (int)($b['sprint_number'] ?? 0);
            if ($na !== $nb) {
                return $na <=> $nb;
            }
            return strnatcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
        });
        $sprintIds   = array_keys($sprints);
        $sprintNames = [];
        foreach ($sprints as $sid => $s) {
            $sprintNames[$sid] = (string)$s['name'];
        }

        // --- Rows: the backlog, and what already sits in those sprints -----
        $item        = new SprintItem();
        $backlogRows = array_values($item->find(
            ['plugin_sprint_sprints_id' => 0],
            ['sort_order ASC', 'priority DESC', 'date_creation DESC']
        ));
        $sprintRows  = $sprintIds
            ? array_values($item->find(
                ['plugin_sprint_sprints_id' => $sprintIds],
                ['is_fastlane DESC', 'priority DESC', 'sort_order ASC']
            ))
            : [];

        // A proposal (or open request) may point at a sprint that is not a
        // column: resolve its name so the card can still say where it goes.
        $missing = [];
        foreach ($backlogRows as $r) {
            $sid = (int)($r['proposed_sprints_id'] ?? 0);
            if ($sid > 0 && !isset($sprintNames[$sid])) {
                $missing[$sid] = true;
            }
        }
        if ($missing) {
            foreach ($DB->request([
                'SELECT' => ['id', 'name'],
                'FROM'   => Sprint::getTable(),
                'WHERE'  => ['id' => array_keys($missing)],
            ]) as $s) {
                $sprintNames[(int)$s['id']] = (string)$s['name'];
            }
        }

        // --- Project tasks behind the rows, and their projects -------------
        $taskIds = [];
        foreach (array_merge($backlogRows, $sprintRows) as $r) {
            if (($r['itemtype'] ?? '') === 'ProjectTask' && (int)$r['items_id'] > 0) {
                $taskIds[(int)$r['items_id']] = true;
            }
        }
        $tasks = self::fetchTasks(['id' => array_keys($taskIds)]);

        $projectIds = [];
        foreach ($tasks as $t) {
            if ((int)$t['projects_id'] > 0) {
                $projectIds[(int)$t['projects_id']] = true;
            }
        }
        $projects = [];
        if ($projectIds) {
            // "See all projects" opens every project of the entity. With
            // "see my projects" only, a project counts when GLPI itself would
            // show it to this user (manager, team member or their group).
            $canViewProjects = \Project::canView();
            $seesAllProjects = (bool)Session::haveRight(\Project::$rightname, \Project::READALL);
            $probe           = new \Project();
            foreach ($DB->request([
                'SELECT' => ['id', 'name', 'entities_id', 'is_recursive'],
                'FROM'   => \Project::getTable(),
                'WHERE'  => ['id' => array_keys($projectIds)],
            ]) as $p) {
                $projects[(int)$p['id']] = [
                    'id'      => (int)$p['id'],
                    'name'    => (string)$p['name'],
                    // Only then are ALL its tasks listed and counted. Without
                    // it the block is limited to what the plugin already shows.
                    'visible' => $canViewProjects
                        && Session::haveAccessToEntity((int)$p['entities_id'], (bool)$p['is_recursive'])
                        && ($seesAllProjects || ($probe->getFromDB((int)$p['id']) && $probe->canViewItem())),
                    'tasks'   => [],
                ];
            }
        }
        uasort($projects, static fn(array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

        // The denominator: every task of the visible projects, not only the
        // ones that ever reached the backlog.
        $visibleIds = array_keys(array_filter($projects, static fn(array $p): bool => $p['visible']));
        if ($visibleIds) {
            $tasks += self::fetchTasks(['projects_id' => $visibleIds]);
        }
        foreach ($tasks as $tid => $t) {
            $pid = (int)$t['projects_id'];
            if (isset($projects[$pid])) {
                $projects[$pid]['tasks'][] = (int)$tid;
            }
        }

        // --- One bucket per task: the best state over all of its rows ------
        $taskRows = [];
        if ($tasks) {
            foreach ($DB->request([
                'SELECT' => ['id', 'items_id', 'plugin_sprint_sprints_id', 'proposed_sprints_id', 'status'],
                'FROM'   => SprintItem::getTable(),
                'WHERE'  => ['itemtype' => 'ProjectTask', 'items_id' => array_keys($tasks)],
            ]) as $r) {
                $taskRows[(int)$r['items_id']][] = $r;
            }
        }
        $finishedStates = [];
        foreach ($DB->request([
            'SELECT' => ['id'],
            'FROM'   => \ProjectState::getTable(),
            'WHERE'  => ['is_finished' => 1],
        ]) as $st) {
            $finishedStates[(int)$st['id']] = true;
        }

        $taskBucket = [];
        foreach ($tasks as $tid => $t) {
            // Same rule as SprintItem::linkedItemClosedFor(): fully done AND
            // in a finished project state.
            $closed = (int)$t['percent_done'] >= 100 && isset($finishedStates[(int)$t['projectstates_id']]);
            $bucket = $closed ? self::BUCKET_DONE : self::BUCKET_UNPLANNED;
            $onBacklog = false;
            $inAnySprint = false;
            foreach ($taskRows[$tid] ?? [] as $r) {
                $sid = (int)$r['plugin_sprint_sprints_id'];
                if ($sid === 0) {
                    $onBacklog = true;
                    if ((int)$r['proposed_sprints_id'] > 0 && $bucket === self::BUCKET_UNPLANNED) {
                        $bucket = self::BUCKET_PROPOSED;
                    }
                    continue;
                }
                $inAnySprint = true;
                if ($r['status'] === SprintItem::STATUS_DONE) {
                    $bucket = self::BUCKET_DONE;
                } elseif (isset($liveIds[$sid]) && $bucket !== self::BUCKET_DONE) {
                    $bucket = self::BUCKET_INSPRINT;
                }
            }
            $taskBucket[$tid] = $bucket;
            $tasks[$tid]['closed']        = $closed;
            $tasks[$tid]['on_backlog']    = $onBacklog;
            $tasks[$tid]['in_any_sprint'] = $inAnySprint;
        }
        foreach ($projects as $pid => $p) {
            $counts = [
                self::BUCKET_DONE => 0, self::BUCKET_INSPRINT => 0,
                self::BUCKET_PROPOSED => 0, self::BUCKET_UNPLANNED => 0,
            ];
            foreach ($p['tasks'] as $tid) {
                $counts[$taskBucket[$tid]]++;
            }
            $projects[$pid]['counts']  = $counts;
            $projects[$pid]['total']   = count($p['tasks']);
            $projects[$pid]['percent'] = self::percentages($counts);
        }

        // --- How often the work behind a row was in a sprint before --------
        // A carry-over leaves a row in every sprint it passed through, so the
        // rows of earlier sprints are the count.
        $linked = [];
        foreach (array_merge($backlogRows, $sprintRows) as $r) {
            if (($r['itemtype'] ?? '') !== '' && (int)$r['items_id'] > 0) {
                $linked[(string)$r['itemtype']][(int)$r['items_id']] = true;
            }
        }
        $earlier = [];
        if ($linked) {
            $or = [];
            foreach ($linked as $type => $idSet) {
                $or[] = ['itemtype' => $type, 'items_id' => array_keys($idSet)];
            }
            $seenIn = [];
            foreach ($DB->request([
                'SELECT' => ['itemtype', 'items_id', 'plugin_sprint_sprints_id'],
                'FROM'   => SprintItem::getTable(),
                'WHERE'  => ['plugin_sprint_sprints_id' => ['>', 0], 'OR' => $or],
            ]) as $r) {
                $seenIn[(int)$r['plugin_sprint_sprints_id']][] = $r['itemtype'] . ':' . (int)$r['items_id'];
            }
            $starts = [];
            if ($seenIn) {
                foreach ($DB->request([
                    'SELECT' => ['id', 'date_start'],
                    'FROM'   => Sprint::getTable(),
                    'WHERE'  => ['id' => array_keys($seenIn)],
                ]) as $sp) {
                    $starts[(int)$sp['id']] = (string)($sp['date_start'] ?? '');
                }
            }
            foreach ($seenIn as $sid => $keys) {
                foreach ($keys as $key) {
                    $earlier[$key][$sid] = $starts[$sid] ?? '';
                }
            }
        }
        // Rows in sprints that started before $sprintId (0 = the backlog:
        // every sprint counts).
        $history = static function (array $row, int $sprintId) use ($earlier): int {
            $in = $earlier[($row['itemtype'] ?? '') . ':' . (int)($row['items_id'] ?? 0)] ?? [];
            if ($sprintId === 0) {
                return count($in);
            }
            $own   = (string)($in[$sprintId] ?? '');
            $count = 0;
            foreach ($in as $sid => $start) {
                if ($sid !== $sprintId && ($own === '' || $start === '' ? $sid < $sprintId : $start < $own)) {
                    $count++;
                }
            }
            return $count;
        };

        // --- Group of a card: per project, per owner or per category -------
        $categories = $groupBy === 'category' ? SprintCategory::getAll() : [];
        $groupOf = static function (array $row, int $pid) use ($groupBy, $projects, $categories): string {
            if ($groupBy === 'owner') {
                return 'u' . max(0, (int)($row['users_id'] ?? 0));
            }
            if ($groupBy === 'category') {
                $cid = (int)($row['plugin_sprint_sprintcategories_id'] ?? 0);
                return 'c' . (isset($categories[$cid]) ? $cid : 0);
            }
            return isset($projects[$pid]) ? 'p' . $pid : self::GROUP_NONE;
        };

        // --- Cards ---------------------------------------------------------
        $cards = [];
        $place = static function (array $row) use ($tasks): array {
            $tid = ($row['itemtype'] ?? '') === 'ProjectTask' ? (int)$row['items_id'] : 0;
            $pid = $tid > 0 ? (int)($tasks[$tid]['projects_id'] ?? 0) : 0;
            return [$tid, $pid, $tid > 0 ? (int)($tasks[$tid]['projecttasks_id'] ?? 0) : 0];
        };

        foreach ($sprintRows as $r) {
            [$tid, $pid, $parent] = $place($r);
            $cards[] = [
                'kind' => 'sprint', 'row' => $r, 'col' => (int)$r['plugin_sprint_sprints_id'],
                'project' => isset($projects[$pid]) ? $pid : 0, 'task' => $tid, 'parent' => $parent,
                'group' => $groupOf($r, $pid),
                'name' => (string)$r['name'], 'flags' => null,
                'history' => $history($r, (int)$r['plugin_sprint_sprints_id']),
            ];
        }
        foreach ($backlogRows as $rank => $r) {
            [$tid, $pid, $parent] = $place($r);
            $flags    = Backlog::computeRowFlags($r);
            $proposed = (int)($r['proposed_sprints_id'] ?? 0);
            // An open request shows where it was asked for, not the proposal.
            $target   = $flags['pending_assign'] ? ($flags['pending_sprint_id'] ?: $proposed) : $proposed;
            $parked   = (int)($r['is_parked'] ?? 0) === 1;
            $col      = (!$parked && isset($sprints[$target])) ? $target : 0;
            $cards[] = [
                'kind' => 'backlog', 'row' => $r, 'col' => $col,
                'project' => isset($projects[$pid]) ? $pid : 0, 'task' => $tid, 'parent' => $parent,
                'group' => $parked ? self::GROUP_PARKED : $groupOf($r, $pid),
                'name' => (string)$r['name'], 'flags' => $flags,
                // Position in the team ranking, whatever block the card is in.
                'rank' => (int)$rank, 'history' => $history($r, 0),
            ];
        }
        // Open tasks that never reached the backlog: shown as a light card
        // under their project, so the block lists the whole project. Only
        // the project grouping has a place for them.
        foreach ($projects as $pid => $p) {
            if (!$p['visible'] || $groupBy !== 'project') {
                continue;
            }
            foreach ($p['tasks'] as $tid) {
                $t = $tasks[$tid];
                if ($taskBucket[$tid] !== self::BUCKET_UNPLANNED || $t['on_backlog']) {
                    continue;
                }
                $cards[] = [
                    'kind' => 'ghost', 'row' => null, 'col' => 0,
                    'project' => $pid, 'task' => $tid, 'parent' => (int)$t['projecttasks_id'],
                    'group' => 'p' . $pid, 'name' => (string)$t['name'], 'flags' => null,
                    // A task that sat in a sprint before goes back through
                    // "carry over", the backlog form refuses it.
                    'can_add' => !$t['in_any_sprint'],
                ];
            }
        }

        // --- Columns → groups → cards (sub-tasks right under their parent) -
        $columns = [0 => []];
        foreach ($sprintIds as $sid) {
            $columns[$sid] = [];
        }
        foreach ($cards as $i => $card) {
            $columns[$card['col']][$card['group']][] = $i;
        }
        // The blocks of a column, in display order, with how they are shown.
        $groupMeta = [];
        if ($groupBy === 'owner') {
            $names = [];
            foreach ($cards as $card) {
                $uid = (int)($card['row']['users_id'] ?? 0);
                if ($uid > 0 && $card['group'] !== self::GROUP_PARKED) {
                    $names[$uid] = SprintCache::userName($uid);
                }
            }
            natcasesort($names);
            foreach ($names as $uid => $name) {
                $groupMeta['u' . $uid] = ['type' => 'owner', 'title' => (string)$name, 'icon' => 'fas fa-user'];
            }
            $groupMeta['u0'] = ['type' => 'none', 'title' => __('Unassigned', 'sprint'), 'icon' => 'fas fa-user-slash'];
        } elseif ($groupBy === 'category') {
            foreach ($categories as $cid => $cat) {
                $groupMeta['c' . (int)$cid] = [
                    'type' => 'category', 'title' => SprintCategory::getFullNameFor((int)$cid) ?: (string)$cat['name'],
                    'icon' => 'fas fa-tag', 'color' => (string)($cat['color'] ?? ''),
                ];
            }
            $groupMeta['c0'] = ['type' => 'none', 'title' => __('No category', 'sprint'), 'icon' => 'fas fa-layer-group'];
        } else {
            foreach ($projects as $pid => $p) {
                $groupMeta['p' . $pid] = ['type' => 'project', 'title' => $p['name'], 'icon' => 'fas fa-folder-open', 'project' => (int)$pid];
            }
            $groupMeta[self::GROUP_NONE] = ['type' => 'none', 'title' => __('No project', 'sprint'), 'icon' => 'fas fa-layer-group'];
        }
        $groupMeta[self::GROUP_PARKED] = ['type' => 'parked', 'title' => __('Parked (long term)', 'sprint'), 'icon' => 'fas fa-box-archive'];
        $order = array_keys($groupMeta);

        $grouped = [];
        foreach ($columns as $col => $groups) {
            $grouped[$col] = [];
            foreach ($order as $key) {
                $isProject = $groupMeta[$key]['type'] === 'project';
                // Left column: every project keeps its block (it carries the
                // progress), even when all of its work is planned.
                if (!isset($groups[$key]) && !($col === 0 && $isProject)) {
                    continue;
                }
                $grouped[$col][$key] = self::nestCards($groups[$key] ?? [], $cards);
            }
        }

        $itemIds = [];
        foreach ($cards as $card) {
            if ($card['row'] !== null) {
                $itemIds[] = (int)$card['row']['id'];
            }
        }

        $stats = ['unplanned' => 0, 'proposed' => 0, 'insprint' => 0, 'blocked' => 0, 'ghost' => 0, 'parked' => 0];
        foreach ($cards as $card) {
            if ($card['kind'] === 'sprint') {
                $stats['insprint']++;
            } elseif ($card['kind'] === 'ghost') {
                $stats['ghost']++;
            } elseif ($card['group'] === self::GROUP_PARKED) {
                $stats['parked']++;
            } else {
                $stats[$card['col'] > 0 ? 'proposed' : 'unplanned']++;
                if ((int)($card['row']['is_blocked'] ?? 0) === 1) {
                    $stats['blocked']++;
                }
            }
        }

        // --- Team capacity per sprint: assigned work plus what is proposed --
        // Same rule as SprintMember::proposedBacklogCriteria(): parked and
        // blocked rows are not counted as a proposal.
        $proposedLoad = [];
        foreach ($cards as $card) {
            if ($card['kind'] === 'backlog' && $card['col'] > 0 && (int)($card['row']['is_blocked'] ?? 0) !== 1) {
                $uid = (int)($card['row']['users_id'] ?? 0);
                $proposedLoad[$card['col']][$uid] = ($proposedLoad[$card['col']][$uid] ?? 0.0)
                    + (float)($card['row']['capacity'] ?? 0);
            }
        }
        $team      = [];
        $teamNames = [];
        if ($sprintIds) {
            foreach ((new SprintMember())->find(['plugin_sprint_sprints_id' => $sprintIds]) as $m) {
                $sid = (int)$m['plugin_sprint_sprints_id'];
                $uid = (int)$m['users_id'];
                if ($uid <= 0) {
                    continue;
                }
                $teamNames[$uid] = SprintCache::userName($uid);
                $team[$sid][$uid] = [
                    'users_id' => $uid,
                    'name'     => $teamNames[$uid],
                    'figures'  => SprintMember::figuresForMember($sid, $m, (float)($proposedLoad[$sid][$uid] ?? 0.0)),
                ];
            }
        }
        // Work proposed to someone who is not in that sprint cannot be
        // assigned as it stands: say so where the capacity is read.
        foreach ($proposedLoad as $sid => $loads) {
            foreach ($loads as $uid => $load) {
                if ($uid > 0 && $load > 0 && !isset($team[$sid][$uid])) {
                    $team[$sid][$uid] = [
                        'users_id' => $uid, 'name' => SprintCache::userName($uid),
                        'figures' => null, 'load' => $load,
                    ];
                }
            }
        }
        foreach ($team as $sid => $members) {
            uasort($members, static fn(array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));
            $team[$sid] = $members;
        }
        // Owners for the quick edit: the people in these sprints, plus
        // whoever already owns a card.
        foreach ($cards as $card) {
            $uid = (int)($card['row']['users_id'] ?? 0);
            if ($uid > 0 && !isset($teamNames[$uid])) {
                $teamNames[$uid] = SprintCache::userName($uid);
            }
        }
        natcasesort($teamNames);

        return [
            'team'        => $team,
            'teamNames'   => $teamNames,
            'sprints'     => $sprints,
            'sprintNames' => $sprintNames,
            'projects'    => $projects,
            'tasks'       => $tasks,
            'columns'     => $grouped,
            'cards'       => $cards,
            'tags'        => SprintItem::getTagsForItems($itemIds),
            'stats'       => $stats,
            'groups'      => $groupMeta,
            'groupBy'     => $groupBy,
        ];
    }

    /** @return array<int,array> project task rows keyed by id */
    private static function fetchTasks(array $where): array
    {
        global $DB;

        if (in_array([], $where, true)) {
            return [];
        }
        $table = \ProjectTask::getTable();
        foreach (['is_template', 'is_deleted'] as $flag) {
            if ($DB->fieldExists($table, $flag)) {
                $where[$flag] = 0;
            }
        }
        $out = [];
        foreach ($DB->request([
            'SELECT' => ['id', 'name', 'projects_id', 'projecttasks_id', 'percent_done', 'projectstates_id'],
            'FROM'   => $table,
            'WHERE'  => $where,
            'ORDER'  => ['name ASC'],
        ]) as $t) {
            $out[(int)$t['id']] = $t;
        }
        return $out;
    }

    /**
     * Whole percentages that add up to exactly 100 (largest remainder), so
     * "40% + 30% + 30%" never reads as 99 or 101.
     *
     * @param array<string,int> $counts
     * @return array<string,int>
     */
    public static function percentages(array $counts): array
    {
        $total = array_sum($counts);
        $out   = array_fill_keys(array_keys($counts), 0);
        if ($total <= 0) {
            return $out;
        }
        $rest = [];
        foreach ($counts as $key => $n) {
            $exact     = $n * 100 / $total;
            $out[$key] = (int)floor($exact);
            $rest[$key] = $exact - $out[$key];
        }
        arsort($rest);
        $left = 100 - array_sum($out);
        foreach (array_keys($rest) as $key) {
            if ($left <= 0) {
                break;
            }
            $out[$key]++;
            $left--;
        }
        return $out;
    }

    /**
     * Card order inside one group: a sub-task follows its parent task when
     * both sit in the same column, one level deep.
     *
     * @param list<int> $indexes into $cards
     * @return list<array{0:int,1:int}> [card index, depth]
     */
    private static function nestCards(array $indexes, array $cards): array
    {
        $byTask = [];
        foreach ($indexes as $i) {
            if ($cards[$i]['task'] > 0) {
                $byTask[$cards[$i]['task']] = $i;
            }
        }
        $children = [];
        $roots    = [];
        foreach ($indexes as $i) {
            $parent = $cards[$i]['parent'];
            if ($parent > 0 && isset($byTask[$parent]) && $byTask[$parent] !== $i) {
                $children[$byTask[$parent]][] = $i;
            } else {
                $roots[] = $i;
            }
        }
        $out  = [];
        $seen = [];
        $walk = static function (int $i, int $depth) use (&$walk, &$out, &$seen, $children): void {
            if (isset($seen[$i])) {
                return;
            }
            $seen[$i] = true;
            $out[]    = [$i, min($depth, 2)];
            foreach ($children[$i] ?? [] as $child) {
                $walk($child, $depth + 1);
            }
        };
        foreach ($roots as $i) {
            $walk($i, 0);
        }
        // A parent/child loop in the data leaves no root: still show them.
        foreach ($indexes as $i) {
            $walk($i, 0);
        }
        return $out;
    }

    public static function bucketLabels(): array
    {
        return [
            self::BUCKET_DONE      => __('Done', 'sprint'),
            self::BUCKET_INSPRINT  => __('In a sprint', 'sprint'),
            self::BUCKET_PROPOSED  => __('Proposed', 'sprint'),
            self::BUCKET_UNPLANNED => __('Not planned yet', 'sprint'),
        ];
    }

    /** The board zone of the backlog page: legend, tools and the board. */
    public static function render(bool $canedit): void
    {
        echo "<div class='sprint-bb-root'>";
        echo self::renderFragment($canedit);
        echo "</div>";
        self::renderScript();
    }

    /** Inner HTML of .sprint-bb-root, also served by ajax/backlogboard.php. */
    public static function renderFragment(bool $canedit): string
    {
        $data = self::collect(UserPref::backlogGroup());
        $owners = [];
        foreach ($data['teamNames'] as $uid => $name) {
            $owners[] = ['id' => (int)$uid, 'name' => (string)$name];
        }
        $targets = [];
        foreach ($data['sprints'] as $sid => $sprint) {
            $targets[] = ['id' => (int)$sid, 'name' => (string)$sprint['name']];
        }
        ob_start();
        self::renderSummary($data['groupBy']);
        self::renderBoard($data, $canedit);
        echo "<script type='application/json' class='sprint-bb-options'>"
            . json_encode(
                [
                    'owners' => $owners, 'sprints' => $targets,
                    'capacities' => array_keys(SprintMember::getCapacityChoices()),
                    'tags' => array_values(Config::getDefinedTags()),
                ],
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
            ) . "</script>";
        return (string)ob_get_clean();
    }

    private static function renderSummary(string $groupBy): void
    {
        echo "<div class='sprint-bb-summary'>";
        // The same cards, cut another way. Saved per user.
        echo "<div class='sprint-bb-groupby' role='group' aria-label='" . __s('Group the cards by', 'sprint') . "'>"
            . "<span class='sprint-bb-groupby-label' aria-hidden='true'>" . __s('Group by', 'sprint') . "</span>"
            . "<div class='sprint-bb-switch'>";
        foreach ([
            'project'  => ['fas fa-folder-open', _n('Project', 'Projects', 1)],
            'owner'    => ['fas fa-user', __('Owner', 'sprint')],
            'category' => ['fas fa-tag', __('Category', 'sprint')],
        ] as $mode => [$icon, $label]) {
            echo "<button type='button' class='sprint-bb-groupby-btn" . ($groupBy === $mode ? ' active' : '') . "' "
                . "data-bb-groupby='{$mode}' aria-pressed='" . ($groupBy === $mode ? 'true' : 'false') . "'>"
                . "<i class='{$icon}' aria-hidden='true'></i><span>" . htmlescape($label) . "</span></button>";
        }
        echo "</div></div>";
        echo "<div class='sprint-bb-legend' aria-hidden='true'>";
        foreach (self::bucketLabels() as $bucket => $label) {
            echo "<span><i class='sprint-bb-swatch sprint-bb-seg-{$bucket}'></i>" . htmlescape($label) . "</span>";
        }
        echo "</div>";
        echo "<button type='button' class='btn btn-sm btn-outline-secondary sprint-bb-toggle-all' data-state='open'>"
            . "<i class='fas fa-angles-up me-1' aria-hidden='true'></i><span>" . __s('Collapse all', 'sprint') . "</span></button>";
        echo "</div>";
    }

    private static function renderBoard(array $data, bool $canedit): void
    {
        $statuses = Sprint::getAllStatuses();

        echo "<div class='sprint-bb-board' role='list' aria-label='" . __s('Backlog board', 'sprint') . "'>";
        foreach ($data['columns'] as $col => $groups) {
            $sprint   = $col > 0 ? $data['sprints'][$col] : null;
            $count    = 0;
            $capSum   = 0.0;
            $ready    = 0;
            foreach ($groups as $key => $entries) {
                foreach ($entries as [$i]) {
                    $card = $data['cards'][$i];
                    if ($card['kind'] === 'ghost' || $key === self::GROUP_PARKED) {
                        continue;
                    }
                    $count++;
                    $capSum += (float)($card['row']['capacity'] ?? 0);
                    if ($card['kind'] === 'backlog' && $col > 0 && $card['flags']['can_assign']
                        && !Backlog::planningGaps($card['row'])) {
                        $ready++;
                    }
                }
            }

            $kind = $sprint === null ? 'unplanned' : (string)$sprint['status'];
            // What every member has left once all proposals are assigned
            // (negative: over). The drag preview and "fill to capacity"
            // read it.
            $room = [];
            $teamAvail = $teamPlanned = $teamProposed = 0.0;
            foreach ($data['team'][$col] ?? [] as $uid => $m) {
                if ($m['figures'] === null) {
                    continue;
                }
                $f = $m['figures'];
                $room[(int)$uid] = [
                    'n' => (string)$m['name'],
                    'l' => round((float)$f['available'] - (float)$f['load_after_proposals'], 2),
                ];
                $teamAvail    += (float)$f['available'];
                $teamPlanned  += (float)$f['planned'];
                $teamProposed += (float)$f['proposed'];
            }
            echo "<section class='sprint-bb-col sprint-bb-col-{$kind}' role='listitem' data-bb-col='{$col}' "
                . "data-bb-col-name='" . htmlescape($sprint === null ? __('Unplanned', 'sprint') : (string)$sprint['name']) . "' "
                . "data-bb-room='" . htmlescape((string)json_encode($room)) . "'>";
            echo "<header class='sprint-bb-col-head'>";
            if ($sprint === null) {
                echo "<div class='sprint-bb-col-title'><i class='fas fa-inbox' aria-hidden='true'></i> "
                    . "<span>" . __s('Unplanned', 'sprint') . "</span>"
                    . "<span class='sprint-bb-col-count'>{$count}</span></div>";
                echo "<div class='sprint-bb-col-sub'>" . __s('Drag a card to a sprint to propose it', 'sprint') . "</div>";
            } else {
                echo "<div class='sprint-bb-col-title'>"
                    . "<a href='" . Sprint::getFormURLWithID($col) . "'>" . htmlescape((string)$sprint['name']) . "</a>"
                    . "<span class='sprint-bb-col-count'>{$count}</span></div>";
                $dates = '';
                if (!empty($sprint['date_start'])) {
                    $dates = Html::convDate($sprint['date_start'])
                        . (!empty($sprint['date_end']) ? ' → ' . Html::convDate($sprint['date_end']) : '');
                }
                echo "<div class='sprint-bb-col-sub'>"
                    . "<span class='sprint-bb-col-status'>" . htmlescape($statuses[$sprint['status']] ?? (string)$sprint['status']) . "</span>"
                    . ($dates !== '' ? "<span>" . htmlescape($dates) . "</span>" : '')
                    . ($teamAvail > 0 ? '' : "<span title='" . __s('Total capacity of the cards in this column', 'sprint') . "'>"
                        . "<i class='fas fa-gauge-high' aria-hidden='true'></i> " . SprintMember::formatCapacity($capSum) . "%</span>")
                    . "</div>";
                echo self::renderColumnCapacity($teamAvail, $teamPlanned, $teamProposed);
                if ($canedit && ($ready > 0 || $room)) {
                    echo "<div class='sprint-bb-col-actions'>";
                    if ($ready > 0) {
                        echo "<button type='button' class='btn btn-sm btn-success sprint-bb-bulk' data-sprint-id='{$col}'>"
                            . "<i class='fas fa-layer-group me-1' aria-hidden='true'></i>"
                            . htmlescape(sprintf(__('Assign all ready (%d)…', 'sprint'), $ready)) . "</button>";
                    }
                    if ($room) {
                        echo "<button type='button' class='btn btn-sm btn-outline-secondary sprint-bb-fill' data-sprint-id='{$col}' "
                            . "title='" . __s('Propose unplanned items from the top of the ranking, as long as their owner still has room in this sprint', 'sprint') . "'>"
                            . "<i class='fas fa-fill-drip me-1' aria-hidden='true'></i>" . __s('Fill to capacity…', 'sprint') . "</button>";
                    }
                    echo "</div>";
                }
                // While a card hangs over this column: what it does to its owner.
                echo "<div class='sprint-bb-col-impact' aria-live='polite' hidden></div>";
            }
            echo "</header>";
            if ($sprint !== null) {
                self::renderTeam($data, (int)$col, (string)$sprint['name']);
            }

            echo "<div class='sprint-bb-col-body'>";
            foreach ($groups as $key => $entries) {
                self::renderGroup($data, (int)$col, (string)$key, $entries, $canedit);
            }
            if (!$groups) {
                echo "<div class='sprint-bb-col-empty'>" . __s('Nothing planned here yet', 'sprint') . "</div>";
            }
            echo "<div class='sprint-bb-col-nomatch' hidden>" . __s('No cards match the filters', 'sprint') . "</div>";
            echo "</div>";
            echo "</section>";
        }
        echo "</div>";
    }

    /**
     * The sprint in one bar: how much of the team's capacity is assigned,
     * how much the proposals on this board add, and what is left. It reads
     * without opening "Team capacity".
     */
    public static function renderColumnCapacity(float $available, float $planned, float $proposed): string
    {
        if ($available <= 0) {
            return '';
        }
        $scale    = max($available, $planned + $proposed);
        $pPlanned = (int)round($planned / $available * 100);
        $pProp    = (int)round($proposed / $available * 100);
        $pFree    = 100 - $pPlanned - $pProp;
        $over     = $planned + $proposed - $available > SprintCapacityMath::EPSILON;
        $desc     = sprintf(
            __('Team capacity %1$s%%: %2$s%% assigned, %3$s%% proposed on this board', 'sprint'),
            SprintMember::formatCapacity($available),
            SprintMember::formatCapacity($planned),
            SprintMember::formatCapacity($proposed)
        );
        $out = "<div class='sprint-bb-colcap" . ($over ? ' is-over' : '') . "' title='" . htmlescape($desc) . "'>"
            . "<div class='sprint-bb-colcap-bar' role='img' aria-label='" . htmlescape($desc) . "'>"
            . "<span class='sprint-bb-colcap-planned' style='width:" . round($planned / $scale * 100, 2) . "%'></span>"
            . "<span class='sprint-bb-colcap-proposed' style='width:" . round($proposed / $scale * 100, 2) . "%'></span>"
            . ($over ? "<i class='sprint-bb-colcap-limit' style='left:" . round($available / $scale * 100, 2) . "%'></i>" : '')
            . "</div>"
            . "<div class='sprint-bb-colcap-text'>"
            . ($over
                ? "<span class='sprint-bb-colcap-over'><strong>" . abs($pFree) . "%</strong><small>" . __s('over', 'sprint') . "</small></span>"
                : "<span class='sprint-bb-colcap-free'><strong>" . max(0, $pFree) . "%</strong><small>" . __s('free', 'sprint') . "</small></span>")
            . "<span><strong>{$pPlanned}%</strong><small>" . __s('assigned', 'sprint') . "</small></span>"
            . "<span><strong>{$pProp}%</strong><small>" . __s('proposed', 'sprint') . "</small></span>"
            . "</div></div>";
        return $out;
    }

    /**
     * Who has room in this sprint: per member the shared capacity bar
     * (assigned work, then the proposals on this board, hatched) and what is
     * left once every proposal is assigned. A click filters the board on
     * that person.
     */
    private static function renderTeam(array $data, int $col, string $sprintName): void
    {
        $members = $data['team'][$col] ?? [];
        if (!$members) {
            echo "<div class='sprint-bb-team is-empty'><i class='fas fa-user-slash me-1' aria-hidden='true'></i>"
                . __s('No team members in this sprint yet', 'sprint') . "</div>";
            return;
        }
        $over     = 0;
        $outsider = 0;
        foreach ($members as $m) {
            if ($m['figures'] === null) {
                $outsider++;
            } elseif ($m['figures']['over_after_proposals'] > SprintCapacityMath::EPSILON) {
                $over++;
            }
        }
        // Folded by default: the summary line says whether the sprint fits,
        // the members are one click away.
        echo "<details class='sprint-bb-team' data-bb-team='{$col}'>";
        echo "<summary><i class='fas fa-chevron-down sprint-bb-chevron' aria-hidden='true'></i>"
            . "<span>" . __s('Team capacity', 'sprint') . "</span>"
            . "<span class='sprint-bb-group-count'>" . count($members) . "</span>"
            . ($over > 0
                ? "<span class='sprint-cap-chip sprint-cap-chip-over'><i class='fas fa-triangle-exclamation' aria-hidden='true'></i> "
                    . htmlescape(sprintf(__('%d over capacity', 'sprint'), $over)) . "</span>"
                : ($outsider > 0
                    ? "<span class='sprint-cap-chip sprint-cap-chip-warn'><i class='fas fa-user-slash' aria-hidden='true'></i> "
                        . htmlescape(sprintf(__('%d not a member', 'sprint'), $outsider)) . "</span>"
                    : "<span class='sprint-bb-team-ok'><i class='fas fa-check' aria-hidden='true'></i> " . __s('fits', 'sprint') . "</span>"))
            . "</summary>";
        echo "<div class='sprint-bb-team-rows'>";
        foreach ($members as $m) {
            $f     = $m['figures'];
            if ($f === null) {
                echo "<button type='button' class='sprint-bb-member is-outsider' data-users-id='" . (int)$m['users_id'] . "' "
                    . "title='" . __s('Owner is not a member of the selected sprint', 'sprint') . "'>"
                    . "<span class='sprint-bb-member-name'>" . htmlescape($m['name']) . "</span>"
                    . "<span class='sprint-bb-member-bar'><i class='fas fa-user-slash me-1' aria-hidden='true'></i>"
                    . __s('not a member of this sprint', 'sprint') . "</span>"
                    . "<span class='sprint-bb-member-left'>" . SprintMember::formatCapacity($m['load']) . "%</span>"
                    . "</button>";
                continue;
            }
            $isOver = $f['over_after_proposals'] > SprintCapacityMath::EPSILON;
            $text  = $isOver
                ? sprintf(__('%s%% over capacity', 'sprint'), SprintMember::formatCapacity($f['over_after_proposals']))
                : SprintMember::formatCapacity($f['remaining_after_proposals']) . '% ' . __('free', 'sprint');
            $desc  = SprintMember::capacityDescription($f, $m['name'], $sprintName);
            echo "<button type='button' class='sprint-bb-member" . ($isOver ? ' is-over' : '') . "' data-users-id='" . (int)$m['users_id'] . "' "
                . "title='" . htmlescape($desc . "\n" . __('Click to show only this person', 'sprint')) . "'>"
                . "<span class='sprint-bb-member-name'>" . htmlescape($m['name']) . "</span>"
                . "<span class='sprint-bb-member-bar'>" . SprintMember::renderFiguresBar($f, '', 7, '4px') . "</span>"
                . "<span class='sprint-bb-member-left'>" . htmlescape($text) . "</span>"
                . "</button>";
        }
        echo "</div></details>";
    }

    private static function renderGroup(array $data, int $col, string $key, array $entries, bool $canedit): void
    {
        $meta    = $data['groups'][$key];
        $project = $meta['type'] === 'project' ? $data['projects'][$meta['project']] : null;
        $title   = htmlescape($meta['title']);

        $real      = 0;
        $draggable = 0;
        foreach ($entries as [$i]) {
            $card = $data['cards'][$i];
            if ($card['kind'] !== 'ghost') {
                $real++;
            }
            if ($card['kind'] === 'backlog' && !$card['flags']['pending_assign']) {
                $draggable++;
            }
        }
        // The whole block moves in one drag: every card in it is proposed.
        $dragBlock = $canedit && $draggable > 0 && $meta['type'] !== 'parked';
        $bodyId    = 'sprint-bb-g-' . $col . '-' . $key;
        $color     = (string)($meta['color'] ?? '');
        $tone      = preg_match('/^#[0-9a-fA-F]{3,8}$/', $color) ? " style='color:{$color}'" : '';

        echo "<div class='sprint-bb-group sprint-bb-group-" . htmlescape($meta['type'] === 'none' ? 'none' : ($meta['type'] === 'parked' ? 'parked' : $meta['type'])) . "' "
            . "data-bb-group='" . htmlescape($key) . "'" . ($meta['type'] === 'parked' ? " data-bb-default='closed'" : '') . ">";
        echo "<div class='sprint-bb-group-head' role='button' tabindex='0' aria-expanded='true' aria-controls='{$bodyId}'"
            . ($dragBlock
                ? " draggable='true' title='" . __s('Drag this block to a sprint to propose every card in it', 'sprint') . "'"
                : '') . ">"
            . "<i class='fas fa-chevron-down sprint-bb-chevron' aria-hidden='true'></i>"
            . "<i class='{$meta['icon']} sprint-bb-group-icon'{$tone} aria-hidden='true'></i>"
            . "<span class='sprint-bb-group-name'>{$title}</span>"
            . "<span class='sprint-bb-group-count'>{$real}</span>";
        if ($project !== null && $project['visible']) {
            echo "<a class='sprint-bb-group-open' href='" . \Project::getFormURLWithID($project['id']) . "' "
                . "title='" . __s('Open project', 'sprint') . "' aria-label='"
                . htmlescape(sprintf(__('Open project %s', 'sprint'), $project['name'])) . "'>"
                . "<i class='fas fa-up-right-from-square' aria-hidden='true'></i></a>";
        }
        echo "</div>";

        // The whole project in one bar. Only on the left, once per project.
        if ($project !== null && $col === 0) {
            echo self::renderProgress($project);
        }

        echo "<div class='sprint-bb-group-body' id='{$bodyId}'>";
        foreach ($entries as [$i, $depth]) {
            self::renderCard($data, $data['cards'][$i], $depth, $canedit);
        }
        if (!$entries && $project !== null) {
            echo "<div class='sprint-bb-group-empty'><i class='fas fa-circle-check me-1' aria-hidden='true'></i>"
                . __s('Everything in this project is planned or done', 'sprint') . "</div>";
        }
        echo "</div></div>";
    }

    /** "40% done" in large type, the segmented bar and the plain-text split. */
    public static function renderProgress(array $project): string
    {
        $c       = $project['counts'];
        $p       = $project['percent'];
        $total   = (int)$project['total'];
        $planned = $p[self::BUCKET_INSPRINT] + $p[self::BUCKET_PROPOSED];
        $labels  = self::bucketLabels();

        if ($total === 0) {
            return '';
        }

        $tip = [];
        foreach ($labels as $bucket => $label) {
            $tip[] = $label . ': ' . $c[$bucket];
        }
        $summary = sprintf(
            __('%1$d of %2$d tasks done, %3$d planned, %4$d not planned yet', 'sprint'),
            $c[self::BUCKET_DONE],
            $total,
            $c[self::BUCKET_INSPRINT] + $c[self::BUCKET_PROPOSED],
            $c[self::BUCKET_UNPLANNED]
        );

        $out = "<div class='sprint-bb-progress' title='" . htmlescape(implode("\n", $tip)) . "'>";
        $out .= "<div class='sprint-bb-progress-figures'>"
            . "<span class='sprint-bb-figure sprint-bb-figure-done'><strong>" . $p[self::BUCKET_DONE] . "%</strong> "
            . __s('done', 'sprint') . "</span>"
            . "<span class='sprint-bb-figure'><strong>{$planned}%</strong> " . __s('planned', 'sprint') . "</span>"
            . "<span class='sprint-bb-figure'><strong>" . $p[self::BUCKET_UNPLANNED] . "%</strong> "
            . __s('not planned yet', 'sprint') . "</span>"
            . "</div>";
        $out .= "<div class='sprint-bb-track' role='img' aria-label='" . htmlescape($summary) . "'>";
        foreach ($labels as $bucket => $label) {
            if ($c[$bucket] > 0) {
                $out .= "<span class='sprint-bb-seg sprint-bb-seg-{$bucket}' style='flex-grow:" . (int)$c[$bucket] . "'></span>";
            }
        }
        $out .= "</div>";
        $out .= "<div class='sprint-bb-progress-text'>" . htmlescape($summary) . "</div>";
        $out .= "</div>";
        return $out;
    }

    private static function renderCard(array $data, array $card, int $depth, bool $canedit): void
    {
        $depthClass = $depth > 0 ? ' is-child' : '';
        $task       = $card['task'] > 0 ? ($data['tasks'][$card['task']] ?? null) : null;

        if ($card['kind'] === 'ghost') {
            echo "<article class='sprint-bb-card is-ghost{$depthClass}' data-bb-kind='ghost' "
                . "data-item-name='" . htmlescape($card['name']) . "' data-item-type='ProjectTask' "
                . "data-users-id='0' data-proposed-sprint-id='0' data-item-tags=''>";
            echo "<div class='sprint-bb-card-head'>"
                . "<i class='fas fa-tasks sprint-type-icon sprint-type-task' aria-hidden='true'></i>"
                . "<a class='sprint-bb-card-name' href='" . \ProjectTask::getFormURLWithID($card['task']) . "'>"
                . htmlescape($card['name']) . "</a></div>";
            echo "<div class='sprint-bb-card-foot'>"
                . "<span class='sprint-bb-note'>" . __s('Not on the backlog yet', 'sprint') . "</span>";
            if ($card['can_add'] && Backlog::canCreate()) {
                echo "<form method='post' action='" . Backlog::getFormURL() . "' class='sprint-bb-add-form'>";
                echo Html::hidden('itemtype', ['value' => 'ProjectTask']);
                echo Html::hidden('items_id', ['value' => (int)$card['task']]);
                echo "<button type='submit' name='add_to_backlog' value='1' class='btn btn-sm btn-outline-primary' "
                    . "aria-label='" . htmlescape(sprintf(__('Add "%s" to the backlog', 'sprint'), $card['name'])) . "'>"
                    . "<i class='fas fa-plus me-1' aria-hidden='true'></i>" . __s('Add to backlog', 'sprint') . "</button>";
                Html::closeForm();
            }
            echo "</div></article>";
            return;
        }

        $row        = $card['row'];
        $itemId     = (int)$row['id'];
        $itemtype   = (string)($row['itemtype'] ?? '');
        $rowTags    = $data['tags'][$itemId] ?? [];
        $typeLabels = Backlog::getTypeLabels();
        $typeIcon   = Backlog::typeIcon($itemtype);
        $ownerId    = (int)($row['users_id'] ?? 0);
        $ownerName  = $ownerId > 0 ? SprintCache::userName($ownerId) : '';
        $capacity   = (float)($row['capacity'] ?? 0);
        $isFastlane = (int)($row['is_fastlane'] ?? 0) === 1;
        $isBlocked  = (int)($row['is_blocked'] ?? 0) === 1;
        $name       = (string)$row['name'];

        if ($card['kind'] === 'sprint') {
            // Already in the sprint: read-only here, the sprint itself is
            // where it is worked on.
            $status  = (string)($row['status'] ?? SprintItem::STATUS_TODO);
            $slabels = SprintItem::getAllStatuses();
            echo "<article class='sprint-bb-card is-insprint{$depthClass}' data-bb-kind='sprint' "
                . "data-bb-status='" . htmlescape($status) . "' "
                . "data-item-name='" . htmlescape($name) . "' "
                . "data-item-type='" . htmlescape($itemtype === '' ? 'manual' : $itemtype) . "' "
                . "data-users-id='{$ownerId}' data-proposed-sprint-id='" . (int)$card['col'] . "' "
                . "data-item-tags='" . htmlescape(SprintItem::tagsToBlob($rowTags)) . "'>";
        } else {
            $flags     = $card['flags'];
            $draggable = $canedit && !$flags['pending_assign'] && $card['group'] !== self::GROUP_PARKED;
            $state     = $card['col'] > 0 ? 'is-proposed' : 'is-unplanned';
            // Left behind in a sprint that is over, or proposed without the
            // figures the kick-off needs: both stand out.
            $isStale   = Backlog::isStaleProposal($row);
            $gapsNow   = (int)($row['proposed_sprints_id'] ?? 0) > 0 ? Backlog::planningGaps($row) : [];
            echo "<article class='sprint-bb-card sprint-backlog-card {$state}{$depthClass}"
                . ($isStale ? ' is-stale' : ($gapsNow ? ' is-incomplete' : ''))
                . ($isBlocked ? ' is-blocked' : '') . ($flags['pending_assign'] ? ' is-pending' : '') . "' "
                . "data-bb-kind='backlog' data-bb-col='" . (int)$card['col'] . "' data-bb-rank='" . (int)($card['rank'] ?? 0) . "' "
                . Backlog::itemDataAttrs($row, $rowTags, $data['sprintNames'])
                . ($draggable ? " draggable='true'" : " data-locked='1'") . ">";
        }

        // Head: what it is and what it is called.
        echo "<div class='sprint-bb-card-head'>";
        if ($card['kind'] === 'backlog' && $canedit && !$flags['pending_assign']) {
            // One of several: the action bar applies a change to all of them.
            echo "<input type='checkbox' class='form-check-input sprint-bb-pick' "
                . "aria-label='" . htmlescape(sprintf(__('Select "%s"', 'sprint'), $name)) . "' "
                . "title='" . __s('Select, to change several cards at once (Ctrl-click a card works too)', 'sprint') . "'>";
        }
        echo "<i class='{$typeIcon[0]} sprint-type-icon {$typeIcon[1]}' title='" . htmlescape($typeLabels[$itemtype] ?? '') . "' aria-hidden='true'></i>"
            . "<span class='visually-hidden'>" . htmlescape($typeLabels[$itemtype] ?? '') . ": </span>";
        if ($isFastlane) {
            echo "<i class='fas fa-bolt sprint-tone-orange' title='" . __s('Fastlane', 'sprint') . "' aria-hidden='true'></i>"
                . "<span class='visually-hidden'>" . __s('Fastlane', 'sprint') . ", </span>";
        }
        if ($isBlocked) {
            echo "<i class='fas fa-ban sprint-tone-danger' title='" . __s('Blocked', 'sprint') . "' aria-hidden='true'></i>"
                . "<span class='visually-hidden'>" . __s('Blocked', 'sprint') . ", </span>";
        }
        echo "<a class='sprint-bb-card-name' href='" . SprintItem::getFormURLWithID($itemId) . "'>" . htmlescape($name) . "</a>";
        if ($card['kind'] === 'backlog' && $canedit) {
            // One menu, always in the same corner: propose a sprint (the
            // keyboard and touch alternative to dragging) and edit.
            echo "<div class='dropdown sprint-bb-move'>"
                . "<button type='button' class='btn btn-link btn-sm p-0 sprint-bb-card-tool' data-bs-toggle='dropdown' aria-expanded='false' "
                . "data-bs-popper-config='{&quot;strategy&quot;:&quot;fixed&quot;}' title='" . __s('Actions', 'sprint') . "' "
                . "aria-label='" . htmlescape(sprintf(__('Actions for "%s"', 'sprint'), $name)) . "'>"
                . "<i class='fas fa-ellipsis-vertical' aria-hidden='true'></i></button>"
                . "<ul class='dropdown-menu dropdown-menu-end'>";
            if (!$flags['pending_assign'] && $card['group'] !== self::GROUP_PARKED) {
                echo "<li><h6 class='dropdown-header'>" . __s('Propose a sprint', 'sprint') . "</h6></li>";
                $targets = [0 => __('Unplanned', 'sprint')];
                foreach ($data['sprints'] as $sid => $s) {
                    $targets[$sid] = (string)$s['name'];
                }
                foreach ($targets as $sid => $label) {
                    $current = (int)$sid === (int)$card['col'];
                    echo "<li><button type='button' class='dropdown-item sprint-bb-move-to" . ($current ? ' active' : '') . "' "
                        . "data-bb-target='" . (int)$sid . "'" . ($current ? " aria-current='true' disabled" : '') . ">"
                        . htmlescape($label) . "</button></li>";
                }
                echo "<li><hr class='dropdown-divider'></li>";
            }
            echo "<li><button type='button' class='dropdown-item sprint-backlog-edit-btn' data-item-id='{$itemId}'>"
                . SprintIcon::html(SprintIcon::EDIT) . " " . __s('Edit', 'sprint') . "</button></li>"
                . "</ul></div>";
        }
        echo "</div>";

        // Which project the work belongs to. Grouped per project the block
        // header says it, in every other grouping the card does.
        $cardProject = (int)($card['project'] ?? 0);
        if ($data['groupBy'] !== 'project' && $cardProject > 0 && isset($data['projects'][$cardProject])) {
            echo "<div class='sprint-bb-card-project' title='" . htmlescape(__('Project')) . "'>"
                . "<i class='fas fa-folder-open' aria-hidden='true'></i> "
                . htmlescape((string)$data['projects'][$cardProject]['name']) . "</div>";
        }

        // Meta: who, how much, and the link to the GLPI item behind it. On a
        // backlog card owner and estimate are one button: the quick edit.
        $quick = $card['kind'] === 'backlog' && $canedit && !$flags['pending_assign'];
        echo "<div class='sprint-bb-card-meta'>";
        $who = $ownerName !== ''
            ? "<span><i class='fas fa-user' aria-hidden='true'></i> " . htmlescape($ownerName) . "</span>"
            : "<span class='sprint-unassigned'>" . ($quick ? __s('Choose owner', 'sprint') : __s('Unassigned', 'sprint')) . "</span>";
        $load = $capacity > 0
            ? "<span title='" . __s('Capacity (%)', 'sprint') . "'><i class='fas fa-gauge-high' aria-hidden='true'></i> "
                . SprintMember::formatCapacity($capacity) . "%</span>"
            : ($quick ? "<span class='sprint-unassigned'>" . __s('Estimate', 'sprint') . "</span>" : '');
        if ($quick) {
            echo "<button type='button' class='sprint-bb-quick-open' aria-haspopup='dialog' "
                . "aria-label='" . htmlescape(sprintf(__('Quick edit: %s', 'sprint'), $name)) . "' "
                . "title='" . __s('Quick edit: owner, estimate and sprint', 'sprint') . "'>{$who}{$load}</button>";
        } else {
            echo $who . $load;
        }
        // What the owner has left in the sprint of this column, after all
        // assigned and proposed work: the same figure and colours as the chip
        // in the list view. Short on purpose, the tooltip holds the breakdown.
        $member = ($ownerId > 0 && (int)$card['col'] > 0) ? ($data['team'][(int)$card['col']][$ownerId] ?? null) : null;
        if ($member !== null) {
            if ($member['figures'] === null) {
                echo "<span class='sprint-cap-chip sprint-cap-chip-warn sprint-bb-card-room' title='"
                    . __s('Owner is not a member of the selected sprint', 'sprint') . "'>"
                    . "<i class='fas fa-user-slash' aria-hidden='true'></i>"
                    . "<span class='visually-hidden'>" . __s('Owner is not a member of the selected sprint', 'sprint') . "</span></span>";
            } else {
                $f      = $member['figures'];
                $isOver = $f['over_after_proposals'] > SprintCapacityMath::EPSILON;
                $tone   = [
                    SprintCapacityMath::STATE_OVER        => 'sprint-cap-chip-over',
                    SprintCapacityMath::STATE_FULL        => 'sprint-cap-chip-warn',
                    SprintCapacityMath::STATE_ALMOST_FULL => 'sprint-cap-chip-warn',
                ][$f['state_after_proposals']] ?? 'sprint-cap-chip-neutral';
                $room   = $isOver
                    ? "<i class='fas fa-triangle-exclamation' aria-hidden='true'></i> +" . SprintMember::formatCapacity($f['over_after_proposals']) . '%'
                    : SprintMember::formatCapacity($f['remaining_after_proposals']) . '% ' . __s('free', 'sprint');
                echo "<span class='sprint-cap-chip {$tone} sprint-bb-card-room' title='"
                    . htmlescape(SprintMember::capacityDescription($f, $ownerName, (string)($data['sprintNames'][(int)$card['col']] ?? ''))) . "'>"
                    . $room . "</span>";
            }
        }
        // Link, progress, age and history close the same line.
        $minor = '';
        if ($itemtype !== '' && (int)$row['items_id'] > 0 && class_exists($itemtype)) {
            $minor .= "<a class='sprint-bb-card-link' href='" . $itemtype::getFormURLWithID((int)$row['items_id']) . "' "
                . "title='" . htmlescape(sprintf(__('Open %s', 'sprint'), $typeLabels[$itemtype] ?? $itemtype)) . "'>"
                . "#" . (int)$row['items_id'] . "</a>";
        }
        if ($task !== null && (int)$task['percent_done'] > 0) {
            $minor .= "<span title='" . __s('Progress of the project task', 'sprint') . "'>" . (int)$task['percent_done'] . "%</span>";
        }
        // How long it has been waiting, and how often it moved on already.
        if ($card['kind'] === 'backlog') {
            $age = Backlog::ageDays($row);
            if (Backlog::isAging($row)) {
                $minor .= "<span class='sprint-aging-badge " . ($age >= 2 * Config::getBacklogAgingDays() ? 'sprint-aging-late' : 'sprint-aging-warn') . "' title='"
                    . htmlescape(sprintf(__('Unplanned on the backlog for %d days — schedule it or park it', 'sprint'), $age)) . "'>"
                    . "<i class='fas fa-clock' aria-hidden='true'></i> " . sprintf(__('%dd', 'sprint'), $age) . "</span>";
            } elseif ($age > 0) {
                $minor .= "<span class='sprint-bb-age' title='"
                    . htmlescape(sprintf(_n('On the backlog for %d day', 'On the backlog for %d days', $age, 'sprint'), $age)) . "'>"
                    . "<i class='far fa-clock' aria-hidden='true'></i> " . sprintf(__('%dd', 'sprint'), $age) . "</span>";
            }
        }
        $times = (int)($card['history'] ?? 0);
        if ($times > 0) {
            $minor .= "<span class='sprint-bb-carried" . ($times >= 2 ? ' is-often' : '') . "' title='"
                . htmlescape(sprintf(_n('Was in %d sprint before', 'Was in %d sprints before', $times, 'sprint'), $times)) . "'>"
                . SprintIcon::html(SprintIcon::CARRYOVER) . " " . htmlescape(sprintf(__('%d× carried over', 'sprint'), $times)) . "</span>";
        }

        echo $minor . "</div>";

        $pills = SprintCategory::renderPill((int)($row['plugin_sprint_sprintcategories_id'] ?? 0))
            . SprintItem::renderTagPills($rowTags)
            . SprintItem::renderAdhocBadge((int)($row['is_adhoc'] ?? 0) === 1);
        if (trim($pills) !== '') {
            echo "<div class='sprint-bb-card-pills'>{$pills}</div>";
        }

        // Foot: where it stands, and the next step.
        if ($card['kind'] === 'sprint') {
            echo "<div class='sprint-bb-card-foot'>";
            // In the sprint without an estimate: it takes capacity nobody counted.
            if ($capacity <= 0 && !$isFastlane && $status !== SprintItem::STATUS_DONE) {
                echo "<span class='sprint-plan-missing-badge' title='"
                    . __s('This item is in the sprint without an estimate, so it is not in the capacity figures.', 'sprint') . "'>"
                    . "<i class='fas fa-circle-exclamation' aria-hidden='true'></i> " . __s('No estimate', 'sprint') . "</span>";
            }
            echo "<span class='sprint-badge sprint-badge-sm sprint-status-" . str_replace('_', '-', htmlescape($status)) . "'>"
                . htmlescape($slabels[$status] ?? $status) . "</span>"
                . "<span class='sprint-bb-note'><i class='fas fa-lock' aria-hidden='true'></i> " . __s('In sprint', 'sprint') . "</span>";
            echo "</div></article>";
            return;
        }

        $proposedId = (int)($row['proposed_sprints_id'] ?? 0);
        $foot  = '';
        $gaps  = $card['col'] > 0 ? Backlog::planningGaps($row) : [];
        // Proposed, complete and not waiting for anyone: the next step is assigning.
        $ready = $card['col'] > 0 && !$gaps && !$isStale && !$flags['pending_assign']
            && $proposedId === (int)$card['col'];
        // What asks for action comes first.
        if ($gaps) {
            $gapLabels = Backlog::planningGapLabels();
            $foot .= "<span class='sprint-plan-missing-badge' title='"
                . __s('Planning is incomplete: fill in the missing fields in the edit dialog.', 'sprint') . "'>"
                . "<i class='fas fa-circle-exclamation' aria-hidden='true'></i> "
                . htmlescape(sprintf(
                    __('Missing: %s', 'sprint'),
                    implode(', ', array_map(static fn($g) => $gapLabels[$g], $gaps))
                )) . "</span>";
        }
        if ($isStale) {
            $foot .= Backlog::renderStaleBadge((string)($data['sprintNames'][$proposedId] ?? ('#' . $proposedId)));
        }
        if ($flags['pending_assign']) {
            $foot .= "<span class='sprint-chip sprint-chip-warning' title='"
                . __s('The item stays on the backlog until the Scrum Master accepts.', 'sprint') . "'>"
                . "<i class='fas fa-hourglass-half' aria-hidden='true'></i> " . __s('Requested', 'sprint') . "</span>";
        } elseif ($ready) {
            $foot .= "<span class='sprint-state-badge sprint-state-ready' title='"
                . __s('Owner, estimate and proposed sprint are set. The Definition of Ready and the capacity check follow when the item is assigned to the sprint.', 'sprint') . "'>"
                . "<i class='fas fa-circle-check' aria-hidden='true'></i> " . __s('Ready to assign', 'sprint') . "</span>";
        } elseif ($card['col'] > 0) {
            $foot .= "<span class='sprint-state-badge sprint-state-proposed' title='"
                . __s('Proposed sprint: the item stays on the backlog until it is assigned.', 'sprint') . "'>"
                . __s('Proposed', 'sprint') . "</span>";
        } elseif ($proposedId > 0) {
            // Proposed for a sprint that is not a column (running, closed, other entity).
            $foot .= "<span class='sprint-state-badge sprint-state-proposed'>"
                . htmlescape($data['sprintNames'][$proposedId] ?? ('#' . $proposedId)) . "</span>";
        }

        if ($canedit && $card['col'] > 0 && $proposedId === (int)$card['col']) {
            if ($flags['can_assign']) {
                $foot .= "<button type='button' class='btn btn-sm btn-primary sprint-bb-assign' data-item-id='{$itemId}' "
                    . "title='" . htmlescape(sprintf(__('Assign to sprint %s', 'sprint'), $data['sprintNames'][$proposedId] ?? '')) . "' "
                    . "aria-label='" . htmlescape($name . ': ' . sprintf(__('Assign to sprint %s', 'sprint'), $data['sprintNames'][$proposedId] ?? '')) . "'>"
                    . "<i class='fas fa-arrow-right me-1' aria-hidden='true'></i>" . __s('Assign', 'sprint') . "</button>";
            } elseif (!$flags['pending_assign']) {
                $foot .= "<button type='button' class='btn btn-sm btn-outline-primary sprint-bb-request' data-item-id='{$itemId}' "
                    . "title='" . __s('Ask the Scrum Master to assign this item to the selected sprint', 'sprint') . "'>"
                    . "<i class='fas fa-paper-plane me-1' aria-hidden='true'></i>" . __s('Request', 'sprint') . "</button>";
            }
        }
        if ($foot !== '') {
            echo "<div class='sprint-bb-card-foot'>{$foot}</div>";
        }
        echo "</article>";
    }

    /**
     * Board behaviour, once per page: drag and drop (propose a sprint),
     * fragment reload after every change, collapse state per column and
     * project, and the shared filter bar applied to the cards.
     */
    private static function renderScript(): void
    {
        $web  = Plugin::getWebDir('sprint');
        $conf = json_encode([
            'boardUrl'  => $web . '/ajax/backlogboard.php',
            'updateUrl' => $web . '/ajax/updateitemquick.php',
            'batchUrl'  => $web . '/ajax/backlogbatch.php',
            'prefUrl'   => $web . '/ajax/userpref.php',
            'groupPref' => UserPref::BACKLOG_GROUP,
            'uid'       => (int)Session::getLoginUserID(),
            't'         => [
                'proposed'   => __('"%1$s" is proposed for %2$s. It stays on the backlog until it is assigned.', 'sprint'),
                'unplanned'  => __('"%s" is back in Unplanned.', 'sprint'),
                'failed'     => __('Save failed', 'sprint'),
                'network'    => __('Network error — nothing was changed, try again.', 'sprint'),
                'collapse'   => __('Collapse all', 'sprint'),
                'expand'     => __('Expand all', 'sprint'),
                'noAssign'   => __('Open the item in the list view to assign it.', 'sprint'),
                'quickTitle' => __('Quick edit', 'sprint'),
                'owner'      => __('Owner', 'sprint'),
                'estimate'   => __('Est. capacity', 'sprint'),
                'sprint'     => __('Proposed sprint', 'sprint'),
                'none'       => __('Unassigned', 'sprint'),
                'noEstimate' => __('No estimate', 'sprint'),
                'unplannedCol' => __('Unplanned', 'sprint'),
                'save'       => __('Save'),
                'cancel'     => __('Cancel'),
                'more'       => __('All fields…', 'sprint'),
                'saved'      => __('"%s" is updated.', 'sprint'),
                'free'          => __('free', 'sprint'),
                'over'          => __('over', 'sprint'),
                'impactOutsider' => __('not a member of this sprint', 'sprint'),
                'impactLoose'   => __('%s without owner or estimate', 'sprint'),
                'dragMany'      => __('%s cards', 'sprint'),
                'picked'        => __('%s selected', 'sprint'),
                'barLabel'      => __('Change the selected cards', 'sprint'),
                'barSprint'     => __('Propose sprint…', 'sprint'),
                'barOwner'      => __('Set owner…', 'sprint'),
                'barEstimate'   => __('Set estimate…', 'sprint'),
                'barTag'        => __('Add tag…', 'sprint'),
                'park'          => __('Park', 'sprint'),
                'unpark'        => __('Unpark', 'sprint'),
                'block'         => __('Block', 'sprint'),
                'unblock'       => __('Unblock', 'sprint'),
                'pickAll'       => __('Select all shown', 'sprint'),
                'pickNone'      => __('Clear selection', 'sprint'),
                'batchOne'      => __('%s card is updated.', 'sprint'),
                'batchMany'     => __('%s cards are updated.', 'sprint'),
                'batchSkipped'  => __('Not changed:', 'sprint'),
                'fillTitle'     => __('Fill to capacity', 'sprint'),
                'fillAsk'       => __('%1$s unplanned items fit in %2$s, together %3$s% of capacity. They are proposed, not assigned.', 'sprint'),
                'fillOk'        => __('Propose', 'sprint'),
                'fillMore'      => __('and %s more', 'sprint'),
                'fillNone'      => __('Nothing fits: no unplanned item has an owner with room in this sprint.', 'sprint'),
                'fillIncomplete' => __('%s skipped: no owner or no estimate', 'sprint'),
                'fillOutsider'  => __('%s skipped: the owner is not in this sprint', 'sprint'),
                'fillNoRoom'    => __('%s skipped: the owner has no room left', 'sprint'),
            ],
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

        echo <<<HTML
<script>
(function(){
    if (window.__sprintBacklogBoardBound) { return; }
    window.__sprintBacklogBoardBound = true;
    var C = {$conf};
    var T = C.t;
    var storeKey = 'sprint.bb.collapsed.' + C.uid;

    function root() {
        var all = document.querySelectorAll('.sprint-bb-root');
        return all.length ? all[all.length - 1] : null;
    }
    function notify(type, msg) {
        if (window.sprintBacklogNotify) { window.sprintBacklogNotify(type, msg); }
    }
    function fmt(tpl, a, b) {
        return String(tpl).replace('%1\$s', a).replace('%2\$s', b).replace('%s', a);
    }
    function closest(el, sel) { return el && el.closest ? el.closest(sel) : null; }

    // ----- Collapse per column + group ---------------------------------
    function readStore() {
        try { return JSON.parse(localStorage.getItem(storeKey) || '{}') || {}; } catch (e) { return {}; }
    }
    function writeStore(map) {
        try { localStorage.setItem(storeKey, JSON.stringify(map)); } catch (e) {}
    }
    function groupKey(group) {
        var col = closest(group, '.sprint-bb-col');
        return (col ? col.getAttribute('data-bb-col') : '0') + ':' + group.getAttribute('data-bb-group');
    }
    function setCollapsed(group, collapsed) {
        group.classList.toggle('is-collapsed', collapsed);
        var head = group.querySelector('.sprint-bb-group-head');
        if (head) { head.setAttribute('aria-expanded', collapsed ? 'false' : 'true'); }
    }
    function applyCollapse() {
        var r = root();
        if (!r) { return; }
        var map = readStore();
        r.querySelectorAll('.sprint-bb-group').forEach(function(group){
            var stored = map[groupKey(group)];
            var collapsed = stored === undefined
                ? group.getAttribute('data-bb-default') === 'closed'
                : stored === 1;
            setCollapsed(group, collapsed);
        });
        syncToggleAll();
    }
    function syncToggleAll() {
        var r = root();
        var btn = r && r.querySelector('.sprint-bb-toggle-all');
        if (!btn) { return; }
        var anyOpen = !!r.querySelector('.sprint-bb-group:not(.is-collapsed)');
        btn.setAttribute('data-state', anyOpen ? 'open' : 'closed');
        btn.querySelector('span').textContent = anyOpen ? T.collapse : T.expand;
        btn.querySelector('i').className = 'fas me-1 ' + (anyOpen ? 'fa-angles-up' : 'fa-angles-down');
    }
    function toggleGroup(head) {
        var group = closest(head, '.sprint-bb-group');
        if (!group) { return; }
        var collapsed = !group.classList.contains('is-collapsed');
        setCollapsed(group, collapsed);
        var map = readStore();
        map[groupKey(group)] = collapsed ? 1 : 0;
        writeStore(map);
        syncToggleAll();
    }
    document.addEventListener('click', function(e){
        var head = closest(e.target, '.sprint-bb-group-head');
        if (head && !closest(e.target, 'a')) { toggleGroup(head); return; }
        var all = closest(e.target, '.sprint-bb-toggle-all');
        if (all) {
            var collapse = all.getAttribute('data-state') === 'open';
            var map = readStore();
            root().querySelectorAll('.sprint-bb-group').forEach(function(group){
                setCollapsed(group, collapse);
                map[groupKey(group)] = collapse ? 1 : 0;
            });
            writeStore(map);
            syncToggleAll();
        }
    });
    document.addEventListener('keydown', function(e){
        if (e.key !== 'Enter' && e.key !== ' ') { return; }
        var head = e.target && e.target.classList && e.target.classList.contains('sprint-bb-group-head') ? e.target : null;
        if (head) { e.preventDefault(); toggleGroup(head); }
    });

    // ----- Filter: the page's filter bar, applied to the cards ----------
    function filterValues() {
        var bar = document.querySelector('.sprint-backlog-filter');
        var get = function(cls) {
            var el = bar && bar.querySelector(cls);
            return el ? String(el.value || '') : '';
        };
        return {
            text: get('.sf-text').toLowerCase().trim(), type: get('.sf-type'),
            owner: get('.sf-owner'), sprint: get('.sf-sprint'), tag: get('.sf-tag'), plan: get('.sf-plan')
        };
    }
    function cardMatches(card, f) {
        if (f.text && (card.getAttribute('data-item-name') || '').toLowerCase().indexOf(f.text) === -1) { return false; }
        if (f.type && (card.getAttribute('data-item-type') || '') !== f.type) { return false; }
        var owner = card.getAttribute('data-users-id') || '0';
        if (f.owner === '__unassigned__' ? owner !== '0' : (f.owner && owner !== f.owner)) { return false; }
        var sprint = card.getAttribute('data-proposed-sprint-id') || '0';
        if (f.sprint === '__none__' ? sprint !== '0' : (f.sprint && sprint !== f.sprint)) { return false; }
        if (f.tag && (card.getAttribute('data-item-tags') || '').toLowerCase().indexOf('|' + f.tag + '|') === -1) { return false; }
        // Planning lists are about backlog items only.
        if (f.plan && (card.getAttribute('data-bb-kind') !== 'backlog'
            || (window.sprintPlanMatches && !window.sprintPlanMatches(card, f.plan)))) { return false; }
        return true;
    }
    function applyFilter() {
        var r = root();
        if (!r) { return; }
        var f = filterValues();
        var active = !!(f.text || f.type || f.owner || f.sprint || f.tag || f.plan);
        r.classList.toggle('is-filtering', active);
        r.querySelectorAll('.sprint-bb-card').forEach(function(card){
            card.hidden = active && !cardMatches(card, f);
        });
        r.querySelectorAll('.sprint-bb-group').forEach(function(group){
            group.hidden = active && !group.querySelector('.sprint-bb-card:not([hidden])');
        });
        r.querySelectorAll('.sprint-bb-member').forEach(function(m){
            m.classList.toggle('is-active', !!f.owner && m.getAttribute('data-users-id') === f.owner);
        });
        r.querySelectorAll('.sprint-bb-col').forEach(function(col){
            var nomatch = col.querySelector('.sprint-bb-col-nomatch');
            if (nomatch) {
                nomatch.hidden = !(active && col.querySelector('.sprint-bb-card') && !col.querySelector('.sprint-bb-card:not([hidden])'));
            }
        });
    }
    // The bar's own handlers (rows of the list view) run first.
    function filterSoon() { setTimeout(applyFilter, 0); }
    ['input', 'change'].forEach(function(type){
        document.addEventListener(type, function(e){
            if (closest(e.target, '.sprint-backlog-filter')) { filterSoon(); }
        }, true);
    });
    document.addEventListener('click', function(e){
        if (closest(e.target, '.sf-reset, .sprint-filter-chip, .sprint-backlog-filter-reset')) { filterSoon(); setTimeout(applyFilter, 150); }
    }, true);

    // ----- Reload the board fragment ------------------------------------
    var reloading = false, again = false;
    function reload() {
        var r = root();
        if (!r) { return; }
        if (reloading) { again = true; return; }
        reloading = true;
        var board = r.querySelector('.sprint-bb-board');
        var left = board ? board.scrollLeft : 0;
        jQuery.ajax({ url: C.boardUrl, type: 'GET', dataType: 'json', cache: false }).done(function(resp){
            if (!resp || !resp.success) { return; }
            closeQuick(false);
            r.innerHTML = resp.html;
            applyCollapse();
            applyTeam();
            applyFilter();
            applyPicked();
            var fresh = r.querySelector('.sprint-bb-board');
            if (fresh) { fresh.scrollLeft = left; }
            showMoved();
        }).always(function(){
            reloading = false;
            if (again) { again = false; reload(); }
        });
    }
    window.sprintBacklogBoardReload = reload;

    // Cards that just changed place light up where they landed, so the eye
    // finds them in their new block. A folded block opens for them.
    var moved = {};
    function markMoved(ids) {
        ids.forEach(function(id){ moved[String(id)] = true; });
    }
    function showMoved() {
        var r = root();
        var ids = Object.keys(moved);
        moved = {};
        if (!r || !ids.length) { return; }
        var first = null;
        ids.forEach(function(id){
            var card = r.querySelector('.sprint-bb-card[data-item-id="' + id + '"]');
            if (!card) { return; }
            var group = closest(card, '.sprint-bb-group');
            if (group && group.classList.contains('is-collapsed')) { setCollapsed(group, false); }
            card.classList.add('is-moved');
            first = first || card;
            setTimeout(function(){ card.classList.remove('is-moved'); }, 6000);
        });
        if (first && first.scrollIntoView) { first.scrollIntoView({ block: 'nearest', inline: 'nearest' }); }
        syncToggleAll();
    }

    // ----- Opened for one sprint (?focus_sprint=): show its column --------
    setTimeout(function(){
        var m = /[?&]focus_sprint=(\d+)/.exec(window.location.search);
        var col = m ? document.querySelector('.sprint-bb-col[data-bb-col=\"' + m[1] + '\"]') : null;
        if (!col) { return; }
        col.scrollIntoView({ block: 'nearest', inline: 'center' });
        col.classList.add('is-target');
        setTimeout(function(){ col.classList.remove('is-target'); }, 6000);
    }, 400);

    // ----- Propose a sprint: drop or the card menu -------------------------
    function colName(colId) {
        var col = root().querySelector('.sprint-bb-col[data-bb-col="' + colId + '"]');
        return col ? (col.getAttribute('data-bb-col-name') || '') : '';
    }
    function propose(card, colId, extra) {
        var itemId = parseInt(card.getAttribute('data-item-id'), 10) || 0;
        if (itemId <= 0 || String(colId) === card.getAttribute('data-bb-col')) { return; }
        var name = card.getAttribute('data-item-name') || '';
        card.classList.add('is-saving');
        var data = { id: itemId, proposed_sprints_id: colId };
        Object.keys(extra || {}).forEach(function(k){ data[k] = extra[k]; });
        window.sprintUi.post(C.updateUrl, data, { silent: true }).done(function(resp){
            if (resp && resp.needs_justification && window.sprintCapacityJustify) {
                card.classList.remove('is-saving');
                window.sprintCapacityJustify(resp, function(reason){
                    propose(card, colId, { capacity_justification: reason });
                });
                return;
            }
            if (!resp || !resp.success) {
                card.classList.remove('is-saving');
                notify('error', (resp && resp.message) || T.failed);
                reload();
                return;
            }
            notify('success', colId > 0 ? fmt(T.proposed, esc(name), esc(colName(colId))) : fmt(T.unplanned, esc(name)));
            markMoved([itemId]);
            // The list row follows, and that in turn reloads the board.
            if (window.sprintBacklogRefreshRow) { window.sprintBacklogRefreshRow(itemId); }
            else { reload(); }
        }).fail(function(){
            card.classList.remove('is-saving');
            notify('error', T.network);
            reload();
        });
    }

    // What is being dragged: one card, the selection it belongs to, or
    // every card of a block (dragged by its head).
    var dragSet = [];
    var overCol = null;
    function num(v) { return String(Math.round(v * 100) / 100); }
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
    function movesTo(colId) {
        return dragSet.filter(function(card){ return card.getAttribute('data-bb-col') !== String(colId); });
    }
    function clearDrop() {
        document.querySelectorAll('.sprint-bb-col.is-drop').forEach(function(col){ col.classList.remove('is-drop'); });
        document.querySelectorAll('.sprint-bb-col-impact').forEach(function(box){ box.hidden = true; box.textContent = ''; });
        overCol = null;
    }
    // What the drop does to the people involved, before it happens.
    function showImpact(col) {
        var box = col.querySelector('.sprint-bb-col-impact');
        if (!box) { return; }
        var room = {};
        try { room = JSON.parse(col.getAttribute('data-bb-room') || '{}') || {}; } catch (err) {}
        var per = {}, loose = 0;
        movesTo(col.getAttribute('data-bb-col')).forEach(function(card){
            if (card.getAttribute('data-is-blocked') === '1') { return; }
            var uid = card.getAttribute('data-users-id') || '0';
            var cap = parseFloat(card.getAttribute('data-capacity')) || 0;
            if (uid === '0' || cap <= 0) { loose++; return; }
            per[uid] = per[uid] || { cap: 0, name: card.getAttribute('data-owner-name') || '' };
            per[uid].cap += cap;
        });
        var left = function(v) { return v >= 0 ? num(v) + '% ' + T.free : num(-v) + '% ' + T.over; };
        var line = function(text, cls) {
            var d = document.createElement('div');
            if (cls) { d.className = cls; }
            d.textContent = text;
            box.appendChild(d);
        };
        Object.keys(per).forEach(function(uid){
            var m = room[uid];
            if (!m) { line(per[uid].name + ': ' + T.impactOutsider, 'is-warn'); return; }
            var after = m.l - per[uid].cap;
            line(m.n + ': ' + left(m.l) + ' → ' + left(after), after < -0.001 ? 'is-over' : 'is-ok');
        });
        if (loose > 0) { line(fmt(T.impactLoose, loose), 'is-muted'); }
        box.hidden = !box.firstChild;
    }
    document.addEventListener('dragstart', function(e){
        var head = closest(e.target, '.sprint-bb-group-head[draggable="true"]');
        var card = head ? null : closest(e.target, '.sprint-bb-card[draggable="true"]');
        if (!head && !card) { return; }
        var r = root();
        if (head) {
            dragSet = Array.prototype.filter.call(
                closest(head, '.sprint-bb-group').querySelectorAll('.sprint-bb-card[draggable="true"]'),
                function(c){ return !c.hidden; }
            );
        } else if (card.classList.contains('is-picked')) {
            dragSet = Array.prototype.slice.call(r.querySelectorAll('.sprint-bb-card.is-picked[draggable="true"]'));
        } else {
            dragSet = [card];
        }
        if (!dragSet.length) { e.preventDefault(); return; }
        dragSet.forEach(function(c){ c.classList.add('is-dragging'); });
        if (e.dataTransfer) {
            e.dataTransfer.effectAllowed = 'move';
            try { e.dataTransfer.setData('text/plain', dragSet.map(function(c){ return c.getAttribute('data-item-id') || ''; }).join(',')); } catch (err) {}
            if (dragSet.length > 1 || head) {
                // One stack under the pointer, with how many cards it holds.
                var ghost = document.createElement('div');
                ghost.className = 'sprint-bb-dragghost';
                ghost.textContent = fmt(T.dragMany, dragSet.length);
                document.body.appendChild(ghost);
                try { e.dataTransfer.setDragImage(ghost, 12, 12); } catch (err) {}
                setTimeout(function(){ ghost.remove(); }, 0);
            }
        }
        if (r) { r.classList.add('is-dragging-card'); }
    });
    // A column is a drop target from the moment the pointer enters any
    // element in it. Accepting only on dragover leaves a gap after every
    // move onto another child (a card, its name, a badge), and a release
    // inside that gap is no drop at all.
    document.addEventListener('dragenter', function(e){
        if (dragSet.length && closest(e.target, '.sprint-bb-col')) { e.preventDefault(); }
    });
    document.addEventListener('dragover', function(e){
        if (!dragSet.length) { return; }
        var col = closest(e.target, '.sprint-bb-col');
        if (!col) { clearDrop(); return; }
        e.preventDefault();
        if (e.dataTransfer) { e.dataTransfer.dropEffect = 'move'; }
        if (col !== overCol) {
            clearDrop();
            overCol = col;
            if (movesTo(col.getAttribute('data-bb-col')).length) {
                col.classList.add('is-drop');
                showImpact(col);
            }
        }
    });
    document.addEventListener('drop', function(e){
        if (!dragSet.length) { return; }
        var col = closest(e.target, '.sprint-bb-col');
        if (!col) { return; }
        e.preventDefault();
        var target = parseInt(col.getAttribute('data-bb-col'), 10) || 0;
        var moving = movesTo(target);
        if (!moving.length) { return; }
        if (moving.length === 1) {
            // Show the move at once, the reload puts it in its block.
            var body = col.querySelector('.sprint-bb-col-body');
            if (body) { body.insertBefore(moving[0], body.firstChild); }
            propose(moving[0], target);
            return;
        }
        moving.forEach(function(c){ c.classList.add('is-saving'); });
        batch(idsOf(moving), { proposed_sprints_id: target });
    });
    document.addEventListener('dragend', function(){
        dragSet.forEach(function(c){ c.classList.remove('is-dragging'); });
        dragSet = [];
        clearDrop();
        var r = root();
        if (r) { r.classList.remove('is-dragging-card'); }
    });

    // ----- One change for several cards ---------------------------------
    var busy = false;
    function idsOf(cards) {
        return cards.map(function(c){ return parseInt(c.getAttribute('data-item-id'), 10) || 0; })
            .filter(function(id){ return id > 0; });
    }
    // The list rows follow one by one, the page-wide parts once at the end.
    function syncRows(ids) {
        if (!window.sprintBacklogRefreshRow || !window.sprintBacklogRefreshAround) { reload(); return; }
        var left = ids.length;
        ids.forEach(function(id){
            window.sprintBacklogRefreshRow(id, function(){
                left--;
                if (left === 0) { window.sprintBacklogRefreshAround(); }
            }, true);
        });
    }
    function batch(ids, fields) {
        if (!ids.length || busy) { return; }
        busy = true;
        if (bar) { bar.classList.add('is-busy'); }
        var data = { ids: ids };
        Object.keys(fields).forEach(function(k){ data[k] = fields[k]; });
        window.sprintUi.post(C.batchUrl, data, { silent: true }).done(function(resp){
            if (!resp || !resp.success) {
                notify('error', (resp && resp.message) || T.failed);
                reload();
                return;
            }
            var done = resp.updated || [];
            var skipped = resp.skipped || [];
            var msg = done.length ? fmt(done.length === 1 ? T.batchOne : T.batchMany, done.length) : '';
            if (skipped.length) {
                notify('warning', T.batchSkipped + '\\n' + skipped.map(function(it){
                    return '• ' + esc(it.name) + ': ' + esc(it.message);
                }).join('\\n'));
            }
            if (!done.length) { reload(); return; }
            // Parked and blocked items sit in another list: the page follows
            // (filters and scroll position are kept).
            if (resp.tier && window.sprintBacklogReload) { window.sprintBacklogReload(msg); return; }
            notify('success', msg);
            markMoved(done);
            syncRows(done);
        }).fail(function(){
            notify('error', T.network);
            reload();
        }).always(function(){
            busy = false;
            if (bar) { bar.classList.remove('is-busy'); }
        });
    }

    // ----- Selection + action bar ----------------------------------------
    var picked = {};
    var lastPick = null;
    var bar = null;
    function pickBox(card) { return card ? card.querySelector('.sprint-bb-pick') : null; }
    function setPicked(card, on) {
        var box = pickBox(card);
        var id = card.getAttribute('data-item-id');
        if (!box || !id) { return; }
        if (on) { picked[id] = true; } else { delete picked[id]; }
        card.classList.toggle('is-picked', on);
        box.checked = on;
        markPicking();
    }
    // A class instead of a CSS :has() on the page: with :has() every tick of
    // a checkbox restyles the whole backlog.
    function markPicking() {
        var any = false;
        for (var k in picked) { if (picked[k]) { any = true; break; } }
        var r = root();
        if (r) { r.classList.toggle('has-picked', any); }
        var page = document.querySelector('.sprint-backlog-page');
        if (page) { page.classList.toggle('has-picked', any); }
    }
    function pickedCards() {
        var r = root();
        return r ? Array.prototype.slice.call(r.querySelectorAll('.sprint-bb-card.is-picked')) : [];
    }
    function shownPickable() {
        var r = root();
        if (!r) { return []; }
        return Array.prototype.filter.call(r.querySelectorAll('.sprint-bb-card'), function(c){
            return !c.hidden && pickBox(c) && c.getClientRects().length > 0;
        });
    }
    // After a reload: the same cards are still selected, gone ones drop out.
    function applyPicked() {
        var r = root();
        var still = {};
        if (r) {
            r.querySelectorAll('.sprint-bb-card[data-bb-kind="backlog"]').forEach(function(card){
                var id = card.getAttribute('data-item-id');
                if (picked[id] && pickBox(card)) {
                    still[id] = true;
                    card.classList.add('is-picked');
                    pickBox(card).checked = true;
                }
            });
        }
        picked = still;
        markPicking();
        renderBar();
    }
    function clearPicked() {
        pickedCards().forEach(function(c){ setPicked(c, false); });
        picked = {};
        lastPick = null;
        markPicking();
        renderBar();
    }
    function barSelect(placeholder, list, onPick) {
        var sel = document.createElement('select');
        sel.className = 'form-select form-select-sm';
        sel.setAttribute('aria-label', placeholder);
        var add = function(value, label) {
            var o = document.createElement('option');
            o.value = String(value);
            o.textContent = label;
            sel.appendChild(o);
        };
        add('', placeholder);
        list.forEach(function(it){ add(it.id, it.name); });
        sel.addEventListener('change', function(){
            if (sel.value === '') { return; }
            var value = sel.value;
            sel.value = '';
            onPick(value);
        });
        return sel;
    }
    function barButton(icon, label, onClick, cls) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn btn-sm ' + (cls || 'btn-outline-secondary');
        var i = document.createElement('i');
        i.className = icon + ' me-1';
        i.setAttribute('aria-hidden', 'true');
        b.appendChild(i);
        b.appendChild(document.createTextNode(label));
        b.addEventListener('click', onClick);
        return b;
    }
    function renderBar() {
        var cards = pickedCards();
        var r = root();
        // No selection, or the board is not the view on screen: no bar.
        if (!cards.length || !r || !r.getClientRects().length) {
            if (bar) { bar.remove(); bar = null; }
            return;
        }
        var hadFocus = bar && bar.contains(document.activeElement);
        if (bar) { bar.remove(); }
        bar = document.createElement('div');
        bar.className = 'sprint-bb-actionbar' + (busy ? ' is-busy' : '');
        bar.setAttribute('role', 'toolbar');
        bar.setAttribute('aria-label', T.barLabel);

        var count = document.createElement('strong');
        count.className = 'sprint-bb-actionbar-count';
        count.setAttribute('aria-live', 'polite');
        count.textContent = fmt(T.picked, cards.length);
        bar.appendChild(count);

        var o = options();
        var apply = function(fields) { batch(idsOf(pickedCards()), fields); };
        bar.appendChild(barSelect(T.barSprint, [{ id: 0, name: T.unplannedCol }].concat(o.sprints || []), function(v){
            apply({ proposed_sprints_id: v });
        }));
        bar.appendChild(barSelect(T.barOwner, [{ id: 0, name: T.none }].concat(o.owners || []), function(v){
            apply({ users_id: v });
        }));
        bar.appendChild(barSelect(T.barEstimate, (o.capacities || []).map(function(v){
            return { id: v, name: parseFloat(v) > 0 ? v + '%' : T.noEstimate };
        }), function(v){ apply({ capacity: v }); }));
        if ((o.tags || []).length) {
            bar.appendChild(barSelect(T.barTag, o.tags.map(function(t){ return { id: t, name: t }; }), function(v){
                apply({ add_tag: v });
            }));
        }
        var all = function(attr) {
            return cards.every(function(c){ return c.getAttribute(attr) === '1'; });
        };
        var parked = all('data-is-parked');
        var blocked = all('data-is-blocked');
        bar.appendChild(barButton('fas fa-box-archive', parked ? T.unpark : T.park, function(){
            apply({ is_parked: parked ? 0 : 1 });
        }));
        bar.appendChild(barButton('fas fa-ban', blocked ? T.unblock : T.block, function(){
            apply({ is_blocked: blocked ? 0 : 1 });
        }));
        var sep = document.createElement('span');
        sep.className = 'sprint-bb-actionbar-sep';
        bar.appendChild(sep);
        bar.appendChild(barButton('fas fa-check-double', T.pickAll, function(){
            shownPickable().forEach(function(c){ setPicked(c, true); });
            renderBar();
        }, 'btn-link'));
        bar.appendChild(barButton('fas fa-xmark', T.pickNone, clearPicked, 'btn-link'));
        document.body.appendChild(bar);
        if (hadFocus) { count.setAttribute('tabindex', '-1'); count.focus(); }
    }
    document.addEventListener('click', function(e){
        var box = closest(e.target, '.sprint-bb-pick');
        var card = closest(e.target, '.sprint-bb-card');
        if (box && card) {
            var on = box.checked;
            // Shift: everything between this card and the previous pick.
            var shown = shownPickable();
            var from = e.shiftKey && lastPick ? shown.indexOf(lastPick) : -1;
            var to = shown.indexOf(card);
            if (from !== -1 && to !== -1) {
                shown.slice(Math.min(from, to), Math.max(from, to) + 1).forEach(function(c){ setPicked(c, on); });
            } else {
                setPicked(card, on);
            }
            lastPick = card;
            renderBar();
            return;
        }
        if ((e.ctrlKey || e.metaKey) && card && pickBox(card)
            && !closest(e.target, 'a, button, input, select, textarea, .dropdown-menu')) {
            e.preventDefault();
            setPicked(card, !card.classList.contains('is-picked'));
            lastPick = card;
            renderBar();
        }
    });
    // Board, List, Planning: the bar belongs to the board only.
    document.addEventListener('change', function(e){
        if (e.target && e.target.name === 'sprint-backlog-viewmode') { setTimeout(renderBar, 50); }
    });
    document.addEventListener('keydown', function(e){
        if (e.key !== 'Escape' || !bar || quick) { return; }
        if (document.querySelector('.modal.show, .sprint-confirm-overlay, .dropdown-menu.show')) { return; }
        clearPicked();
    });

    // ----- Fill a sprint from the top of the ranking ---------------------
    function fill(btn) {
        var col = closest(btn, '.sprint-bb-col');
        var r = root();
        if (!col || !r) { return; }
        var colId = parseInt(col.getAttribute('data-bb-col'), 10) || 0;
        var room = {};
        try { room = JSON.parse(col.getAttribute('data-bb-room') || '{}') || {}; } catch (err) {}
        var cards = Array.prototype.filter.call(
            r.querySelectorAll('.sprint-bb-col[data-bb-col="0"] .sprint-bb-card[data-bb-kind="backlog"][draggable="true"]'),
            function(c){ return !c.hidden && c.getAttribute('data-is-blocked') !== '1' && c.getAttribute('data-is-fastlane') !== '1'; }
        ).sort(function(a, b){
            return (parseInt(a.getAttribute('data-bb-rank'), 10) || 0) - (parseInt(b.getAttribute('data-bb-rank'), 10) || 0);
        });
        var picks = [], total = 0, incomplete = 0, outsider = 0, noRoom = 0;
        cards.forEach(function(card){
            var uid = card.getAttribute('data-users-id') || '0';
            var cap = parseFloat(card.getAttribute('data-capacity')) || 0;
            if (uid === '0' || cap <= 0) { incomplete++; return; }
            var m = room[uid];
            if (!m) { outsider++; return; }
            if (m.l + 0.001 < cap) { noRoom++; return; }
            m.l -= cap;
            total += cap;
            picks.push(card);
        });
        var notes = [];
        if (incomplete) { notes.push(fmt(T.fillIncomplete, incomplete)); }
        if (outsider) { notes.push(fmt(T.fillOutsider, outsider)); }
        if (noRoom) { notes.push(fmt(T.fillNoRoom, noRoom)); }
        if (!picks.length) {
            notify('info', T.fillNone + (notes.length ? '\\n' + notes.join('\\n') : ''));
            return;
        }
        var lines = picks.slice(0, 12).map(function(card){
            return '• ' + (card.getAttribute('data-item-name') || '') + ' ('
                + (card.getAttribute('data-owner-name') || '') + ', ' + (card.getAttribute('data-capacity') || '0') + '%)';
        });
        if (picks.length > 12) { lines.push(fmt(T.fillMore, picks.length - 12)); }
        var msg = String(T.fillAsk).replace('%1\$s', picks.length).replace('%2\$s', colName(colId)).replace('%3\$s', num(total))
            + '\\n\\n' + lines.join('\\n') + (notes.length ? '\\n\\n' + notes.join('\\n') : '');
        window.sprintConfirm(msg, function(){
            batch(idsOf(picks), { proposed_sprints_id: colId });
        }, { title: T.fillTitle + ': ' + colName(colId), okLabel: T.fillOk });
    }

    // ----- Group the cards another way (saved per user) ------------------
    function groupBy(btn) {
        if (btn.classList.contains('active')) { return; }
        btn.disabled = true;
        window.sprintUi.post(C.prefUrl, { name: C.groupPref, value: btn.getAttribute('data-bb-groupby') }, { silent: true })
            .done(function(resp){
                if (resp && resp.success) { reload(); return; }
                btn.disabled = false;
                notify('error', (resp && resp.message) || T.failed);
            })
            .fail(function(){ btn.disabled = false; notify('error', T.network); });
    }

    document.addEventListener('click', function(e){
        var fillBtn = closest(e.target, '.sprint-bb-fill');
        if (fillBtn) { fill(fillBtn); return; }
        var groupBtn = closest(e.target, '.sprint-bb-groupby-btn');
        if (groupBtn) { groupBy(groupBtn); return; }
        var move = closest(e.target, '.sprint-bb-move-to');
        if (move) {
            var card = closest(move, '.sprint-bb-card');
            if (card) { propose(card, parseInt(move.getAttribute('data-bb-target'), 10) || 0); }
            return;
        }
        // Assign and Request reuse the list row's flow (Definition of Ready,
        // capacity review, reason dialog), so there is one set of rules.
        var act = closest(e.target, '.sprint-bb-assign, .sprint-bb-request');
        if (act) {
            var id = act.getAttribute('data-item-id');
            var row = document.querySelector('tr.sprint-backlog-row[data-item-id="' + id + '"]');
            var form = row && row.querySelector('form.sprint-backlog-assign-form');
            var req = row && row.querySelector('.sprint-backlog-request-btn');
            if (act.classList.contains('sprint-bb-assign') && form && window.sprintBacklogAssign) {
                window.sprintBacklogAssign(form);
            } else if (act.classList.contains('sprint-bb-request') && req && !req.disabled) {
                req.click();
            } else {
                notify('info', T.noAssign);
            }
            return;
        }
        var bulk = closest(e.target, '.sprint-bb-bulk');
        if (bulk) {
            var modal = document.getElementById('sprint-backlog-bulk-modal');
            var choice = modal && modal.querySelector('.sprint-bulk-sprint-choice');
            if (!modal || !choice) { return; }
            choice.value = bulk.getAttribute('data-sprint-id');
            choice.dispatchEvent(new Event('change', { bubbles: true }));
            bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    });

    // ----- Quick edit: owner, estimate and sprint, right on the card -----
    var quick = null;
    function options() {
        var el = root() && root().querySelector('.sprint-bb-options');
        try { return JSON.parse(el ? el.textContent : '{}') || {}; } catch (e) { return {}; }
    }
    function closeQuick(refocus) {
        if (!quick) { return; }
        var opener = quick.opener;
        quick.box.remove();
        quick = null;
        if (refocus && opener && document.body.contains(opener)) { opener.focus(); }
    }
    function field(label, select) {
        var wrap = document.createElement('label');
        wrap.className = 'sprint-bb-quick-field';
        var text = document.createElement('span');
        text.textContent = label;
        wrap.appendChild(text);
        wrap.appendChild(select);
        return wrap;
    }
    function buildSelect(list, current, emptyLabel) {
        var sel = document.createElement('select');
        sel.className = 'form-select form-select-sm';
        var seen = false;
        var add = function(value, label) {
            var o = document.createElement('option');
            o.value = String(value);
            o.textContent = label;
            if (String(value) === String(current)) { o.selected = true; seen = true; }
            sel.appendChild(o);
        };
        add(0, emptyLabel);
        list.forEach(function(it){ add(it.id, it.name); });
        return { el: sel, seen: seen, add: add };
    }
    function openQuick(opener) {
        closeQuick(false);
        var card = closest(opener, '.sprint-bb-card');
        if (!card) { return; }
        var o = options();
        var box = document.createElement('div');
        box.className = 'sprint-bb-quick';
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-label', T.quickTitle + ': ' + (card.getAttribute('data-item-name') || ''));

        var ownerId = card.getAttribute('data-users-id') || '0';
        var owner = buildSelect(o.owners || [], ownerId, T.none);
        if (!owner.seen && ownerId !== '0') { owner.add(ownerId, card.getAttribute('data-owner-name') || ownerId); }

        var cap = parseFloat(card.getAttribute('data-capacity')) || 0;
        var caps = (o.capacities || []).map(function(v){ return { id: v, name: v + '%' }; });
        var capacity = buildSelect(caps, cap > 0 ? String(cap) : '0', T.noEstimate);
        if (!capacity.seen && cap > 0) { capacity.add(String(cap), cap + '%'); }

        var sprintId = card.getAttribute('data-proposed-sprint-id') || '0';
        var sprint = buildSelect(o.sprints || [], sprintId, T.unplannedCol);
        if (!sprint.seen && sprintId !== '0') { sprint.add(sprintId, card.getAttribute('data-proposed-sprint-name') || sprintId); }

        var error = document.createElement('div');
        error.className = 'sprint-bb-quick-error';
        error.setAttribute('role', 'alert');
        error.hidden = true;

        var actions = document.createElement('div');
        actions.className = 'sprint-bb-quick-actions';
        var more = document.createElement('button');
        more.type = 'button';
        more.className = 'btn btn-link btn-sm p-0 me-auto';
        more.textContent = T.more;
        var cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'btn btn-sm btn-outline-secondary';
        cancel.textContent = T.cancel;
        var save = document.createElement('button');
        save.type = 'button';
        save.className = 'btn btn-sm btn-primary';
        save.textContent = T.save;
        actions.appendChild(more); actions.appendChild(cancel); actions.appendChild(save);

        box.appendChild(field(T.owner, owner.el));
        box.appendChild(field(T.estimate, capacity.el));
        box.appendChild(field(T.sprint, sprint.el));
        box.appendChild(error);
        box.appendChild(actions);
        document.body.appendChild(box);

        // Under the card, kept inside the viewport.
        var r = card.getBoundingClientRect();
        var w = Math.max(r.width, 260);
        box.style.width = w + 'px';
        box.style.left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8)) + 'px';
        var top = r.bottom + 4;
        if (top + box.offsetHeight > window.innerHeight - 8) { top = Math.max(8, r.top - box.offsetHeight - 4); }
        box.style.top = top + 'px';

        quick = { box: box, opener: opener };
        owner.el.focus();

        cancel.addEventListener('click', function(){ closeQuick(true); });
        more.addEventListener('click', function(){
            var edit = card.querySelector('.sprint-backlog-edit-btn');
            closeQuick(false);
            if (edit) { edit.click(); }
        });
        var itemId = parseInt(card.getAttribute('data-item-id'), 10) || 0;
        var name = card.getAttribute('data-item-name') || '';
        var send = function(extra) {
            save.disabled = true;
            error.hidden = true;
            var data = {
                id: itemId, users_id: owner.el.value, capacity: capacity.el.value,
                proposed_sprints_id: sprint.el.value
            };
            Object.keys(extra || {}).forEach(function(k){ data[k] = extra[k]; });
            window.sprintUi.post(C.updateUrl, data, { silent: true }).done(function(resp){
                if (resp && resp.needs_justification && window.sprintCapacityJustify) {
                    save.disabled = false;
                    window.sprintCapacityJustify(resp, function(reason){ send({ capacity_justification: reason }); });
                    return;
                }
                if (!resp || !resp.success) {
                    save.disabled = false;
                    error.textContent = (resp && resp.message) || T.failed;
                    error.hidden = false;
                    return;
                }
                closeQuick(false);
                notify('success', fmt(T.saved, esc(name)));
                markMoved([itemId]);
                if (window.sprintBacklogRefreshRow) { window.sprintBacklogRefreshRow(itemId); }
                else { reload(); }
            }).fail(function(){
                save.disabled = false;
                error.textContent = T.network;
                error.hidden = false;
            });
        };
        save.addEventListener('click', function(){ send(); });
        box.addEventListener('keydown', function(e){
            if (e.key === 'Escape') { e.stopPropagation(); closeQuick(true); }
            else if (e.key === 'Enter' && e.target.tagName === 'SELECT') { e.preventDefault(); send(); }
        });
    }
    document.addEventListener('click', function(e){
        var opener = closest(e.target, '.sprint-bb-quick-open');
        if (opener) { openQuick(opener); return; }
        if (quick && !quick.box.contains(e.target)) { closeQuick(false); }
        // A team member: show only that person's cards (again: everyone).
        var member = closest(e.target, '.sprint-bb-member');
        if (member) {
            var sel = document.querySelector('.sprint-backlog-filter .sf-owner');
            var uid = member.getAttribute('data-users-id');
            if (!sel || !sel.querySelector('option[value="' + uid + '"]')) { return; }
            sel.value = sel.value === uid ? '' : uid;
            sel.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
    window.addEventListener('resize', function(){ closeQuick(false); });
    document.addEventListener('scroll', function(e){
        if (quick && !quick.box.contains(e.target)) { closeQuick(false); }
    }, true);

    // Team capacity: remember per sprint whether it is folded.
    var teamKey = 'sprint.bb.teamopen.' + C.uid;
    function applyTeam() {
        var map = {};
        try { map = JSON.parse(localStorage.getItem(teamKey) || '{}') || {}; } catch (e) {}
        document.querySelectorAll('.sprint-bb-team[data-bb-team]').forEach(function(d){
            d.open = map[d.getAttribute('data-bb-team')] === 1;
        });
    }
    document.addEventListener('toggle', function(e){
        var d = e.target;
        if (!d || !d.classList || !d.classList.contains('sprint-bb-team')) { return; }
        var map = {};
        try { map = JSON.parse(localStorage.getItem(teamKey) || '{}') || {}; } catch (err) {}
        map[d.getAttribute('data-bb-team')] = d.open ? 1 : 0;
        try { localStorage.setItem(teamKey, JSON.stringify(map)); } catch (err) {}
    }, true);

    jQuery(function(){ applyCollapse(); applyTeam(); applyFilter(); applyPicked(); });
})();
</script>
HTML;
    }
}
