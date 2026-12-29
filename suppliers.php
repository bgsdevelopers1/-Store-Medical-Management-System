<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';
require_once __DIR__ . '/includes/layout.php';

$user = requireAuth();

$notice = '';
if (isset($_GET['notice'])) {
    if ($_GET['notice'] === 'saved') {
        $notice = '<div class="alert alert-success">Supplier added successfully.</div>';
    } elseif ($_GET['notice'] === 'deleted') {
        $notice = '<div class="alert alert-success">Supplier removed successfully.</div>';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['saveSupplier'])) {
    requireAdmin();
    requireCsrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $number = trim((string) ($_POST['number'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $cnic = trim((string) ($_POST['cnic'] ?? ''));

    if ($name === '' || $number === '') {
        $notice = '<div class="alert alert-danger">Supplier name and phone number are required.</div>';
    } else {
        $db->execute(
            'INSERT INTO suppliers (name, pic, number, address, cnic) VALUES (?, ?, ?, ?, ?)',
            [$name, 'fk.jpg', $number, $address, $cnic]
        );
        header('Location: suppliers.php?notice=saved');
        exit;
    }
}

$suppliers = $db->fetchAll('SELECT * FROM suppliers ORDER BY id DESC');

renderAppHeader('suppliers', $user, ['datatables' => true]);
?>
<div class="content">
    <ol class="breadcrumb">
        <li><a href="index.php"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Suppliers</li>
    </ol>
    <?php echo $notice; ?>
    <div style="margin-bottom: 12px;">
        <span style="font-size: 16pt; color: #333;">Medicine Suppliers</span>
        <?php if (isAdmin($user)): ?>
            <button class="btn btn-primary btn-sm pull-right" data-toggle="modal" data-target="#addSupplierModal">
                <i class="fa fa-plus fa-fw"></i> Add Supplier
            </button>
        <?php endif; ?>
        <div class="clear"></div>
    </div>

    <div class="tableBox">
        <table id="dataTable" class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Contact Number</th>
                    <th>Address</th>
                    <th>CNIC / Tax ID</th>
                    <th>Added</th>
                    <?php if (isAdmin($user)): ?>
                    <th>Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php $i = 0; foreach ($suppliers as $sup): $i++; ?>
                <tr>
                    <td><?php echo $i; ?></td>
                    <td><?php echo e($sup['name']); ?></td>
                    <td><?php echo e($sup['number']); ?></td>
                    <td><?php echo e($sup['address']); ?></td>
                    <td><?php echo e($sup['cnic']); ?></td>
                    <td><?php echo e($sup['date']); ?></td>
                    <?php if (isAdmin($user)): ?>
                    <td class="text-center">
                        <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('Delete this supplier?');">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="supplier" value="<?php echo (int) $sup['id']; ?>">
                            <input type="hidden" name="return_to" value="suppliers.php">
                            <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (isAdmin($user)): ?>
<div id="addSupplierModal" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo csrfField(); ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Add New Supplier</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="supName">Supplier Name</label>
                        <input type="text" name="name" id="supName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="supPhone">Contact Number</label>
                        <input type="text" name="number" id="supPhone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="supAddress">Address</label>
                        <input type="text" name="address" id="supAddress" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="supCnic">CNIC / Registration No.</label>
                        <input type="text" name="cnic" id="supCnic" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" name="saveSupplier" class="btn btn-primary">Save Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php renderAppFooter(true); ?>
