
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
 * Render HTML <head> with light, rich, minimal monospace styling.
 */
function ui_head(string $title): void
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, "UTF-8");
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$safeTitle} — Loyalty System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f7f5f0;
            --surface: #ffffff;
            --surface-alt: #f2efe9;
            --border: #e4dfd5;
            --border-strong: #cfc8ba;
            --ink: #1c1917;
            --muted: #6b655e;
            --emerald: #14533c;
            --emerald-hover: #0e3d2c;
            --emerald-soft: #eaf3ef;
            --amber: #9a5b13;
            --amber-soft: #fdf5e6;
            --crimson: #9f1239;
            --crimson-soft: #fff1f2;
            --radius: 10px;
            --shadow: 0 1px 3px rgba(28, 25, 23, 0.05), 0 8px 24px rgba(28, 25, 23, 0.04);
            --font-mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: var(--font-mono);
            font-size: 14px;
            line-height: 1.6;
            color: var(--ink);
            background: var(--bg);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            -webkit-font-smoothing: antialiased;
        }

        a { color: var(--emerald); text-decoration: none; font-weight: 500; }
        a:hover { text-decoration: underline; }

        code, .mono {
            font-family: var(--font-mono);
            background: var(--surface-alt);
            border: 1px solid var(--border);
            padding: 0.12rem 0.45rem;
            border-radius: 5px;
            font-size: 0.88em;
            color: var(--ink);
        }

        .topbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 30;
        }

        .topbar-inner {
            max-width: 1120px;
            margin: 0 auto;
            padding: 0.85rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            font-weight: 700;
            font-size: 0.95rem;
            letter-spacing: 0.04em;
            color: var(--ink);
            text-transform: uppercase;
        }
        .brand:hover { text-decoration: none; }
        .brand-dot {
            width: 10px;
            height: 10px;
            border-radius: 3px;
            background: var(--emerald);
            display: inline-block;
        }

        .nav {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            flex-wrap: wrap;
        }

        .nav a {
            color: var(--muted);
            padding: 0.4rem 0.7rem;
            border-radius: 6px;
            font-size: 0.84rem;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .nav a:hover {
            background: var(--surface-alt);
            color: var(--ink);
            text-decoration: none;
        }
        .nav a.active {
            background: var(--emerald-soft);
            color: var(--emerald);
            font-weight: 600;
        }

        .nav-meta {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-left: 0.5rem;
            padding-left: 0.85rem;
            border-left: 1px solid var(--border);
        }

        .user-tag {
            font-size: 0.8rem;
            color: var(--muted);
        }

        .container {
            width: 100%;
            max-width: 1120px;
            margin: 0 auto;
            padding: 2rem 1.5rem 3.5rem;
            flex: 1;
        }

        .page-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.75rem;
            flex-wrap: wrap;
        }
        .page-head h1, .page-head h2 {
            margin: 0;
            font-size: 1.45rem;
            font-weight: 700;
            letter-spacing: -0.02em;
        }
        .page-sub {
            margin: 0.3rem 0 0;
            color: var(--muted);
            font-size: 0.86rem;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
        }

        .card + .card { margin-top: 1.25rem; }

        .card-title {
            margin: 0 0 1rem;
            font-size: 1rem;
            font-weight: 600;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.25rem;
        }
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1.25rem;
        }
        .grid-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }

        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.25rem;
            box-shadow: var(--shadow);
        }
        .stat-label {
            font-size: 0.74rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--muted);
            display: block;
            margin-bottom: 0.45rem;
        }
        .stat-value {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--ink);
            letter-spacing: -0.02em;
        }
        .stat-value.accent { color: var(--emerald); }

        .auth-shell {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem;
        }
        .auth-card {
            width: 100%;
            max-width: 430px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-top: 3px solid var(--emerald);
            border-radius: var(--radius);
            padding: 2rem;
            box-shadow: var(--shadow);
        }
        .auth-card h2 {
            margin: 0 0 0.35rem;
            font-size: 1.35rem;
        }
        .auth-foot {
            margin-top: 1.25rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
            font-size: 0.84rem;
            color: var(--muted);
            text-align: center;
        }

        .form-card { max-width: 620px; }

        .field { margin-bottom: 1.1rem; }
        .field label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted);
            margin-bottom: 0.4rem;
        }
        .field input,
        .field select,
        .field textarea {
            width: 100%;
            font-family: var(--font-mono);
            font-size: 0.9rem;
            padding: 0.62rem 0.8rem;
            border: 1px solid var(--border-strong);
            border-radius: 7px;
            background: #fff;
            color: var(--ink);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            outline: none;
            border-color: var(--emerald);
            box-shadow: 0 0 0 3px rgba(20, 83, 60, 0.12);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            font-family: var(--font-mono);
            font-size: 0.84rem;
            font-weight: 600;
            padding: 0.58rem 1.05rem;
            border-radius: 7px;
            border: 1px solid transparent;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
            text-decoration: none;
        }
        .btn:hover { text-decoration: none; }
        .btn-primary {
            background: var(--emerald);
            color: #fff;
        }
        .btn-primary:hover { background: var(--emerald-hover); }
        .btn-outline {
            background: var(--surface);
            color: var(--ink);
            border-color: var(--border-strong);
        }
        .btn-outline:hover { background: var(--surface-alt); }
        .btn-amber {
            background: var(--amber-soft);
            color: var(--amber);
            border-color: #f3d9b1;
        }
        .btn-amber:hover { background: #faebd0; }
        .btn-danger {
            background: var(--crimson-soft);
            color: var(--crimson);
            border-color: #fecdd3;
        }
        .btn-sm { padding: 0.35rem 0.7rem; font-size: 0.78rem; }
        .btn-block { width: 100%; }

        .alert {
            padding: 0.8rem 1rem;
            border-radius: 7px;
            font-size: 0.86rem;
            margin-bottom: 1.15rem;
            border: 1px solid var(--border);
            background: var(--surface-alt);
        }
        .alert-success {
            background: var(--emerald-soft);
            border-color: #b7dccb;
            color: var(--emerald);
        }
        .alert-error {
            background: var(--crimson-soft);
            border-color: #fecdd3;
            color: var(--crimson);
        }
        .alert-warn {
            background: var(--amber-soft);
            border-color: #f3d9b1;
            color: var(--amber);
        }

        .table-wrap { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.86rem;
        }
        th, td {
            text-align: left;
            padding: 0.8rem 0.75rem;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }
        th {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: var(--muted);
            font-weight: 600;
            background: #faf9f6;
        }
        tbody tr:hover { background: #faf8f4; }

        .badge {
            display: inline-block;
            padding: 0.18rem 0.55rem;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .badge-green { background: var(--emerald-soft); color: var(--emerald); }
        .badge-amber { background: var(--amber-soft); color: var(--amber); }
        .badge-red { background: var(--crimson-soft); color: var(--crimson); }
        .badge-muted { background: var(--surface-alt); color: var(--muted); }

        .actions { display: flex; gap: 0.45rem; flex-wrap: wrap; align-items: center; }
        .inline-form { display: inline; margin: 0; }
        .muted { color: var(--muted); }
        .mt-1 { margin-top: 0.5rem; }
        .mt-2 { margin-top: 1rem; }
        .mt-3 { margin-top: 1.5rem; }

        .site-footer {
            border-top: 1px solid var(--border);
            background: var(--surface);
            padding: 1rem 1.5rem;
            font-size: 0.78rem;
            color: var(--muted);
            text-align: center;
        }

        @media (max-width: 780px) {
            .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; }
            .nav-meta { margin-left: 0; padding-left: 0; border-left: none; }
        }
    </style>
</head>
<body>
HTML;
}

/**
 * Render role-aware top navigation bar.
 */
function ui_nav(string $role, string $active = ""): void
{
    $name = htmlspecialchars($_SESSION["user_name"] ?? "User", ENT_QUOTES, "UTF-8");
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
    } else {
        $links = [
            "dashboard" => ["/customer-loyalty-system/customer/dashboard.php", "Dashboard"],
            "redeem"    => ["/customer-loyalty-system/customer/redeem-code.php", "Redeem Code"],
            "rewards"   => ["/customer-loyalty-system/customer/rewards.php", "Rewards"],
        ];
        $home = "/customer-loyalty-system/customer/dashboard.php";
    }

    echo '<header class="topbar"><div class="topbar-inner">';
    echo '<a href="' . $home . '" class="brand"><span class="brand-dot"></span>Loyalty System</a>';
    echo '<nav class="nav">';
    foreach ($links as $key => [$href, $label]) {
        $cls = $active === $key ? ' class="active"' : '';
        echo "<a href=\"{$href}\"{$cls}>{$label}</a>";
    }
    echo '<div class="nav-meta">';
    echo "<span class=\"user-tag\">{$name}</span>";
    echo '<form method="POST" action="/customer-loyalty-system/logout.php" class="inline-form">';
    echo "<input type=\"hidden\" name=\"csrf_token\" value=\"{$csrf}\">";
    echo '<button type="submit" class="btn btn-outline btn-sm">Logout</button>';
    echo '</form></div></nav></div></header><main class="container">';
}

/**
 * Render closing main + footer.
 */
function ui_footer(): void
{
    echo '</main><footer class="site-footer">Customer Loyalty System &middot; Minimal Edition</footer></body></html>';
}

?>
