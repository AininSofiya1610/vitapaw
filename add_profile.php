<?php
session_start();

// Check if user is logged in (no role restriction, allowing owners)
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?error=" . urlencode("Unauthorized access! Please log in."));
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: owner.php?error=" . urlencode("Invalid request method"));
    exit();
}

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];
$pet_name = trim($_POST['petName']);
$age = !empty($_POST['age']) ? (int)$_POST['age'] : null;
$sex = !empty($_POST['sex']) ? trim($_POST['sex']) : null;
$breed = trim($_POST['breed']);
$weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
$colour = !empty($_POST['colour']) ? trim($_POST['colour']) : null;
$status = trim($_POST['status']);

// Handle file upload
$image = null;
if (isset($_FILES['petPhoto']) && $_FILES['petPhoto']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'images/';
    $image_file_name = uniqid() . '_' . basename($_FILES['petPhoto']['name']); // Unique filename to avoid conflicts
    $image = $upload_dir . $image_file_name;
    if (!move_uploaded_file($_FILES['petPhoto']['tmp_name'], $image)) {
        $image = null; // Fallback if upload fails
    }
}

// Validate required fields
if (empty($pet_name) || empty($breed) || empty($status)) {
    header("Location: owner.php?error=" . urlencode("Pet name, breed, and status are required"));
    exit();
}

// Insert into database
$stmt = $conn->prepare("INSERT INTO cat_profiles (user_id, pet_name, age, sex, breed, weight, colour, status, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isissdsss", $user_id, $pet_name, $age, $sex, $breed, $weight, $colour, $status, $image);

if ($stmt->execute()) {
    header("Location: owner.php?success=" . urlencode("Cat profile added successfully"));
} else {
    header("Location: owner.php?error=" . urlencode("Error adding profile: " . $conn->error));
}

$stmt->close();
$conn->close();
exit();
?>