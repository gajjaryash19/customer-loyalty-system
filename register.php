
<?php

require_once "config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($name === "" || $email === "" || $password === "") {

        $message = "All fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Enter a valid email address.";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";

    } else {

        // Securely hash the password.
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

<!DOCTYPE html>
<html>
<head>
    <title>Customer Registration</title>
</head>
<body>

    <h2>Customer Registration</h2>

    <p><?php echo htmlspecialchars($message); ?></p>

    <form method="POST" action="">

        <label>Name:</label><br>
        <input type="text" name="name" maxlength="100" required>
        <br><br>

        <label>Email:</label><br>
        <input type="email" name="email" maxlength="150" required>
        <br><br>

        <label>Password:</label><br>
        <input type="password" name="password" minlength="8" required>
        <br><br>

        <button type="submit">Register</button>

    </form>

</body>
</html>
