<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";

// Aggregate live operational metrics from the 7-table schema.
$productStats = $pdo->query(
    "SELECT
        COUNT(*) AS total_products,
        COUNT(CASE WHEN status = 'active' THEN 1 END) AS active_products
     FROM products"
)->fetch() ?: ["total_products" => 0, "active_products" => 0];

$codeStats = $pdo->query(
    "SELECT
        COUNT(*) AS total_codes,
        COUNT(CASE WHEN status = 'redeemed' THEN 1 END) AS redeemed_codes
     FROM product_codes"
)->fetch() ?: ["total_codes" => 0, "redeemed_codes" => 0];

$batchCount = (int)($pdo->query("SELECT COUNT(*) AS c FROM code_batches")->fetch()["c"] ?? 0);

$rewardStats = $pdo->query(
    "SELECT
        COUNT(*) AS total_rewards,
        COUNT(CASE WHEN status = 'active' THEN 1 END) AS active_rewards
     FROM rewards"
)->fetch() ?: ["total_rewards" => 0, "active_rewards" => 0];

$couponStats = $pdo->query(
    "SELECT
        COUNT(CASE WHEN status = 'issued' THEN 1 END) AS issued_coupons,
        COUNT(CASE WHEN status = 'redeemed' THEN 1 END) AS redeemed_coupons
     FROM reward_redemptions"
)->fetch() ?: ["issued_coupons" => 0, "redeemed_coupons" => 0];

$totalProducts = (int)$productStats["total_products"];
$activeProducts = (int)$productStats["active_products"];
$totalCodes = (int)$codeStats["total_codes"];
$redeemedCodes = (int)$codeStats["redeemed_codes"];
$codeRedemptionPct = $totalCodes > 0 ? (int)round(($redeemedCodes / $totalCodes) * 100) : 0;

$totalRewards = (int)$rewardStats["total_rewards"];
$activeRewards = (int)$rewardStats["active_rewards"];
$issuedCoupons = (int)$couponStats["issued_coupons"];
$redeemedCoupons = (int)$couponStats["redeemed_coupons"];
$totalCoupons = $issuedCoupons + $redeemedCoupons;
$couponPct = $totalCoupons > 0 ? (int)round(($redeemedCoupons / $totalCoupons) * 100) : 0;

// Recent code batches with redeemed progress.
$recentBatches = $pdo->query(
    "SELECT
        cb.id,
        cb.points_per_code,
        cb.quantity_generated,
        cb.created_at,
        p.name AS product_name,
        COUNT(CASE WHEN pc.status = 'redeemed' THEN 1 END) AS redeemed_count
     FROM code_batches cb
     INNER JOIN products p ON cb.product_id = p.id
     LEFT JOIN product_codes pc ON pc.batch_id = cb.id
     GROUP BY cb.id, cb.points_per_code, cb.quantity_generated, cb.created_at, p.name
     ORDER BY cb.id DESC
     LIMIT 5"
)->fetchAll();

// Recent customer coupons.
$recentCoupons = $pdo->query(
    "SELECT
        rr.coupon_code,
        rr.discount_amount,
        rr.status,
        rr.created_at,
        u.name AS customer_name,
        r.name AS reward_name
     FROM reward_redemptions rr
     INNER JOIN users u ON rr.user_id = u.id
     INNER JOIN rewards r ON rr.reward_id = r.id
     ORDER BY rr.id DESC
     LIMIT 5"
)->fetchAll();

?>

<?php ui_head("Admin Dashboard"); ?>
<?php ui_nav("admin", "dashboard"); ?>

<div class="page-head">
    <div>
        <div class="page-kicker">Administration</div>
        <h2>Dashboard</h2>
        <p class="page-sub">Signed in as <?php echo htmlspecialchars($_SESSION["user_name"], ENT_QUOTES, "UTF-8"); ?>.</p>
    </div>
    <div class="page-actions">
        <a href="generate-codes.php" class="btn btn-primary">Generate Codes</a>
        <a href="validate-coupon.php" class="btn btn-outline">Validate Coupon</a>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 1.35rem;">
    <div class="stat-card">
        <span class="stat-label">Active Products</span>
        <span class="stat-value"><?php echo number_format($activeProducts); ?></span>
        <div class="stat-meta">of <?php echo number_format($totalProducts); ?> total products</div>
        <div class="stat-bar">
            <div class="stat-bar-fill" style="width: <?php echo $totalProducts > 0 ? (int)round(($activeProducts / $totalProducts) * 100) : 0; ?>%;"></div>
        </div>
    </div>

    <div class="stat-card">
        <span class="stat-label">Product Codes</span>
        <span class="stat-value accent"><?php echo number_format($totalCodes); ?></span>
        <div class="stat-meta"><?php echo number_format($redeemedCodes); ?> redeemed (<?php echo $codeRedemptionPct; ?>%) across <?php echo number_format($batchCount); ?> batches</div>
        <div class="stat-bar">
            <div class="stat-bar-fill emerald" style="width: <?php echo $codeRedemptionPct; ?>%;"></div>
        </div>
    </div>

    <div class="stat-card">
        <span class="stat-label">Active Rewards</span>
        <span class="stat-value"><?php echo number_format($activeRewards); ?></span>
        <div class="stat-meta">of <?php echo number_format($totalRewards); ?> configured rewards</div>
        <div class="stat-bar">
            <div class="stat-bar-fill" style="width: <?php echo $totalRewards > 0 ? (int)round(($activeRewards / $totalRewards) * 100) : 0; ?>%;"></div>
        </div>
    </div>

    <div class="stat-card">
        <span class="stat-label">Issued Coupons</span>
        <span class="stat-value"><?php echo number_format($issuedCoupons); ?></span>
        <div class="stat-meta">pending checkout &middot; <?php echo number_format($redeemedCoupons); ?> redeemed</div>
        <div class="stat-bar">
            <div class="stat-bar-fill amber" style="width: <?php echo $couponPct; ?>%;"></div>
        </div>
    </div>
</div>

<div class="section-title">Workspaces</div>

<div class="grid-2" style="margin-bottom: 1.35rem;">
    <div class="card card-interactive module-card">
        <div>
            <div class="module-head">
                <span class="module-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                        <line x1="12" y1="22.08" x2="12" y2="12"></line>
                    </svg>
                </span>
                <span class="badge badge-muted">Catalog</span>
            </div>
            <h3 class="card-title">Manage Products</h3>
            <p class="muted">Create, edit, and toggle loyalty-eligible products and their points-per-box values.</p>
        </div>
        <div class="module-foot">
            <a href="add-product.php" class="btn btn-outline btn-sm">+ Add Product</a>
            <a href="products.php" class="btn btn-primary btn-sm">Open Products &rarr;</a>
        </div>
    </div>

    <div class="card card-interactive module-card">
        <div>
            <div class="module-head">
                <span class="module-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="7"></rect>
                        <rect x="14" y="3" width="7" height="7"></rect>
                        <rect x="14" y="14" width="7" height="7"></rect>
                        <rect x="3" y="14" width="7" height="7"></rect>
                    </svg>
                </span>
                <span class="badge badge-muted">Distribution</span>
            </div>
            <h3 class="card-title">Generate Product Codes</h3>
            <p class="muted">Generate batches of unique 32-hex codes and download private CSV exports.</p>
        </div>
        <div class="module-foot">
            <span class="muted mono" style="font-size: 0.78rem;"><?php echo number_format($batchCount); ?> batches</span>
            <a href="generate-codes.php" class="btn btn-primary btn-sm">Generate Codes &rarr;</a>
        </div>
    </div>

    <div class="card card-interactive module-card">
        <div>
            <div class="module-head">
                <span class="module-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 12v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8"></path>
                        <rect x="2" y="7" width="20" height="5" rx="1"></rect>
                        <line x1="12" y1="22" x2="12" y2="7"></line>
                        <path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"></path>
                        <path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"></path>
                    </svg>
                </span>
                <span class="badge badge-muted">Incentives</span>
            </div>
            <h3 class="card-title">Manage Rewards</h3>
            <p class="muted">Configure fixed INR discount rewards, point thresholds, and active availability.</p>
        </div>
        <div class="module-foot">
            <a href="add-reward.php" class="btn btn-outline btn-sm">+ Add Reward</a>
            <a href="rewards.php" class="btn btn-outline btn-sm">Open Rewards &rarr;</a>
        </div>
    </div>

    <div class="card card-interactive module-card">
        <div>
            <div class="module-head">
                <span class="module-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        <polyline points="9 12 11 14 15 10"></polyline>
                    </svg>
                </span>
                <span class="badge badge-green"><?php echo number_format($issuedCoupons); ?> Issued</span>
            </div>
            <h3 class="card-title">Validate Customer Coupons</h3>
            <p class="muted">Look up customer coupon codes at retail checkout and mark verified coupons as redeemed.</p>
        </div>
        <div class="module-foot">
            <span class="muted mono" style="font-size: 0.78rem;"><?php echo number_format($redeemedCoupons); ?> redeemed</span>
            <a href="validate-coupon.php" class="btn btn-outline btn-sm">Validate Coupon &rarr;</a>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head">
            <div>
                <h3 class="card-title">Recent Code Batches</h3>
                <p class="muted" style="font-size: 0.82rem; margin-top: 0.15rem;">Latest generated packaging code batches</p>
            </div>
            <a href="generate-codes.php" class="btn btn-outline btn-sm">All Batches</a>
        </div>

        <?php if (count($recentBatches) > 0): ?>
            <div class="timeline">
                <?php foreach ($recentBatches as $batch): ?>
                    <div class="timeline-item">
                        <div class="timeline-left">
                            <span class="timeline-dot earn">#<?php echo (int)$batch["id"]; ?></span>
                            <div style="min-width: 0;">
                                <div class="timeline-title">
                                    <?php echo htmlspecialchars($batch["product_name"], ENT_QUOTES, "UTF-8"); ?>
                                    &middot; <?php echo (int)$batch["quantity_generated"]; ?> codes
                                </div>
                                <div class="timeline-date">
                                    <?php echo (int)$batch["redeemed_count"]; ?>/<?php echo (int)$batch["quantity_generated"]; ?> redeemed
                                    &middot; <?php echo (int)$batch["points_per_code"]; ?> pts/box
                                </div>
                            </div>
                        </div>
                        <a href="download-codes.php?batch_id=<?php echo (int)$batch["id"]; ?>" class="btn btn-outline btn-sm">CSV</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No code batches generated yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h3 class="card-title">Recent Customer Coupons</h3>
                <p class="muted" style="font-size: 0.82rem; margin-top: 0.15rem;">Latest issued and validated coupons</p>
            </div>
            <a href="validate-coupon.php" class="btn btn-outline btn-sm">Search</a>
        </div>

        <?php if (count($recentCoupons) > 0): ?>
            <div class="timeline">
                <?php foreach ($recentCoupons as $cp): ?>
                    <?php $isIssued = $cp["status"] === "issued"; ?>
                    <div class="timeline-item">
                        <div class="timeline-left">
                            <span class="timeline-dot <?php echo $isIssued ? "earn" : "spend"; ?>">
                                <?php echo $isIssued ? "&#10003;" : "&bull;"; ?>
                            </span>
                            <div style="min-width: 0;">
                                <div class="timeline-title">
                                    <?php echo htmlspecialchars($cp["customer_name"], ENT_QUOTES, "UTF-8"); ?>
                                    &middot; INR <?php echo htmlspecialchars($cp["discount_amount"], ENT_QUOTES, "UTF-8"); ?>
                                </div>
                                <div class="timeline-date">
                                    <?php echo htmlspecialchars($cp["reward_name"], ENT_QUOTES, "UTF-8"); ?>
                                    &middot; <?php echo htmlspecialchars($cp["status"], ENT_QUOTES, "UTF-8"); ?>
                                </div>
                            </div>
                        </div>
                        <a href="validate-coupon.php?coupon_code=<?php echo urlencode($cp["coupon_code"]); ?>" class="btn btn-outline btn-sm">Inspect</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No coupons have been issued yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php ui_footer(); ?>
