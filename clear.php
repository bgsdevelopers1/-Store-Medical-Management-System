<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';

$user = requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Location: billing.php');
    exit;
}

requireCsrf();

$_SESSION['bill'] = [];
$target = safeRedirect((string) ($_POST['return_to'] ?? 'inventeries.php'), 'inventeries.php');
header('Location: ' . $target);
exit;
