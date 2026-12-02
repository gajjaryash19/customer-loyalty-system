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
                throw new RuntimeException(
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
                throw new RuntimeException(
                    "The reward details are invalid."
                );
            }


            // 4. Check whether the customer has enough points.
            if ($balance < $pointsRequired) {
                throw new RuntimeException(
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

<?php ui_head("Rewards"); ?>
<?php ui_nav("customer", "rewards"); ?>

<div class="page-head">
    <div>
        <h2>Rewards Catalog</h2>
        <p class="page-sub">Welcome, <?php echo htmlspecialchars($_SESSION["user_name"], ENT_QUOTES, "UTF-8"); ?></p>
    </div>
    <div class="stat-card" style="padding: 0.75rem 1.15rem;">
        <span class="stat-label" style="margin-bottom: 0.15rem;">Points Balance</span>
        <span class="stat-value accent" style="font-size: 1.25rem;"><?php echo $balance; ?> pts</span>
    </div>
</div>

<?php if ($message !== ""): ?>
    <div class="alert <?php echo ($messageType ?? "") === "error" ? "alert-error" : "alert-success"; ?>">
        <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
    </div>
<?php endif; ?>

<?php if ($successCoupon !== ""): ?>
    <div class="card" style="border-left: 4px solid var(--emerald); margin-bottom: 1.5rem;">
        <span class="stat-label">Your New Coupon Code</span>
        <div style="font-size: 1.4rem; font-weight: 700; letter-spacing: 0.05em; color: var(--emerald);">
            <?php echo htmlspecialchars($successCoupon, ENT_QUOTES, "UTF-8"); ?>
        </div>
        <p class="muted mt-1" style="margin-bottom: 0;">Keep this coupon code for use at the retailer.</p>
    </div>
<?php endif; ?>

<h3 class="card-title">Available Rewards</h3>
<?php if (count($rewards) > 0): ?>
    <div class="grid-3" style="margin-bottom: 2rem;">
        <?php foreach ($rewards as $reward): ?>
            <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; margin-top: 0;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                        <span class="badge badge-green"><?php echo (int)$reward["points_required"]; ?> pts</span>
                        <span class="badge badge-amber">
                            <?php echo htmlspecialchars($reward["currency_code"], ENT_QUOTES, "UTF-8"); ?>
                            <?php echo htmlspecialchars($reward["discount_amount"], ENT_QUOTES, "UTF-8"); ?>
                        </span>
                    </div>
                    <h4 style="margin: 0 0 0.45rem; font-size: 1.02rem;">
                        <?php echo htmlspecialchars($reward["name"], ENT_QUOTES, "UTF-8"); ?>
                    </h4>
                    <p class="muted" style="font-size: 0.84rem; margin: 0 0 1.25rem;">
                        <?php echo htmlspecialchars($reward["description"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                    </p>
                </div>

                <?php if ($balance >= (int)$reward["points_required"]): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">
                        <input type="hidden" name="reward_id" value="<?php echo (int)$reward["id"]; ?>">
                        <button type="submit" class="btn btn-primary btn-block">Redeem Reward</button>
                    </form>
                <?php else: ?>
                    <button type="button" class="btn btn-outline btn-block" disabled style="opacity: 0.55; cursor: not-allowed;">
                        Need <?php echo (int)$reward["points_required"] - $balance; ?> more pts
                    </button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card" style="margin-bottom: 2rem;">
        <p class="muted" style="margin: 0;">No active rewards are currently available.</p>
    </div>
<?php endif; ?>

<div class="card">
    <h3 class="card-title">Your Redemption History</h3>
    <?php if (count($redemptions) > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Reward</th>
                        <th>Points Spent</th>
                        <th>Discount</th>
                        <th>Coupon Code</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Redeemed At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($redemptions as $redemption): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($redemption["reward_name"], ENT_QUOTES, "UTF-8"); ?></strong></td>
                            <td><?php echo (int)$redemption["points_spent"]; ?></td>
                            <td>INR <?php echo htmlspecialchars($redemption["discount_amount"], ENT_QUOTES, "UTF-8"); ?></td>
                            <td><code><?php echo htmlspecialchars($redemption["coupon_code"], ENT_QUOTES, "UTF-8"); ?></code></td>
                            <td>
                                <span class="badge <?php echo $redemption["status"] === "used" ? "badge-muted" : "badge-green"; ?>">
                                    <?php echo htmlspecialchars($redemption["status"], ENT_QUOTES, "UTF-8"); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($redemption["created_at"], ENT_QUOTES, "UTF-8"); ?></td>
                            <td><?php echo htmlspecialchars($redemption["redeemed_at"] ?? "Not redeemed", ENT_QUOTES, "UTF-8"); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted" style="margin: 0;">You have not redeemed any rewards yet.</p>
    <?php endif; ?>
</div>

<?php ui_footer(); ?>