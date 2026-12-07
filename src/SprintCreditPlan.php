<?php

namespace GlpiPlugin\Sprint;

use Plugin;

/**
 * Credit plan on the Credits page: what every customer claims in the running
 * and coming sprints (work already assigned plus backlog proposals) held
 * against what was agreed for that sprint, with the totals over the horizon,
 * the work that has no sprint yet and the wallet.
 *
 * It used to be a tab of the backlog's capacity card. It lives here because
 * it answers a credits question, next to the balances and the forecast.
 */
class SprintCreditPlan
{
    /** Card with the horizon picker, the plan and the agreement dialog. */
    public static function render(int $customerId = 0): void
    {
        $url       = Plugin::getWebDir('sprint') . '/ajax/creditplan.php';
        $creditUrl = Plugin::getWebDir('sprint') . '/ajax/customercredits.php';

        $picker = "<label class='text-muted sprint-small mb-0' for='sprint-cp-horizon'>" . __('Horizon', 'sprint') . "</label>"
            . "<select id='sprint-cp-horizon' class='form-select form-select-sm sprint-cp-horizon sprint-mw-140'>";
        foreach ([4, 8, 13] as $h) {
            $picker .= "<option value='{$h}'>" . sprintf(_n('%d sprint', '%d sprints', $h, 'sprint'), $h) . "</option>";
        }
        $picker .= "</select>";

        echo "<div class='card mb-3 sprint-cp'><div class='card-body'>";
        echo SprintUi::cardHeader(
            'fas fa-table-cells',
            __('Credit plan per sprint', 'sprint'),
            __('What each customer claims in the running and coming sprints, against what was agreed for that sprint. Solid is work already assigned, hatched is a backlog proposal.', 'sprint'),
            $picker
        );
        echo "<div class='sprint-cp-body' data-customer='{$customerId}' aria-live='polite'>"
            . self::renderFragment(4, $customerId) . "</div>";
        echo "</div></div>";

        if (SprintCustomer::canEditCredits()) {
            $lblTitle  = __s('Credit agreement', 'sprint');
            $lblHint   = __s('What each customer is granted for this sprint. Leave a field empty to follow their standing agreement.', 'sprint');
            $lblCancel = __s('Cancel');
            $lblSave   = __s('Save');
            $lblClose  = __s('Close');
            echo "<div class='modal fade sprint-dialog' id='sprint-credits-modal' tabindex='-1' aria-hidden='true' aria-labelledby='sprint-credits-title'>"
                . "<div class='modal-dialog modal-dialog-centered modal-dialog-scrollable'><div class='modal-content'>"
                . "<div class='modal-header'>"
                . "<h5 class='modal-title' id='sprint-credits-title'><i class='fas fa-coins me-1' aria-hidden='true'></i> {$lblTitle}: <span class='sprint-credits-sprintname'></span></h5>"
                . "<button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='{$lblClose}'></button>"
                . "</div>"
                . "<div class='modal-body'><div class='text-muted sprint-small mb-3'>{$lblHint}</div><div class='sprint-credits-rows'></div></div>"
                . "<div class='modal-footer'>"
                . "<button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>{$lblCancel}</button>"
                . "<button type='button' class='btn btn-primary sprint-credits-save'><i class='fas fa-save me-1' aria-hidden='true'></i> {$lblSave}</button>"
                . "</div></div></div></div>";
        }

        SprintItem::renderUiHelpersScript();
        $t = json_encode([
            'credits' => __('Credits', 'sprint'),
            'max'     => __('Max', 'sprint'),
            'agreed'  => __('standing agreement: %s', 'sprint'),
            'failed'  => __('Save failed', 'sprint'),
            'network' => __('Network error — nothing was changed, try again.', 'sprint'),
            'saved'   => __('Limits saved', 'sprint'),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

        echo <<<HTML
<script>
(function(){
    if (typeof jQuery === 'undefined' || window.__sprintCreditPlanBound) { return; }
    window.__sprintCreditPlanBound = true;
    var T = {$t};
    function toast(msg, level) { if (window.sprintUi && window.sprintUi.toast) { window.sprintUi.toast(msg, level); } }

    function reload() {
        var body = jQuery('.sprint-cp-body').last();
        if (!body.length) { return; }
        body.addClass('sprint-is-loading');
        jQuery.ajax({
            url: "{$url}", type: 'GET', dataType: 'json', cache: false,
            data: { horizon: parseInt(jQuery('.sprint-cp-horizon').val(), 10) || 4, customer: body.attr('data-customer') || 0 }
        }).done(function(resp){
            if (resp && resp.success) { body.html(resp.html); }
        }).always(function(){ body.removeClass('sprint-is-loading'); });
    }
    jQuery(document).on('change', '.sprint-cp-horizon', reload);

    // One row per customer. Empty = follow their standing agreement.
    function buildRow(row) {
        var el = jQuery(
            "<div class='sprint-credits-row'>" +
            "<div class='sprint-credits-row-head'><span class='sprint-limits-dot'></span><strong class='sprint-credits-name'></strong>" +
            "<span class='sprint-credits-default text-muted sprint-small'></span></div>" +
            "<div class='sprint-credits-inputs'>" +
            "<label><span class='sprint-cp-l1'></span><input type='number' min='0' step='0.25' class='form-control form-control-sm sprint-credit-value'></label>" +
            "<label><span class='sprint-cp-l2'></span><input type='number' min='0' step='0.25' class='form-control form-control-sm sprint-credit-max'></label>" +
            "</div></div>"
        );
        el.attr('data-customer-id', parseInt(row.id, 10) || 0);
        el.find('.sprint-cp-l1').text(T.credits);
        el.find('.sprint-cp-l2').text(T.max);
        el.find('.sprint-limits-dot').css('background', String(row.color || '#6c757d'));
        el.find('.sprint-credits-name').text(String(row.name || ''));
        el.find('.sprint-credits-default').text(String(T.agreed).replace('%s', String(row['default'] || '0')));
        el.find('.sprint-credit-value').val(row.credits === '' ? '' : row.credits).attr('placeholder', String(row['default'] || '0'));
        el.find('.sprint-credit-max').val(row.max === '' ? '' : row.max).attr('placeholder', String(row.defaultMax || '0'));
        return el;
    }
    jQuery(document).on('click', '.sprint-credits-open', function(){
        var btn = jQuery(this);
        var rows = [];
        try { rows = JSON.parse(btn.attr('data-rows') || '[]'); } catch (e) { rows = []; }
        var modal = jQuery('#sprint-credits-modal');
        if (!modal.length) { return; }
        modal.attr('data-sprint-id', btn.attr('data-sprint-id') || '0');
        modal.find('.sprint-credits-sprintname').text(btn.attr('data-sprint-name') || '');
        var box = modal.find('.sprint-credits-rows').empty();
        rows.forEach(function(row){ box.append(buildRow(row)); });
        bootstrap.Modal.getOrCreateInstance(modal[0]).show();
    });
    jQuery(document).on('click', '.sprint-credits-save', function(){
        var modal = jQuery('#sprint-credits-modal');
        var sprintId = parseInt(modal.attr('data-sprint-id'), 10) || 0;
        if (sprintId <= 0) { return; }
        var limits = {};
        modal.find('.sprint-credits-row').each(function(){
            var row = jQuery(this);
            var id = parseInt(row.attr('data-customer-id'), 10) || 0;
            if (id <= 0) { return; }
            limits[id] = {
                credits: jQuery.trim(String(row.find('.sprint-credit-value').val() || '')),
                max: jQuery.trim(String(row.find('.sprint-credit-max').val() || ''))
            };
        });
        window.sprintUi.post("{$creditUrl}", { sprint_id: sprintId, limits: JSON.stringify(limits) }, { silent: true }).done(function(resp){
            if (resp && resp.success) {
                bootstrap.Modal.getOrCreateInstance(modal[0]).hide();
                toast(T.saved, 'success');
                reload();
            } else {
                toast((resp && resp.message) || T.failed, 'error');
            }
        }).fail(function(){ toast(T.network, 'error'); });
    });
})();
</script>
HTML;
    }

    /**
     * The figures of the plan, shared by the page and the backlog export:
     * per customer and sprint what is assigned, proposed and agreed, with
     * the totals over the horizon. Null when there is no sprint to show.
     *
     * @param int $customerId 0 = every customer the session may see
     * @return array{sprints: list<array>, rows: array<int,array>, colSum: array<int,array>, sum: array<string,float>, balances: array}|null
     */
    public static function collect(int $horizon = 4, int $customerId = 0): ?array
    {
        $horizon = max(1, min(26, $horizon));

        // Running sprints first, then the planned ones in date order.
        $sprints = array_values((new Sprint())->find(
            ['status' => [Sprint::STATUS_ACTIVE, Sprint::STATUS_PLANNED]]
                + getEntitiesRestrictCriteria(Sprint::getTable(), '', '', true),
            ['date_start ASC'],
            $horizon
        ));
        if (!$sprints) {
            return null;
        }
        $sprintIds = array_map(static fn(array $s): int => (int)$s['id'], $sprints);

        // sid > 0 = that sprint, 0 = no sprint yet, -1 = beyond the horizon.
        $assigned = [];
        $proposed = [];
        $add      = static function (array &$cells, int $cid, int $sid, float $credits): void {
            if ($credits != 0.0) {
                $cells[$cid][$sid] = ($cells[$cid][$sid] ?? 0) + $credits;
            }
        };
        foreach ((new SprintItem())->find(['plugin_sprint_sprints_id' => 0, 'is_parked' => 0]) as $row) {
            $sid = (int)($row['proposed_sprints_id'] ?? 0);
            if ($sid > 0 && !in_array($sid, $sprintIds, true)) {
                $sid = -1;
            }
            $add($proposed, (int)($row['plugin_sprint_sprintcustomers_id'] ?? 0), $sid, (float)($row['credits'] ?? 0));
        }
        foreach ((new SprintItem())->find(['plugin_sprint_sprints_id' => $sprintIds]) as $row) {
            // Same rule as the balances: parked open work claims nothing.
            if (SprintCustomer::bucketFor($row) === null) {
                continue;
            }
            $add($assigned, (int)($row['plugin_sprint_sprintcustomers_id'] ?? 0), (int)$row['plugin_sprint_sprints_id'], (float)($row['credits'] ?? 0));
        }

        $balances = SprintCustomer::balances(false);
        // Every customer with a balance or a claim, plus the unattributed
        // row. A claim on a customer outside this session's entities is
        // dropped, so the plan never hints at another entity's customers.
        $rowIds = array_keys($balances);
        foreach (array_unique(array_merge(array_keys($assigned), array_keys($proposed))) as $cid) {
            $cid = (int)$cid;
            if (!in_array($cid, $rowIds, true) && SprintCustomer::isVisible($cid)) {
                $rowIds[] = $cid;
            }
        }
        sort($rowIds);
        if ($customerId > 0) {
            $rowIds = array_values(array_intersect($rowIds, [$customerId]));
        }

        // --- Rows, and the totals they add up to ---------------------------
        $rows   = [];
        $colSum = [];
        $sum    = ['grant' => 0.0, 'claim' => 0.0, 'unplanned' => 0.0];
        foreach ($rowIds as $cid) {
            $cid = (int)$cid;
            $bal = $balances[$cid] ?? null;
            $ra  = $assigned[$cid] ?? [];
            $rp  = $proposed[$cid] ?? [];
            // A deactivated customer with nothing outstanding is noise.
            if ($bal !== null && (int)$bal['is_active'] === 0 && !$ra && !$rp && (float)$bal['purchased'] == 0.0) {
                continue;
            }
            $cells = [];
            $tot   = ['grant' => 0.0, 'claim' => 0.0];
            foreach ($sprintIds as $sid) {
                $agreement = $cid > 0 ? SprintCustomer::agreementFor($cid, $sid) : null;
                $cell = [
                    'assigned' => (float)($ra[$sid] ?? 0), 'proposed' => (float)($rp[$sid] ?? 0),
                    'grant' => (float)($agreement['grant'] ?? 0), 'cap' => (float)($agreement['cap'] ?? 0),
                ];
                $claim = $cell['assigned'] + $cell['proposed'];
                $tot['grant'] += $cell['grant'];
                $tot['claim'] += $claim;
                $colSum[$sid]['grant'] = ($colSum[$sid]['grant'] ?? 0.0) + $cell['grant'];
                $colSum[$sid]['claim'] = ($colSum[$sid]['claim'] ?? 0.0) + $claim;
                $cells[$sid] = $cell;
            }
            $unplanned = (float)($rp[0] ?? 0) + (float)($rp[-1] ?? 0);
            $sum['grant']     += $tot['grant'];
            $sum['claim']     += $tot['claim'];
            $sum['unplanned'] += $unplanned;
            $rows[$cid] = ['bal' => $bal, 'cells' => $cells, 'tot' => $tot, 'unplanned' => $unplanned];
        }

        return ['sprints' => $sprints, 'rows' => $rows, 'colSum' => $colSum, 'sum' => $sum, 'balances' => $balances];
    }

    /**
     * The plan as a table: customer × sprint with the totals over the
     * horizon, the work without a sprint and the wallet.
     *
     * @param int $customerId 0 = every customer the session may see
     */
    public static function renderFragment(int $horizon = 4, int $customerId = 0): string
    {
        $plan = self::collect($horizon, $customerId);
        if ($plan === null) {
            return "<div class='text-muted'>" . __('No sprints to show yet.', 'sprint') . "</div>";
        }
        ['sprints' => $sprints, 'rows' => $rows, 'colSum' => $colSum, 'sum' => $sum, 'balances' => $balances] = $plan;
        $sprintIds = array_map(static fn(array $s): int => (int)$s['id'], $sprints);
        $fmt       = static fn(float $v): string => htmlescape(SprintCustomer::formatCredits($v));

        // --- The table ------------------------------------------------------
        $statuses  = Sprint::getAllStatuses();
        $canEdit   = SprintCustomer::canEditCredits();
        $overrides = SprintCustomer::getSprintOverrides();
        $out  = "<div class='table-responsive sprint-matrix-wrap'><table class='table table-sm mb-1 sprint-cp-table'>";
        $out .= "<thead><tr><th class='sprint-matrix-rowhead'>" . SprintCustomer::getTypeName(1) . "</th>";
        foreach ($sprints as $sp) {
            $sid    = (int)$sp['id'];
            $start  = !empty($sp['date_start']) ? substr((string)$sp['date_start'], 0, 10) : '';
            $active = (string)$sp['status'] === Sprint::STATUS_ACTIVE;
            $out .= "<th class='text-center" . ($active ? ' is-active' : '') . "'>" . htmlescape((string)$sp['name'])
                . "<div class='sprint-cp-sub'>" . htmlescape($statuses[$sp['status']] ?? (string)$sp['status'])
                . ($start !== '' ? ' · ' . htmlescape($start) : '') . "</div>";
            if ($canEdit) {
                $data = [];
                foreach (array_keys($rows) as $cid) {
                    // Only customers valid for this sprint's entity can have
                    // an agreement on it.
                    if ($cid <= 0 || !isset($balances[$cid])
                        || !SprintCustomer::isAvailableInEntity($cid, (int)($sp['entities_id'] ?? 0))) {
                        continue;
                    }
                    $over     = $overrides[$sid][$cid] ?? [];
                    $standing = SprintCustomer::standingAgreementFor($cid, $sid);
                    $data[]   = [
                        'id' => $cid, 'name' => (string)$balances[$cid]['name'], 'color' => (string)$balances[$cid]['color'],
                        'credits' => $over['credits'] ?? '', 'max' => $over['max'] ?? '',
                        'default' => SprintCustomer::formatCredits($standing['grant']),
                        'defaultMax' => SprintCustomer::formatCredits($standing['cap']),
                    ];
                }
                $out .= "<div class='sprint-matrix-headaction'><button type='button' class='sprint-cap-edit sprint-credits-open' "
                    . "title='" . __s('Set the credits agreed with each customer for this sprint', 'sprint') . "' data-sprint-id='{$sid}' "
                    . "data-sprint-name='" . htmlescape((string)$sp['name']) . "' "
                    . "data-rows='" . htmlescape((string)json_encode($data)) . "'>"
                    . "<i class='fas fa-sliders' aria-hidden='true'></i> " . __('Agreement', 'sprint') . "</button></div>";
            }
            $out .= "</th>";
        }
        $out .= "<th class='text-center sprint-cp-total'>" . __s('Total', 'sprint') . "</th>"
            . "<th class='text-center' title='" . __s('Credits on backlog items that have no sprint yet', 'sprint') . "'>" . __s('Unplanned', 'sprint') . "</th>"
            . "<th class='text-center' title='" . __s('The wallet today: bought credits after what completed and running sprints drew past their agreement, corrections and lapsed lots. Below it, what open work still needs beyond the agreements.', 'sprint') . "'>"
            . __s('Left', 'sprint') . "</th></tr></thead><tbody>";

        foreach ($rows as $cid => $r) {
            $name  = $cid > 0 ? SprintCustomer::getNameFor($cid) : __('No customer', 'sprint');
            $color = $cid > 0 ? SprintCustomer::getColorFor($cid) : SprintChart::NEUTRAL;
            $label = "<span class='sprint-matrix-dot' style='background:" . htmlescape($color) . ";'></span>"
                . ($name !== '' ? htmlescape($name) : '#' . $cid);
            $out .= "<tr><td class='sprint-cp-name'>"
                . ($cid > 0 ? "<a href='" . SprintCustomer::getFormURLWithID($cid) . "'>{$label}</a>" : $label) . "</td>";
            foreach ($sprintIds as $sid) {
                $c = $r['cells'][$sid];
                $out .= "<td>" . self::cell($c['assigned'], $c['proposed'], $c['grant'], $c['cap']) . "</td>";
            }
            $out .= "<td class='sprint-cp-total'>" . self::cell($r['tot']['claim'], 0.0, $r['tot']['grant'], 0.0) . "</td>";
            $out .= "<td class='text-center'>" . ($r['unplanned'] > 0 ? $fmt($r['unplanned']) : "<span class='text-muted'>—</span>") . "</td>";
            $bal = $r['bal'];
            if ($bal === null) {
                $out .= "<td class='text-center text-muted'>—</td>";
            } else {
                $left     = (float)$bal['wallet_balance'];
                $free     = (float)$bal['available'];
                $alert    = (float)$bal['alert'];
                $reserved = (float)$bal['wallet_reserved'];
                $tone     = $left < 0 ? 'danger' : (($free < 0 || ($alert > 0 && $free < $alert)) ? 'orange' : 'success');
                $out .= "<td class='text-center fw-bold sprint-tone-{$tone}'>" . $fmt($left)
                    . ($reserved > 0
                        ? "<div class='sprint-small fw-normal text-muted'>" . $fmt($reserved) . ' ' . __s('reserved', 'sprint') . "</div>"
                        : '')
                    . "</td>";
            }
            $out .= "</tr>";
        }
        $out .= "</tbody>";
        if (count($rows) > 1) {
            $out .= "<tfoot><tr><th>" . __s('Total', 'sprint') . "</th>";
            foreach ($sprintIds as $sid) {
                $out .= "<td>" . self::cell((float)($colSum[$sid]['claim'] ?? 0), 0.0, (float)($colSum[$sid]['grant'] ?? 0), 0.0) . "</td>";
            }
            $out .= "<td class='sprint-cp-total'>" . self::cell($sum['claim'], 0.0, $sum['grant'], 0.0) . "</td>"
                . "<td class='text-center'>" . ($sum['unplanned'] > 0 ? $fmt($sum['unplanned']) : "<span class='text-muted'>—</span>") . "</td>"
                . "<td></td></tr></tfoot>";
        }
        $out .= "</table></div>";
        return $out;
    }

    /**
     * Claimed against the agreement: the number, what was agreed, and a bar
     * with the assigned part solid and the proposed part hatched. Green
     * inside the agreement, amber past it, red past the cap.
     */
    private static function cell(float $assigned, float $proposed, float $grant, float $cap): string
    {
        $claimed = $assigned + $proposed;
        if ($claimed <= 0 && $grant <= 0) {
            return "<div class='sprint-cp-cell is-empty'>—</div>";
        }
        $fmt     = static fn(float $v): string => htmlescape(SprintCustomer::formatCredits($v));
        $overCap = $cap > 0 && $claimed > $cap;
        $tone    = $overCap ? 'danger' : ($grant > 0 && $claimed > $grant ? 'orange' : 'success');
        $tip     = [];
        if ($grant > 0) {
            $tip[] = sprintf(__('%1$s of the %2$s agreed for this sprint', 'sprint'), SprintCustomer::formatCredits($claimed), SprintCustomer::formatCredits($grant));
        }
        if ($proposed > 0) {
            $tip[] = sprintf(__('%1$s assigned, %2$s proposed from the backlog', 'sprint'), SprintCustomer::formatCredits($assigned), SprintCustomer::formatCredits($proposed));
        }
        if ($cap > 0) {
            $tip[] = sprintf(__('flagged above %s', 'sprint'), SprintCustomer::formatCredits($cap));
        }

        $out = "<div class='sprint-cp-cell is-{$tone}' title='" . htmlescape(implode(' — ', $tip)) . "'>"
            . "<div class='sprint-cp-num'><strong>" . $fmt($claimed) . "</strong>"
            . ($grant > 0 ? "<span>/ " . $fmt($grant) . "</span>" : '') . "</div>";
        $scale = max($grant, $claimed);
        if ($scale > 0) {
            $out .= "<div class='sprint-cp-bar'>"
                . "<span class='sprint-cp-assigned' style='width:" . round($assigned / $scale * 100, 2) . "%'></span>"
                . "<span class='sprint-cp-proposed' style='width:" . round($proposed / $scale * 100, 2) . "%'></span>"
                . ($grant > 0 && $claimed > $grant ? "<i style='left:" . round($grant / $scale * 100, 2) . "%'></i>" : '')
                . "</div>";
        }
        $note = '';
        if ($overCap) {
            $note = __('over agreed cap', 'sprint');
        } elseif ($grant <= 0) {
            $note = __('no agreement', 'sprint');
        } elseif ($claimed > $grant) {
            $note = sprintf(__('%s from wallet', 'sprint'), SprintCustomer::formatCredits($claimed - $grant));
        } elseif ($claimed < $grant) {
            $note = sprintf(__('%s will lapse', 'sprint'), SprintCustomer::formatCredits($grant - $claimed));
        }
        if ($note !== '') {
            $out .= "<small>" . htmlescape($note) . "</small>";
        }
        return $out . "</div>";
    }
}
