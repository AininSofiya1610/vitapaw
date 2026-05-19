<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch all articles (no user_id filter)
$query = "SELECT id, title, pdf_path, category FROM articles ORDER BY created_at DESC";
$result = $conn->query($query);

$articles = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $articles[] = $row;
    }
}

$conn->close();

// Return articles as JSON
header('Content-Type: application/json');
echo json_encode($articles);
?>