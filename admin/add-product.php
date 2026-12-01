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

<!DOCTYPE html>
<html>

<head>
    <title>Add Product</title>
</head>

<body>

    <h2>Add New Product</h2>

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
            value="<?php echo htmlspecialchars($name, ENT_QUOTES, "UTF-8"); ?>"
            required>

        <br><br>

        <label>Description:</label><br>

        <textarea name="description"><?php echo htmlspecialchars($description, ENT_QUOTES, "UTF-8"); ?></textarea>

        <br><br>

        <label>Points Per Box:</label><br>

        <input
            type="number"
            name="points_per_box"
            min="1"
            step="1"
            value="<?php echo htmlspecialchars((string)$points, ENT_QUOTES, "UTF-8"); ?>"
            required>

        <br><br>

        <button type="submit">Add Product</button>

    </form>

    <br>

    <a href="products.php">Back to Products</a>

</body>

</html>