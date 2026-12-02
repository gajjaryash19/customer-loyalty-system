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

?>

<?php ui_head("Coupon Validation"); ?>
<?php ui_nav("admin", "validate"); ?>

<div class="page-head">
    <div>
        <h2>Coupon Validation</h2>
        <p class="page-sub">Welcome, <?php echo htmlspecialchars($_SESSION["user_name"], ENT_QUOTES, "UTF-8"); ?></p>
    </div>
</div>

<div class="card form-card">
    <h3 class="card-title">Search Coupon</h3>
    <form method="GET" action="">
        <div class="field">
            <label for="coupon_code">Coupon Code</label>
            <div class="actions">
                <input type="text" id="coupon_code" name="coupon_code" value="<?php echo htmlspecialchars($searchCode, ENT_QUOTES, "UTF-8"); ?>" placeholder="e.g. CPN-XXXXXXXX" style="flex: 1;" required autofocus>
                <button type="submit" class="btn btn-primary">Search</button>
            </div>
        </div>
    </form>

    <?php if ($message !== ""): ?>
        <div class="alert alert-success mt-2"><?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?></div>
    <?php endif; ?>

    <?php if ($searchCode !== "" && !$couponDetails): ?>
        <div class="alert alert-error mt-2">Coupon not found.</div>
    <?php endif; ?>

    <?php if ($couponDetails): ?>
        <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <code style="font-size: 1.05rem; font-weight: 700;"><?php echo htmlspecialchars($couponDetails["coupon_code"], ENT_QUOTES, "UTF-8"); ?></code>
                <span class="badge <?php echo $couponDetails["status"] === "issued" ? "badge-green" : "badge-muted"; ?>">
                    <?php echo htmlspecialchars($couponDetails["status"], ENT_QUOTES, "UTF-8"); ?>
                </span>
            </div>

            <div class="table-wrap">
                <table>
                    <tbody>
                        <tr><th style="width: 170px;">Customer Name</th><td><?php echo htmlspecialchars($couponDetails["customer_name"], ENT_QUOTES, "UTF-8"); ?></td></tr>
                        <tr><th>Customer Email</th><td><?php echo htmlspecialchars($couponDetails["customer_email"], ENT_QUOTES, "UTF-8"); ?></td></tr>
                        <tr><th>Reward</th><td><strong><?php echo htmlspecialchars($couponDetails["reward_name"], ENT_QUOTES, "UTF-8"); ?></strong></td></tr>
                        <tr><th>Discount Amount</th><td>INR <?php echo htmlspecialchars($couponDetails["discount_amount"], ENT_QUOTES, "UTF-8"); ?></td></tr>
                        <tr><th>Points Spent</th><td><?php echo (int)$couponDetails["points_spent"]; ?> pts</td></tr>
                        <tr><th>Creation Date</th><td><?php echo htmlspecialchars($couponDetails["created_at"], ENT_QUOTES, "UTF-8"); ?></td></tr>
                        <tr><th>Redemption Date</th><td><?php echo htmlspecialchars($couponDetails["redeemed_at"] ?? "Not redeemed", ENT_QUOTES, "UTF-8"); ?></td></tr>
                    </tbody>
                </table>
            </div>

            <?php if ($couponDetails["status"] === "issued"): ?>
                <form method="POST" action="" class="mt-2">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">
                    <input type="hidden" name="redemption_id" value="<?php echo (int)$couponDetails["id"]; ?>">
                    <input type="hidden" name="search_code" value="<?php echo htmlspecialchars($searchCode, ENT_QUOTES, "UTF-8"); ?>">
                    <button type="submit" class="btn btn-primary">Validate and Redeem Coupon</button>
                </form>
            <?php else: ?>
                <div class="alert alert-warn mt-2" style="margin-bottom: 0;">This coupon has already been redeemed.</div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php ui_footer(); ?>