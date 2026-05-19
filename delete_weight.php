<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if weight_id and cat_id are provided
if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_GET['cat_id']) || !is_numeric($_GET['cat_id'])) {
    $_SESSION['error_message'] = "Invalid weight record or cat profile.";
    header("Location: weight.php?id=" . (isset($_GET['cat_id']) ? $_GET['cat_id'] : ''));
    exit();
}

$weight_id = (int)$_GET['id'];
$cat_id = (int)$_GET['cat_id'];

// Database connection
$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Verify the weight record belongs to the user's cat
$stmt = $conn->prepare("SELECT id FROM weights WHERE id = ? AND cat_id = ? AND user_id = ?");
$stmt->bind_param("iii", $weight_id, $cat_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $stmt->close();
    $conn->close();
    $_SESSION['error_message'] = "Weight record not found or you do not have permission to delete it.";
    header("Location: weight.php?id=$cat_id");
    exit();
}
$stmt->close();

// Delete the weight record
$stmt = $conn->prepare("DELETE FROM weights WHERE id = ?");
$stmt->bind_param("i", $weight_id);

if ($stmt->execute()) {
    $_SESSION['success_message'] = "Weight record deleted successfully!";
} else {
    $_SESSION['error_message'] = "Failed to delete weight record: " . $stmt->error;
}

$stmt->close();
$conn->close();

// Redirect back to weight.php
header("Location: weight.php?id=$cat_id");
exit();
?>