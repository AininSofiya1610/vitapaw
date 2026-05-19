<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    session_destroy();
    header("Location: register.php?error=" . urlencode("Unauthorized access! Please log in."));
    exit();
}

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Prevent admin from deleting their own account
if ($id == $_SESSION['user_id']) {
    $error = "Cannot delete your own account!";
    error_log("Deletion error: $error", 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
    header("Location: admin.php#manage-users&error=" . urlencode($error));
    exit();
}

// Delete dependent records from cat_profiles
$stmt = $conn->prepare("DELETE FROM cat_profiles WHERE user_id = ?");
if ($stmt === false) {
    $error = "Prepare failed for cat_profiles: " . $conn->error;
} else {
    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) {
        $error = "Failed to delete cat profiles: " . $stmt->error;
    }
    $stmt->close();
}

// Delete dependent records from pending_articles
if (!isset($error)) {
    $stmt = $conn->prepare("DELETE FROM pending_articles WHERE user_id = ?");
    if ($stmt === false) {
        $error = "Prepare failed for pending_articles: " . $conn->error;
    } else {
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            $error = "Failed to delete pending articles: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Delete dependent records from wellness_tips
if (!isset($error)) {
    $stmt = $conn->prepare("DELETE FROM wellness_tips WHERE user_id = ?");
    if ($stmt === false) {
        $error = "Prepare failed for wellness_tips: " . $conn->error;
    } else {
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            $error = "Failed to delete wellness tips: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Delete dependent records from password_resets
if (!isset($error)) {
    $stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
    if ($stmt === false) {
        $error = "Prepare failed for password_resets: " . $conn->error;
    } else {
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            $error = "Failed to delete password reset requests: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Delete the user from users table
if (!isset($error)) {
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    if ($stmt === false) {
        $error = "Prepare failed for users: " . $conn->error;
    } else {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $stmt->close();
            header("Location: admin.php#manage-users&success=" . urlencode("User and associated records deleted successfully!"));
            exit();
        } else {
            $error = "Failed to delete user: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle errors
if (isset($error)) {
    error_log("Deletion error: $error", 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
    header("Location: admin.php#manage-users&error=" . urlencode($error));
    exit();
}

$conn->close();
?>