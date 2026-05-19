<?php
session_start();

// Check if user is authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$table = isset($_POST['table']) ? $_POST['table'] : '';

if (!$id || !$table) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID or table']);
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit();
}

// Validate table and construct delete query
$valid_tables = ['consultations', 'medications', 'vaccinations', 'food_drink', 'nutrition_plans'];
if (!in_array($table, $valid_tables)) {
    echo json_encode(['success' => false, 'error' => 'Invalid table']);
    exit();
}

$sql = "DELETE FROM $table WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $id, $user_id);

if ($stmt->execute()) {
    $affected_rows = $stmt->affected_rows;
    if ($affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Reminder deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'No record found or unauthorized']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Deletion failed: ' . $conn->error]);
}

$stmt->close();
$conn->close();
?>