<?php
declare(strict_types=1);

$billItems = $_SESSION['bill'] ?? [];
$billCount = 0;
foreach ($billItems as $bItem) {
    $billCount += (int) ($bItem['qty'] ?? 1);
}
$display = (count($billItems) === 0) ? 'display:none;' : '';
?>
<div class="well well-sm" id="bill" style="position: fixed; right: 20px; top: 58px; z-index: 950; min-width: 265px; box-shadow: 0 2px 10px rgba(0,0,0,0.2); <?php echo $display; ?>">
    <span class="badge">
        <input type="text" id="counter" value="<?php echo count($billItems); ?>" readonly style="width: 33px; color: black; padding: 2px; border-radius: 5px; text-align: center; border: none; background: #fff;">
    </span>
    item(s) selected
    <a href="billing.php" class="btn btn-primary btn-xs">View Bill</a>
    <form method="POST" action="clear.php" style="display:inline;">
        <?php echo csrfField(); ?>
        <input type="hidden" name="return_to" value="<?php echo e(basename($_SERVER['PHP_SELF'] ?? 'inventeries.php')); ?>">
        <button type="submit" class="btn btn-danger btn-xs">Clear</button>
    </form>
</div>
