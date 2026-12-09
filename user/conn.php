<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "blood_bank";   //DB NAME

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>