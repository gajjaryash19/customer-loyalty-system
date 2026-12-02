<?php

require_once "includes/auth.php";
require_once "config/database.php";

$message = "";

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

<?php ui_head("Login"); ?>

<div class="auth-shell">
    <div class="auth-card">
        <div class="brand" style="margin-bottom: 1.25rem;">
            <span class="brand-dot"></span>
            <span>Loyalty System</span>
        </div>
        <h2>Sign In</h2>
        <p class="page-sub" style="margin-bottom: 1.25rem;">Access your admin or customer account.</p>

        <?php if ($message !== ""): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">

            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required autofocus>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>

        <div class="auth-foot">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
    </div>
</div>

</body>
</html>