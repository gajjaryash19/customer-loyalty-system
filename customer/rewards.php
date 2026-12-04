<?php

require_once "../includes/auth.php";
require_role("customer");

require_once "../config/database.php";

class RewardRedemptionException extends RuntimeException {}

$message = "";
$messageType = "";
$successCoupon = "";


// Handle reward redemption.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf_token();

    // Only accept the reward ID from the browser.
    $rewardId = filter_var(
        $_POST["reward_id"] ?? "",
        FILTER_VALIDATE_INT
    );

    if (!$rewardId || $rewardId < 1) {

        $message = "Please select a valid reward.";
        $messageType = "error";
    } else {

        try {

            $pdo->beginTransaction();

            $userId = (int)$_SESSION["user_id"];


            // 1. Lock the customer row.
            // This serializes point-changing transactions for this customer.
            $userQuery = $pdo->prepare(
                "SELECT id
                 FROM users
                 WHERE id = :user_id
                   AND role = 'customer'
                 FOR UPDATE"
            );

            $userQuery->execute([
                ":user_id" => $userId
            ]);

            if (!$userQuery->fetch()) {
                throw new RewardRedemptionException(
                    "Customer account could not be verified."
                );
            }


            // 2. Find and lock the selected active reward.
            $rewardQuery = $pdo->prepare(
                "SELECT
                    id,
                    name,
                    points_required,
                    discount_amount
                 FROM rewards
                 WHERE id = :reward_id
                   AND status = 'active'
                 FOR UPDATE"
            );

            $rewardQuery->execute([
                ":reward_id" => $rewardId
            ]);

            $reward = $rewardQuery->fetch();

            if (!$reward) {
                throw new RewardRedemptionException(
                    "This reward does not exist or is currently inactive."
                );
            }


            // 3. Calculate the customer's current points balance.
            // Do not use a balance supplied by the browser.
            $balanceQuery = $pdo->prepare(
                "SELECT COALESCE(SUM(points_change), 0) AS balance
                 FROM point_transactions
                 WHERE user_id = :user_id"
            );

            $balanceQuery->execute([
                ":user_id" => $userId
            ]);

            $balance = (int)$balanceQuery->fetch()["balance"];


            // Use the current values from the locked reward row.
            $pointsRequired = (int)$reward["points_required"];
            $discountAmount = $reward["discount_amount"];

            if ($pointsRequired <= 0 || (float)$discountAmount <= 0) {
                throw new RewardRedemptionException(
                    "The reward details are invalid."
                );
            }


            // 4. Check whether the customer has enough points.
            if ($balance < $pointsRequired) {
                throw new RewardRedemptionException(
                    "You do not have enough points to redeem this reward."
                );
            }


            // 5. Generate a secure coupon code.
            // 16 random bytes provide 128 bits of randomness.
            $couponCode = strtoupper(bin2hex(random_bytes(16)));


            // 6. Insert the reward redemption.
            // Points and discount are snapshots of the current reward.
            $redemptionQuery = $pdo->prepare(
                "INSERT INTO reward_redemptions
                 (
                    user_id,
                    reward_id,
                    points_spent,
                    discount_amount,
                    coupon_code,
                    status
                 )
                 VALUES
                 (
                    :user_id,
                    :reward_id,
                    :points_spent,
                    :discount_amount,
                    :coupon_code,
                    'issued'
                 )"
            );

            $redemptionQuery->execute([
                ":user_id" => $userId,
                ":reward_id" => (int)$reward["id"],
                ":points_spent" => $pointsRequired,
                ":discount_amount" => $discountAmount,
                ":coupon_code" => $couponCode
            ]);

            $redemptionId = (int)$pdo->lastInsertId();


            // 7. Insert the corresponding negative points transaction.
            $transactionQuery = $pdo->prepare(
                "INSERT INTO point_transactions
                 (
                    user_id,
                    product_code_id,
                    reward_redemption_id,
                    points_change
                 )
                 VALUES
                 (
                    :user_id,
                    NULL,
                    :redemption_id,
                    :points_change
                 )"
            );

            $transactionQuery->execute([
                ":user_id" => $userId,
                ":redemption_id" => $redemptionId,
                ":points_change" => -$pointsRequired
            ]);


            // 8. Commit both inserts together.
            $pdo->commit();


            // Save the result for display after redirect.
            $_SESSION["reward_flash"] = [
                "message" => "Reward redeemed successfully!",
                "coupon" => $couponCode,
                "type" => "success"
            ];

            // Prevent accidental form resubmission.
            header("Location: rewards.php");
            exit;
        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e instanceof RewardRedemptionException) {

                // Expected validation error.
                $message = $e->getMessage();
            } else {

                // Database or unexpected application error.
                error_log(
                    "Reward redemption failed: " . $e->getMessage()
                );

                // Never expose internal error details to customers.
                $message = "Reward redemption failed. Please try again.";
            }

            $messageType = "error";
        }
    }
}


// Display success message after redirect.
if (isset($_SESSION["reward_flash"])) {

    $message = $_SESSION["reward_flash"]["message"];
    $successCoupon = $_SESSION["reward_flash"]["coupon"];
    $messageType = $_SESSION["reward_flash"]["type"];

    unset($_SESSION["reward_flash"]);
}


// 9. Calculate the current points balance.
$balanceQuery = $pdo->prepare(
    "SELECT COALESCE(SUM(points_change), 0) AS balance
     FROM point_transactions
     WHERE user_id = :user_id"
);

$balanceQuery->execute([
    ":user_id" => (int)$_SESSION["user_id"]
]);

$balance = (int)$balanceQuery->fetch()["balance"];


// 10. Fetch all active rewards.
$rewardListQuery = $pdo->query(
    "SELECT
        id,
        name,
        description,
        points_required,
        discount_amount,
        currency_code
     FROM rewards
     WHERE status = 'active'
     ORDER BY points_required ASC"
);

$rewards = $rewardListQuery->fetchAll();


// 11. Fetch this customer's redemption history.
$historyQuery = $pdo->prepare(
    "SELECT
        rr.id,
        rr.points_spent,
        rr.discount_amount,
        rr.coupon_code,
        rr.status,
        rr.created_at,
        rr.redeemed_at,
        r.name AS reward_name
     FROM reward_redemptions rr
     INNER JOIN rewards r
        ON rr.reward_id = r.id
     WHERE rr.user_id = :user_id
     ORDER BY rr.id DESC"
);

$historyQuery->execute([
    ":user_id" => (int)$_SESSION["user_id"]
]);

$redemptions = $historyQuery->fetchAll();

?>

<?php ui_head("Rewards Catalog"); ?>
<?php ui_nav("customer", "rewards", ["balance" => $balance]); ?>

<div class="page-head">
    <div>
        <div class="page-kicker">Rewards &amp; Vouchers</div>
        <h2>Rewards Catalog</h2>
        <p class="page-sub">Redeem earned points for fixed INR checkout discount coupons.</p>
    </div>
    <div class="stat-card" style="padding: 0.75rem 1.15rem;">
        <span class="stat-label" style="margin-bottom: 0.2rem;">Available Points</span>
        <span class="stat-value accent" style="font-size: 1.35rem;"><?php echo number_format($balance); ?> pts</span>
    </div>
</div>

<?php if ($message !== ""): ?>
    <div class="alert <?php echo ($messageType ?? "") === "error" ? "alert-error" : "alert-success"; ?>" role="alert">
        <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
    </div>
<?php endif; ?>

<?php if ($successCoupon !== ""): ?>
    <div class="issue-banner">
        <div>
            <span class="stat-label" style="color: var(--emerald); margin-bottom: 0.25rem;">Issued Coupon Code</span>
            <div class="issue-banner-code"><?php echo htmlspecialchars($successCoupon, ENT_QUOTES, "UTF-8"); ?></div>
            <p class="muted" style="font-size: 0.82rem; margin-top: 0.25rem;">Present this code to an administrator at checkout.</p>
        </div>
        <button type="button" class="btn btn-emerald" data-copy="<?php echo htmlspecialchars($successCoupon, ENT_QUOTES, "UTF-8"); ?>">
            <span data-copy-label>Copy Code</span>
        </button>
    </div>
<?php endif; ?>

<section data-filter-scope>
    <div class="table-toolbar">
        <div class="section-title" style="margin: 0;">Available Rewards (<?php echo count($rewards); ?>)</div>
        <?php if (count($rewards) > 0): ?>
            <div class="actions">
                <div class="search-box">
                    <svg class="search-box-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="search" placeholder="Filter rewards..." data-filter-input data-shortcut-search>
                    <span class="search-kbd">/</span>
                </div>
                <button type="button" class="chip active" data-filter-chip="all">All</button>
                <button type="button" class="chip" data-filter-chip="ready">Unlocked</button>
                <button type="button" class="chip" data-filter-chip="locked">Locked</button>
            </div>
        <?php endif; ?>
    </div>

    <?php if (count($rewards) > 0): ?>
        <div class="grid-3" style="margin-bottom: 2rem;">
            <?php foreach ($rewards as $reward): ?>
                <?php
                $reqPts = (int)$reward["points_required"];
                $canRedeem = $balance >= $reqPts;
                $pct = $reqPts > 0 ? (int)min(100, round(($balance / $reqPts) * 100)) : 100;
                $filterText = strtolower($reward["name"] . " " . ($reward["description"] ?? "") . " " . $reward["discount_amount"]);
                ?>
                <div
                    class="card card-interactive reward-card"
                    data-filter-item
                    data-filter-status="<?php echo $canRedeem ? "ready" : "locked"; ?>"
                    data-filter-text="<?php echo htmlspecialchars($filterText, ENT_QUOTES, "UTF-8"); ?>"
                >
                    <div>
                        <div class="reward-value-hero">
                            <div>
                                <span class="reward-currency"><?php echo htmlspecialchars($reward["currency_code"], ENT_QUOTES, "UTF-8"); ?></span>
                                <span class="reward-amount"><?php echo htmlspecialchars($reward["discount_amount"], ENT_QUOTES, "UTF-8"); ?></span>
                            </div>
                            <span class="badge <?php echo $canRedeem ? "badge-green" : "badge-amber"; ?>">
                                <?php echo number_format($reqPts); ?> pts
                            </span>
                        </div>

                        <h4 style="margin: 0 0 0.35rem; font-size: 1rem;">
                            <?php echo htmlspecialchars($reward["name"], ENT_QUOTES, "UTF-8"); ?>
                        </h4>
                        <p class="muted" style="font-size: 0.85rem; margin: 0 0 1.15rem;">
                            <?php echo htmlspecialchars($reward["description"] ?? "Fixed checkout discount voucher.", ENT_QUOTES, "UTF-8"); ?>
                        </p>
                    </div>

                    <div>
                        <?php if ($canRedeem): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">
                                <input type="hidden" name="reward_id" value="<?php echo (int)$reward["id"]; ?>">
                                <button type="submit" class="btn btn-primary btn-block">Redeem Reward</button>
                            </form>
                        <?php else: ?>
                            <div style="margin-bottom: 0.7rem;">
                                <div style="display: flex; justify-content: space-between; font-size: 0.74rem; color: var(--muted); margin-bottom: 0.3rem;">
                                    <span>Progress</span>
                                    <span class="mono"><?php echo $pct; ?>%</span>
                                </div>
                                <div class="stat-bar" style="margin-top: 0;">
                                    <div class="stat-bar-fill amber" style="width: <?php echo $pct; ?>%;"></div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline btn-block" disabled>
                                Need <?php echo number_format($reqPts - $balance); ?> more pts
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="card empty-state" data-filter-empty style="display: none; margin-bottom: 2rem;">
            <p>No rewards match your filter.</p>
        </div>
    <?php else: ?>
        <div class="card empty-state" style="margin-bottom: 2rem;">
            <p>No active rewards are currently available.</p>
        </div>
    <?php endif; ?>
</section>

<div class="card" data-filter-scope>
    <div class="table-toolbar">
        <div>
            <h3 class="card-title">Redemption History</h3>
            <p class="muted" style="font-size: 0.82rem; margin-top: 0.15rem;">Issued coupons and checkout validation records</p>
        </div>
        <?php if (count($redemptions) > 0): ?>
            <div class="actions">
                <div class="search-box">
                    <svg class="search-box-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="search" placeholder="Search history..." data-filter-input>
                </div>
                <button type="button" class="chip active" data-filter-chip="all">All</button>
                <button type="button" class="chip" data-filter-chip="issued">Issued</button>
                <button type="button" class="chip" data-filter-chip="redeemed">Redeemed</button>
            </div>
        <?php endif; ?>
    </div>

    <?php if (count($redemptions) > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Reward</th>
                        <th>Points</th>
                        <th>Discount</th>
                        <th>Coupon Code</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Validated</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($redemptions as $redemption): ?>
                        <?php
                        $isUsed = $redemption["status"] === "redeemed" || $redemption["status"] === "used";
                        $rowText = strtolower($redemption["reward_name"] . " " . $redemption["coupon_code"] . " " . $redemption["status"]);
                        ?>
                        <tr
                            data-filter-item
                            data-filter-status="<?php echo $isUsed ? "redeemed" : "issued"; ?>"
                            data-filter-text="<?php echo htmlspecialchars($rowText, ENT_QUOTES, "UTF-8"); ?>"
                        >
                            <td><strong><?php echo htmlspecialchars($redemption["reward_name"], ENT_QUOTES, "UTF-8"); ?></strong></td>
                            <td class="mono"><?php echo number_format((int)$redemption["points_spent"]); ?> pts</td>
                            <td class="tabular"><strong>INR <?php echo htmlspecialchars($redemption["discount_amount"], ENT_QUOTES, "UTF-8"); ?></strong></td>
                            <td>
                                <div class="actions" style="flex-wrap: nowrap;">
                                    <code><?php echo htmlspecialchars($redemption["coupon_code"], ENT_QUOTES, "UTF-8"); ?></code>
                                    <button type="button" class="copy-btn" data-copy="<?php echo htmlspecialchars($redemption["coupon_code"], ENT_QUOTES, "UTF-8"); ?>">
                                        <span data-copy-label>Copy</span>
                                    </button>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?php echo $isUsed ? "badge-muted" : "badge-green"; ?>">
                                    <span class="badge-dot" aria-hidden="true"></span>
                                    <?php echo htmlspecialchars($redemption["status"], ENT_QUOTES, "UTF-8"); ?>
                                </span>
                            </td>
                            <td class="mono muted" style="font-size: 0.78rem;"><?php echo htmlspecialchars($redemption["created_at"], ENT_QUOTES, "UTF-8"); ?></td>
                            <td class="mono muted" style="font-size: 0.78rem;"><?php echo htmlspecialchars($redemption["redeemed_at"] ?? "Not redeemed", ENT_QUOTES, "UTF-8"); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="empty-state" data-filter-empty style="display: none;">
            <p>No coupons match your filter.</p>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>You have not redeemed any rewards yet.</p>
        </div>
    <?php endif; ?>
</div>

<?php ui_footer(); ?>
