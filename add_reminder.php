<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$user_id = $_SESSION['user_id'];
$cat_id = $_POST['cat_id'];
$type = $_POST['type'];
$title = $_POST['title'];
$description = $_POST['description'];
$venue = $_POST['venue'];
// Parse the date (e.g., "29 JULY 2025") to 'Y-m-d' format
$date = DateTime::createFromFormat('d F Y', $_POST['date'] . ' 2025')->format('Y-m-d');

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit();
}

switch ($type) {
    case 'vaccination':
        $stmt = $conn->prepare("INSERT INTO vaccinations (cat_id, user_id, vaccine_details, veterinarian, vaccine_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $cat_id, $user_id, $description, $venue, $date);
        break;
    case 'consultation':
        $stmt = $conn->prepare("INSERT INTO consultations (cat_id, user_id, details, veterinarian, consultation_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $cat_id, $user_id, $description, $venue, $date);
        break;
    case 'medication':
        $stmt = $conn->prepare("INSERT INTO medications (cat_id, user_id, medication_name, dosage, date_administered) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $cat_id, $user_id, $title, $description, $date);
        break;
    case 'feeding':
        $stmt = $conn->prepare("INSERT INTO feeding (cat_id, user_id, details, venue, date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $cat_id, $user_id, $description, $venue, $date);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid reminder type.']);
        exit();
}

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Reminder added successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to add reminder: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>