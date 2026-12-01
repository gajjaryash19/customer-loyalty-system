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

<!DOCTYPE html>
<html>

<head>
    <title>Login</title>
</head>

<body>

    <h2>Login</h2>

    <p><?php echo htmlspecialchars($message); ?></p>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars(csrf_token()); ?>">

        <label>Email:</label><br>
        <input type="email" name="email" required>
        <br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required>
        <br><br>

        <button type="submit">Login</button>

    </form>

    <p>
        Don't have an account?
        <a href="register.php">Register here</a>
    </p>

</body>

</html>