<?php
session_start();

// Show any PHP errors instead of blank white page
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
require_once "config/db.php";

// Initialize error variable
$error = "";

if (isset($_POST['login'])) {
    // Prevent SQL injection
    $username = $conn->real_escape_string($_POST['username']);
    $password = md5($_POST['password']);

    // Query admin account
    $query = $conn->query("SELECT * FROM admin WHERE username='$username' AND password='$password'");

    if ($query && $query->num_rows > 0) {
        $_SESSION['admin'] = $username;
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - Scheduling System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="login-bg">

<div class="login-card">
    <form method="POST">
        <center>
            <img src="assets/img/logo_login.png" class="login-logo">
            <h2>Scheduling System For Mother Lourdes Learning School</h2>
        </center>

        <?php if (!empty($error)): ?>
            <p class="error"><?= $error ?></p>
        <?php endif; ?>

        <label>Your Username</label>
        <input type="text" name="username" required>

        <label>Your Password</label>
        <input type="password" name="password" required>

        <button type="submit" name="login">Login</button>
    </form>
</div>

</body>
</html>
