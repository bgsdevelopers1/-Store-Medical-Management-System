<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';
require_once __DIR__ . '/includes/layout.php';

$user = requireAdmin();

$notice = '';
if (isset($_GET['notice']) && $_GET['notice'] === 'saved') {
    $notice = '<div class="alert alert-success">Medicine item added successfully.</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['saveProduct'])) {
    requireCsrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $unit = trim((string) ($_POST['unit'] ?? ''));
    $price = (float) ($_POST['price'] ?? -1);
    $stock = (int) ($_POST['stock'] ?? 50);
    $supplier = trim((string) ($_POST['supplier'] ?? ''));
    $company = trim((string) ($_POST['company'] ?? ''));
    $catId = (int) ($_POST['catId'] ?? 0);
    $description = trim((string) ($_POST['description'] ?? ($_POST['discription'] ?? '')));

    if ($name === '' || $unit === '' || $price < 0 || $stock < 0 || $supplier === '' || $company === '' || $catId <= 0) {
        $notice = '<div class="alert alert-danger">Please fill all required fields with valid values.</div>';
    } else {
        $pic = 'fk.jpg';
        if (!empty($_FILES['pic']['name'])) {
            $upload = validateAndSaveImage($_FILES['pic']);
            if (!$upload['ok']) {
                $notice = '<div class="alert alert-danger">' . e($upload['error'] ?? 'Invalid image.') . '</div>';
                $pic = null;
            } else {
                $pic = (string) $upload['filename'];
            }
        }

        if ($pic !== null) {
            try {
                $catExists = $db->fetchOne('SELECT id FROM categories WHERE id = ?', [$catId]);
                if ($catExists === null) {
                    $notice = '<div class="alert alert-danger">Selected category does not exist.</div>';
                } else {
                    $db->execute(
                        'INSERT INTO inventeries (catId, supplier, name, unit, price, stock, pic, description, company) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        [$catId, $supplier, $name, $unit, $price, $stock, $pic, $description, $company]
                    );
                    header('Location: addnew.php?notice=saved');
                    exit;
                }
            } catch (Throwable $e) {
                $notice = '<div class="alert alert-danger">Failed to save medicine item.</div>';
            }
        }
    }
}

$suppliers = $db->fetchAll('SELECT name FROM suppliers ORDER BY name ASC');

renderAppHeader('addnew', $user);
?>
<div class="content2">
    <ol class="breadcrumb">
        <li><a href="index.php"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Add New Product</li>
    </ol>
    <?php echo $notice; ?>
    <div style="max-width: 640px; margin: auto; padding: 22px;" class="well well-sm">
        <h4 class="center">Add New Medicine Item</h4>
        <hr>
        <form method="POST" enctype="multipart/form-data">
            <?php echo csrfField(); ?>
            <div class="form-group">
                <label for="medName">Name</label>
                <input type="text" name="name" class="form-control" id="medName" required>
            </div>
            <div class="row">
                <div class="col-sm-4">
                    <div class="form-group">
                        <label for="medUnit">Unit</label>
                        <input type="text" name="unit" placeholder="e.g. 500mg" class="form-control" id="medUnit" required>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="form-group">
                        <label for="medPrice">Price Per Unit (Rs.)</label>
                        <input type="number" name="price" step="0.01" min="0" class="form-control" id="medPrice" required>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="form-group">
                        <label for="medStock">Initial Stock</label>
                        <input type="number" name="stock" min="0" value="50" class="form-control" id="medStock" required>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label for="medSupplier">Supplier Name</label>
                <input type="text" name="supplier" list="supplierList" class="form-control" id="medSupplier" required>
                <datalist id="supplierList">
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="<?php echo e($sup['name']); ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="form-group">
                <label for="medCompany">Medicine Company Name</label>
                <input type="text" name="company" class="form-control" id="medCompany" required>
            </div>
            <div class="form-group">
                <label for="medCat">Select Category</label>
                <select class="form-control" required name="catId" id="medCat">
                    <option selected disabled value="">Please Select Category</option>
                    <?php getAllCat(); ?>
                </select>
            </div>
            <div class="form-group">
                <label for="medPic">Product Picture (Optional)</label>
                <input type="file" name="pic" class="form-control" id="medPic" accept="image/*">
            </div>
            <div class="form-group">
                <label for="medDesc">Description</label>
                <textarea class="form-control" name="description" id="medDesc" required placeholder="Write short description"></textarea>
            </div>
            <div class="center">
                <button type="submit" name="saveProduct" class="btn btn-primary">Save</button>
                <button type="reset" class="btn btn-default">Reset</button>
            </div>
        </form>
    </div>
</div>
<?php renderAppFooter(); ?>
