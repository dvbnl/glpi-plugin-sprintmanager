<?php

/**
 * Soft close: 'resolve' sets is_resolved=1 (frees capacity, keeps row),
 * 'reopen' reverts, 'purge' hard-deletes.
 *
 * No Session::checkCSRF() here: GLPI core already validates the token of
 * every POST (inc/includes.php on GLPI 10, the kernel's CheckCsrfListener on
 * GLPI 11), and a second check would find it spent and answer 403.
 */

if (!defined('GLPI_ROOT')) {
    include(dirname(__DIR__, 3) . '/inc/includes.php');
}

Session::checkRight('plugin_sprint_item', READ);

$rel = new GlpiPlugin\Sprint\SprintItemDependency();

if (isset($_POST['add'])) {
    $rel->check(-1, CREATE, $_POST);
    $rel->add($_POST);
    Html::back();

} elseif (isset($_POST['update'])) {
    $rel->check($_POST['id'], UPDATE);
    $rel->update($_POST);
    Html::back();

} elseif (isset($_POST['resolve'])) {
    $depId = (int)($_POST['id'] ?? 0);
    if (!$rel->getFromDB($depId)) {
        Html::displayNotFoundError();
    }
    // Helpers may resolve their own dependency; anyone else needs UPDATE.
    if ((int)($rel->fields['users_id'] ?? 0) !== (int)Session::getLoginUserID()) {
        $rel->check($depId, UPDATE);
    }
    $rel->update([
        'id'          => $depId,
        'is_resolved' => 1,
    ]);
    GlpiPlugin\Sprint\SprintItemDependency::maybeUnblockParent(
        (int)($rel->fields['plugin_sprint_sprintitems_id'] ?? 0)
    );
    Session::addMessageAfterRedirect(__('Dependency resolved', 'sprint'));
    Html::back();

} elseif (isset($_POST['reopen'])) {
    $rel->check($_POST['id'], UPDATE);
    $rel->update([
        'id'          => (int)$_POST['id'],
        'is_resolved' => 0,
    ]);
    Session::addMessageAfterRedirect(__('Dependency reopened', 'sprint'));
    Html::back();

} elseif (isset($_POST['purge'])) {
    $rel->check($_POST['id'], PURGE);
    $parentId = (int)($rel->fields['plugin_sprint_sprintitems_id'] ?? 0);
    $rel->delete($_POST, 1);
    GlpiPlugin\Sprint\SprintItemDependency::maybeUnblockParent($parentId);
    Html::back();
}

Html::back();
