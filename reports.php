<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';
require_once __DIR__ . '/includes/layout.php';

$user = requireAuth();

$sales = $db->fetchAll(
    'SELECT s.*, u.name AS cashier_name
     FROM sold s
     LEFT JOIN users u ON u.id = s.userId
     ORDER BY s.date DESC, s.id DESC'
);

$allSoldItems = $db->fetchAll('SELECT * FROM sold_items ORDER BY id ASC');
$itemsBySale = [];
foreach ($allSoldItems as $si) {
    $itemsBySale[(int) $si['soldId']][] = $si;
}

renderAppHeader('reports', $user, ['datatables' => true]);
?>
<div class="content">
    <ol class="breadcrumb">
        <li><a href="index.php"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Sold Reports</li>
    </ol>

    <div class="tableBox">
        <table id="dataTable" class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Purchaser Name</th>
                    <th>Contact</th>
                    <th>Items Purchased</th>
                    <th>Discount</th>
                    <th>Net Amount</th>
                    <th>Transaction By</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 0; foreach ($sales as $row): $i++; $sid = (int) $row['id']; ?>
                <tr>
                    <td><?php echo $i; ?></td>
                    <td><?php echo e($row['name']); ?></td>
                    <td><?php echo e($row['contact']); ?></td>
                    <td>
                        <?php if (!empty($itemsBySale[$sid])): ?>
                            <ul class="zero nostyle" style="font-size: 9pt;">
                                <?php foreach ($itemsBySale[$sid] as $line): ?>
                                    <li><?php echo e($line['itemName']); ?> &times; <?php echo (int) $line['quantity']; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <?php echo (int) $row['item']; ?> item(s)
                        <?php endif; ?>
                    </td>
                    <td>Rs. <?php echo number_format((float) $row['discount'], 2); ?></td>
                    <td><strong>Rs. <?php echo number_format((float) $row['amount'], 2); ?></strong></td>
                    <td><?php echo e($row['cashier_name'] ?? 'Unknown'); ?></td>
                    <td><?php echo e($row['date']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php renderAppFooter(true); ?>
