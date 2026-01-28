<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "coursera_ai";

$conn = mysqli_connect("localhost", "root", "", "coursera_ai");


if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>
