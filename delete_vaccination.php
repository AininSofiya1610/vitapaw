<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if vaccination ID and cat ID are provided
if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_GET['cat_id']) || !is_numeric($_GET['cat_id'])) {
    header("Location: vacc.php");
    exit();
}

$vaccination_id = (int)$_GET['id'];
$cat_id = (int)$_GET['cat_id'];

// Database connection
$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Verify the vaccination record belongs to the user's cat
$stmt = $conn->prepare("SELECT cat_id FROM vaccinations WHERE id = ? AND cat_id = ?");
$stmt->bind_param("ii", $vaccination_id, $cat_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    header("Location: vacc.php?id=$cat_id");
    exit();
}
$stmt->close();

// Delete the vaccination record
$stmt = $conn->prepare("DELETE FROM vaccinations WHERE id = ? AND cat_id = ?");
$stmt->bind_param("ii", $vaccination_id, $cat_id);
$stmt->execute();
$stmt->close();
$conn->close();

// Redirect back to vacc.php
$_SESSION['success_message'] = "Vaccination record deleted successfully!";
header("Location: vacc.php?id=$cat_id");
exit();
?>