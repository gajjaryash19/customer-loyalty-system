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

<?php ui_head("Manage Products"); ?>
<?php ui_nav("admin", "products"); ?>

<div class="page-head">
    <div>
        <h2>Product Management</h2>
        <p class="page-sub">Welcome, <?php echo htmlspecialchars($_SESSION["user_name"], ENT_QUOTES, "UTF-8"); ?></p>
    </div>
    <a href="add-product.php" class="btn btn-primary">+ Add New Product</a>
</div>

<?php if ($message !== ""): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?></div>
<?php endif; ?>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product Name</th>
                    <th>Description</th>
                    <th>Points / Box</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><code>#<?php echo htmlspecialchars((string)$product["id"], ENT_QUOTES, "UTF-8"); ?></code></td>
                        <td><strong><?php echo htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8"); ?></strong></td>
                        <td class="muted"><?php echo htmlspecialchars($product["description"] ?? "", ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars((string)$product["points_per_box"], ENT_QUOTES, "UTF-8"); ?> pts</td>
                        <td>
                            <span class="badge <?php echo $product["status"] === "active" ? "badge-green" : "badge-muted"; ?>">
                                <?php echo htmlspecialchars($product["status"], ENT_QUOTES, "UTF-8"); ?>
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="edit-product.php?id=<?php echo (int)$product["id"]; ?>" class="btn btn-outline btn-sm">Edit</a>
                                <form method="POST" action="toggle-product.php" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">
                                    <input type="hidden" name="product_id" value="<?php echo (int)$product["id"]; ?>">
                                    <?php if ($product["status"] === "active"): ?>
                                        <input type="hidden" name="status" value="inactive">
                                        <button type="submit" class="btn btn-amber btn-sm">Deactivate</button>
                                    <?php else: ?>
                                        <input type="hidden" name="status" value="active">
                                        <button type="submit" class="btn btn-primary btn-sm">Activate</button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php ui_footer(); ?>