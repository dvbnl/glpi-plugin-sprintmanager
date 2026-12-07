<?php

namespace GlpiPlugin\Sprint;

use Html;

/**
 * Forecast dashboard of the backlog's Planning view: the figures to walk
 * through with a customer when the backlog and the roadmap are discussed.
 * No single items to edit here, only where the work is heading: key
 * figures, one block per coming sprint (how full, which categories, the
 * largest items) and the progress per project.
 *
 * It reads BacklogBoard::collect(), the same model as the board and the
 * export, so the three can never disagree.
 */
class BacklogForecast
{
    /** How many "largest items" a block lists. */
    private const TOP = 5;

    /**
     * @param int $categoryId 0 = everything, -1 = items without a category,
     *                        otherwise that category and its sub-categories
     */
    public static function render(int $categoryId = 0): string
    {
        $data = BacklogBoard::collect('project', true);

        // The backlog of one category: the same dashboard over its items only.
        $wanted = null;
        if ($categoryId === -1) {
            $wanted = [0 => true];
        } elseif ($categoryId > 0) {
            $wanted = [$categoryId => true];
            foreach (SprintCategory::getAll(false) as $cid => $cat) {
                if ((int)($cat['plugin_sprint_sprintcategories_id'] ?? 0) === $categoryId) {
                    $wanted[(int)$cid] = true;
                }
            }
        }
        $inScope = [];

        // --- Per column: the work in it (assigned and proposed) -------------
        $cols = [];
        foreach (array_keys($data['columns']) as $col) {
            $cols[(int)$col] = ['items' => [], 'capacity' => 0.0, 'assigned' => 0.0, 'proposed' => 0.0, 'cats' => []];
        }
        $kpi = [
            'open' => 0, 'openCap' => 0.0, 'proposed' => 0, 'proposedCap' => 0.0,
            'unplanned' => 0, 'unplannedCap' => 0.0, 'noEstimate' => 0, 'noOwner' => 0,
            'blocked' => 0, 'parked' => 0, 'oldest' => 0, 'stale' => 0,
        ];
        foreach ($data['cards'] as $card) {
            if ($card['kind'] === 'ghost') {
                continue;
            }
            $row = $card['row'];
            if ($wanted !== null && !isset($wanted[(int)($row['plugin_sprint_sprintcategories_id'] ?? 0)])) {
                continue;
            }
            if ($card['project'] > 0) {
                $inScope[$card['project']] = true;
            }
            $cap = (float)($row['capacity'] ?? 0);
            if ($card['kind'] === 'backlog') {
                if ((int)($row['is_parked'] ?? 0) === 1) {
                    $kpi['parked']++;
                    continue;
                }
                $kpi['open']++;
                $kpi['openCap'] += $cap;
                $key = $card['col'] > 0 ? 'proposed' : 'unplanned';
                $kpi[$key]++;
                $kpi[$key . 'Cap'] += $cap;
                if ($cap <= 0 && (int)($row['is_fastlane'] ?? 0) !== 1) {
                    $kpi['noEstimate']++;
                }
                if ((int)($row['users_id'] ?? 0) <= 0) {
                    $kpi['noOwner']++;
                }
                if ((int)($row['is_blocked'] ?? 0) === 1) {
                    $kpi['blocked']++;
                }
                if (Backlog::isStaleProposal($row)) {
                    $kpi['stale']++;
                }
                if ($card['col'] === 0) {
                    $kpi['oldest'] = max($kpi['oldest'], Backlog::ageDays($row));
                }
            }
            $col = (int)$card['col'];
            $cid = (int)($row['plugin_sprint_sprintcategories_id'] ?? 0);
            $cols[$col]['items'][] = $card;
            $cols[$col]['capacity'] += $cap;
            $cols[$col][$card['kind'] === 'sprint' ? 'assigned' : 'proposed'] += $cap;
            $cols[$col]['cats'][$cid] = ($cols[$col]['cats'][$cid] ?? 0.0) + $cap;
        }

        $num = static fn(float $v): string => SprintMember::formatCapacity($v);

        // --- Key figures ----------------------------------------------------
        $out = '';
        if ($wanted !== null) {
            $out .= "<p class='sprint-fc-scope'><i class='fas fa-filter me-1' aria-hidden='true'></i>"
                . htmlescape(sprintf(
                    __('Only the items of %s. The capacity bar of a sprint still shows the whole team.', 'sprint'),
                    $categoryId === -1 ? __('No category', 'sprint') : SprintCategory::getFullNameFor($categoryId)
                )) . "</p>";
        }
        // Three figures carry the story: what is open, what has a sprint
        // and what has not. Anything that needs attention follows as a
        // quiet line, and only when there is something to say.
        $figures = [
            [(string)$kpi['open'], $num($kpi['openCap']), __('Open on the backlog', 'sprint')],
            [(string)$kpi['proposed'], $num($kpi['proposedCap']), __('Proposed for a sprint', 'sprint')],
            [(string)$kpi['unplanned'], $num($kpi['unplannedCap']), __('Not planned yet', 'sprint')],
        ];
        $out .= "<div class='sprint-fc-strip'>";
        foreach ($figures as [$value, $cap, $label]) {
            $out .= "<div class='sprint-fc-figure'><strong>" . htmlescape($value) . "</strong>"
                . "<span>" . htmlescape($label) . "</span>"
                . "<small>" . htmlescape(sprintf(__('%s%% capacity', 'sprint'), $cap)) . "</small></div>";
        }
        $out .= "</div>";

        $flags = [];
        if ($kpi['stale'] > 0) {
            $flags[] = ['is-danger', 'fas fa-triangle-exclamation', $kpi['stale'] . ' · ' . __('Left behind in a sprint that is over', 'sprint')];
        }
        if ($kpi['blocked'] > 0) {
            $flags[] = ['is-danger', 'fas fa-ban', $kpi['blocked'] . ' · ' . __('Blocked', 'sprint')];
        }
        if ($kpi['noEstimate'] > 0) {
            $flags[] = ['is-warn', 'fas fa-circle-exclamation', $kpi['noEstimate'] . ' · ' . __('Without estimate, so not in the figures', 'sprint')];
        }
        if ($kpi['oldest'] > 0) {
            $flags[] = ['', 'far fa-clock', __('Oldest unplanned item', 'sprint') . ': ' . $kpi['oldest'] . ' ' . __('days', 'sprint')];
        }
        if ($flags) {
            $out .= "<ul class='sprint-fc-flags'>";
            foreach ($flags as [$tone, $icon, $text]) {
                $out .= "<li class='{$tone}'><i class='{$icon}' aria-hidden='true'></i> " . htmlescape($text) . "</li>";
            }
            $out .= "</ul>";
        }

        // --- Roadmap: one block per coming sprint, then what has no sprint ---
        $statuses = Sprint::getAllStatuses();
        $out .= "<h4 class='sprint-fc-title'><i class='fas fa-route me-2' aria-hidden='true'></i>"
            . __s('Roadmap per sprint', 'sprint') . "</h4>";
        $out .= "<div class='sprint-fc-grid'>";
        $order = array_merge(array_filter(array_keys($cols), static fn(int $c): bool => $c > 0), [0]);
        foreach ($order as $col) {
            $c      = $cols[$col];
            $sprint = $col > 0 ? $data['sprints'][$col] : null;
            $out .= "<section class='sprint-fc-block" . ($sprint === null ? ' is-unplanned' : ' is-' . htmlescape((string)$sprint['status'])) . "'>";
            if ($sprint !== null) {
                $dates = !empty($sprint['date_start'])
                    ? Html::convDate($sprint['date_start']) . (!empty($sprint['date_end']) ? ' → ' . Html::convDate($sprint['date_end']) : '')
                    : '';
                $out .= "<header><h5>" . htmlescape((string)$sprint['name']) . "</h5>"
                    . "<div class='sprint-fc-sub'><span class='sprint-fc-status'>"
                    . htmlescape($statuses[$sprint['status']] ?? (string)$sprint['status']) . "</span>"
                    . ($dates !== '' ? "<span>" . htmlescape($dates) . "</span>" : '') . "</div></header>";
                $avail = $planned = $proposed = 0.0;
                foreach ($data['team'][$col] ?? [] as $m) {
                    if ($m['figures'] !== null) {
                        $avail    += (float)$m['figures']['available'];
                        $planned  += (float)$m['figures']['planned'];
                        $proposed += (float)$m['figures']['proposed'];
                    }
                }
                $out .= BacklogBoard::renderColumnCapacity($avail, $planned, $proposed);
            } else {
                $out .= "<header><h5>" . __s('Not planned yet', 'sprint') . "</h5>"
                    . "<div class='sprint-fc-sub'><span>" . __s('Work that still needs a sprint', 'sprint') . "</span></div></header>";
            }

            $count = count($c['items']);
            $out .= "<div class='sprint-fc-figures'>"
                . "<span><strong>{$count}</strong> " . htmlescape(_n('item', 'items', $count, 'sprint')) . "</span>"
                . "<span><strong>" . $num($c['capacity']) . "%</strong> " . __s('capacity', 'sprint') . "</span>"
                . ($sprint !== null && $c['proposed'] > 0
                    ? "<span><strong>" . $num($c['proposed']) . "%</strong> " . __s('of it still proposed', 'sprint') . "</span>"
                    : '')
                . "</div>";

            if ($count === 0) {
                $out .= "<p class='sprint-fc-empty'>" . __s('Nothing planned here yet', 'sprint') . "</p></section>";
                continue;
            }

            // Which categories the capacity goes to.
            arsort($c['cats']);
            $total = array_sum($c['cats']);
            if ($total > 0) {
                $bar    = '';
                $legend = '';
                foreach ($c['cats'] as $cid => $cap) {
                    if ($cap <= 0) {
                        continue;
                    }
                    $name  = $cid > 0 ? (SprintCategory::getFullNameFor((int)$cid) ?: ('#' . $cid)) : __('No category', 'sprint');
                    $color = htmlescape($cid > 0 ? SprintCategory::getColorFor((int)$cid) : SprintChart::NEUTRAL);
                    $share = (int)round($cap / $total * 100);
                    $bar .= "<span style='flex-grow:" . round($cap, 2) . ";background:{$color}' title='"
                        . htmlescape($name . ': ' . $num($cap) . '%') . "'></span>";
                    $legend .= "<li><i style='background:{$color}' aria-hidden='true'></i><span>" . htmlescape($name) . "</span>"
                        . "<strong>" . $num($cap) . "%</strong><em>{$share}%</em></li>";
                }
                $out .= "<div class='sprint-fc-part'><h6>" . __s('Capacity per category', 'sprint') . "</h6>"
                    . "<div class='sprint-fc-mix' aria-hidden='true'>{$bar}</div>"
                    . "<ul class='sprint-fc-legend'>{$legend}</ul></div>";
            }

            // The items that weigh most.
            $items = $c['items'];
            usort($items, static fn(array $a, array $b): int => (float)($b['row']['capacity'] ?? 0) <=> (float)($a['row']['capacity'] ?? 0));
            $out .= "<div class='sprint-fc-part'><h6>" . __s('Largest items', 'sprint') . "</h6><ol class='sprint-fc-top'>";
            foreach (array_slice($items, 0, self::TOP) as $card) {
                $row   = $card['row'];
                $cap   = (float)($row['capacity'] ?? 0);
                $owner = (int)($row['users_id'] ?? 0);
                $proj  = $card['project'] > 0 ? (string)($data['projects'][$card['project']]['name'] ?? '') : '';
                $out .= "<li><span class='sprint-fc-top-name'>" . htmlescape((string)$card['name'])
                    . ($card['kind'] === 'backlog' && $col > 0
                        ? " <span class='sprint-state-badge sprint-state-proposed'>" . __s('Proposed', 'sprint') . "</span>"
                        : '')
                    . "<small>" . htmlescape(implode(' · ', array_filter([
                        $proj,
                        $owner > 0 ? SprintCache::userName($owner) : __('Unassigned', 'sprint'),
                    ]))) . "</small></span>"
                    . "<strong>" . ($cap > 0 ? $num($cap) . '%' : '–') . "</strong></li>";
            }
            $out .= "</ol>";
            if ($count > self::TOP) {
                $out .= "<div class='sprint-fc-more'>" . htmlescape(sprintf(__('and %d more', 'sprint'), $count - self::TOP)) . "</div>";
            }
            $out .= "</div></section>";
        }
        $out .= "</div>";

        // --- Projects: how far each one is ----------------------------------
        // With a category chosen: only the projects it has work in.
        $projects = array_filter(
            $data['projects'],
            static fn(array $p): bool => (int)$p['total'] > 0 && ($wanted === null || isset($inScope[$p['id']]))
        );
        if ($projects) {
            $out .= "<h4 class='sprint-fc-title'><i class='fas fa-folder-open me-2' aria-hidden='true'></i>"
                . __s('Progress per project', 'sprint') . "</h4>";
            $out .= "<div class='sprint-fc-grid sprint-fc-projects'>";
            foreach ($projects as $project) {
                $out .= "<section class='sprint-fc-block'><header><h5>" . htmlescape($project['name']) . "</h5></header>"
                    . BacklogBoard::renderProgress($project) . "</section>";
            }
            $out .= "</div>";
        }

        if ($kpi['parked'] > 0) {
            $out .= "<p class='sprint-fc-note'><i class='fas fa-box-archive me-1' aria-hidden='true'></i>"
                . htmlescape(sprintf(
                    _n('%d parked item is left out of these figures.', '%d parked items are left out of these figures.', $kpi['parked'], 'sprint'),
                    $kpi['parked']
                )) . "</p>";
        }
        return $out;
    }
}
