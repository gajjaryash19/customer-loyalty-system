
<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";

// Only allow POST requests.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

verify_csrf_token();

// Validate reward ID.
$rewardId = filter_var(
    $_POST["id"] ?? "",
    FILTER_VALIDATE_INT
);

// Validate requested status.
$status = $_POST["status"] ?? "";

if (
    !$rewardId ||
    $rewardId < 1 ||
    !in_array($status, ["active", "inactive"], true)
) {
    http_response_code(400);
    exit("Invalid reward information.");
}

// Update reward status.
$stmt = $pdo->prepare(
    "UPDATE rewards
     SET status = :status
     WHERE id = :id"
);

$stmt->execute([
    ":status" => $status,
    ":id" => $rewardId
]);

header("Location: rewards.php");
exit;

?>
