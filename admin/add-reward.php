<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf_token();

    $name = trim($_POST["name"] ?? "");
    $description = trim($_POST["description"] ?? "");

    $pointsRequired = filter_var(
        $_POST["points_required"] ?? "",
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    $discountAmount = trim($_POST["discount_amount"] ?? "");

    // Validate reward name.
    if ($name === "" || strlen($name) > 150) {

        $message = "Reward name is required and must not exceed 150 characters.";
    } elseif ($pointsRequired === false) {

        $message = "Points required must be a positive integer.";

        // DECIMAL(10,2): up to 8 digits before decimal and 2 after.
    } elseif (
        !preg_match('/^[0-9]{1,8}(\.[0-9]{1,2})?$/', $discountAmount) ||
        (float)$discountAmount <= 0
    ) {

        $message = "Discount amount must be a positive value with up to 2 decimal places.";
    } else {

        try {

            $stmt = $pdo->prepare(
                "INSERT INTO rewards
                 (
                    name,
                    description,
                    points_required,
                    discount_amount,
                    currency_code,
                    status
                 )
                 VALUES
                 (
                    :name,
                    :description,
                    :points_required,
                    :discount_amount,
                    'INR',
                    'active'
                 )"
            );

            $stmt->execute([
                ":name" => $name,
                ":description" => $description !== "" ? $description : null,
                ":points_required" => $pointsRequired,
                ":discount_amount" => $discountAmount
            ]);

            header("Location: rewards.php");
            exit;
        } catch (PDOException $e) {

            error_log("Reward creation failed: " . $e->getMessage());

            $message = "Could not add the reward. Please try again.";
        }
    }
}

?>

<?php ui_head("Add Reward"); ?>
<?php ui_nav("admin", "rewards"); ?>

<div class="page-head">
    <div>
        <h2>Add New Reward</h2>
        <p class="page-sub">Create a redeemable discount reward for customers.</p>
    </div>
    <a href="rewards.php" class="btn btn-outline">&larr; Back to Rewards</a>
</div>

<div class="card form-card">
    <?php if ($message !== ""): ?>
        <div class="alert alert-warn"><?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">

        <div class="field">
            <label for="name">Reward Name</label>
            <input type="text" id="name" name="name" maxlength="150" required autofocus>
        </div>

        <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"></textarea>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="points_required">Points Required</label>
                <input type="number" id="points_required" name="points_required" min="1" step="1" required>
            </div>
            <div class="field">
                <label for="discount_amount">Discount Amount (INR)</label>
                <input type="number" id="discount_amount" name="discount_amount" min="0.01" max="99999999.99" step="0.01" required>
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Add Reward</button>
            <a href="rewards.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<?php ui_footer(); ?>