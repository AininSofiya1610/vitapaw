<?php
session_start();

// Check if user is authenticated
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Database connection
$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit();
}

// Get data from POST request
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$table = isset($_POST['table']) ? $_POST['table'] : '';

if ($id <= 0 || !in_array($table, ['food_drink'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

// Verify the record belongs to the user
$check_query = "SELECT user_id FROM $table WHERE id = ?";
$stmt = $conn->prepare($check_query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$record = $result->fetch_assoc();
$stmt->close();

if (!$record || $record['user_id'] != $user_id) {
    echo json_encode(['success' => false, 'error' => 'Record not found or unauthorized']);
    exit();
}

// Delete the record
$delete_query = "DELETE FROM $table WHERE id = ?";
$stmt = $conn->prepare($delete_query);
$stmt->bind_param("i", $id);
$success = $stmt->execute();
$stmt->close();
$conn->close();

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Record deleted successfully']);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to delete record']);
}
?>