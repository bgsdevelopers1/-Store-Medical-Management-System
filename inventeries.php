<?php
declare(strict_types=1);

require_once __DIR__ . '/assets/db.php';
require_once __DIR__ . '/includes/layout.php';

$user = requireAuth();

$catId = isset($_GET['catId']) && ctype_digit((string) $_GET['catId']) ? (int) $_GET['catId'] : null;
$search = trim((string) ($_GET['search'] ?? ''));

$catName = 'All Inventories';
$whereClauses = [];
$params = [];

if ($catId !== null) {
    $catRow = $db->fetchOne('SELECT id, name FROM categories WHERE id = ?', [$catId]);
    if ($catRow !== null) {
        $catName = (string) $catRow['name'];
        $whereClauses[] = 'i.catId = ?';
        $params[] = $catId;
    }
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $whereClauses[] = '(i.name LIKE ? OR i.company LIKE ? OR i.supplier LIKE ? OR i.description LIKE ?)';
    array_push($params, $like, $like, $like, $like);
    $catName .= ' (Search: ' . $search . ')';
}

$sql = 'SELECT i.*, c.name AS category_name
        FROM inventeries i
        LEFT JOIN categories c ON c.id = i.catId';
if (!empty($whereClauses)) {
    $sql .= ' WHERE ' . implode(' AND ', $whereClauses);
}
$sql .= ' ORDER BY i.id DESC';

$items = $db->fetchAll($sql, $params);
$selectedIds = array_map('intval', array_column($_SESSION['bill'] ?? [], 'id'));

renderAppHeader('inventeries', $user, ['datatables' => true]);
include __DIR__ . '/assets/bill.php';
?>
<div class="content">
    <ol class="breadcrumb">
        <li><a href="index.php"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active"><?php echo e($catName); ?></li>
    </ol>

    <div class="row" style="margin-bottom: 12px;">
        <div class="col-sm-8">
            <form method="GET" action="inventeries.php" class="form-inline">
                <?php if ($catId !== null): ?>
                    <input type="hidden" name="catId" value="<?php echo $catId; ?>">
                <?php endif; ?>
                <div class="input-group input-group-sm">
                    <input type="text" name="search" class="form-control" placeholder="Search medicine, company, supplier..." value="<?php echo e($search); ?>" style="min-width: 260px;">
                    <span class="input-group-btn">
                        <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Search</button>
                    </span>
                </div>
                <?php if ($search !== '' || $catId !== null): ?>
                    <a href="inventeries.php" class="btn btn-default btn-sm">Show All</a>
                <?php endif; ?>
            </form>
        </div>
        <div class="col-sm-4 text-right">
            <?php if (isAdmin($user)): ?>
                <a href="addnew.php" class="btn btn-success btn-sm"><i class="fa fa-plus"></i> Add New Item</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="tableBox">
        <table id="dataTable" class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Unit</th>
                    <th>Price/Unit</th>
                    <th>Stock</th>
                    <th>Supplier</th>
                    <th>Company</th>
                    <th>Bill</th>
                    <?php if (isAdmin($user)): ?>
                    <th>Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php $i = 0; foreach ($items as $row): $i++; $id = (int) $row['id']; $stock = (int) ($row['stock'] ?? 0); ?>
                <tr>
                    <td><?php echo $i; ?></td>
                    <td><?php echo e($row['name']); ?></td>
                    <td><?php echo e($row['category_name'] ?? '-'); ?></td>
                    <td><?php echo e($row['unit']); ?></td>
                    <td>Rs. <?php echo number_format((float) $row['price'], 2); ?></td>
                    <td>
                        <?php if ($stock > 0): ?>
                            <span class="label label-success"><?php echo $stock; ?></span>
                        <?php else: ?>
                            <span class="label label-danger">Out of stock</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo e($row['supplier']); ?></td>
                    <td><?php echo e($row['company']); ?></td>
                    <td id="selection<?php echo $i; ?>" class="text-center">
                        <?php if ($stock <= 0): ?>
                            <span class="text-muted">Unavailable</span>
                        <?php elseif (in_array($id, $selectedIds, true)): ?>
                            <span class="label label-info">Selected</span>
                        <?php else: ?>
                            <button type="button" class="btn btn-primary btn-xs" onclick="addInBill(<?php echo $id; ?>, <?php echo $i; ?>)">Select</button>
                        <?php endif; ?>
                    </td>
                    <?php if (isAdmin($user)): ?>
                    <td class="text-center">
                        <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('Delete this medicine item?');">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="item" value="<?php echo $id; ?>">
                            <input type="hidden" name="return_to" value="<?php echo e($catId !== null ? 'inventeries.php?catId=' . $catId : 'inventeries.php'); ?>">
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

<script type="text/javascript">
var CSRF_TOKEN = <?php echo json_encode(csrfToken()); ?>;
function addInBill(id, place) {
    $.post('called.php?q=addtobill', {
        id: id,
        csrf_token: CSRF_TOKEN
    }, function (res) {
        if (res && res.ok) {
            $("#bill").fadeIn();
            $("#counter").val(res.count);
            $("#navBillCount").text(res.count);
            $("#selection" + place).html('<span class="label label-info">Selected</span>');
        } else {
            alert((res && res.error) ? res.error : 'Could not add item to bill.');
        }
    }, 'json').fail(function (xhr) {
        var msg = 'Could not add item to bill.';
        if (xhr.responseJSON && xhr.responseJSON.error) {
            msg = xhr.responseJSON.error;
        }
        alert(msg);
    });
}
</script>
<?php renderAppFooter(true); ?>
