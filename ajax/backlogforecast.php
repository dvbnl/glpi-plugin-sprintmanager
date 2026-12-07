<?php

/**
 * AJAX handler returning the forecast dashboard of the backlog's Planning
 * view, fetched when that view is opened so it always shows the current
 * state of the board.
 */

if (!defined('GLPI_ROOT')) {
    include(dirname(__DIR__, 3) . '/inc/includes.php');
}

header('Content-Type: application/json');

Session::checkRight('plugin_sprint_item', READ);

echo json_encode([
    'success' => true,
    'html'    => GlpiPlugin\Sprint\BacklogForecast::render((int)($_GET['category'] ?? 0)),
]);
