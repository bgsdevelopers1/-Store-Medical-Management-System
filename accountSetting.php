<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';
require_once __DIR__ . '/includes/layout.php';

$user = requireAuth();

$notice = '';
if (isset($_GET['notice']) && $_GET['notice'] === 'saved') {
    $notice = '<div class="alert alert-success">Account settings saved successfully.</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['saveSetting'])) {
    requireCsrf();

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $currentPass = (string) ($_POST['current_password'] ?? '');
    $newPass = (string) ($_POST['password'] ?? '');

    $authRow = $db->fetchOne('SELECT password FROM users WHERE id = ?', [(int) $user['id']]);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $notice = '<div class="alert alert-danger">Please enter a valid email address.</div>';
    } elseif ($authRow === null || !password_verify($currentPass, (string) $authRow['password'])) {
        $notice = '<div class="alert alert-danger">Current password is incorrect.</div>';
    } else {
        $dup = $db->fetchOne('SELECT id FROM users WHERE LOWER(email) = ? AND id != ?', [$email, (int) $user['id']]);
        if ($dup !== null) {
            $notice = '<div class="alert alert-danger">That email address is already in use.</div>';
        } elseif ($newPass !== '' && strlen($newPass) < 6) {
            $notice = '<div class="alert alert-danger">New password must be at least 6 characters.</div>';
        } else {
            if ($newPass !== '') {
                $hash = password_hash($newPass, PASSWORD_BCRYPT);
                $db->execute(
                    'UPDATE users SET email = ?, password = ? WHERE id = ?',
                    [$email, $hash, (int) $user['id']]
                );
            } else {
                $db->execute(
                    'UPDATE users SET email = ? WHERE id = ?',
                    [$email, (int) $user['id']]
                );
            }
            header('Location: accountSetting.php?notice=saved');
            exit;
        }
    }
}

renderAppHeader('accountSetting', $user);
?>
<div class="content2">
    <ol class="breadcrumb">
        <li><a href="index.php"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Account Setting</li>
    </ol>
    <?php echo $notice; ?>
    <div style="max-width: 540px; margin: auto; padding: 22px;" class="well well-sm">
        <h4 class="center">Login Setting</h4>
        <hr>
        <form method="POST">
            <?php echo csrfField(); ?>
            <div class="form-group">
                <label for="accEmail">Email</label>
                <input type="email" name="email" class="form-control" value="<?php echo e($user['email']); ?>" id="accEmail" required>
            </div>
            <div class="form-group">
                <label for="accCurrPass">Current Password <span class="text-danger">*</span></label>
                <input type="password" name="current_password" class="form-control" id="accCurrPass" required>
            </div>
            <div class="form-group">
                <label for="accNewPass">New Password <small class="text-muted">(leave blank to keep current)</small></label>
                <input type="password" name="password" class="form-control" id="accNewPass" minlength="6">
            </div>
            <div class="center">
                <button type="submit" class="btn btn-primary btn-sm btn-block" name="saveSetting">Save Setting</button>
            </div>
        </form>
    </div>
</div>
<?php renderAppFooter(); ?>
