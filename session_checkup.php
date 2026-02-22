<?php
session_start();

if (!isset($_SESSION['farmer_id'])) {
    header("Location: login.php");
    exit();
}

// Optional: Verify farmer still exists in database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "farmers_dashboard";

$conn = new mysqli($servername, $username, $password, $dbname);

$stmt = $conn->prepare("SELECT id FROM farmers WHERE id = ?");
$stmt->bind_param("i", $_SESSION['farmer_id']);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    session_destroy();
    header("Location: login.php");
    exit();
}
$conn->close();
?>