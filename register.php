<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/function.php';

startSecureSession();

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    requireCsrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $number = trim((string) ($_POST['number'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if ($name === '' || $email === '' || $number === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Password and confirm password do not match.';
    } else {
        try {
            $db = getDb();
            $existing = $db->fetchOne('SELECT id FROM users WHERE LOWER(email) = ?', [$email]);
            if ($existing !== null) {
                $error = 'An account with this email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $db->execute(
                    'INSERT INTO users (email, password, name, role, pic, number) VALUES (?, ?, ?, ?, ?, ?)',
                    [$email, $hash, $name, 'staff', 'fk.jpg', $number]
                );
                header('Location: login.php?registered=1');
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Register - <?php echo e(siteTitle()); ?></title>
    <?php require __DIR__ . '/assets/autoloader.php'; ?>
    <link rel="stylesheet" type="text/css" href="css/customStyle.css">
</head>
<body style="background: url('photo/login.jpg') center center / cover no-repeat fixed; min-height: 100vh;">
<div style="position: fixed; inset: 0; background: rgba(0,0,0,0.68); z-index: 0;"></div>
<div class="container" style="position: relative; z-index: 1; padding-top: 60px;">
    <div class="row">
        <div class="col-md-4 col-md-offset-4 col-sm-6 col-sm-offset-3">
            <div class="well well-sm center" style="padding: 10px 15px; margin-bottom: 15px;">
                <h3 style="margin: 6px 0;"><?php echo e(siteName()); ?></h3>
                <small class="text-muted">Staff Account Registration</small>
            </div>
            <div class="well" style="padding: 24px;">
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>
                <form action="register.php" method="post">
                    <?php echo csrfField(); ?>
                    <div class="form-group">
                        <label for="regName">Full Name</label>
                        <input type="text" name="name" id="regName" class="form-control" value="<?php echo e($_POST['name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="regEmail">Email Address</label>
                        <input type="email" name="email" id="regEmail" class="form-control" value="<?php echo e($_POST['email'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="regNumber">Phone Number</label>
                        <input type="text" name="number" id="regNumber" class="form-control" value="<?php echo e($_POST['number'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="regPass">Password</label>
                        <input type="password" name="password" id="regPass" class="form-control" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label for="regConfirm">Confirm Password</label>
                        <input type="password" name="confirm_password" id="regConfirm" class="form-control" minlength="6" required>
                    </div>
                    <button type="submit" name="register" class="btn btn-success btn-block">Create Staff Account</button>
                </form>
                <hr>
                <p class="text-center" style="margin-bottom: 0;">
                    Already registered? <a href="login.php">Sign In</a>
                </p>
            </div>
        </div>
    </div>
</div>
</body>
</html>
