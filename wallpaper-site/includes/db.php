<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "wallpaper_site";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>