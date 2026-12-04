<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit("Invalid product ID.");
}

// Retrieve the existing product.
$sql = "SELECT * FROM products WHERE id = :id";
$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":id" => $id
]);

$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit("Product not found.");
}

$message = "";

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

        $sql = "UPDATE products
                SET name = :name,
                    description = :description,
                    points_per_box = :points
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":name" => $name,
            ":description" => $description === "" ? null : $description,
            ":points" => (int)$points,
            ":id" => $id
        ]);

        header("Location: products.php?message=updated");
        exit;
    }

    // Preserve entered values if validation fails.
    $product["name"] = $name;
    $product["description"] = $description;
    $product["points_per_box"] = $points;
}

?>

<?php ui_head("Edit Product"); ?>
<?php ui_nav("admin", "products"); ?>

<div class="page-head">
    <div>
        <div class="page-kicker">Products &middot; #<?php echo (int)$product["id"]; ?></div>
        <h2>Edit Product</h2>
        <p class="page-sub">Update product details and points-per-box for upcoming batches.</p>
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
                <input type="text" id="name" name="name" maxlength="150" value="<?php echo htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8"); ?>" required>
            </div>

            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($product["description"] ?? "", ENT_QUOTES, "UTF-8"); ?></textarea>
            </div>

            <div class="field">
                <label for="points_per_box">Points Per Box</label>
                <input type="number" id="points_per_box" name="points_per_box" min="1" step="1" value="<?php echo htmlspecialchars((string)$product["points_per_box"], ENT_QUOTES, "UTF-8"); ?>" required>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Update Product</button>
                <a href="products.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>

    <div class="card card-subtle">
        <h3 class="card-title" style="margin-bottom: 0.5rem;">Historical Integrity</h3>
        <p class="muted" style="font-size: 0.85rem; line-height: 1.55; margin-bottom: 1rem;">
            Updating points per box applies only to future batches generated after this update. Previously generated codes preserve their original batch point snapshot.
        </p>
        <div class="actions">
            <span class="badge badge-muted">ID #<?php echo (int)$product["id"]; ?></span>
            <span class="badge <?php echo $product["status"] === "active" ? "badge-green" : "badge-muted"; ?>">
                <?php echo htmlspecialchars($product["status"], ENT_QUOTES, "UTF-8"); ?>
            </span>
        </div>
    </div>
</div>

<?php ui_footer(); ?>
