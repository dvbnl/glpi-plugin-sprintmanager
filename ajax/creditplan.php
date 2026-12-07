<?php

/**
 * AJAX handler returning the credit plan of the Credits page (customer ×
 * running and coming sprints) for another horizon or after an agreement was
 * saved. Credit figures are gated on the credits right.
 */

if (!defined('GLPI_ROOT')) {
    include(dirname(__DIR__, 3) . '/inc/includes.php');
}

header('Content-Type: application/json');

if (!GlpiPlugin\Sprint\SprintCustomer::canViewCredits()) {
    echo json_encode(['success' => false]);
    return;
}

$customerId = max(0, (int)($_GET['customer'] ?? 0));
if ($customerId > 0 && !GlpiPlugin\Sprint\SprintCustomer::isVisible($customerId)) {
    $customerId = 0;
}

echo json_encode([
    'success' => true,
    'html'    => GlpiPlugin\Sprint\SprintCreditPlan::renderFragment((int)($_GET['horizon'] ?? 4), $customerId),
]);
