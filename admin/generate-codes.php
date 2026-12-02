<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";
require_once "../config/private_storage.php";

$message = "";
$maxQuantity = 5000;


// Handle code generation.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf_token();

    $productId = filter_var(
        $_POST["product_id"] ?? "",
        FILTER_VALIDATE_INT
    );

    $quantity = filter_var(
        $_POST["quantity"] ?? "",
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1, "max_range" => $maxQuantity]]
    );

    if (!$productId || $productId < 1) {

        $message = "Please select a valid product.";
    } elseif ($quantity === false) {

        $message = "Quantity must be between 1 and 5000.";
    } else {

        $tempPath = null;
        $finalPath = null;
        $renamed = false;
        $csvHandle = null;

        try {

            // 1. Create private directory if necessary.
            if (
                !is_dir(PRIVATE_EXPORT_DIR) &&
                !mkdir(PRIVATE_EXPORT_DIR, 0700, true) &&
                !is_dir(PRIVATE_EXPORT_DIR)
            ) {
                throw new RuntimeException(
                    "Could not create private export directory."
                );
            }

            if (!is_writable(PRIVATE_EXPORT_DIR)) {
                throw new RuntimeException(
                    "Private export directory is not writable."
                );
            }


            // 2. Generate unique secure codes and their hashes.
            $codes = [];
            $hashes = [];
            $usedHashes = [];

            while (count($codes) < $quantity) {

                // 16 random bytes = 128 bits of randomness.
                $code = strtoupper(bin2hex(random_bytes(16)));

                // Apply the same normalization used for future redemption.
                $normalizedCode = strtoupper(trim($code));

                // Store only the SHA-256 hash in the database.
                $hash = hash("sha256", $normalizedCode);

                // Avoid duplicate codes within this batch.
                if (isset($usedHashes[$hash])) {
                    continue;
                }

                $usedHashes[$hash] = true;

                $codes[] = $code;
                $hashes[] = $hash;
            }


            // 3. Create a temporary CSV outside htdocs.
            $tempPath = tempnam(PRIVATE_EXPORT_DIR, "codes_");

            if ($tempPath === false) {
                throw new RuntimeException(
                    "Could not create temporary CSV."
                );
            }

            $csvHandle = fopen($tempPath, "wb");

            if ($csvHandle === false) {
                throw new RuntimeException(
                    "Could not open temporary CSV."
                );
            }

            // CSV header.
            if (fputcsv($csvHandle, ["Product Code"]) === false) {
                throw new RuntimeException(
                    "Could not write CSV header."
                );
            }

            // Write original codes to CSV.
            foreach ($codes as $code) {

                if (fputcsv($csvHandle, [$code]) === false) {
                    throw new RuntimeException(
                        "Could not write code to CSV."
                    );
                }
            }

            if (!fclose($csvHandle)) {
                $csvHandle = null;

                throw new RuntimeException(
                    "Could not close temporary CSV."
                );
            }

            $csvHandle = null;


            // 4. Start database transaction.
            $pdo->beginTransaction();


            // Lock and verify the selected product.
            // This ensures we use its current points value
            // and that it is still active.
            $productQuery = $pdo->prepare(
                "SELECT id, points_per_box
                 FROM products
                 WHERE id = :id
                   AND status = 'active'
                 FOR UPDATE"
            );

            $productQuery->execute([
                ":id" => $productId
            ]);

            $product = $productQuery->fetch();

            if (!$product) {
                throw new RuntimeException(
                    "Selected product does not exist or is inactive."
                );
            }

            // Snapshot the current product points.
            $pointsPerCode = (int)$product["points_per_box"];


            // 5. Insert the batch.
            $batchQuery = $pdo->prepare(
                "INSERT INTO code_batches
                 (product_id, points_per_code, quantity_generated, created_by)
                 VALUES
                 (:product_id, :points, :quantity, :created_by)"
            );

            $batchQuery->execute([
                ":product_id" => $productId,
                ":points" => $pointsPerCode,
                ":quantity" => $quantity,
                ":created_by" => (int)$_SESSION["user_id"]
            ]);

            $batchId = (int)$pdo->lastInsertId();


            // 6. Insert code hashes.
            $codeQuery = $pdo->prepare(
                "INSERT INTO product_codes
                 (batch_id, code_hash, status)
                 VALUES
                 (:batch_id, :code_hash, 'unused')"
            );

            foreach ($hashes as $hash) {

                $codeQuery->execute([
                    ":batch_id" => $batchId,
                    ":code_hash" => $hash
                ]);
            }


            // 7. Rename temporary CSV to its final batch filename.
            $finalPath = PRIVATE_EXPORT_DIR
                . DIRECTORY_SEPARATOR
                . "batch_" . $batchId . ".csv";

            if (file_exists($finalPath)) {
                throw new RuntimeException(
                    "The batch CSV filename already exists."
                );
            }

            if (!rename($tempPath, $finalPath)) {
                throw new RuntimeException(
                    "Could not finalize the CSV file."
                );
            }

            $renamed = true;


            // 8. Commit database transaction.
            $pdo->commit();


            // Redirect after successful generation.
            header(
                "Location: generate-codes.php?created=" . $batchId
            );

            exit;
        } catch (Throwable $e) {

            // Roll back database changes if possible.
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // Close CSV handle if still open.
            if (is_resource($csvHandle)) {
                fclose($csvHandle);
            }

            // Delete final CSV if it was renamed.
            if ($renamed && $finalPath && file_exists($finalPath)) {
                unlink($finalPath);
            }

            // Delete temporary CSV if it still exists.
            if ($tempPath && file_exists($tempPath)) {
                unlink($tempPath);
            }

            error_log("Code generation failed: " . $e->getMessage());

            $message = "Code generation failed. Please check the server error log.";
        }
    }
}


// Fetch active products for the selection list.
$productQuery = $pdo->query(
    "SELECT id, name, points_per_box
     FROM products
     WHERE status = 'active'
     ORDER BY name"
);

$products = $productQuery->fetchAll();

$createdBatchId = filter_input(
    INPUT_GET,
    "created",
    FILTER_VALIDATE_INT
);

?>

<?php ui_head("Generate Product Codes"); ?>
<?php ui_nav("admin", "codes"); ?>

<div class="page-head">
    <div>
        <h2>Generate Product Codes</h2>
        <p class="page-sub">Welcome, <?php echo htmlspecialchars($_SESSION["user_name"], ENT_QUOTES, "UTF-8"); ?></p>
    </div>
</div>

<div class="card form-card">
    <?php if ($message !== ""): ?>
        <div class="alert <?php echo ($createdBatchId && $createdBatchId > 0) ? "alert-success" : "alert-warn"; ?>">
            <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
        </div>
    <?php endif; ?>

    <?php if ($createdBatchId && $createdBatchId > 0): ?>
        <div class="card" style="background: var(--emerald-soft); border-color: #b7dccb; margin-bottom: 1.5rem;">
            <span class="stat-label" style="color: var(--emerald);">Batch Ready</span>
            <p style="margin: 0 0 0.85rem;">
                Batch ID: <code>#<?php echo (int)$createdBatchId; ?></code> generated successfully.
            </p>
            <a href="download-codes.php?batch_id=<?php echo (int)$createdBatchId; ?>" class="btn btn-primary">
                Download CSV Export
            </a>
        </div>
    <?php endif; ?>

    <?php if (count($products) > 0): ?>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">

            <div class="field">
                <label for="product_id">Select Product</label>
                <select id="product_id" name="product_id" required>
                    <option value="">-- Select Product --</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo (int)$product["id"]; ?>">
                            <?php echo htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8"); ?>
                            (<?php echo (int)$product["points_per_box"]; ?> points)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="quantity">Number of Codes (1–<?php echo $maxQuantity; ?>)</label>
                <input type="number" id="quantity" name="quantity" min="1" max="<?php echo $maxQuantity; ?>" step="1" required>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Generate Codes</button>
                <a href="dashboard.php" class="btn btn-outline">Back to Dashboard</a>
            </div>
        </form>
    <?php else: ?>
        <p class="muted">No active products are available. <a href="add-product.php">Add a product first</a>.</p>
    <?php endif; ?>
</div>

<?php ui_footer(); ?>