<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';
require_once __DIR__ . '/includes/layout.php';

$user = requireAuth();

$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['updateBill'])) {
    requireCsrf();

    $id = (int) ($_POST['id'] ?? 0);
    $qty = max(1, (int) ($_POST['qty'] ?? 1));

    $inv = $db->fetchOne('SELECT id, stock, price, name FROM inventeries WHERE id = ?', [$id]);
    if ($inv === null) {
        $notice = '<div class="alert alert-danger">Medicine item no longer exists.</div>';
    } elseif ($qty > (int) $inv['stock']) {
        $notice = '<div class="alert alert-warning">Requested quantity exceeds available stock (' . (int) $inv['stock'] . ') for ' . e($inv['name']) . '.</div>';
    } else {
        foreach ($_SESSION['bill'] as $key => $value) {
            if ((int) $value['id'] === $id) {
                $_SESSION['bill'][$key]['qty'] = $qty;
                $_SESSION['bill'][$key]['price'] = (float) $inv['price'];
                $_SESSION['bill'][$key]['name'] = (string) $inv['name'];
                break;
            }
        }
        $notice = '<div class="alert alert-success">Quantity updated.</div>';
    }
}

$total = 0.0;
$billRows = $_SESSION['bill'] ?? [];

renderAppHeader('billing', $user);
?>
<div class="content2">
    <ol class="breadcrumb">
        <li><a href="index.php"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Billing</li>
    </ol>
    <?php echo $notice; ?>

    <div class="center" style="margin-bottom: 15px;">
        <span style="font-size: 16pt; color: #333333;">Billing Cart</span>
    </div>

    <?php if (empty($billRows)): ?>
        <div class="well text-center" style="max-width: 600px; margin: auto;">
            <p class="lead" style="margin-bottom: 12px;">Your billing cart is empty.</p>
            <a href="inventeries.php" class="btn btn-primary">Browse Medicines</a>
        </div>
    <?php else: ?>
    <div class="tableBox" style="max-width: 820px; margin: auto;">
        <table class="table table-hover table-striped table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Per Unit Price</th>
                    <th>Remove</th>
                    <th>Select Quantity</th>
                    <th>Line Total</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 0; foreach ($billRows as $row):
                    $i++;
                    $price = (float) $row['price'];
                    $qty = (int) $row['qty'];
                    $line = $price * $qty;
                    $total += $line;
                ?>
                <tr>
                    <td><?php echo $i; ?></td>
                    <td><?php echo e($row['name']); ?></td>
                    <td>Rs. <?php echo number_format($price, 2); ?></td>
                    <td>
                        <form method="POST" action="called.php" style="display:inline;">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="remove" value="<?php echo (int) $row['id']; ?>">
                            <button type="submit" class="btn btn-danger btn-xs">Remove</button>
                        </form>
                    </td>
                    <td>
                        <form method="POST" class="form-inline">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                            <input type="number" min="1" class="form-control input-sm" value="<?php echo $qty; ?>" style="width: 78px;" name="qty" required>
                            <button type="submit" name="updateBill" class="btn btn-success btn-xs">Update</button>
                        </form>
                    </td>
                    <td>Rs. <?php echo number_format($line, 2); ?></td>
                </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="4" class="text-right"><strong>Total Bill</strong></td>
                    <td colspan="2">
                        <strong>Rs. <?php echo number_format($total, 2); ?></strong>
                        <button class="btn btn-sm btn-primary pull-right" data-toggle="modal" data-target="#billOut">Proceed to Checkout</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php if (!empty($billRows)): ?>
<div id="billOut" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="billout.php">
                <?php echo csrfField(); ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Purchaser Information</h4>
                </div>
                <div class="modal-body">
                    <div style="width: 85%; margin: auto;">
                        <div class="form-group">
                            <label for="buyerName">Purchaser Name</label>
                            <input type="text" name="name" class="form-control" id="buyerName" required>
                        </div>
                        <div class="form-group">
                            <label for="buyerContact">Contact Number</label>
                            <input type="text" name="contact" class="form-control" id="buyerContact" required>
                        </div>
                        <div class="form-group">
                            <label for="billDiscount">Discount (Rs.)</label>
                            <input type="number" name="discount" value="0" min="0" step="0.01" max="<?php echo e((string) $total); ?>" class="form-control" id="billDiscount" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" name="billInfo">Generate Bill</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php renderAppFooter(); ?>
