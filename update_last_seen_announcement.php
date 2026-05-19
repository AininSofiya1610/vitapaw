<?php

session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Not logged in');
}
$user_id = $_SESSION['user_id'];

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    http_response_code(500);
    exit('DB error');
}

// Get latest announcement ID
$result = $conn->query("SELECT MAX(id) AS max_id FROM announcements");
$latest_announcement_id = 0;
if ($result && $row = $result->fetch_assoc()) {
    $latest_announcement_id = (int)$row['max_id'];
}

// Update user's last seen announcement
$stmt = $conn->prepare("UPDATE users SET last_seen_announcement_id = ? WHERE id = ?");
$stmt->bind_param("ii", $latest_announcement_id, $user_id);
$stmt->execute();
$stmt->close();
$conn->close();

echo json_encode(['success' => true]);
?>