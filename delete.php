<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';

$user = requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Method Not Allowed';
    exit;
}

requireCsrf();

$returnTo = safeRedirect((string) ($_POST['return_to'] ?? 'index.php'), 'index.php');

if (isset($_POST['category'])) {
    $catId = (int) $_POST['category'];
    if ($catId > 0) {
        $db->execute('DELETE FROM categories WHERE id = ?', [$catId]);
    }
    $sep = str_contains($returnTo, '?') ? '&' : '?';
    header('Location: ' . $returnTo . $sep . 'notice=deleted');
    exit;
}

if (isset($_POST['item'])) {
    $itemId = (int) $_POST['item'];
    if ($itemId > 0) {
        $db->execute('DELETE FROM inventeries WHERE id = ?', [$itemId]);
    }
    header('Location: ' . $returnTo);
    exit;
}

if (isset($_POST['supplier'])) {
    $supId = (int) $_POST['supplier'];
    if ($supId > 0) {
        $db->execute('DELETE FROM suppliers WHERE id = ?', [$supId]);
    }
    header('Location: suppliers.php?notice=deleted');
    exit;
}

header('Location: ' . $returnTo);
exit;
