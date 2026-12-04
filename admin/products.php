<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";

// Fetch all products.
$sql = "SELECT * FROM products ORDER BY id DESC";
$stmt = $pdo->query($sql);

$products = $stmt->fetchAll();

$totalCount = count($products);
$activeCount = 0;
$inactiveCount = 0;
$maxPoints = 0;
foreach ($products as $p) {
    if ($p["status"] === "active") {
        $activeCount++;
    } else {
        $inactiveCount++;
    }
    $pts = (int)$p["points_per_box"];
    if ($pts > $maxPoints) {
        $maxPoints = $pts;
    }
}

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
        <div class="page-kicker">Catalog Management</div>
        <h2>Products</h2>
        <p class="page-sub">Manage loyalty-eligible products and points-per-box values.</p>
    </div>
    <div class="page-actions">
        <a href="add-product.php" class="btn btn-primary">+ Add Product</a>
    </div>
</div>

<?php if ($message !== ""): ?>
    <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?></div>
<?php endif; ?>

<div class="grid-3" style="margin-bottom: 1.25rem;">
    <div class="stat-card">
        <span class="stat-label">Total Products</span>
        <span class="stat-value"><?php echo $totalCount; ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Active Products</span>
        <span class="stat-value accent"><?php echo $activeCount; ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Highest Points / Box</span>
        <span class="stat-value"><?php echo number_format($maxPoints); ?> pts</span>
    </div>
</div>

<div class="card" data-filter-scope>
    <div class="table-toolbar">
        <div class="search-box">
            <svg class="search-box-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="search" placeholder="Search products..." data-filter-input data-shortcut-search>
            <span class="search-kbd">/</span>
        </div>
        <div class="actions">
            <button type="button" class="chip active" data-filter-chip="all">All (<?php echo $totalCount; ?>)</button>
            <button type="button" class="chip" data-filter-chip="active">Active (<?php echo $activeCount; ?>)</button>
            <button type="button" class="chip" data-filter-chip="inactive">Inactive (<?php echo $inactiveCount; ?>)</button>
        </div>
    </div>

    <?php if ($totalCount > 0): ?>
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
                        <?php
                        $isActive = $product["status"] === "active";
                        $rowText = strtolower($product["id"] . " " . $product["name"] . " " . ($product["description"] ?? ""));
                        ?>
                        <tr
                            data-filter-item
                            data-filter-status="<?php echo $isActive ? "active" : "inactive"; ?>"
                            data-filter-text="<?php echo htmlspecialchars($rowText, ENT_QUOTES, "UTF-8"); ?>"
                        >
                            <td><code>#<?php echo htmlspecialchars((string)$product["id"], ENT_QUOTES, "UTF-8"); ?></code></td>
                            <td><strong><?php echo htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8"); ?></strong></td>
                            <td class="muted"><?php echo htmlspecialchars($product["description"] ?? "—", ENT_QUOTES, "UTF-8"); ?></td>
                            <td><span class="badge badge-amber mono"><?php echo number_format((int)$product["points_per_box"]); ?> pts</span></td>
                            <td>
                                <span class="badge <?php echo $isActive ? "badge-green" : "badge-muted"; ?>">
                                    <span class="badge-dot" aria-hidden="true"></span>
                                    <?php echo htmlspecialchars($product["status"], ENT_QUOTES, "UTF-8"); ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="edit-product.php?id=<?php echo (int)$product["id"]; ?>" class="btn btn-outline btn-sm">Edit</a>
                                    <form method="POST" action="toggle-product.php" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">
                                        <input type="hidden" name="product_id" value="<?php echo (int)$product["id"]; ?>">
                                        <?php if ($isActive): ?>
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
        <div class="empty-state" data-filter-empty style="display: none;">
            <p>No products match your filter.</p>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No products have been added yet.</p>
            <a href="add-product.php" class="btn btn-primary btn-sm mt-2">Add First Product</a>
        </div>
    <?php endif; ?>
</div>

<?php ui_footer(); ?>
