<?php

/**
 * AJAX handler returning the freshly rendered backlog board (summary strip
 * and columns), so the board follows every change (drop, edit, assign)
 * without a page load and its project progress always matches the data.
 */

if (!defined('GLPI_ROOT')) {
    include(dirname(__DIR__, 3) . '/inc/includes.php');
}

header('Content-Type: application/json');

Session::checkRight('plugin_sprint_item', READ);

$canedit = Session::haveRight('plugin_sprint_item', UPDATE)
    || Session::haveRight('plugin_sprint_item', GlpiPlugin\Sprint\Profile::RIGHT_OWN_ITEMS);

echo json_encode([
    'success' => true,
    'html'    => GlpiPlugin\Sprint\BacklogBoard::renderFragment($canedit),
]);
