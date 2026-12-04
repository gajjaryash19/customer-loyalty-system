<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";

// Validate reward ID.
$rewardId = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$rewardId || $rewardId < 1) {
    http_response_code(400);
    exit("Invalid reward ID.");
}

// Fetch the existing reward.
$stmt = $pdo->prepare(
    "SELECT *
     FROM rewards
     WHERE id = :id"
);

$stmt->execute([
    ":id" => $rewardId
]);

$reward = $stmt->fetch();

if (!$reward) {
    http_response_code(404);
    exit("Reward not found.");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf_token();

    $name = trim($_POST["name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $rawPoints = $_POST["points_required"] ?? "";
    $pointsRequired = filter_var(
        $rawPoints,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    $discountAmount = trim($_POST["discount_amount"] ?? "");

    if ($name === "" || strlen($name) > 150) {

        $message = "Reward name is required and must not exceed 150 characters.";
    } elseif ($pointsRequired === false) {

        $message = "Points required must be a positive integer.";
    } elseif (
        !preg_match('/^[0-9]{1,8}(\.[0-9]{1,2})?$/', $discountAmount) ||
        (float)$discountAmount <= 0
    ) {

        $message = "Discount amount must be a positive value with up to 2 decimal places.";
    } else {

        try {

            $updateQuery = $pdo->prepare(
                "UPDATE rewards
                 SET name = :name,
                     description = :description,
                     points_required = :points_required,
                     discount_amount = :discount_amount,
                     currency_code = 'INR'
                 WHERE id = :id"
            );

            $updateQuery->execute([
                ":name" => $name,
                ":description" => $description !== "" ? $description : null,
                ":points_required" => $pointsRequired,
                ":discount_amount" => $discountAmount,
                ":id" => $rewardId
            ]);

            header("Location: rewards.php");
            exit;
        } catch (PDOException $e) {

            error_log("Reward update failed: " . $e->getMessage());

            $message = "Could not update the reward. Please try again.";
        }
    }

    $reward["name"] = $name;
    $reward["description"] = $description;
    $reward["points_required"] = $rawPoints;
    $reward["discount_amount"] = $discountAmount;
}

?>

<?php ui_head("Edit Reward"); ?>
<?php ui_nav("admin", "rewards"); ?>

<div class="page-head">
    <div>
        <div class="page-kicker">Rewards &middot; #<?php echo (int)$reward["id"]; ?></div>
        <h2>Edit Reward</h2>
        <p class="page-sub">Update reward details, point threshold, and fixed INR discount amount.</p>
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
                <input type="text" id="name" name="name" maxlength="150" value="<?php echo htmlspecialchars($reward["name"], ENT_QUOTES, "UTF-8"); ?>" required>
            </div>

            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($reward["description"] ?? "", ENT_QUOTES, "UTF-8"); ?></textarea>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label for="points_required">Points Required</label>
                    <input type="number" id="points_required" name="points_required" min="1" step="1" value="<?php echo htmlspecialchars((string)$reward["points_required"], ENT_QUOTES, "UTF-8"); ?>" required>
                </div>
                <div class="field">
                    <label for="discount_amount">Discount Amount (INR)</label>
                    <input type="number" id="discount_amount" name="discount_amount" min="0.01" max="99999999.99" step="0.01" value="<?php echo htmlspecialchars($reward["discount_amount"], ENT_QUOTES, "UTF-8"); ?>" required>
                </div>
            </div>

            <p class="muted" style="font-size: 0.82rem; margin-bottom: 1.15rem;">
                Currency: <code>INR</code> &middot; Previously issued coupons retain their original snapshot values.
            </p>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Update Reward</button>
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
                        <span class="reward-amount" data-preview="discount"><?php echo htmlspecialchars($reward["discount_amount"], ENT_QUOTES, "UTF-8"); ?></span>
                    </div>
                    <span class="badge badge-green" data-preview="points"><?php echo (int)$reward["points_required"]; ?> pts</span>
                </div>
                <h4 style="margin: 0 0 0.35rem; font-size: 1rem;" data-preview="name"><?php echo htmlspecialchars($reward["name"], ENT_QUOTES, "UTF-8"); ?></h4>
                <p class="muted" style="font-size: 0.85rem; margin: 0 0 1.15rem;" data-preview="description"><?php echo htmlspecialchars($reward["description"] ?? "Reward description appears here.", ENT_QUOTES, "UTF-8"); ?></p>
            </div>
            <button type="button" class="btn btn-primary btn-block" disabled>Redeem Reward</button>
        </div>
    </div>
</div>

<?php ui_footer(); ?>
