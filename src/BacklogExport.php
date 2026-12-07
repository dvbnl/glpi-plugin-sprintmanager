<?php

namespace GlpiPlugin\Sprint;

/**
 * Backlog export, as input for a presentation or a report: the project
 * progress and the sprint planning exactly as the backlog board shows them
 * (both read BacklogBoard::collect()). Markdown for slide tools and
 * documents, CSV for spreadsheets. Always the full picture: the filters of
 * the page are a personal view and are not applied.
 */
class BacklogExport
{
    /**
     * One flat record per card, with every label resolved.
     *
     * @return list<array<string,string>>
     */
    private static function records(array $data): array
    {
        $typeLabels   = Backlog::getTypeLabels();
        $statusLabels = SprintItem::getAllStatuses();
        $unplanned    = __('Unplanned', 'sprint');
        $out          = [];

        foreach ($data['columns'] as $col => $groups) {
            foreach ($groups as $entries) {
                foreach ($entries as [$i]) {
                    $card = $data['cards'][$i];
                    $row  = $card['row'];
                    if ($card['kind'] === 'ghost') {
                        $state = __('Not on the backlog yet', 'sprint');
                    } elseif ($card['kind'] === 'sprint') {
                        $state = __('In sprint', 'sprint');
                    } elseif ((int)($row['is_parked'] ?? 0) === 1) {
                        $state = __('Parked', 'sprint');
                    } elseif (!empty($card['flags']['pending_assign'])) {
                        $state = __('Requested', 'sprint');
                    } else {
                        $state = $col > 0 ? __('Proposed', 'sprint') : $unplanned;
                    }
                    $ownerId  = (int)($row['users_id'] ?? 0);
                    $itemtype = $card['kind'] === 'ghost' ? 'ProjectTask' : (string)($row['itemtype'] ?? '');
                    $status   = $card['kind'] === 'sprint' ? (string)($row['status'] ?? '') : '';
                    $capacity = (float)($row['capacity'] ?? 0);
                    $out[] = [
                        'project'  => $card['project'] > 0 ? $data['projects'][$card['project']]['name'] : '',
                        'name'     => $card['name'],
                        'type'     => (string)($typeLabels[$itemtype] ?? $itemtype),
                        'column'   => $col > 0 ? (string)$data['sprints'][$col]['name'] : $unplanned,
                        'col'      => (string)$col,
                        'state'    => $state,
                        'status'   => $status !== '' ? (string)($statusLabels[$status] ?? $status) : '',
                        'owner'    => $ownerId > 0 ? SprintCache::userName($ownerId) : '',
                        'capacity' => $capacity > 0 ? SprintMember::formatCapacity($capacity) : '',
                        'category' => $row !== null
                            ? SprintCategory::getFullNameFor((int)($row['plugin_sprint_sprintcategories_id'] ?? 0))
                            : '',
                        'tags'     => $row !== null ? implode(', ', $data['tags'][(int)$row['id']] ?? []) : '',
                        'blocked'  => (int)($row['is_blocked'] ?? 0) === 1 ? __('Blocked', 'sprint') : '',
                        'fastlane' => (int)($row['is_fastlane'] ?? 0) === 1 ? __('Fastlane', 'sprint') : '',
                    ];
                }
            }
        }
        return $out;
    }

    private static function sendHeaders(string $mime, string $extension): void
    {
        header('Content-Type: ' . $mime . '; charset=UTF-8');
        header('Content-Disposition: attachment; filename="backlog-' . date('Ymd-His') . '.' . $extension . '"');
    }

    /** Table cell: no pipes or line breaks, so a name can never break the table. */
    private static function mdCell(string $text): string
    {
        $text = (string)preg_replace('/\s+/', ' ', trim($text));
        return $text === '' ? '-' : str_replace('|', '\\|', $text);
    }

    private static function mdTable(array $head, array $rows): string
    {
        $out = '| ' . implode(' | ', array_map([self::class, 'mdCell'], $head)) . " |\n"
            . '|' . str_repeat(' --- |', count($head)) . "\n";
        foreach ($rows as $row) {
            $out .= '| ' . implode(' | ', array_map([self::class, 'mdCell'], $row)) . " |\n";
        }
        return $out . "\n";
    }

    public static function buildMarkdown(): string
    {
        $data    = BacklogBoard::collect('project', true);
        $records = self::records($data);
        $s       = $data['stats'];
        $noProject = __('No project', 'sprint');

        $md  = '# ' . sprintf(__('Backlog overview of %s', 'sprint'), \Html::convDate(date('Y-m-d'))) . "\n\n";
        $md .= '- ' . sprintf(__('Unplanned: %d items', 'sprint'), $s['unplanned']) . "\n";
        $md .= '- ' . sprintf(__('Proposed for a sprint: %d items', 'sprint'), $s['proposed']) . "\n";
        $md .= '- ' . sprintf(__('In active and planned sprints: %d items', 'sprint'), $s['insprint']) . "\n";
        $md .= '- ' . sprintf(__('Blocked: %d items', 'sprint'), $s['blocked']) . "\n\n";

        // Project progress: the same buckets as the bars on the board.
        if ($data['projects']) {
            $md .= '## ' . __('Project progress', 'sprint') . "\n\n";
            $rows = [];
            foreach ($data['projects'] as $p) {
                $c = $p['counts'];
                $pc = $p['percent'];
                $planned = $c[BacklogBoard::BUCKET_INSPRINT] + $c[BacklogBoard::BUCKET_PROPOSED];
                $rows[] = [
                    $p['name'],
                    (string)$p['total'],
                    $pc[BacklogBoard::BUCKET_DONE] . '% (' . $c[BacklogBoard::BUCKET_DONE] . ')',
                    ($pc[BacklogBoard::BUCKET_INSPRINT] + $pc[BacklogBoard::BUCKET_PROPOSED]) . '% (' . $planned . ')',
                    $pc[BacklogBoard::BUCKET_UNPLANNED] . '% (' . $c[BacklogBoard::BUCKET_UNPLANNED] . ')',
                ];
            }
            $md .= self::mdTable([
                __('Project', 'sprint'), __('Tasks', 'sprint'), __('Done', 'sprint'),
                __('Planned', 'sprint'), __('Not planned yet', 'sprint'),
            ], $rows);
            $md .= '_' . __('Done counts tasks finished in a sprint or closed in the project. Planned counts tasks in an active or planned sprint plus tasks with a proposed sprint.', 'sprint') . "_\n\n";
        }

        $md .= self::forecastMarkdown($data);
        $md .= self::creditPlanMarkdown();

        // One section per column, the items grouped per project.
        $statuses = Sprint::getAllStatuses();
        foreach (array_keys($data['columns']) as $col) {
            $mine = array_values(array_filter($records, static fn(array $r): bool => $r['col'] === (string)$col));
            if ($col > 0) {
                $sprint = $data['sprints'][$col];
                $title  = (string)$sprint['name'] . ' (' . ($statuses[$sprint['status']] ?? $sprint['status']) . ')';
                if (!empty($sprint['date_start'])) {
                    $title .= ', ' . \Html::convDate($sprint['date_start'])
                        . (!empty($sprint['date_end']) ? ' → ' . \Html::convDate($sprint['date_end']) : '');
                }
            } else {
                $title = __('Unplanned', 'sprint');
            }
            $md .= '## ' . $title . "\n\n";
            if (!$mine) {
                $md .= __('Nothing planned here yet', 'sprint') . "\n\n";
                continue;
            }
            $byProject = [];
            foreach ($mine as $r) {
                $byProject[$r['project'] !== '' ? $r['project'] : $noProject][] = $r;
            }
            foreach ($byProject as $project => $list) {
                $md .= '### ' . $project . "\n\n";
                $rows = [];
                foreach ($list as $r) {
                    $flags = trim($r['blocked'] . ' ' . $r['fastlane']);
                    $rows[] = [
                        $r['name'] . ($flags !== '' ? ' (' . $flags . ')' : ''),
                        $r['type'],
                        $r['owner'],
                        $r['capacity'] !== '' ? $r['capacity'] . '%' : '',
                        $r['status'] !== '' ? $r['status'] : $r['state'],
                    ];
                }
                $md .= self::mdTable([
                    __('Item', 'sprint'), __('Type', 'sprint'), __('Owner', 'sprint'),
                    __('Capacity', 'sprint'), __('Status', 'sprint'),
                ], $rows);
            }
        }

        return $md;
    }

    /**
     * The backlog forecast of the Planning view as tables: how full every
     * coming sprint is, where the capacity goes and which items weigh most.
     */
    private static function forecastMarkdown(array $data): string
    {
        $num  = static fn(float $v): string => SprintMember::formatCapacity($v) . '%';
        $cols = [];
        foreach (array_keys($data['columns']) as $col) {
            $cols[(int)$col] = ['items' => [], 'capacity' => 0.0, 'cats' => []];
        }
        foreach ($data['cards'] as $card) {
            if ($card['kind'] === 'ghost' || ($card['kind'] === 'backlog' && (int)($card['row']['is_parked'] ?? 0) === 1)) {
                continue;
            }
            $cap = (float)($card['row']['capacity'] ?? 0);
            $cid = (int)($card['row']['plugin_sprint_sprintcategories_id'] ?? 0);
            $cols[$card['col']]['items'][]    = $card;
            $cols[$card['col']]['capacity']  += $cap;
            $cols[$card['col']]['cats'][$cid] = ($cols[$card['col']]['cats'][$cid] ?? 0.0) + $cap;
        }
        $order = array_merge(array_filter(array_keys($cols), static fn(int $c): bool => $c > 0), [0]);
        $title = static fn(int $col): string => $col > 0 ? (string)$data['sprints'][$col]['name'] : __('Not planned yet', 'sprint');

        $md   = '## ' . __('Backlog forecast', 'sprint') . "\n\n";
        $rows = [];
        foreach ($order as $col) {
            $avail = $planned = $proposed = 0.0;
            foreach ($data['team'][$col] ?? [] as $m) {
                if ($m['figures'] !== null) {
                    $avail    += (float)$m['figures']['available'];
                    $planned  += (float)$m['figures']['planned'];
                    $proposed += (float)$m['figures']['proposed'];
                }
            }
            // Whole percentages that add up to 100, like the bar on the board.
            $pPlanned  = $avail > 0 ? (int)round($planned / $avail * 100) : 0;
            $pProposed = $avail > 0 ? (int)round($proposed / $avail * 100) : 0;
            $rows[] = [
                $title($col), (string)count($cols[$col]['items']), $num($cols[$col]['capacity']),
                $avail > 0 ? $pPlanned . '%' : '', $avail > 0 ? $pProposed . '%' : '',
                $avail > 0 ? (100 - $pPlanned - $pProposed) . '%' : '',
            ];
        }
        $md .= self::mdTable([
            __('Sprint', 'sprint'), __('Items', 'sprint'), __('Capacity', 'sprint'),
            ucfirst(__('assigned', 'sprint')), ucfirst(__('proposed', 'sprint')), ucfirst(__('free', 'sprint')),
        ], $rows);
        $md .= '_' . __('Assigned, proposed and free are shares of the team capacity of that sprint. Capacity is the sum of the estimates of the items.', 'sprint') . "_\n\n";

        $rows = [];
        foreach ($order as $col) {
            arsort($cols[$col]['cats']);
            $total = array_sum($cols[$col]['cats']);
            foreach ($cols[$col]['cats'] as $cid => $cap) {
                if ($cap <= 0) {
                    continue;
                }
                $rows[] = [
                    $title($col),
                    $cid > 0 ? (SprintCategory::getFullNameFor((int)$cid) ?: ('#' . $cid)) : __('No category', 'sprint'),
                    $num($cap), (int)round($cap / $total * 100) . '%',
                ];
            }
        }
        if ($rows) {
            $md .= '### ' . __('Capacity per category', 'sprint') . "\n\n"
                . self::mdTable([__('Sprint', 'sprint'), __('Category', 'sprint'), __('Capacity', 'sprint'), __('Share', 'sprint')], $rows);
        }

        $rows = [];
        foreach ($order as $col) {
            $items = $cols[$col]['items'];
            usort($items, static fn(array $a, array $b): int => (float)($b['row']['capacity'] ?? 0) <=> (float)($a['row']['capacity'] ?? 0));
            foreach (array_slice($items, 0, 5) as $card) {
                $cap   = (float)($card['row']['capacity'] ?? 0);
                $owner = (int)($card['row']['users_id'] ?? 0);
                $rows[] = [
                    $title($col), (string)$card['name'],
                    $card['project'] > 0 ? (string)($data['projects'][$card['project']]['name'] ?? '') : '',
                    $owner > 0 ? SprintCache::userName($owner) : __('Unassigned', 'sprint'),
                    $cap > 0 ? $num($cap) : '',
                ];
            }
        }
        if ($rows) {
            $md .= '### ' . __('Largest items', 'sprint') . "\n\n"
                . self::mdTable([
                    __('Sprint', 'sprint'), __('Item', 'sprint'), __('Project', 'sprint'),
                    __('Owner', 'sprint'), __('Capacity', 'sprint'),
                ], $rows);
        }
        return $md;
    }

    /**
     * The credit plan of the Credits page (claimed against agreed, per
     * customer and sprint). Only for who may see credit figures.
     */
    private static function creditPlanMarkdown(): string
    {
        if (!SprintCustomer::canViewCredits()) {
            return '';
        }
        $plan = SprintCreditPlan::collect();
        if ($plan === null || !$plan['rows']) {
            return '';
        }
        $fmt  = static fn(float $v): string => SprintCustomer::formatCredits($v);
        $cell = static fn(float $claim, float $grant): string => ($claim <= 0 && $grant <= 0)
            ? ''
            : $fmt($claim) . ($grant > 0 ? ' / ' . $fmt($grant) : '');

        $head = [SprintCustomer::getTypeName(1)];
        foreach ($plan['sprints'] as $sp) {
            $head[] = (string)$sp['name'];
        }
        array_push($head, __('Total', 'sprint'), __('Unplanned', 'sprint'), __('Left', 'sprint'));

        $rows = [];
        foreach ($plan['rows'] as $cid => $r) {
            $row = [$cid > 0 ? SprintCustomer::getNameFor((int)$cid) : __('No customer', 'sprint')];
            foreach ($plan['sprints'] as $sp) {
                $c = $r['cells'][(int)$sp['id']];
                $row[] = $cell($c['assigned'] + $c['proposed'], $c['grant']);
            }
            $row[] = $cell($r['tot']['claim'], $r['tot']['grant']);
            $row[] = $r['unplanned'] > 0 ? $fmt($r['unplanned']) : '';
            $row[] = $r['bal'] !== null ? $fmt((float)$r['bal']['wallet_balance']) : '';
            $rows[] = $row;
        }
        return '## ' . __('Credit plan per sprint', 'sprint') . "\n\n"
            . self::mdTable($head, $rows)
            . '_' . __('A cell is the credits claimed for that sprint, followed by what was agreed for it. Claimed is work already assigned plus backlog proposals.', 'sprint') . "_\n\n";
    }

    public static function streamMarkdown(): void
    {
        $md = self::buildMarkdown();
        self::sendHeaders('text/markdown', 'md');
        echo $md;
    }

    /** One row per card, plus a second block with the progress per project. */
    public static function streamCsv(): void
    {
        $data    = BacklogBoard::collect('project', true);
        $records = self::records($data);

        $lines   = [];
        $lines[] = [
            __('Project', 'sprint'), __('Item', 'sprint'), __('Type', 'sprint'), __('Sprint', 'sprint'),
            __('Planning', 'sprint'), __('Status', 'sprint'), __('Owner', 'sprint'), __('Capacity', 'sprint') . ' %',
            __('Category', 'sprint'), __('Tags', 'sprint'), __('Blocked', 'sprint'), __('Fastlane', 'sprint'),
        ];
        foreach ($records as $r) {
            $lines[] = [
                $r['project'], $r['name'], $r['type'], $r['column'], $r['state'], $r['status'],
                $r['owner'], $r['capacity'], $r['category'], $r['tags'], $r['blocked'], $r['fastlane'],
            ];
        }
        if ($data['projects']) {
            $lines[] = [''];
            $lines[] = [
                __('Project', 'sprint'), __('Tasks', 'sprint'),
                __('Done', 'sprint'), __('In a sprint', 'sprint'), __('Proposed', 'sprint'), __('Not planned yet', 'sprint'),
                __('Done', 'sprint') . ' %', __('Planned', 'sprint') . ' %', __('Not planned yet', 'sprint') . ' %',
            ];
            foreach ($data['projects'] as $p) {
                $c  = $p['counts'];
                $pc = $p['percent'];
                $lines[] = [
                    $p['name'], $p['total'],
                    $c[BacklogBoard::BUCKET_DONE], $c[BacklogBoard::BUCKET_INSPRINT],
                    $c[BacklogBoard::BUCKET_PROPOSED], $c[BacklogBoard::BUCKET_UNPLANNED],
                    $pc[BacklogBoard::BUCKET_DONE],
                    $pc[BacklogBoard::BUCKET_INSPRINT] + $pc[BacklogBoard::BUCKET_PROPOSED],
                    $pc[BacklogBoard::BUCKET_UNPLANNED],
                ];
            }
        }

        self::sendHeaders('text/csv', 'csv');
        $out = fopen('php://output', 'w');
        // UTF-8 BOM so Excel reads accented characters correctly.
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($lines as $line) {
            // csvCell: names come from any requester, never let one run as a formula.
            fputcsv($out, array_map([SprintExport::class, 'csvCell'], $line), ',', '"', '');
        }
        fclose($out);
    }
}
