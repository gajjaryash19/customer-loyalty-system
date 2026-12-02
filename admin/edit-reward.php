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

    $pointsRequired = filter_var(
        $_POST["points_required"] ?? "",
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
}

?>

<?php ui_head("Edit Reward"); ?>
<?php ui_nav("admin", "rewards"); ?>

<div class="page-head">
    <div>
        <h2>Edit Reward</h2>
        <p class="page-sub">Update reward details, points cost, and INR discount.</p>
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
            <input type="text" id="name" name="name" maxlength="150" value="<?php echo htmlspecialchars($reward["name"], ENT_QUOTES, "UTF-8"); ?>" required>
        </div>

        <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($reward["description"] ?? "", ENT_QUOTES, "UTF-8"); ?></textarea>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="points_required">Points Required</label>
                <input type="number" id="points_required" name="points_required" min="1" step="1" value="<?php echo (int)$reward["points_required"]; ?>" required>
            </div>
            <div class="field">
                <label for="discount_amount">Discount Amount (INR)</label>
                <input type="number" id="discount_amount" name="discount_amount" min="0.01" max="99999999.99" step="0.01" value="<?php echo htmlspecialchars($reward["discount_amount"], ENT_QUOTES, "UTF-8"); ?>" required>
            </div>
        </div>

        <p class="muted" style="font-size: 0.82rem; margin-bottom: 1.25rem;">Currency: <code>INR</code></p>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Update Reward</button>
            <a href="rewards.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<?php ui_footer(); ?>