<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index1.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    file_put_contents('debug.txt', "Connection failed: " . $conn->connect_error . "\n", FILE_APPEND);
    die("Connection failed: " . $conn->connect_error);
}

$id = (int)$_GET['id']; // Cast to integer for safety
$user_id = $_SESSION['user_id'];

// Debug the received values
file_put_contents('debug.txt', "Received: id=$id, user_id=$user_id\n", FILE_APPEND);

// Fetch the current image to clean up if needed
$stmt = $conn->prepare("SELECT image FROM cat_profiles WHERE id = ? AND user_id = ?");
if ($stmt === false) {
    file_put_contents('debug.txt', "Prepare failed (fetch image): " . $conn->error . "\n", FILE_APPEND);
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$current = $result->fetch_assoc();
$stmt->close();

$image_to_delete = $current['image'] ?? 'default-cat.png'; // Get the current image

// Perform the deletion
$stmt = $conn->prepare("DELETE FROM cat_profiles WHERE id = ? AND user_id = ?");
if ($stmt === false) {
    file_put_contents('debug.txt', "Prepare failed (delete): " . $conn->error . "\n", FILE_APPEND);
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("ii", $id, $user_id);
if (!$stmt->execute()) {
    file_put_contents('debug.txt', "Delete failed: " . $stmt->error . "\n", FILE_APPEND);
    die("Delete failed: " . $stmt->error);
}

// Check if deletion was successful
if ($stmt->affected_rows > 0) {
    file_put_contents('debug.txt', "Delete successful for profile ID: $id\n", FILE_APPEND);
    // Clean up the image file if it exists and is not the default image
    if ($image_to_delete !== 'default-cat.png' && file_exists($image_to_delete)) {
        if (unlink($image_to_delete)) {
            file_put_contents('debug.txt', "Deleted image file: $image_to_delete\n", FILE_APPEND);
        } else {
            file_put_contents('debug.txt', "Failed to delete image file: $image_to_delete\n", FILE_APPEND);
        }
    }
} else {
    file_put_contents('debug.txt', "No rows deleted for profile ID: $id\n", FILE_APPEND);
}

$stmt->close();
$conn->close();

header("Location: owner.php");
exit();
?>