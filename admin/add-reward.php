<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";

$message = "";
$nameVal = "";
$descVal = "";
$pointsVal = "";
$discountVal = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf_token();

    $name = trim($_POST["name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $rawPoints = $_POST["points_required"] ?? "";
    $discountAmount = trim($_POST["discount_amount"] ?? "");

    $nameVal = $name;
    $descVal = $description;
    $pointsVal = $rawPoints;
    $discountVal = $discountAmount;

    $pointsRequired = filter_var(
        $rawPoints,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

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
        <div class="page-kicker">Rewards</div>
        <h2>Add Reward</h2>
        <p class="page-sub">Create a fixed INR discount reward for customer redemptions.</p>
    </div>
    <div class="page-actions">
        <a href="rewards.php" class="btn btn-outline">&larr; Back to Rewards</a>
    </div>
</div>

<div class="split-layout">
    <div class="card">
        <?php if ($message !== ""): ?>
            <div class="alert alert-error" role="alert"><?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">

            <div class="field">
                <label for="name">Reward Name</label>
                <input type="text" id="name" name="name" maxlength="150" value="<?php echo htmlspecialchars($nameVal, ENT_QUOTES, "UTF-8"); ?>" placeholder="e.g. INR 500 Store Voucher" required autofocus>
            </div>

            <div class="field">
                <label for="description">
                    <span>Description</span>
                    <span class="field-hint">Optional</span>
                </label>
                <textarea id="description" name="description" rows="3" placeholder="Redemption details..."><?php echo htmlspecialchars($descVal, ENT_QUOTES, "UTF-8"); ?></textarea>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label for="points_required">Points Required</label>
                    <input type="number" id="points_required" name="points_required" min="1" step="1" value="<?php echo htmlspecialchars((string)$pointsVal, ENT_QUOTES, "UTF-8"); ?>" placeholder="e.g. 250" required>
                </div>
                <div class="field">
                    <label for="discount_amount">Discount Amount (INR)</label>
                    <input type="number" id="discount_amount" name="discount_amount" min="0.01" max="99999999.99" step="0.01" value="<?php echo htmlspecialchars((string)$discountVal, ENT_QUOTES, "UTF-8"); ?>" placeholder="e.g. 500.00" required>
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Add Reward</button>
                <a href="rewards.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>

    <div>
        <div class="section-title" style="margin-top: 0;">Card Preview</div>
        <div class="card reward-card">
            <div>
                <div class="reward-value-hero">
                    <div>
                        <span class="reward-currency">INR</span>
                        <span class="reward-amount" data-preview="discount">0.00</span>
                    </div>
                    <span class="badge badge-green" data-preview="points">0 pts</span>
                </div>
                <h4 style="margin: 0 0 0.35rem; font-size: 1rem;" data-preview="name">Reward Title</h4>
                <p class="muted" style="font-size: 0.85rem; margin: 0 0 1.15rem;" data-preview="description">Reward description appears here.</p>
            </div>
            <button type="button" class="btn btn-primary btn-block" disabled>Redeem Reward</button>
        </div>
    </div>
</div>

<?php ui_footer(); ?>
