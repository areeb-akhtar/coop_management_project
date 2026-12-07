<?php
$host = 'localhost';
$user = 'root';
$pass = ''; // Set your MySQL password here if applicable
$dbname = 'coop_management_db';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
	die("Database connection failed: " . htmlspecialchars($conn->connect_error));
}

$conn->set_charset("utf8mb4");
?>
