<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";

// Dedicated exception for expected coupon validation errors.
class CouponValidationException extends RuntimeException {}

$message = "";
$messageType = "";
$searchCode = "";


// Handle coupon validation.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf_token();

    $searchCode = $_POST["search_code"] ?? "";

    if (!is_string($searchCode)) {
        $searchCode = "";
    }

    $searchCode = strtoupper(trim($searchCode));

    $redemptionId = filter_var(
        $_POST["redemption_id"] ?? "",
        FILTER_VALIDATE_INT
    );

    if (!$redemptionId || $redemptionId < 1) {

        $message = "Invalid coupon information.";
        $messageType = "error";
    } else {

        try {

            // 1. Start transaction.
            $pdo->beginTransaction();


            // 2. Lock the coupon row.
            $couponQuery = $pdo->prepare(
                "SELECT id, status
                 FROM reward_redemptions
                 WHERE id = :id
                 FOR UPDATE"
            );

            $couponQuery->execute([
                ":id" => $redemptionId
            ]);

            $coupon = $couponQuery->fetch();


            // 3. Check that the coupon exists.
            if (!$coupon) {
                throw new CouponValidationException(
                    "Coupon not found."
                );
            }


            // 4. Accept only coupons that are still issued.
            if ($coupon["status"] !== "issued") {
                throw new CouponValidationException(
                    "This coupon has already been redeemed or is unavailable."
                );
            }


            // 5. Update coupon status and redemption date.
            $updateQuery = $pdo->prepare(
                "UPDATE reward_redemptions
                 SET status = 'redeemed',
                     redeemed_at = CURRENT_TIMESTAMP
                 WHERE id = :id
                   AND status = 'issued'"
            );

            $updateQuery->execute([
                ":id" => $redemptionId
            ]);

            if ($updateQuery->rowCount() !== 1) {
                throw new CouponValidationException(
                    "This coupon has already been redeemed or is unavailable."
                );
            }


            // 6. Commit the transaction.
            $pdo->commit();

            $message = "Coupon successfully validated and marked as redeemed.";
            $messageType = "success";
        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e instanceof CouponValidationException) {

                $message = $e->getMessage();
            } else {

                error_log(
                    "Coupon validation failed: " . $e->getMessage()
                );

                $message = "Coupon validation failed. Please try again.";
            }

            $messageType = "error";
        }
    }
}


// Handle coupon search.
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $searchCode = $_GET["coupon_code"] ?? "";

    if (!is_string($searchCode)) {
        $searchCode = "";
    }

    $searchCode = strtoupper(trim($searchCode));
}


// Fetch coupon details if a search code was provided.
$couponDetails = null;

if ($searchCode !== "") {

    $detailsQuery = $pdo->prepare(
        "SELECT
            rr.id,
            rr.coupon_code,
            rr.points_spent,
            rr.discount_amount,
            rr.status,
            rr.created_at,
            rr.redeemed_at,
            u.name AS customer_name,
            u.email AS customer_email,
            r.name AS reward_name
         FROM reward_redemptions rr
         INNER JOIN users u
            ON rr.user_id = u.id
         INNER JOIN rewards r
            ON rr.reward_id = r.id
         WHERE rr.coupon_code = :coupon_code"
    );

    $detailsQuery->execute([
        ":coupon_code" => $searchCode
    ]);

    $couponDetails = $detailsQuery->fetch();
}

// Fetch recent coupons for quick checkout queue access.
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
     LIMIT 10"
)->fetchAll();

?>

<?php ui_head("Coupon Validation"); ?>
<?php ui_nav("admin", "validate"); ?>

<div class="page-head">
    <div>
        <div class="page-kicker">Checkout</div>
        <h2>Validate Coupon</h2>
        <p class="page-sub">Search for a customer coupon code and mark issued vouchers as redeemed.</p>
    </div>
    <div class="page-actions">
        <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
    </div>
</div>

<div class="split-layout">
    <div class="card">
        <div class="card-head">
            <div>
                <h3 class="card-title">Coupon Lookup</h3>
                <p class="muted" style="font-size: 0.82rem; margin-top: 0.15rem;">Enter or paste a 32-character coupon code</p>
            </div>
            <span class="badge badge-muted mono" id="coupon-hex-counter">0 / 32</span>
        </div>

        <form method="GET" action="">
            <div class="field">
                <label for="coupon_code">Coupon Code</label>
                <div class="actions" style="flex-wrap: nowrap;">
                    <div class="input-wrap" style="flex: 1;">
                        <input
                            type="text"
                            id="coupon_code"
                            name="coupon_code"
                            class="input-mono has-suffix"
                            value="<?php echo htmlspecialchars($searchCode, ENT_QUOTES, "UTF-8"); ?>"
                            placeholder="Paste 32-character coupon code"
                            data-hex-input="coupon-hex-counter"
                            data-shortcut-search
                            required
                            autofocus
                        >
                        <button type="button" class="input-action-btn" data-paste-target="coupon_code">Paste</button>
                    </div>
                    <button type="submit" class="btn btn-primary">Search</button>
                </div>
            </div>
        </form>

        <?php if ($message !== ""): ?>
            <div class="alert <?php echo $messageType === "error" ? "alert-error" : "alert-success"; ?> mt-2" role="alert">
                <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
            </div>
        <?php endif; ?>

        <?php if ($searchCode !== "" && !$couponDetails): ?>
            <div class="alert alert-error mt-2" role="alert">Coupon not found.</div>
        <?php endif; ?>

        <?php if ($couponDetails): ?>
            <?php $isIssued = $couponDetails["status"] === "issued"; ?>
            <div style="margin-top: 1.35rem; padding-top: 1.25rem; border-top: 1px solid var(--border);">
                <div class="card-head" style="margin-bottom: 0.9rem;">
                    <div>
                        <span class="stat-label" style="margin-bottom: 0.15rem;">Discount Value</span>
                        <span class="stat-value" style="font-size: 1.5rem;">INR <?php echo htmlspecialchars($couponDetails["discount_amount"], ENT_QUOTES, "UTF-8"); ?></span>
                    </div>
                    <span class="badge <?php echo $isIssued ? "badge-green" : "badge-muted"; ?>">
                        <span class="badge-dot" aria-hidden="true"></span>
                        <?php echo htmlspecialchars($couponDetails["status"], ENT_QUOTES, "UTF-8"); ?>
                    </span>
                </div>

                <div class="table-wrap">
                    <table>
                        <tbody>
                            <tr><th style="width: 165px;">Coupon Code</th><td><code><?php echo htmlspecialchars($couponDetails["coupon_code"], ENT_QUOTES, "UTF-8"); ?></code></td></tr>
                            <tr><th>Customer Name</th><td><strong><?php echo htmlspecialchars($couponDetails["customer_name"], ENT_QUOTES, "UTF-8"); ?></strong></td></tr>
                            <tr><th>Customer Email</th><td class="muted"><?php echo htmlspecialchars($couponDetails["customer_email"], ENT_QUOTES, "UTF-8"); ?></td></tr>
                            <tr><th>Reward</th><td><strong><?php echo htmlspecialchars($couponDetails["reward_name"], ENT_QUOTES, "UTF-8"); ?></strong></td></tr>
                            <tr><th>Points Spent</th><td class="mono"><?php echo number_format((int)$couponDetails["points_spent"]); ?> pts</td></tr>
                            <tr><th>Created At</th><td class="mono"><?php echo htmlspecialchars($couponDetails["created_at"], ENT_QUOTES, "UTF-8"); ?></td></tr>
                            <tr><th>Redeemed At</th><td class="mono"><?php echo htmlspecialchars($couponDetails["redeemed_at"] ?? "Not redeemed", ENT_QUOTES, "UTF-8"); ?></td></tr>
                        </tbody>
                    </table>
                </div>

                <?php if ($isIssued): ?>
                    <form method="POST" action="" class="mt-2">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">
                        <input type="hidden" name="redemption_id" value="<?php echo (int)$couponDetails["id"]; ?>">
                        <input type="hidden" name="search_code" value="<?php echo htmlspecialchars($searchCode, ENT_QUOTES, "UTF-8"); ?>">
                        <button type="submit" class="btn btn-emerald btn-block">Validate and Redeem Coupon</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warn mt-2" style="margin-bottom: 0;">This coupon has already been redeemed.</div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h3 class="card-title">Recent Coupons</h3>
                <p class="muted" style="font-size: 0.82rem; margin-top: 0.15rem;">Select a coupon to inspect</p>
            </div>
            <span class="badge badge-muted"><?php echo count($recentCoupons); ?></span>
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
