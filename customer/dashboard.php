<?php

require_once "../includes/auth.php";

// Only customers can access this page.
require_role("customer");

?>

<!DOCTYPE html>
<html>

<head>
    <title>Customer Dashboard</title>
</head>

<body>

    <h2>Customer Dashboard</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["user_name"]); ?>
    </p>

    <p>Your role: Customer</p>

    <form method="POST" action="/customer-loyalty-system/logout.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars(csrf_token()); ?>">

        <button type="submit">Logout</button>

    </form>

</body>

</html>