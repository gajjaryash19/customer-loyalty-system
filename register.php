<?php

require_once "includes/auth.php";
require_once "config/database.php";

$message = "";
$isSuccess = false;
$nameValue = "";
$emailValue = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf_token();

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $nameValue = $name;
    $emailValue = $email;

    if ($name === "" || $email === "" || $password === "") {

        $message = "All fields are required.";
    } elseif (strlen($name) > 100) {

        $message = "Name is too long.";
    } elseif (
        strlen($email) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $message = "Enter a valid email address.";
    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";
    } else {

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        try {

            $sql = "INSERT INTO users
                    (name, email, password, role)
                    VALUES (:name, :email, :password, 'customer')";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":name" => $name,
                ":email" => $email,
                ":password" => $hashedPassword
            ]);

            $message = "Registration successful! You can now log in.";
            $isSuccess = true;
            $nameValue = "";
            $emailValue = "";
        } catch (PDOException $e) {

            if ($e->getCode() === "23000") {
                $message = "This email address is already registered.";
            } else {
                $message = "Registration failed. Please try again.";
            }
        }
    }
}

?>

<?php ui_head("Customer Registration"); ?>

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
            <h2>Create account</h2>
            <p class="auth-sub">Register as a customer to earn points and claim rewards.</p>
        </div>

        <?php if ($message !== ""): ?>
            <div class="alert <?php echo $isSuccess ? "alert-success" : "alert-error"; ?>" role="alert">
                <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">

            <div class="field">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" maxlength="100" value="<?php echo htmlspecialchars($nameValue, ENT_QUOTES, "UTF-8"); ?>" placeholder="Full name" required autofocus autocomplete="name">
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="150" value="<?php echo htmlspecialchars($emailValue, ENT_QUOTES, "UTF-8"); ?>" placeholder="name@example.com" required autocomplete="email">
            </div>

            <div class="field">
                <label for="password">
                    <span>Password</span>
                    <span class="field-hint">Min. 8 chars</span>
                </label>
                <div class="input-wrap">
                    <input type="password" id="password" name="password" class="has-suffix" minlength="8" placeholder="Create password" required autocomplete="new-password" data-pw-strength="pw-meter">
                    <button type="button" class="input-action-btn" data-toggle-pw="password" aria-pressed="false">Show</button>
                </div>
                <div class="pw-strength" id="pw-meter">
                    <div class="pw-bars">
                        <span class="pw-bar"></span>
                        <span class="pw-bar"></span>
                        <span class="pw-bar"></span>
                        <span class="pw-bar"></span>
                    </div>
                    <span class="pw-label">Minimum 8 characters</span>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 0.35rem;">Create account</button>
        </form>

        <div class="auth-foot">
            Already have an account? <a href="login.php">Sign in</a>
        </div>
    </div>

    <p class="auth-meta-note">Customer Loyalty System &middot; Member Registration</p>
</main>

</body>
</html>
