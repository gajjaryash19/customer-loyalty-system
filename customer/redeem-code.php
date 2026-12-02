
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
$balanceQuery = $pdo->prepare(
    "SELECT COALESCE(SUM(points_change), 0) AS balance
     FROM point_transactions
     WHERE user_id = :user_id"
);

$balanceQuery->execute([
    ":user_id" => (int)$_SESSION["user_id"]
]);

$balance = (int)$balanceQuery->fetch()["balance"];

?>

<!DOCTYPE html>
<html>
<head>
    <title>Redeem Product Code</title>
</head>
<body>

<?php ui_head("Redeem Product Code"); ?>
<?php ui_nav("customer", "redeem"); ?>

<div class="page-head">
    <div>
        <h2>Redeem Product Code</h2>
        <p class="page-sub">Welcome, <?php echo htmlspecialchars($_SESSION["user_name"], ENT_QUOTES, "UTF-8"); ?></p>
    </div>
    <div class="stat-card" style="padding: 0.75rem 1.15rem;">
        <span class="stat-label" style="margin-bottom: 0.15rem;">Points Balance</span>
        <span class="stat-value accent" style="font-size: 1.25rem;"><?php echo $balance; ?> pts</span>
    </div>
</div>

<div class="card form-card">
    <?php if ($message !== ""): ?>
        <div class="alert <?php echo stripos($message, "success") !== false || stripos($message, "earned") !== false ? "alert-success" : "alert-warn"; ?>">
            <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">

        <div class="field">
            <label for="product_code">Product Code</label>
            <input type="text" id="product_code" name="product_code" maxlength="32" required autocomplete="off" placeholder="e.g. LOY-XXXXXXXX" autofocus>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Redeem Code</button>
            <a href="dashboard.php" class="btn btn-outline">Back to Dashboard</a>
        </div>
    </form>
</div>

<?php ui_footer(); ?>
