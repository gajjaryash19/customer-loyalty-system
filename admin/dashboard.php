<?php

require_once "../includes/auth.php";

// Only administrators can access this page.
require_role("admin");

?>

<?php ui_head("Admin Dashboard"); ?>
<?php ui_nav("admin", "dashboard"); ?>

<div class="page-head">
    <div>
        <h2>Admin Dashboard</h2>
        <p class="page-sub">Welcome, <?php echo htmlspecialchars($_SESSION["user_name"], ENT_QUOTES, "UTF-8"); ?> &middot; Role: Administrator</p>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <span class="stat-label">Catalog</span>
        <h3 class="card-title">Manage Products</h3>
        <p class="muted">Create, edit, and activate loyalty-eligible products and their point values.</p>
        <a href="products.php" class="btn btn-primary mt-2">Open Products &rarr;</a>
    </div>

    <div class="card">
        <span class="stat-label">Distribution</span>
        <h3 class="card-title">Generate Product Codes</h3>
        <p class="muted">Generate batches of unique product codes and download CSV exports.</p>
        <a href="generate-codes.php" class="btn btn-primary mt-2">Generate Codes &rarr;</a>
    </div>

    <div class="card">
        <span class="stat-label">Incentives</span>
        <h3 class="card-title">Manage Rewards</h3>
        <p class="muted">Configure discount rewards, point thresholds, and active availability.</p>
        <a href="rewards.php" class="btn btn-outline mt-2">Open Rewards &rarr;</a>
    </div>

    <div class="card">
        <span class="stat-label">Retail Checkout</span>
        <h3 class="card-title">Validate Customer Coupons</h3>
        <p class="muted">Verify customer coupon codes at checkout and mark them as used.</p>
        <a href="validate-coupon.php" class="btn btn-outline mt-2">Validate Coupon &rarr;</a>
    </div>
</div>

<?php ui_footer(); ?>