<?php

require_once "../includes/auth.php";

// Only customers can access this page.
require_role("customer");

?>

<?php ui_head("Customer Dashboard"); ?>
<?php ui_nav("customer", "dashboard"); ?>

<div class="page-head">
    <div>
        <h2>Customer Dashboard</h2>
        <p class="page-sub">Welcome, <?php echo htmlspecialchars($_SESSION["user_name"], ENT_QUOTES, "UTF-8"); ?> &middot; Role: Customer</p>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <span class="stat-label">Earn Points</span>
        <h3 class="card-title">Redeem Product Code</h3>
        <p class="muted">Enter the unique loyalty code from your purchased product to credit points to your balance.</p>
        <a href="redeem-code.php" class="btn btn-primary mt-2">Redeem Product Code &rarr;</a>
    </div>

    <div class="card">
        <span class="stat-label">Spend Points</span>
        <h3 class="card-title">Rewards Catalog</h3>
        <p class="muted">Browse active rewards, spend your points, and generate discount coupons for checkout.</p>
        <a href="rewards.php" class="btn btn-outline mt-2">View &amp; Redeem Rewards &rarr;</a>
    </div>
</div>

<?php ui_footer(); ?>