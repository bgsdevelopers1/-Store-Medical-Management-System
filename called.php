<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';

$isJsonRequest = isset($_GET['q']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
$user = requireAuth($isJsonRequest);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    if ($isJsonRequest) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    } else {
        header('Location: billing.php');
    }
    exit;
}

requireCsrf($isJsonRequest);

if (isset($_GET['q']) && $_GET['q'] === 'addtobill') {
    header('Content-Type: application/json; charset=utf-8');
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid medicine ID.']);
        exit;
    }

    $row = $db->fetchOne('SELECT id, name, price, stock FROM inventeries WHERE id = ?', [$id]);
    if ($row === null) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Medicine not found.']);
        exit;
    }
    if ((int) $row['stock'] <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Item is out of stock.']);
        exit;
    }

    $found = false;
    foreach ($_SESSION['bill'] as $key => $existing) {
        if ((int) $existing['id'] === $id) {
            $newQty = (int) $existing['qty'] + 1;
            if ($newQty <= (int) $row['stock']) {
                $_SESSION['bill'][$key]['qty'] = $newQty;
            }
            $found = true;
            break;
        }
    }

    if (!$found) {
        $_SESSION['bill'][] = [
            'id' => $id,
            'name' => (string) $row['name'],
            'price' => (float) $row['price'],
            'qty' => 1,
        ];
    }

    echo json_encode([
        'ok' => true,
        'count' => count($_SESSION['bill']),
    ]);
    exit;
}

if (isset($_POST['remove'])) {
    $id = (int) $_POST['remove'];
    foreach ($_SESSION['bill'] as $key => $value) {
        if ((int) $value['id'] === $id) {
            unset($_SESSION['bill'][$key]);
            break;
        }
    }
    $_SESSION['bill'] = array_values($_SESSION['bill']);
    header('Location: billing.php');
    exit;
}

http_response_code(400);
if ($isJsonRequest) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Unsupported action.']);
} else {
    header('Location: billing.php');
}
