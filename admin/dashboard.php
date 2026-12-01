<?php

require_once "../includes/auth.php";

// Only administrators can access this page.
require_role("admin");

?>

<!DOCTYPE html>
<html>

<head>
    <title>Admin Dashboard</title>
</head>

<body>

    <h2>Admin Dashboard</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["user_name"]); ?>
    </p>

    <p>Your role: Administrator</p>

    <form method="POST" action="/customer-loyalty-system/logout.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars(csrf_token()); ?>">

        <p>
            <a href="products.php">Manage Products</a>
        </p>

        <p>
            <a href="generate-codes.php">Generate Product Codes</a>
        </p>

        <button type="submit">Logout</button>

    </form>

</body>

</html>