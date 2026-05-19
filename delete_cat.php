<?php
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: register.php?error=" . urlencode("Unauthorized access!"));
    exit();
}

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin.php?error=" . urlencode("Invalid cat profile ID!"));
    exit();
}

$cat_id = $_GET['id'];

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Delete the cat profile
$stmt = $conn->prepare("DELETE FROM cat_profiles WHERE id = ?");
$stmt->bind_param("i", $cat_id);
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        header("Location: admin.php?success=" . urlencode("Cat profile deleted successfully!"));
    } else {
        header("Location: admin.php?error=" . urlencode("Cat profile not found!"));
    }
} else {
    header("Location: admin.php?error=" . urlencode("Failed to delete cat profile!"));
}
$stmt->close();
$conn->close();
exit();
?>