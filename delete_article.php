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
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;

$stmt = $conn->prepare("DELETE FROM pending_articles WHERE id = ?");
if ($stmt === false) {
    $error = "Prepare failed: " . $conn->error;
} else {
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $stmt->close();
        header("Location: admin.php?page=$page#manage-article-suggestions&success=" . urlencode("Article deleted successfully!"));
        exit();
    } else {
        $error = "Failed to delete article: " . $conn->error;
    }
    $stmt->close();
}

$conn->close();
?>
