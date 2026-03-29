<?php
$server = "localhost";
$user = "root";
$pass = "";
$dbname = "blogpost_db";

$conn = new mysqli($server, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
