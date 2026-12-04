<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";

$message = "";

$name = "";
$description = "";
$points = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf_token();

    $name = trim($_POST["name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $points = $_POST["points_per_box"] ?? "";

    if ($name === "") {

        $message = "Product name is required.";
    } elseif (mb_strlen($name) > 150) {

        $message = "Product name cannot exceed 150 characters.";
    } elseif (
        $points === "" ||
        filter_var($points, FILTER_VALIDATE_INT, [
            "options" => ["min_range" => 1]
        ]) === false
    ) {

        $message = "Points per box must be a positive integer.";
    } else {

        $sql = "INSERT INTO products
                (name, description, points_per_box, status)
                VALUES
                (:name, :description, :points, 'active')";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":name" => $name,
            ":description" => $description === "" ? null : $description,
            ":points" => (int)$points
        ]);

        header("Location: products.php?message=added");
        exit;
    }
}

?>

<?php ui_head("Add Product"); ?>
<?php ui_nav("admin", "products"); ?>

<div class="page-head">
    <div>
        <div class="page-kicker">Products</div>
        <h2>Add Product</h2>
        <p class="page-sub">Create a loyalty-eligible product and configure its box points value.</p>
    </div>
    <div class="page-actions">
        <a href="products.php" class="btn btn-outline">&larr; Back to Products</a>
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
                <label for="name">Product Name</label>
                <input type="text" id="name" name="name" maxlength="150" value="<?php echo htmlspecialchars($name, ENT_QUOTES, "UTF-8"); ?>" placeholder="e.g. Signature Coffee Tin 250g" required autofocus>
            </div>

            <div class="field">
                <label for="description">
                    <span>Description</span>
                    <span class="field-hint">Optional</span>
                </label>
                <textarea id="description" name="description" rows="3" placeholder="Packaging variant or product notes..."><?php echo htmlspecialchars($description, ENT_QUOTES, "UTF-8"); ?></textarea>
            </div>

            <div class="field">
                <label for="points_per_box">
                    <span>Points Per Box</span>
                    <span class="field-hint">Positive integer</span>
                </label>
                <input type="number" id="points_per_box" name="points_per_box" min="1" step="1" value="<?php echo htmlspecialchars((string)$points, ENT_QUOTES, "UTF-8"); ?>" placeholder="e.g. 50" required>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Add Product</button>
                <a href="products.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>

    <div class="card card-subtle">
        <h3 class="card-title" style="margin-bottom: 0.5rem;">Batch Snapshot Behavior</h3>
        <p class="muted" style="font-size: 0.85rem; line-height: 1.55;">
            New products default to active status and are immediately selectable when generating code batches. Each generated batch stores a snapshot of the product's points value at generation time.
        </p>
    </div>
</div>

<?php ui_footer(); ?>
