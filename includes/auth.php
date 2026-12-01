
<?php

// Configure secure session settings before starting the session.
ini_set("session.use_strict_mode", "1");

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/customer-loyalty-system/",
    "secure" => false, // Local XAMPP uses HTTP.
    "httponly" => true,
    "samesite" => "Lax"
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Generate a CSRF token.
function csrf_token()
{

    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}


// Verify a submitted CSRF token.
function verify_csrf_token()
{

    $submittedToken = $_POST["csrf_token"] ?? "";
    $sessionToken = $_SESSION["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !is_string($sessionToken) ||
        $sessionToken === "" ||
        !hash_equals($sessionToken, $submittedToken)
    ) {
        http_response_code(403);
        exit("Invalid CSRF token.");
    }
}


// Require an authenticated user.
function require_login()
{

    if (empty($_SESSION["user_id"])) {
        header("Location: /customer-loyalty-system/login.php");
        exit;
    }
}


// Require a particular role.
function require_role($role)
{

    require_login();

    if ($_SESSION["user_role"] !== $role) {
        http_response_code(403);
        exit("Access denied.");
    }
}

?>
