<?php

require_once "includes/auth.php";
require_once "config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf_token();

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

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

<div class="auth-shell">
    <div class="auth-card">
        <div class="brand" style="margin-bottom: 1.25rem;">
            <span class="brand-dot"></span>
            <span>Loyalty System</span>
        </div>
        <h2>Create Account</h2>
        <p class="page-sub" style="margin-bottom: 1.25rem;">Register as a customer to earn and redeem points.</p>

        <?php if ($message !== ""): ?>
            <div class="alert alert-warn"><?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">

            <div class="field">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" maxlength="100" required autofocus>
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="150" required>
            </div>

            <div class="field">
                <label for="password">Password (min 8 chars)</label>
                <input type="password" id="password" name="password" minlength="8" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Register</button>
        </form>

        <div class="auth-foot">
            Already registered? <a href="login.php">Login here</a>
        </div>
    </div>
</div>

</body>
</html>