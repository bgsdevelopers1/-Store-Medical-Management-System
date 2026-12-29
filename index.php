<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';
require_once __DIR__ . '/includes/layout.php';

$user = requireAuth();

// Strict allowlist for optional ?page= navigation (prevents LFI)
if (isset($_GET['page']) && $_GET['page'] !== '') {
    $target = resolveAllowedPage((string) $_GET['page'], [
        'home'           => 'home',
        'inventeries'    => 'inventeries.php',
        'addnew'         => 'addnew.php',
        'manageCat'      => 'manageCat.php',
        'billing'        => 'billing.php',
        'reports'        => 'reports.php',
        'suppliers'      => 'suppliers.php',
        'profile'        => 'profile.php',
        'accountSetting' => 'accountSetting.php',
        'sitesetting'    => 'sitesetting.php',
    ]);
    if ($target !== 'home') {
        header('Location: ' . $target);
        exit;
    }
}

$notice = '';
if (isset($_GET['notice']) && $_GET['notice'] === 'saved') {
    $notice = '<div class="alert alert-success">Category saved successfully.</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['safeIn'])) {
    requireAdmin();
    requireCsrf();

    $catName = trim((string) ($_POST['inName'] ?? ($_POST['name'] ?? '')));
    $details = trim((string) ($_POST['details'] ?? ''));

    if ($catName === '') {
        $notice = '<div class="alert alert-danger">Category name is required.</div>';
    } else {
        $upload = validateAndSaveImage($_FILES['inPic'] ?? []);
        if (!$upload['ok']) {
            $notice = '<div class="alert alert-danger">' . e($upload['error'] ?? 'Image upload failed.') . '</div>';
        } else {
            try {
                $db->execute(
                    'INSERT INTO categories (name, pic, details) VALUES (?, ?, ?)',
                    [$catName, $upload['filename'], $details]
                );
                header('Location: index.php?notice=saved');
                exit;
            } catch (Throwable $e) {
                $notice = '<div class="alert alert-danger">Could not save category (it may already exist).</div>';
            }
        }
    }
}

$categories = $db->fetchAll(
    'SELECT c.id, c.name, c.pic, c.details, COUNT(i.id) AS item_count, COALESCE(SUM(i.stock), 0) AS total_stock
     FROM categories c
     LEFT JOIN inventeries i ON i.catId = c.id
     GROUP BY c.id
     ORDER BY c.id ASC'
);

$stats = $db->fetchOne(
    'SELECT
        (SELECT COUNT(*) FROM categories) AS total_cats,
        (SELECT COUNT(*) FROM inventeries) AS total_items,
        (SELECT COALESCE(SUM(stock), 0) FROM inventeries) AS total_stock,
        (SELECT COALESCE(SUM(amount), 0) FROM sold) AS total_revenue'
);

renderAppHeader('home', $user);
?>
<div class="content2">
    <?php echo $notice; ?>

    <div class="row" style="margin-bottom: 15px;">
        <div class="col-sm-3">
            <div class="stat-card" style="border-left-color: #3C8DBC;">
                <small class="text-muted">CATEGORIES</small>
                <h3><?php echo (int) ($stats['total_cats'] ?? 0); ?></h3>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="stat-card" style="border-left-color: #00A65A;">
                <small class="text-muted">MEDICINE ITEMS</small>
                <h3><?php echo (int) ($stats['total_items'] ?? 0); ?></h3>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="stat-card" style="border-left-color: #F39C12;">
                <small class="text-muted">UNITS IN STOCK</small>
                <h3><?php echo (int) ($stats['total_stock'] ?? 0); ?></h3>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="stat-card" style="border-left-color: #DD4B39;">
                <small class="text-muted">TOTAL SALES (RS.)</small>
                <h3><?php echo number_format((float) ($stats['total_revenue'] ?? 0), 2); ?></h3>
            </div>
        </div>
    </div>

    <div class="row" style="margin-bottom: 15px;">
        <div class="col-sm-6">
            <span style="font-size: 16pt; color: #333333;">Categories</span>
        </div>
        <div class="col-sm-6 text-right">
            <form method="GET" action="inventeries.php" class="form-inline" style="display:inline-block; margin-right: 8px;">
                <div class="input-group input-group-sm">
                    <input type="text" name="search" class="form-control" placeholder="Search medicine...">
                    <span class="input-group-btn">
                        <button class="btn btn-default" type="submit"><i class="fa fa-search"></i></button>
                    </span>
                </div>
            </form>
            <?php if (isAdmin($user)): ?>
            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addIn"><i class="fa fa-plus fa-fw"></i> Add New Category</button>
            <a href="manageCat.php" class="btn btn-default btn-sm"><i class="fa fa-gear fa-fw"></i> Manage Categories</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <?php foreach ($categories as $row): ?>
        <div class="col-md-3 col-sm-6">
            <a href="inventeries.php?catId=<?php echo (int) $row['id']; ?>" style="text-decoration: none;">
                <div class="box2">
                    <div class="center">
                        <img src="<?php echo e(safePhotoPath($row['pic'] ?? 'fk.jpg')); ?>" alt="<?php echo e($row['name']); ?>" style="width: 155px; height: 122px; object-fit: cover;" class="img-thumbnail">
                    </div>
                    <hr style="margin: 7px 0;">
                    <div style="padding: 4px 8px;">
                        <strong style="font-size: 10pt;">Name</strong>
                        <span class="pull-right" style="color: #3C8DBC;"><?php echo e($row['name']); ?></span>
                    </div>
                    <hr style="margin: 7px 0;">
                    <div style="padding: 4px 8px;">
                        <strong style="font-size: 10pt;">Items / Stock</strong>
                        <span class="pull-right" style="color: #3C8DBC;"><?php echo (int) $row['item_count']; ?> (<?php echo (int) $row['total_stock']; ?>)</span>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php if (isAdmin($user)): ?>
<div id="addIn" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Add New Category</h4>
                </div>
                <div class="modal-body">
                    <div style="width: 85%; margin: auto;">
                        <div class="form-group">
                            <label for="catNameInput" class="col-form-label">Category Name</label>
                            <input type="text" name="inName" class="form-control" id="catNameInput" required>
                        </div>
                        <div class="form-group">
                            <label for="catDetailsInput" class="col-form-label">Details</label>
                            <input type="text" name="details" class="form-control" id="catDetailsInput" placeholder="Short description">
                        </div>
                        <div class="form-group">
                            <label for="catPicInput" class="col-form-label">Picture (JPG, PNG, GIF, WEBP)</label>
                            <input type="file" name="inPic" class="form-control" id="catPicInput" accept="image/*" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" name="safeIn">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php renderAppFooter(); ?>
