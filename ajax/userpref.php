<?php

/**
 * Saves a personal (per-user) plugin preference, e.g. the backlog view.
 * Only whitelisted names/values are accepted; a user can only write their own.
 */

if (!defined('GLPI_ROOT')) {
    include(dirname(__DIR__, 3) . '/inc/includes.php');
}

header('Content-Type: application/json');

Session::checkCSRF($_POST);
Session::checkLoginUser();

$allowed = [
    GlpiPlugin\Sprint\UserPref::BACKLOG_SORT => ['team', 'project'],
    GlpiPlugin\Sprint\UserPref::BACKLOG_GROUP => GlpiPlugin\Sprint\UserPref::BACKLOG_GROUPS,
    GlpiPlugin\Sprint\Backlog::VIEW_PREF     => GlpiPlugin\Sprint\Backlog::VIEWS,
];
// Free-form preferences validated by a normalizer instead of a fixed list.
$normalizers = [
    GlpiPlugin\Sprint\UserPref::OVERVIEW_COLLAPSED => [GlpiPlugin\Sprint\UserPref::class, 'normalizeSectionList'],
];

$name  = (string)($_POST['name'] ?? '');
$value = (string)($_POST['value'] ?? '');
if (isset($normalizers[$name])) {
    $value = call_user_func($normalizers[$name], $value);
    if ($value === null) {
        echo json_encode(['success' => false, 'message' => __('Invalid preference value', 'sprint')]);
        return;
    }
} elseif (!isset($allowed[$name]) || !in_array($value, $allowed[$name], true)) {
    echo json_encode(['success' => false, 'message' => __('Unknown preference', 'sprint')]);
    return;
}

echo json_encode(['success' => GlpiPlugin\Sprint\UserPref::set($name, $value)]);
