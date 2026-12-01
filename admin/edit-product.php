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

<!DOCTYPE html>
<html>

<head>
    <title>Edit Product</title>
</head>

<body>

    <h2>Edit Product</h2>

    <p><?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?></p>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">

        <label>Product Name:</label><br>

        <input
            type="text"
            name="name"
            maxlength="150"
            value="<?php echo htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8"); ?>"
            required>

        <br><br>

        <label>Description:</label><br>

        <textarea name="description"><?php echo htmlspecialchars($product["description"] ?? "", ENT_QUOTES, "UTF-8"); ?></textarea>

        <br><br>

        <label>Points Per Box:</label><br>

        <input
            type="number"
            name="points_per_box"
            min="1"
            step="1"
            value="<?php echo htmlspecialchars((string)$product["points_per_box"], ENT_QUOTES, "UTF-8"); ?>"
            required>

        <br><br>

        <button type="submit">Update Product</button>

    </form>

    <br>

    <a href="products.php">Back to Products</a>

</body>

</html>