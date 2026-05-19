<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index1.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    // Return a default profile on connection failure
    header('Content-Type: application/json');
    echo json_encode(['id' => 0, 'pet_name' => 'Unknown Cat', 'image' => 'default-cat.png']);
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM cat_profiles WHERE id = ? AND user_id = ?");
if ($stmt === false) {
    header('Content-Type: application/json');
    echo json_encode(['id' => 0, 'pet_name' => 'Unknown Cat', 'image' => 'default-cat.png']);
    exit();
}

$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$profile = $result->fetch_assoc();

header('Content-Type: application/json');
// Return default profile if no match is found
echo json_encode($profile ?: ['id' => 0, 'pet_name' => 'Unknown Cat', 'image' => 'default-cat.png']);

$stmt->close();
$conn->close();
?>