<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/function.php';

startSecureSession();

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = isset($_GET['registered']) ? 'Account created successfully. Please sign in.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    requireCsrf();

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $pass = (string) ($_POST['password'] ?? '');

    if ($email === '' || $pass === '') {
        $error = 'Please enter both email and password.';
    } else {
        try {
            $data = getDb()->fetchOne(
                'SELECT id, email, password, name, role FROM users WHERE LOWER(email) = ?',
                [$email]
            );
            if ($data !== null && password_verify($pass, (string) $data['password'])) {
                session_regenerate_id(true);
                $_SESSION['userId'] = (int) $data['id'];
                $_SESSION['userRole'] = (string) ($data['role'] ?? 'staff');
                $_SESSION['bill'] = [];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: index.php');
                exit;
            }
            $error = 'Invalid email or password. Please try again.';
        } catch (Throwable $e) {
            $error = 'Unable to connect to authentication service.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Login - <?php echo e(siteTitle()); ?></title>
    <?php require __DIR__ . '/assets/autoloader.php'; ?>
    <link rel="stylesheet" type="text/css" href="css/customStyle.css">
</head>
<body style="background: url('photo/login.jpg') center center / cover no-repeat fixed; min-height: 100vh;">
<div style="position: fixed; inset: 0; background: rgba(0,0,0,0.68); z-index: 0;"></div>
<div class="container" style="position: relative; z-index: 1; padding-top: 80px;">
    <div class="row">
        <div class="col-md-4 col-md-offset-4 col-sm-6 col-sm-offset-3">
            <div class="well well-sm center" style="padding: 10px 15px; margin-bottom: 15px;">
                <h3 style="margin: 6px 0;"><?php echo e(siteName()); ?></h3>
                <small class="text-muted">Store Medical Management System</small>
            </div>
            <div class="well" style="padding: 24px;">
                <p class="text-center text-muted">Sign in to start your session</p>
                <?php if ($success !== ''): ?>
                    <div class="alert alert-success"><?php echo e($success); ?></div>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>
                <form action="login.php" method="post">
                    <?php echo csrfField(); ?>
                    <div class="form-group has-feedback">
                        <input type="email" name="email" class="form-control" placeholder="Email" value="<?php echo e($_POST['email'] ?? ''); ?>" required>
                        <span class="glyphicon glyphicon-envelope form-control-feedback"></span>
                    </div>
                    <div class="form-group has-feedback">
                        <input type="password" name="password" class="form-control" placeholder="Password" required>
                        <span class="glyphicon glyphicon-lock form-control-feedback"></span>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary btn-block">Sign In</button>
                </form>
                <hr>
                <p class="text-center" style="margin-bottom: 0;">
                    New staff member? <a href="register.php">Create an account</a>
                </p>
            </div>
        </div>
    </div>
</div>
</body>
</html>
