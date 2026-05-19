<?php
$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$query = "SELECT id, title, article_link, category FROM articles ORDER BY created_at DESC";
$result = $conn->query($query);

$articles = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $articles[] = $row;
    }
}

$conn->close();

header('Content-Type: application/json');
echo json_encode($articles);
?>