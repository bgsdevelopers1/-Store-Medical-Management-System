<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';
require_once __DIR__ . '/includes/layout.php';

$user = requireAdmin();

$notice = '';
if (isset($_GET['notice'])) {
    if ($_GET['notice'] === 'saved') {
        $notice = '<div class="alert alert-success">Category saved successfully.</div>';
    } elseif ($_GET['notice'] === 'deleted') {
        $notice = '<div class="alert alert-success">Category deleted successfully.</div>';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['safeIn'])) {
    requireCsrf();

    $catName = trim((string) ($_POST['inName'] ?? ''));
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
                header('Location: manageCat.php?notice=saved');
                exit;
            } catch (Throwable $e) {
                $notice = '<div class="alert alert-danger">Could not save category (it may already exist).</div>';
            }
        }
    }
}

$categories = $db->fetchAll(
    'SELECT c.id, c.name, c.details, COUNT(i.id) AS qty
     FROM categories c
     LEFT JOIN inventeries i ON i.catId = c.id
     GROUP BY c.id
     ORDER BY c.id ASC'
);

renderAppHeader('manageCat', $user);
?>
<div class="content2">
    <ol class="breadcrumb">
        <li><a href="index.php"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Manage Categories</li>
    </ol>
    <?php echo $notice; ?>
    <div style="margin-bottom: 15px;">
        <span style="font-size: 16pt; color: #333333;">Categories</span>
        <button class="btn btn-primary btn-sm pull-right" data-toggle="modal" data-target="#addIn"><i class="fa fa-plus fa-fw"></i> Add New Category</button>
        <div class="clear"></div>
    </div>

    <div class="tableBox" style="max-width: 820px; margin: auto;">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Details</th>
                    <th>Items Count</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 0; foreach ($categories as $row): $i++; ?>
                <tr>
                    <td><?php echo $i; ?></td>
                    <td><?php echo e($row['name']); ?></td>
                    <td><?php echo e($row['details']); ?></td>
                    <td><?php echo (int) $row['qty']; ?></td>
                    <td>
                        <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('Delete this category and its items?');">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="category" value="<?php echo (int) $row['id']; ?>">
                            <input type="hidden" name="return_to" value="manageCat.php">
                            <button type="submit" class="btn btn-xs btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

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
                            <label for="manageCatName" class="col-form-label">Name</label>
                            <input type="text" name="inName" class="form-control" id="manageCatName" required>
                        </div>
                        <div class="form-group">
                            <label for="manageCatDetails" class="col-form-label">Details</label>
                            <input type="text" name="details" class="form-control" id="manageCatDetails">
                        </div>
                        <div class="form-group">
                            <label for="manageCatPic" class="col-form-label">Picture</label>
                            <input type="file" name="inPic" class="form-control" id="manageCatPic" accept="image/*" required>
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
<?php renderAppFooter(); ?>
