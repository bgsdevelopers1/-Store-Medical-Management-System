<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';
require_once __DIR__ . '/includes/layout.php';

$user = requireAdmin();

$notice = '';
if (isset($_GET['notice']) && $_GET['notice'] === 'saved') {
    $notice = '<div class="alert alert-success">Site settings updated successfully.</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['saveSetting'])) {
    requireCsrf();

    $title = trim((string) ($_POST['title'] ?? ''));
    $name = trim((string) ($_POST['name'] ?? ''));

    if ($title === '' || $name === '') {
        $notice = '<div class="alert alert-danger">Both site title and store name are required.</div>';
    } else {
        $db->execute(
            'UPDATE site SET title = ?, name = ? WHERE id = 1',
            [$title, $name]
        );
        header('Location: sitesetting.php?notice=saved');
        exit;
    }
}

renderAppHeader('sitesetting', $user);
?>
<div class="content2">
    <ol class="breadcrumb">
        <li><a href="index.php"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Site Setting</li>
    </ol>
    <?php echo $notice; ?>
    <div style="max-width: 540px; margin: auto; padding: 22px;" class="well well-sm">
        <h4 class="center">Site Setting</h4>
        <hr>
        <form method="POST">
            <?php echo csrfField(); ?>
            <div class="form-group">
                <label for="siteTitleInput">Site Title</label>
                <input type="text" name="title" class="form-control" value="<?php echo e(siteTitle()); ?>" id="siteTitleInput" required>
            </div>
            <div class="form-group">
                <label for="siteNameInput">Site Name</label>
                <input type="text" name="name" value="<?php echo e(siteName()); ?>" class="form-control" id="siteNameInput" required>
            </div>
            <div class="center">
                <button type="submit" class="btn btn-primary btn-sm btn-block" name="saveSetting">Save Setting</button>
            </div>
        </form>
    </div>
</div>
<?php renderAppFooter(); ?>
