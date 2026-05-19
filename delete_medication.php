<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Check if medication ID and cat ID are provided
if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_GET['cat_id']) || !is_numeric($_GET['cat_id'])) {
    $_SESSION['error_message'] = "Invalid medication record or cat profile.";
    header("Location: cat_dashboard.php");
    exit();
}

$medication_id = (int)$_GET['id'];
$cat_id = (int)$_GET['cat_id'];

// Database connection
$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Verify the medication record belongs to the user's cat
$stmt = $conn->prepare("SELECT cat_id FROM medications WHERE id = ? AND cat_id = ? AND user_id = ?");
$stmt->bind_param("iii", $medication_id, $cat_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    $_SESSION['error_message'] = "Medication record not found or you do not have permission to delete it.";
    header("Location: medication.php?id=$cat_id");
    exit();
}
$stmt->close();

// Delete the medication record
$stmt = $conn->prepare("DELETE FROM medications WHERE id = ? AND cat_id = ? AND user_id = ?");
$stmt->bind_param("iii", $medication_id, $cat_id, $user_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    $_SESSION['success_message'] = "Medication record deleted successfully!";
} else {
    $_SESSION['error_message'] = "Failed to delete medication record.";
}

$stmt->close();
$conn->close();

// Redirect back to medication.php
header("Location: medication.php?id=$cat_id");
exit();
?>