<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";

// Fetch all products.
$sql = "SELECT * FROM products ORDER BY id DESC";
$stmt = $pdo->query($sql);

$products = $stmt->fetchAll();

$message = "";

if (isset($_GET["message"])) {

    $messages = [
        "added" => "Product added successfully.",
        "updated" => "Product updated successfully.",
        "status" => "Product status changed successfully."
    ];

    $message = $messages[$_GET["message"]] ?? "";
}

?>

<!DOCTYPE html>
<html>

<head>
    <title>Manage Products</title>
</head>

<body>

    <h2>Product Management</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["user_name"], ENT_QUOTES, "UTF-8"); ?>
    </p>

    <p><?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?></p>

    <a href="add-product.php">Add New Product</a>

    <br><br>

    <table border="1" cellpadding="10">

        <tr>
            <th>ID</th>
            <th>Product Name</th>
            <th>Description</th>
            <th>Points Per Box</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>

        <?php foreach ($products as $product): ?>

            <tr>

                <td>
                    <?php echo htmlspecialchars((string)$product["id"], ENT_QUOTES, "UTF-8"); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8"); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($product["description"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars((string)$product["points_per_box"], ENT_QUOTES, "UTF-8"); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($product["status"], ENT_QUOTES, "UTF-8"); ?>
                </td>

                <td>

                    <a href="edit-product.php?id=<?php echo (int)$product["id"]; ?>">
                        Edit
                    </a>

                    <form method="POST" action="toggle-product.php" style="display:inline;">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">

                        <input
                            type="hidden"
                            name="product_id"
                            value="<?php echo (int)$product["id"]; ?>">

                        <?php if ($product["status"] === "active"): ?>

                            <input type="hidden" name="status" value="inactive">

                            <button type="submit">Deactivate</button>

                        <?php else: ?>

                            <input type="hidden" name="status" value="active">

                            <button type="submit">Activate</button>

                        <?php endif; ?>

                    </form>

                </td>

            </tr>

        <?php endforeach; ?>

    </table>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>