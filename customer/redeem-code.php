<?php

require_once "../includes/auth.php";
require_role("customer");

require_once "../config/database.php";

$message = "";
$messageType = "";

// Handle code submission.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf_token();

    $enteredCode = $_POST["product_code"] ?? "";

    if (!is_string($enteredCode)) {

        $message = "Please enter a valid product code.";
        $messageType = "error";

    } else {

        // Use exactly the same normalization as code generation.
        $normalizedCode = strtoupper(trim($enteredCode));

        // Generated codes contain exactly 32 hexadecimal characters.
        if (!preg_match('/^[A-F0-9]{32}$/', $normalizedCode)) {

            $message = "Invalid product code.";
            $messageType = "error";

        } else {

            // Calculate the hash. Never store the original code.
            $codeHash = hash("sha256", $normalizedCode);

            try {

                $pdo->beginTransaction();

                $userId = (int)$_SESSION["user_id"];

                // 1. Lock the customer row.
                // This serializes point transactions for this customer.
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
                    throw new RuntimeException(
                        "Customer account could not be verified."
                    );
                }


                // 2. Find and lock the product code.
                // Read the points snapshot from code_batches.
                $codeQuery = $pdo->prepare(
                    "SELECT
                        pc.id,
                        pc.status,
                        cb.points_per_code
                     FROM product_codes pc
                     INNER JOIN code_batches cb
                        ON pc.batch_id = cb.id
                     WHERE pc.code_hash = :code_hash
                     FOR UPDATE"
                );

                $codeQuery->execute([
                    ":code_hash" => $codeHash
                ]);

                $productCode = $codeQuery->fetch();


                // 3. Validate that the code exists and is unused.
                if (
                    !$productCode ||
                    $productCode["status"] !== "unused"
                ) {
                    throw new RuntimeException(
                        "This code is invalid, already redeemed, or unavailable."
                    );
                }


                $productCodeId = (int)$productCode["id"];
                $points = (int)$productCode["points_per_code"];

                if ($points <= 0) {
                    throw new RuntimeException(
                        "The points assigned to this code are invalid."
                    );
                }


                // 4. Mark the code as redeemed.
                // The status condition provides an additional safeguard.
                $updateQuery = $pdo->prepare(
                    "UPDATE product_codes
                     SET status = 'redeemed',
                         redeemed_by = :user_id,
                         redeemed_at = CURRENT_TIMESTAMP
                     WHERE id = :code_id
                       AND status = 'unused'"
                );

                $updateQuery->execute([
                    ":user_id" => $userId,
                    ":code_id" => $productCodeId
                ]);

                if ($updateQuery->rowCount() !== 1) {
                    throw new RuntimeException(
                        "This code is invalid, already redeemed, or unavailable."
                    );
                }


                // 5. Insert the positive points transaction.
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
                        :product_code_id,
                        NULL,
                        :points
                     )"
                );

                $transactionQuery->execute([
                    ":user_id" => $userId,
                    ":product_code_id" => $productCodeId,
                    ":points" => $points
                ]);


                // 6. Commit both database changes together.
                $pdo->commit();


                // Store a success message for the next page request.
                $_SESSION["redemption_flash"] = [
                    "message" => "Code redeemed successfully! You earned "
                        . $points . " points.",
                    "type" => "success"
                ];

                // Prevent accidental form resubmission on refresh.
                header("Location: redeem-code.php");
                exit;

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($e instanceof RuntimeException) {

                    $message = $e->getMessage();

                } else {

                    error_log(
                        "Code redemption failed: " . $e->getMessage()
                    );

                    $message = "Code redemption failed. Please try again.";
                }

                $messageType = "error";
            }
        }
    }
}


// Display a success message after redirect.
if (isset($_SESSION["redemption_flash"])) {

    $message = $_SESSION["redemption_flash"]["message"];
    $messageType = $_SESSION["redemption_flash"]["type"];

    unset($_SESSION["redemption_flash"]);
}


// Calculate the customer's current points balance.
$userId = (int)$_SESSION["user_id"];

$balanceQuery = $pdo->prepare(
    "SELECT COALESCE(SUM(points_change), 0) AS balance
     FROM point_transactions
     WHERE user_id = :user_id"
);

$balanceQuery->execute([
    ":user_id" => $userId
]);

$balance = (int)$balanceQuery->fetch()["balance"];

// Recent redeemed codes for sidebar context.
$recentCodesStmt = $pdo->prepare(
    "SELECT
        pt.points_change,
        pc.redeemed_at,
        p.name AS product_name,
        cb.id AS batch_id
     FROM point_transactions pt
     INNER JOIN product_codes pc ON pt.product_code_id = pc.id
     INNER JOIN code_batches cb ON pc.batch_id = cb.id
     INNER JOIN products p ON cb.product_id = p.id
     WHERE pt.user_id = :user_id
     ORDER BY pt.id DESC
     LIMIT 5"
);
$recentCodesStmt->execute([":user_id" => $userId]);
$recentCodes = $recentCodesStmt->fetchAll();

?>

<?php ui_head("Redeem Product Code"); ?>
<?php ui_nav("customer", "redeem", ["balance" => $balance]); ?>

<div class="page-head">
    <div>
        <div class="page-kicker">Earn Points</div>
        <h2>Redeem Product Code</h2>
        <p class="page-sub">Enter the 32-character hexadecimal code printed inside your product box.</p>
    </div>
    <div class="stat-card" style="padding: 0.75rem 1.15rem;">
        <span class="stat-label" style="margin-bottom: 0.2rem;">Current Balance</span>
        <span class="stat-value accent" style="font-size: 1.35rem;"><?php echo number_format($balance); ?> pts</span>
    </div>
</div>

<div class="split-layout">
    <div class="card">
        <div class="card-head">
            <div>
                <h3 class="card-title">Code Entry</h3>
                <p class="muted" style="font-size: 0.82rem; margin-top: 0.15rem;">Each valid product code can be redeemed once.</p>
            </div>
            <span class="badge badge-muted mono" id="hex-counter">0 / 32</span>
        </div>

        <?php if ($message !== ""): ?>
            <div class="alert <?php echo $messageType === "success" ? "alert-success" : "alert-error"; ?>" role="alert">
                <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">

            <div class="field">
                <label for="product_code">
                    <span>Product Code</span>
                    <span class="field-hint">32 hex characters</span>
                </label>
                <div class="input-wrap">
                    <input
                        type="text"
                        id="product_code"
                        name="product_code"
                        class="input-mono has-suffix"
                        maxlength="32"
                        required
                        autocomplete="off"
                        spellcheck="false"
                        placeholder="Paste 32-character code"
                        data-hex-input="hex-counter"
                        autofocus
                    >
                    <button type="button" class="input-action-btn" data-paste-target="product_code">Paste</button>
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Redeem Code</button>
                <a href="rewards.php" class="btn btn-outline">View Rewards</a>
                <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
            </div>
        </form>
    </div>

    <div>
        <div class="card card-subtle" style="margin-bottom: 1.15rem;">
            <h3 class="card-title" style="margin-bottom: 0.5rem;">Verification</h3>
            <p class="muted" style="font-size: 0.85rem; line-height: 1.55;">
                Codes are normalized, hashed with SHA-256, and verified against unused batch records inside an atomic database transaction.
            </p>
        </div>

        <div class="card">
            <div class="card-head">
                <h3 class="card-title">Recent Code Credits</h3>
                <span class="badge badge-muted"><?php echo count($recentCodes); ?></span>
            </div>

            <?php if (count($recentCodes) > 0): ?>
                <div class="timeline">
                    <?php foreach ($recentCodes as $entry): ?>
                        <div class="timeline-item">
                            <div class="timeline-left">
                                <span class="timeline-dot earn" aria-hidden="true">+</span>
                                <div style="min-width: 0;">
                                    <div class="timeline-title"><?php echo htmlspecialchars($entry["product_name"], ENT_QUOTES, "UTF-8"); ?></div>
                                    <div class="timeline-date">
                                        Batch #<?php echo (int)$entry["batch_id"]; ?> &middot; <?php echo htmlspecialchars($entry["redeemed_at"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </div>
                                </div>
                            </div>
                            <span class="timeline-pts earn">+<?php echo number_format((int)$entry["points_change"]); ?> pts</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted" style="font-size: 0.85rem;">No product codes redeemed yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php ui_footer(); ?>
