<?php
declare(strict_types=1);

require_once __DIR__ . '/../assets/function.php';

/**
 * Render the opening HTML, sidebar navigation, and top navbar.
 */
function renderAppHeader(string $activeNav, array $user, array $options = []): void
{
    $useDataTables = !empty($options['datatables']);
    $pageTitle = $options['title'] ?? siteTitle();
    $isAdminUser = isAdmin($user);
    $avatar = safePhotoPath($user['pic'] ?? 'fk.jpg');

    $activeClass = static function (string $key) use ($activeNav): string {
        return $activeNav === $key ? ' style="color: white; font-weight: bold;"' : '';
    };
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo e($pageTitle); ?></title>
    <?php require __DIR__ . '/../assets/autoloader.php'; ?>
    <?php if ($useDataTables): ?>
    <link rel="stylesheet" href="js/datatables.net-bs/css/dataTables.bootstrap.min.css">
    <?php endif; ?>
    <link rel="stylesheet" type="text/css" href="css/customStyle.css">
</head>
<body style="background: #ECF0F5; padding:0; margin:0;">
<div class="dashboard">
    <div class="brand-header">
        <a href="index.php" style="color: white; text-decoration: none;"><?php echo e(strtoupper(siteName())); ?></a>
    </div>
    <div class="flex user-panel-side">
        <div><img src="<?php echo e($avatar); ?>" alt="User Avatar" class="img-circle" style="width: 64px; height: 64px; object-fit: cover;"></div>
        <div style="color:lightgreen; font-size: 12pt; padding: 10px 7px; margin-left: 10px;">
            <?php echo e(ucfirst((string) $user['name'])); ?><br>
            <span class="label <?php echo $isAdminUser ? 'label-warning' : 'label-info'; ?>" style="font-size: 8pt;"><?php echo e(strtoupper((string) ($user['role'] ?? 'staff'))); ?></span>
        </div>
    </div>
    <div style="background: #1A2226; font-size: 10pt; padding: 11px; color: #79978F;">MAIN NAVIGATION</div>
    <div>
        <div class="nav-section-title"><span><i class="fa fa-dashboard fa-fw"></i> Dashboard</span></div>
        <div class="item">
            <ul class="nostyle zero">
                <li><a href="index.php"<?php echo $activeClass('home'); ?>><i class="fa fa-circle-o fa-fw"></i> Home</a></li>
                <li><a href="inventeries.php"<?php echo $activeClass('inventeries'); ?>><i class="fa fa-circle-o fa-fw"></i> Inventories</a></li>
                <?php if ($isAdminUser): ?>
                <li><a href="addnew.php"<?php echo $activeClass('addnew'); ?>><i class="fa fa-circle-o fa-fw"></i> Add New Item</a></li>
                <li><a href="manageCat.php"<?php echo $activeClass('manageCat'); ?>><i class="fa fa-circle-o fa-fw"></i> Manage Categories</a></li>
                <?php endif; ?>
                <li><a href="billing.php"<?php echo $activeClass('billing'); ?>><i class="fa fa-shopping-cart fa-fw"></i> Billing Cart</a></li>
                <li><a href="suppliers.php"<?php echo $activeClass('suppliers'); ?>><i class="fa fa-truck fa-fw"></i> Suppliers</a></li>
                <li><a href="reports.php"<?php echo $activeClass('reports'); ?>><i class="fa fa-circle-o fa-fw"></i> Sales Report</a></li>
            </ul>
        </div>
    </div>
    <div class="nav-section-title"><span><i class="fa fa-globe fa-fw"></i> Other Menu</span></div>
    <div class="item">
        <ul class="nostyle zero">
            <?php if ($isAdminUser): ?>
            <li><a href="sitesetting.php"<?php echo $activeClass('sitesetting'); ?>><i class="fa fa-circle-o fa-fw"></i> Site Setting</a></li>
            <?php endif; ?>
            <li><a href="profile.php"<?php echo $activeClass('profile'); ?>><i class="fa fa-circle-o fa-fw"></i> Profile Setting</a></li>
            <li><a href="accountSetting.php"<?php echo $activeClass('accountSetting'); ?>><i class="fa fa-circle-o fa-fw"></i> Account Setting</a></li>
            <li><a href="logout.php"><i class="fa fa-sign-out fa-fw"></i> Sign Out</a></li>
        </ul>
    </div>
</div>

<div class="marginLeft">
    <div style="color:white; background:#3C8DBC; min-height: 48px;">
        <div class="pull-left" style="padding: 12px 16px;">
            <a href="billing.php" style="color: #fff; text-decoration: none;">
                <i class="fa fa-shopping-cart"></i> Bill Cart
                <span class="badge" id="navBillCount"><?php echo count($_SESSION['bill'] ?? []); ?></span>
            </a>
        </div>
        <div class="pull-right flex rightAccount" style="padding: 7px 14px;">
            <div><img src="<?php echo e($avatar); ?>" alt="Profile" style="width: 34px; height: 34px; object-fit: cover;" class="img-circle"></div>
            <div style="padding: 7px 8px;"><?php echo e(ucfirst((string) $user['name'])); ?> <i class="fa fa-caret-down"></i></div>
        </div>
        <div class="clear"></div>
    </div>

    <div class="account" style="display: none;">
        <div style="background: #3C8DBC; padding: 20px;" class="center">
            <img src="<?php echo e($avatar); ?>" alt="Profile" style="width: 90px; height: 90px; margin:auto; object-fit: cover;" class="img-circle img-thumbnail">
            <br><br>
            <span style="font-size: 13pt; color:#CEE6F0;"><?php echo e($user['name']); ?></span><br>
            <span style="color: #CEE6F0; font-size: 9pt;">Role: <?php echo e(ucfirst((string) ($user['role'] ?? 'staff'))); ?></span><br>
            <span style="color: #CEE6F0; font-size: 9pt;">Member Since: <?php echo e($user['date']); ?></span>
        </div>
        <div style="padding: 11px;">
            <a href="profile.php" class="btn btn-default btn-sm" style="border-radius:0;">Profile</a>
            <a href="logout.php" class="btn btn-default btn-sm pull-right" style="border-radius:0;">Sign Out</a>
            <div class="clear"></div>
        </div>
    </div>
    <?php
}

/**
 * Render closing main wrapper and optional DataTables scripts.
 */
function renderAppFooter(bool $useDataTables = false): void
{
    ?>
</div>
<?php if ($useDataTables): ?>
<script src="js/datatables.net/js/jquery.dataTables.min.js"></script>
<script src="js/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>
<script>
$(document).ready(function () {
    if ($.fn.DataTable) {
        $("#dataTable").DataTable();
    }
});
</script>
<?php endif; ?>
</body>
</html>
<?php
}
