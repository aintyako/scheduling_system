<?php
$host = "localhost";
$user = "root";
$pass = "Brikiesquid_03";
$db   = "scheduling_system"; // must match EXACT database name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>
