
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
function require_role(string $role)
{

    require_login();

    if ($_SESSION["user_role"] !== $role) {
        http_response_code(403);
        exit("Access denied.");
    }
}

/**
 * Compute 1-2 uppercase initials from a user display name.
 */
function ui_initials(string $name): string
{
    $clean = trim($name);
    if ($clean === "") {
        return "U";
    }
    $parts = preg_split('/\s+/', $clean);
    if (!$parts || count($parts) === 0) {
        return "U";
    }
    if (count($parts) === 1) {
        return strtoupper(substr($parts[0], 0, 2));
    }
    return strtoupper(substr($parts[0], 0, 1) . substr($parts[count($parts) - 1], 0, 1));
}

/**
 * Render HTML <head> with minimal Swiss enterprise stylesheet.
 */
function ui_head(string $title): void
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, "UTF-8");
    $cssPath = "/customer-loyalty-system/assets/css/style.css";
    $jsPath = "/customer-loyalty-system/assets/js/app.js";

    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$safeTitle} — Loyalty System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{$cssPath}">
    <script defer src="{$jsPath}"></script>
</head>
<body>
HTML;
}

/**
 * Render role-aware minimal top navigation bar.
 *
 * @param array{balance?: int} $meta Optional metadata such as customer points balance.
 */
function ui_nav(string $role, string $active = "", array $meta = []): void
{
    $rawName = $_SESSION["user_name"] ?? "User";
    $name = htmlspecialchars($rawName, ENT_QUOTES, "UTF-8");
    $initials = htmlspecialchars(ui_initials($rawName), ENT_QUOTES, "UTF-8");
    $csrf = htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8");

    if ($role === "admin") {
        $links = [
            "dashboard" => ["/customer-loyalty-system/admin/dashboard.php", "Dashboard"],
            "products"  => ["/customer-loyalty-system/admin/products.php", "Products"],
            "codes"     => ["/customer-loyalty-system/admin/generate-codes.php", "Codes"],
            "rewards"   => ["/customer-loyalty-system/admin/rewards.php", "Rewards"],
            "validate"  => ["/customer-loyalty-system/admin/validate-coupon.php", "Validate"],
        ];
        $home = "/customer-loyalty-system/admin/dashboard.php";
        $roleLabel = "Admin";
    } else {
        $links = [
            "dashboard" => ["/customer-loyalty-system/customer/dashboard.php", "Dashboard"],
            "redeem"    => ["/customer-loyalty-system/customer/redeem-code.php", "Redeem Code"],
            "rewards"   => ["/customer-loyalty-system/customer/rewards.php", "Rewards"],
        ];
        $home = "/customer-loyalty-system/customer/dashboard.php";
        $roleLabel = "Customer";
    }

    echo '<header class="topbar"><div class="topbar-inner">';
    echo '<a href="' . $home . '" class="brand">';
    echo '<span class="brand-mark" aria-hidden="true">';
    echo '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">';
    echo '<rect x="3" y="3" width="18" height="18" rx="4"></rect><path d="M9 12l2 2 4-4"></path>';
    echo '</svg></span>';
    echo '<span>Loyalty System</span>';
    echo '<span class="brand-role">' . $roleLabel . '</span>';
    echo '</a>';

    echo '<nav class="nav-dock" id="primary-nav" data-nav-dock aria-label="Primary navigation">';
    foreach ($links as $key => [$href, $label]) {
        $cls = $active === $key ? ' class="nav-link active"' : ' class="nav-link"';
        echo "<a href=\"{$href}\"{$cls}>{$label}</a>";
    }
    echo '</nav>';

    echo '<div class="nav-right">';
    if ($role === "customer" && isset($meta["balance"])) {
        $bal = number_format((int)$meta["balance"]);
        echo '<a href="/customer-loyalty-system/customer/rewards.php" class="nav-balance-pill" title="Available Points">';
        echo '<span class="nav-balance-dot" aria-hidden="true"></span>';
        echo '<span class="tabular">' . $bal . ' pts</span>';
        echo '</a>';
    }
    echo '<div class="user-pill">';
    echo "<span class=\"user-avatar\" aria-hidden=\"true\">{$initials}</span>";
    echo "<span class=\"user-name\">{$name}</span>";
    echo '</div>';
    echo '<form method="POST" action="/customer-loyalty-system/logout.php" class="inline-form">';
    echo "<input type=\"hidden\" name=\"csrf_token\" value=\"{$csrf}\">";
    echo '<button type="submit" class="btn btn-outline btn-sm">Sign out</button>';
    echo '</form>';
    echo '<button type="button" class="nav-toggle" data-nav-toggle aria-controls="primary-nav" aria-expanded="false" aria-label="Toggle navigation">';
    echo '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="4" y1="7" x2="20" y2="7"></line><line x1="4" y1="12" x2="20" y2="12"></line><line x1="4" y1="17" x2="20" y2="17"></line></svg>';
    echo '</button>';
    echo '</div></div></header><main class="container">';
}

/**
 * Render minimal architectural footer.
 */
function ui_footer(): void
{
    echo '</main><footer class="site-footer"><div class="footer-inner">';
    echo '<span>Customer Loyalty System</span>';
    echo '<span class="mono">SHA-256 Verified Ledger</span>';
    echo '</div></footer></body></html>';
}

?>
