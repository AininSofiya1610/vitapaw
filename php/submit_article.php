<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Please log in to submit content.']);
    exit();
}

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST['title']);
    $category = trim($_POST['category']);
    $article_link = trim($_POST['article_link']);
    $user_id = $_SESSION['user_id'];

    if (empty($title) || empty($category) || empty($article_link)) {
        echo json_encode(['success' => false, 'error' => 'Title, category, and article link are required']);
        $conn->close();
        exit();
    }

    // Validate URL (basic check)
    if (!filter_var($article_link, FILTER_VALIDATE_URL)) {
        echo json_encode(['success' => false, 'error' => 'Please enter a valid URL']);
        $conn->close();
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO articles (user_id, title, category, article_link) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $title, $category, $article_link);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error submitting article: ' . $conn->error]);
    }
    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?>