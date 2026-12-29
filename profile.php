<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';
require_once __DIR__ . '/includes/layout.php';

$user = requireAuth();

$notice = '';
if (isset($_GET['notice']) && $_GET['notice'] === 'saved') {
    $notice = '<div class="alert alert-success">Profile updated successfully.</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['saveSetting'])) {
    requireCsrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $number = trim((string) ($_POST['number'] ?? ''));

    if ($name === '' || $number === '') {
        $notice = '<div class="alert alert-danger">Name and contact number are required.</div>';
    } else {
        $pic = (string) ($user['pic'] ?? 'fk.jpg');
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
            $db->execute(
                'UPDATE users SET name = ?, number = ?, pic = ? WHERE id = ?',
                [$name, $number, $pic, (int) $user['id']]
            );
            header('Location: profile.php?notice=saved');
            exit;
        }
    }
}

renderAppHeader('profile', $user);
?>
<div class="content2">
    <ol class="breadcrumb">
        <li><a href="index.php"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Profile Setting</li>
    </ol>
    <?php echo $notice; ?>
    <div style="max-width: 540px; margin: auto; padding: 22px;" class="well well-sm">
        <h4 class="center">Profile Setting</h4>
        <hr>
        <form method="POST" enctype="multipart/form-data">
            <?php echo csrfField(); ?>
            <div class="form-group">
                <label for="profName">Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo e($user['name']); ?>" id="profName" required>
            </div>
            <div class="form-group">
                <label for="profNumber">Phone Number</label>
                <input type="text" name="number" value="<?php echo e($user['number']); ?>" class="form-control" id="profNumber" required>
            </div>
            <div class="form-group">
                <label for="profPic">Profile Photo (Optional)</label>
                <input type="file" name="pic" class="form-control" id="profPic" accept="image/*">
            </div>
            <div class="center">
                <button type="submit" class="btn btn-primary btn-sm btn-block" name="saveSetting">Save Setting</button>
            </div>
        </form>
    </div>
</div>
<?php renderAppFooter(); ?>
