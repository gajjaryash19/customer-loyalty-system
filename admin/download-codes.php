    
<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";
require_once "../config/private_storage.php";

// Validate batch ID.
$batchId = filter_input(
    INPUT_GET,
    "batch_id",
    FILTER_VALIDATE_INT
);

if (!$batchId || $batchId < 1) {
    http_response_code(400);
    exit("Invalid batch ID.");
}


// Verify that the batch exists.
$stmt = $pdo->prepare(
    "SELECT id FROM code_batches WHERE id = :id"
);

$stmt->execute([
    ":id" => $batchId
]);

$batch = $stmt->fetch();

if (!$batch) {
    http_response_code(404);
    exit("Batch not found.");
}


// Derive the filename from the batch ID.
$filePath = PRIVATE_EXPORT_DIR
    . DIRECTORY_SEPARATOR
    . "batch_" . $batchId . ".csv";

if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit("CSV file not found.");
}


// Send the CSV as a download.
$fileName = "batch_" . $batchId . ".csv";

header("Content-Type: text/csv");
header(
    'Content-Disposition: attachment; filename="' . $fileName . '"'
);
header("Content-Length: " . filesize($filePath));
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");

readfile($filePath);

exit;

?>
