<?php

require_once "../includes/auth.php";
require_role("customer");

require_once "../config/database.php";

$userId = (int)$_SESSION["user_id"];

// Aggregate customer points ledger summary.
$summaryStmt = $pdo->prepare(
    "SELECT
        COALESCE(SUM(points_change), 0) AS balance,
        COALESCE(SUM(CASE WHEN points_change > 0 THEN points_change ELSE 0 END), 0) AS total_earned,
        COALESCE(SUM(CASE WHEN points_change < 0 THEN -points_change ELSE 0 END), 0) AS total_spent,
        COUNT(CASE WHEN product_code_id IS NOT NULL THEN 1 END) AS codes_redeemed
     FROM point_transactions
     WHERE user_id = :user_id"
);
$summaryStmt->execute([":user_id" => $userId]);
$summary = $summaryStmt->fetch() ?: [
    "balance" => 0,
    "total_earned" => 0,
    "total_spent" => 0,
    "codes_redeemed" => 0
];

$balance = (int)$summary["balance"];
$totalEarned = (int)$summary["total_earned"];
$totalSpent = (int)$summary["total_spent"];
$codesRedeemed = (int)$summary["codes_redeemed"];

// Coupon status summary.
$couponCountStmt = $pdo->prepare(
    "SELECT
        COUNT(CASE WHEN status = 'issued' THEN 1 END) AS issued_count,
        COUNT(CASE WHEN status = 'redeemed' THEN 1 END) AS redeemed_count
     FROM reward_redemptions
     WHERE user_id = :user_id"
);
$couponCountStmt->execute([":user_id" => $userId]);
$couponCounts = $couponCountStmt->fetch() ?: ["issued_count" => 0, "redeemed_count" => 0];
$issuedCouponsCount = (int)$couponCounts["issued_count"];
$redeemedCouponsCount = (int)$couponCounts["redeemed_count"];

// Ready-to-use issued coupons (up to 3).
$issuedStmt = $pdo->prepare(
    "SELECT
        rr.coupon_code,
        rr.discount_amount,
        rr.points_spent,
        rr.created_at,
        r.name AS reward_name,
        r.currency_code
     FROM reward_redemptions rr
     INNER JOIN rewards r ON rr.reward_id = r.id
     WHERE rr.user_id = :user_id
       AND rr.status = 'issued'
     ORDER BY rr.id DESC
     LIMIT 3"
);
$issuedStmt->execute([":user_id" => $userId]);
$issuedCoupons = $issuedStmt->fetchAll();

// Active rewards and next milestone calculation.
$rewardsStmt = $pdo->query(
    "SELECT id, name, points_required, discount_amount, currency_code
     FROM rewards
     WHERE status = 'active'
     ORDER BY points_required ASC"
);
$activeRewards = $rewardsStmt->fetchAll();

$nextReward = null;
$unlockableCount = 0;
foreach ($activeRewards as $rw) {
    if ($balance >= (int)$rw["points_required"]) {
        $unlockableCount++;
    } elseif ($nextReward === null) {
        $nextReward = $rw;
    }
}

$progressPct = 100;
$progressCaption = "All active rewards unlocked";
if ($nextReward !== null) {
    $req = max(1, (int)$nextReward["points_required"]);
    $progressPct = (int)min(100, round(($balance / $req) * 100));
    $needed = max(0, $req - $balance);
    $progressCaption = number_format($needed) . " pts to unlock " . $nextReward["name"];
} elseif (count($activeRewards) === 0) {
    $progressPct = 0;
    $progressCaption = "No active rewards available";
}

// Recent point ledger entries.
$activityStmt = $pdo->prepare(
    "SELECT
        pt.id,
        pt.points_change,
        pt.created_at,
        p.name AS product_name,
        r.name AS reward_name
     FROM point_transactions pt
     LEFT JOIN product_codes pc ON pt.product_code_id = pc.id
     LEFT JOIN code_batches cb ON pc.batch_id = cb.id
     LEFT JOIN products p ON cb.product_id = p.id
     LEFT JOIN reward_redemptions rr ON pt.reward_redemption_id = rr.id
     LEFT JOIN rewards r ON rr.reward_id = r.id
     WHERE pt.user_id = :user_id
     ORDER BY pt.id DESC
     LIMIT 6"
);
$activityStmt->execute([":user_id" => $userId]);
$recentActivity = $activityStmt->fetchAll();

?>

<?php ui_head("Customer Dashboard"); ?>
<?php ui_nav("customer", "dashboard", ["balance" => $balance]); ?>

<div class="page-head">
    <div>
        <div class="page-kicker">Customer Portal</div>
        <h2>Overview</h2>
        <p class="page-sub">Welcome back, <?php echo htmlspecialchars($_SESSION["user_name"], ENT_QUOTES, "UTF-8"); ?>.</p>
    </div>
    <div class="page-actions">
        <a href="redeem-code.php" class="btn btn-primary">Redeem Code</a>
        <a href="rewards.php" class="btn btn-outline">Rewards Catalog</a>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 1.35rem;">
    <div class="stat-card">
        <span class="stat-label">Available Balance</span>
        <span class="stat-value accent"><?php echo number_format($balance); ?> pts</span>
        <div class="stat-meta"><?php echo htmlspecialchars($progressCaption, ENT_QUOTES, "UTF-8"); ?></div>
        <div class="stat-bar">
            <div class="stat-bar-fill emerald" style="width: <?php echo $progressPct; ?>%;"></div>
        </div>
    </div>

    <div class="stat-card">
        <span class="stat-label">Total Earned</span>
        <span class="stat-value"><?php echo number_format($totalEarned); ?> pts</span>
        <div class="stat-meta">From <?php echo number_format($codesRedeemed); ?> redeemed code<?php echo $codesRedeemed === 1 ? "" : "s"; ?></div>
    </div>

    <div class="stat-card">
        <span class="stat-label">Points Spent</span>
        <span class="stat-value"><?php echo number_format($totalSpent); ?> pts</span>
        <div class="stat-meta"><?php echo number_format($redeemedCouponsCount); ?> coupon<?php echo $redeemedCouponsCount === 1 ? "" : "s"; ?> used at checkout</div>
    </div>

    <div class="stat-card">
        <span class="stat-label">Issued Coupons</span>
        <span class="stat-value"><?php echo number_format($issuedCouponsCount); ?></span>
        <div class="stat-meta"><?php echo $unlockableCount; ?> reward<?php echo $unlockableCount === 1 ? "" : "s"; ?> currently unlockable</div>
    </div>
</div>

<div class="grid-2" style="margin-bottom: 1.35rem;">
    <div class="card card-interactive module-card">
        <div>
            <div class="module-head">
                <span class="module-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                        <line x1="7" y1="9" x2="17" y2="9"></line>
                        <line x1="7" y1="13" x2="13" y2="13"></line>
                    </svg>
                </span>
                <span class="badge badge-muted">Earn Points</span>
            </div>
            <h3 class="card-title">Redeem Product Code</h3>
            <p class="muted">Enter the 32-character code from your purchased product packaging to credit points to your balance.</p>
        </div>
        <div class="module-foot">
            <span class="muted" style="font-size: 0.8rem;"><?php echo number_format($codesRedeemed); ?> claimed</span>
            <a href="redeem-code.php" class="btn btn-primary btn-sm">Redeem Code &rarr;</a>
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
                <span class="badge badge-green"><?php echo count($activeRewards); ?> Active</span>
            </div>
            <h3 class="card-title">Rewards Catalog</h3>
            <p class="muted">Browse fixed INR discount vouchers, spend your points balance, and manage issued checkout coupons.</p>
        </div>
        <div class="module-foot">
            <span class="muted" style="font-size: 0.8rem;"><?php echo $unlockableCount; ?> unlocked</span>
            <a href="rewards.php" class="btn btn-outline btn-sm">View Rewards &rarr;</a>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head">
            <div>
                <h3 class="card-title">Active Coupons</h3>
                <p class="muted" style="font-size: 0.82rem; margin-top: 0.15rem;">Issued vouchers ready for checkout validation</p>
            </div>
            <a href="rewards.php" class="btn btn-outline btn-sm">View All</a>
        </div>

        <?php if (count($issuedCoupons) > 0): ?>
            <div class="timeline">
                <?php foreach ($issuedCoupons as $coupon): ?>
                    <div class="timeline-item">
                        <div class="timeline-left">
                            <span class="timeline-dot earn" aria-hidden="true">&#10003;</span>
                            <div style="min-width: 0;">
                                <div class="timeline-title">
                                    <?php echo htmlspecialchars($coupon["reward_name"], ENT_QUOTES, "UTF-8"); ?>
                                    &middot; <?php echo htmlspecialchars($coupon["currency_code"], ENT_QUOTES, "UTF-8"); ?>
                                    <?php echo htmlspecialchars($coupon["discount_amount"], ENT_QUOTES, "UTF-8"); ?>
                                </div>
                                <div class="timeline-date">
                                    <code><?php echo htmlspecialchars(substr($coupon["coupon_code"], 0, 12) . "..." . substr($coupon["coupon_code"], -6), ENT_QUOTES, "UTF-8"); ?></code>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="copy-btn" data-copy="<?php echo htmlspecialchars($coupon["coupon_code"], ENT_QUOTES, "UTF-8"); ?>">
                            <span data-copy-label>Copy</span>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No active issued coupons yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h3 class="card-title">Recent Ledger Activity</h3>
                <p class="muted" style="font-size: 0.82rem; margin-top: 0.15rem;">Latest point credits and redemptions</p>
            </div>
            <span class="badge badge-muted">Latest <?php echo count($recentActivity); ?></span>
        </div>

        <?php if (count($recentActivity) > 0): ?>
            <div class="timeline">
                <?php foreach ($recentActivity as $item): ?>
                    <?php
                    $pts = (int)$item["points_change"];
                    $isEarn = $pts >= 0;
                    $title = $isEarn
                        ? ("Code Redeemed" . ($item["product_name"] ? " — " . $item["product_name"] : ""))
                        : ("Reward Claimed" . ($item["reward_name"] ? " — " . $item["reward_name"] : ""));
                    ?>
                    <div class="timeline-item">
                        <div class="timeline-left">
                            <span class="timeline-dot <?php echo $isEarn ? "earn" : "spend"; ?>" aria-hidden="true">
                                <?php echo $isEarn ? "+" : "&minus;"; ?>
                            </span>
                            <div style="min-width: 0;">
                                <div class="timeline-title"><?php echo htmlspecialchars($title, ENT_QUOTES, "UTF-8"); ?></div>
                                <div class="timeline-date"><?php echo htmlspecialchars($item["created_at"], ENT_QUOTES, "UTF-8"); ?></div>
                            </div>
                        </div>
                        <span class="timeline-pts <?php echo $isEarn ? "earn" : "spend"; ?>">
                            <?php echo ($isEarn ? "+" : "") . number_format($pts); ?> pts
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No point transactions recorded yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php ui_footer(); ?>
