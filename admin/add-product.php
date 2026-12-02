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
        <h2>Add New Product</h2>
        <p class="page-sub">Create a new loyalty-eligible product.</p>
    </div>
    <a href="products.php" class="btn btn-outline">&larr; Back to Products</a>
</div>

<div class="card form-card">
    <?php if ($message !== ""): ?>
        <div class="alert alert-warn"><?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">

        <div class="field">
            <label for="name">Product Name</label>
            <input type="text" id="name" name="name" maxlength="150" value="<?php echo htmlspecialchars($name, ENT_QUOTES, "UTF-8"); ?>" required autofocus>
        </div>

        <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($description, ENT_QUOTES, "UTF-8"); ?></textarea>
        </div>

        <div class="field">
            <label for="points_per_box">Points Per Box</label>
            <input type="number" id="points_per_box" name="points_per_box" min="1" step="1" value="<?php echo htmlspecialchars((string)$points, ENT_QUOTES, "UTF-8"); ?>" required>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Add Product</button>
            <a href="products.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<?php ui_footer(); ?>