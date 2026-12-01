
<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";

// Only POST requests are allowed.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

// Verify CSRF token.
verify_csrf_token();

$productId = filter_input(
    INPUT_POST,
    "product_id",
    FILTER_VALIDATE_INT
);

$status = $_POST["status"] ?? "";

if (!$productId || $productId < 1) {
    http_response_code(400);
    exit("Invalid product ID.");
}

// Only these two status values are allowed.
if (!in_array($status, ["active", "inactive"], true)) {
    http_response_code(400);
    exit("Invalid product status.");
}

// Update only the product status.
$sql = "UPDATE products
        SET status = :status
        WHERE id = :id";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":status" => $status,
    ":id" => $productId
]);

if ($stmt->rowCount() === 0) {

    // Check whether the product exists.
    $check = $pdo->prepare(
        "SELECT id FROM products WHERE id = :id"
    );

    $check->execute([
        ":id" => $productId
    ]);

    if (!$check->fetch()) {
        http_response_code(404);
        exit("Product not found.");
    }
}

header("Location: products.php?message=status");
exit;

?>
