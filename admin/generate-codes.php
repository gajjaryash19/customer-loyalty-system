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

// Fetch generated batch ledger for visibility and direct CSV downloads.
$batchesQuery = $pdo->query(
    "SELECT
        cb.id,
        cb.points_per_code,
        cb.quantity_generated,
        cb.created_at,
        p.name AS product_name,
        u.name AS admin_name,
        COUNT(CASE WHEN pc.status = 'redeemed' THEN 1 END) AS redeemed_count
     FROM code_batches cb
     INNER JOIN products p ON cb.product_id = p.id
     INNER JOIN users u ON cb.created_by = u.id
     LEFT JOIN product_codes pc ON pc.batch_id = cb.id
     GROUP BY cb.id, cb.points_per_code, cb.quantity_generated, cb.created_at, p.name, u.name
     ORDER BY cb.id DESC
     LIMIT 20"
);

$batches = $batchesQuery->fetchAll();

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
        <div class="page-kicker">Distribution</div>
        <h2>Generate Product Codes</h2>
        <p class="page-sub">Generate batches of unique 32-hex codes and export private CSV files.</p>
    </div>
    <div class="page-actions">
        <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
    </div>
</div>

<?php if ($createdBatchId && $createdBatchId > 0): ?>
    <div class="issue-banner">
        <div>
            <span class="stat-label" style="color: var(--emerald); margin-bottom: 0.25rem;">Batch Generated</span>
            <div class="issue-banner-code">Batch #<?php echo (int)$createdBatchId; ?> Ready</div>
            <p class="muted" style="font-size: 0.82rem; margin-top: 0.25rem;">Download the private CSV file to retrieve original product codes.</p>
        </div>
        <a href="download-codes.php?batch_id=<?php echo (int)$createdBatchId; ?>" class="btn btn-emerald">
            Download CSV Export &darr;
        </a>
    </div>
<?php endif; ?>

<div class="split-layout" style="margin-bottom: 1.35rem;">
    <div class="card">
        <div class="card-head">
            <div>
                <h3 class="card-title">New Batch</h3>
                <p class="muted" style="font-size: 0.82rem; margin-top: 0.15rem;">1 to <?php echo number_format($maxQuantity); ?> codes per batch</p>
            </div>
            <span class="badge badge-muted mono">SHA-256</span>
        </div>

        <?php if ($message !== ""): ?>
            <div class="alert alert-error" role="alert">
                <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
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
                            <option value="<?php echo (int)$product["id"]; ?>" data-points="<?php echo (int)$product["points_per_box"]; ?>">
                                <?php echo htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8"); ?>
                                (<?php echo number_format((int)$product["points_per_box"]); ?> pts)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="quantity">
                        <span>Number of Codes</span>
                        <span class="field-hint">Max <?php echo number_format($maxQuantity); ?></span>
                    </label>
                    <input type="number" id="quantity" name="quantity" min="1" max="<?php echo $maxQuantity; ?>" step="1" placeholder="Enter quantity" required>
                    <div class="chip-row">
                        <button type="button" class="chip" data-qty-preset="10">10</button>
                        <button type="button" class="chip" data-qty-preset="50">50</button>
                        <button type="button" class="chip" data-qty-preset="100">100</button>
                        <button type="button" class="chip" data-qty-preset="500">500</button>
                        <button type="button" class="chip" data-qty-preset="1000">1,000</button>
                        <button type="button" class="chip" data-qty-preset="5000">5,000</button>
                    </div>
                </div>

                <div class="alert">
                    <span class="mono" style="font-size: 0.78rem;" id="batch-preview-summary">
                        Select a product and quantity to preview batch total
                    </span>
                </div>

                <div class="actions">
                    <button type="submit" class="btn btn-primary">Generate Codes</button>
                    <a href="products.php" class="btn btn-outline">Products</a>
                </div>
            </form>
        <?php else: ?>
            <div class="empty-state">
                <p>No active products are available.</p>
                <a href="add-product.php" class="btn btn-primary btn-sm mt-2">Add Product First</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="card card-subtle">
        <h3 class="card-title" style="margin-bottom: 0.5rem;">Private Export Storage</h3>
        <p class="muted" style="font-size: 0.85rem; line-height: 1.55; margin-bottom: 1.1rem;">
            Each code uses 128-bit cryptographic randomness (32 hex chars). Only SHA-256 hashes are stored in the database; original codes reside in private CSV files outside public <code>htdocs</code>.
        </p>
        <div class="actions">
            <span class="badge badge-muted">Batches: <?php echo count($batches); ?></span>
            <span class="badge badge-muted">Limit: <?php echo number_format($maxQuantity); ?> / batch</span>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <div>
            <h3 class="card-title">Batch History</h3>
            <p class="muted" style="font-size: 0.82rem; margin-top: 0.15rem;">Generated batches and CSV downloads</p>
        </div>
        <span class="badge badge-muted">Latest <?php echo count($batches); ?></span>
    </div>

    <?php if (count($batches) > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Batch</th>
                        <th>Product</th>
                        <th>Points / Code</th>
                        <th>Generated</th>
                        <th>Redeemed</th>
                        <th>Created By</th>
                        <th>Created At</th>
                        <th>CSV</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($batches as $batch): ?>
                        <?php
                        $csvExists = is_file(PRIVATE_EXPORT_DIR . DIRECTORY_SEPARATOR . "batch_" . (int)$batch["id"] . ".csv");
                        ?>
                        <tr>
                            <td><code>#<?php echo (int)$batch["id"]; ?></code></td>
                            <td><strong><?php echo htmlspecialchars($batch["product_name"], ENT_QUOTES, "UTF-8"); ?></strong></td>
                            <td><span class="badge badge-amber mono"><?php echo number_format((int)$batch["points_per_code"]); ?> pts</span></td>
                            <td class="mono"><?php echo number_format((int)$batch["quantity_generated"]); ?></td>
                            <td class="mono">
                                <?php echo number_format((int)$batch["redeemed_count"]); ?> / <?php echo number_format((int)$batch["quantity_generated"]); ?>
                            </td>
                            <td class="muted"><?php echo htmlspecialchars($batch["admin_name"], ENT_QUOTES, "UTF-8"); ?></td>
                            <td class="mono muted" style="font-size: 0.78rem;"><?php echo htmlspecialchars($batch["created_at"], ENT_QUOTES, "UTF-8"); ?></td>
                            <td>
                                <?php if ($csvExists): ?>
                                    <a href="download-codes.php?batch_id=<?php echo (int)$batch["id"]; ?>" class="btn btn-outline btn-sm">Download</a>
                                <?php else: ?>
                                    <span class="badge badge-muted">Unavailable</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No batches have been generated yet.</p>
        </div>
    <?php endif; ?>
</div>

<?php ui_footer(); ?>
