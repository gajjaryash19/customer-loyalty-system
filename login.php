<?php

require_once "includes/auth.php";
require_once "config/database.php";

$message = "";
$emailValue = "";

// Redirect users who are already logged in.
if (!empty($_SESSION["user_id"])) {

    if ($_SESSION["user_role"] === "admin") {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: customer/dashboard.php");
    }

    exit;
}


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf_token();

    $email = trim($_POST["email"] ?? "");
    $emailValue = $email;
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $message = "Email and password are required.";
    } else {

        $sql = "SELECT id, name, email, password, role
                FROM users
                WHERE email = :email
                LIMIT 1";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":email" => $email
        ]);

        $user = $stmt->fetch();

        if ($user && password_verify($password, $user["password"])) {

            // Prevent session fixation.
            session_regenerate_id(true);

            // Store authenticated user information.
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_name"] = $user["name"];
            $_SESSION["user_email"] = $user["email"];
            $_SESSION["user_role"] = $user["role"];

            // Replace the pre-login CSRF token.
            unset($_SESSION["csrf_token"]);

            if ($user["role"] === "admin") {

                header("Location: admin/dashboard.php");
                exit;
            } else {

                header("Location: customer/dashboard.php");
                exit;
            }
        } else {

            $message = "Invalid email or password.";
        }
    }
}

?>

<?php ui_head("Sign In"); ?>

<main class="auth-shell">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="4"></rect>
                        <path d="M9 12l2 2 4-4"></path>
                    </svg>
                </span>
                <span>Loyalty System</span>
            </div>
            <h2>Sign in</h2>
            <p class="auth-sub">Enter your credentials to access your account.</p>
        </div>

        <?php if ($message !== ""): ?>
            <div class="alert alert-error" role="alert">
                <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">

            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($emailValue, ENT_QUOTES, "UTF-8"); ?>" placeholder="name@example.com" required autofocus autocomplete="email">
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <input type="password" id="password" name="password" class="has-suffix" placeholder="Enter your password" required autocomplete="current-password">
                    <button type="button" class="input-action-btn" data-toggle-pw="password" aria-pressed="false">Show</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 0.35rem;">Sign in</button>
        </form>

        <div class="auth-foot">
            Don't have an account? <a href="register.php">Create account</a>
        </div>
    </div>

    <p class="auth-meta-note">Customer Loyalty System &middot; SHA-256 Verified</p>
</main>

</body>
</html>
