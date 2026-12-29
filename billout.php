<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';
require_once __DIR__ . '/assets/function.php';

$user = requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['billInfo'])) {
    header('Location: billing.php');
    exit;
}

requireCsrf();

$billCart = $_SESSION['bill'] ?? [];
if (empty($billCart)) {
    header('Location: billing.php');
    exit;
}

$buyerName = trim((string) ($_POST['name'] ?? ''));
$contact = trim((string) ($_POST['contact'] ?? ''));
$discount = max(0.0, (float) ($_POST['discount'] ?? 0));

if ($buyerName === '' || $contact === '') {
    header('Location: billing.php');
    exit;
}

$ids = array_values(array_unique(array_map('intval', array_column($billCart, 'id'))));
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$dbItems = $db->fetchAll(
    "SELECT id, name, price, stock FROM inventeries WHERE id IN ({$placeholders})",
    $ids
);

$itemMap = [];
foreach ($dbItems as $dbItem) {
    $itemMap[(int) $dbItem['id']] = $dbItem;
}

$lineItems = [];
$grossTotal = 0.0;
$errorMsg = '';

foreach ($billCart as $cartRow) {
    $id = (int) ($cartRow['id'] ?? 0);
    $qty = max(1, (int) ($cartRow['qty'] ?? 1));
    if (!isset($itemMap[$id])) {
        $errorMsg = 'One or more selected medicines no longer exist.';
        break;
    }
    $item = $itemMap[$id];
    $stock = (int) $item['stock'];
    if ($qty > $stock) {
        $errorMsg = 'Insufficient stock for ' . $item['name'] . ' (Available: ' . $stock . ').';
        break;
    }
    $unitPrice = (float) $item['price'];
    $lineTotal = $unitPrice * $qty;
    $grossTotal += $lineTotal;
    $lineItems[] = [
        'id' => $id,
        'name' => (string) $item['name'],
        'price' => $unitPrice,
        'qty' => $qty,
        'lineTotal' => $lineTotal,
    ];
}

if ($errorMsg === '' && empty($lineItems)) {
    $errorMsg = 'No valid items in bill.';
}

if ($errorMsg === '') {
    if ($discount > $grossTotal) {
        $discount = $grossTotal;
    }
    $netTotal = max(0.0, $grossTotal - $discount);

    try {
        $db->execute(
            'INSERT INTO sold (name, contact, discount, item, amount, userId) VALUES (?, ?, ?, ?, ?, ?)',
            [$buyerName, $contact, $discount, count($lineItems), $netTotal, (int) $user['id']]
        );
        $soldId = $db->lastInsertId();

        $batch = [];
        foreach ($lineItems as $li) {
            $batch[] = [
                'sql' => 'INSERT INTO sold_items (soldId, inventoryId, itemName, unitPrice, quantity, lineTotal) VALUES (?, ?, ?, ?, ?, ?)',
                'params' => [$soldId, $li['id'], $li['name'], $li['price'], $li['qty'], $li['lineTotal']],
            ];
            $batch[] = [
                'sql' => 'UPDATE inventeries SET stock = stock - ? WHERE id = ? AND stock >= ?',
                'params' => [$li['qty'], $li['id'], $li['qty']],
            ];
        }
        $db->batch($batch);

        $_SESSION['bill'] = [];
    } catch (Throwable $e) {
        $errorMsg = 'Could not complete sale transaction. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Invoice - <?php echo e(siteTitle()); ?></title>
    <?php require __DIR__ . '/assets/autoloader.php'; ?>
    <link rel="stylesheet" type="text/css" href="css/customStyle.css">
</head>
<body style="background: #ECF0F5; padding:0; margin:0;">
<div class="content2">
    <?php if ($errorMsg !== ''): ?>
        <div class="alert alert-danger" style="max-width: 700px; margin: 40px auto;">
            <strong>Billing Error:</strong> <?php echo e($errorMsg); ?>
            <br><br>
            <a href="billing.php" class="btn btn-default btn-sm">Back to Billing Cart</a>
        </div>
    <?php else: ?>
    <div class="well well-sm" style="max-width: 800px; margin: 20px auto 10px auto;">
        <div class="center">
            <h2 style="margin: 8px 0;"><?php echo e(siteName()); ?></h2>
            <small class="text-muted">Official Sales Invoice #<?php echo (int) $soldId; ?></small>
        </div>
    </div>

    <div class="well well-sm" style="max-width: 800px; margin: auto;">
        <table class="table table-bordered table-striped">
            <tr>
                <th>Name of Purchaser</th>
                <td><?php echo e($buyerName); ?></td>
                <th>Contact Number</th>
                <td><?php echo e($contact); ?></td>
            </tr>
            <tr>
                <th>Bill Generated At</th>
                <td><?php echo e(date('Y-m-d H:i:s')); ?></td>
                <th>Transaction Made By</th>
                <td><?php echo e($user['name']); ?></td>
            </tr>
            <tr>
                <th colspan="4" class="center"><h4>Purchased Item Details</h4></th>
            </tr>
            <tr>
                <th>#</th>
                <th>Medicine Name</th>
                <th>Per Unit Price</th>
                <th>Quantity / Subtotal</th>
            </tr>
            <?php $i = 0; foreach ($lineItems as $li): $i++; ?>
            <tr>
                <td><?php echo $i; ?></td>
                <td><?php echo e($li['name']); ?></td>
                <td>Rs. <?php echo number_format($li['price'], 2); ?></td>
                <td><?php echo (int) $li['qty']; ?> (Rs. <?php echo number_format($li['lineTotal'], 2); ?>)</td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="3" class="right"><strong>Gross Total</strong></td>
                <th>Rs. <?php echo number_format($grossTotal, 2); ?></th>
            </tr>
            <tr>
                <td colspan="3" class="right"><strong>Discount</strong></td>
                <th>Rs. <?php echo number_format($discount, 2); ?></th>
            </tr>
            <tr class="info">
                <td colspan="3" class="right"><strong>Net Total</strong></td>
                <th>Rs. <?php echo number_format($netTotal, 2); ?></th>
            </tr>
            <tr>
                <td class="center" colspan="4">
                    <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fa fa-print"></i> Print</button>
                    <a href="index.php" class="btn btn-success">Go Back</a>
                </td>
            </tr>
        </table>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
