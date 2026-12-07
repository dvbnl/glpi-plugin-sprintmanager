<?php

/**
 * Backlog export: the project progress and the sprint planning of the
 * backlog board as a download, Markdown (input for a presentation) or CSV.
 */

if (!defined('GLPI_ROOT')) {
    include(dirname(__DIR__, 3) . '/inc/includes.php');
}

Session::checkRight('plugin_sprint_item', READ);

if (($_GET['format'] ?? '') === 'csv') {
    GlpiPlugin\Sprint\BacklogExport::streamCsv();
} else {
    GlpiPlugin\Sprint\BacklogExport::streamMarkdown();
}
