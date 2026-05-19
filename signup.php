<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli("localhost", "root", "", "cat_wellness");
    if ($conn->connect_error) {
        header("Location: register.php?error=" . urlencode("Database connection failed. Please try again later."));
        exit();
    }

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']); // Trim password for consistency

    // Validate inputs
    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required!";
        header("Location: register.php?error=" . urlencode($error));
        exit();
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
        header("Location: register.php?error=" . urlencode($error));
        exit();
    }

    // Validate password strength
    if (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long!";
        header("Location: register.php?error=" . urlencode($error));
        exit();
    }
    if (!preg_match("/[A-Za-z].*[0-9]|[0-9].*[A-Za-z]/", $password)) {
        $error = "Password must contain both letters and numbers!";
        header("Location: register.php?error=" . urlencode($error));
        exit();
    }

    // Check for duplicate username or email
    $check_query = "SELECT id FROM users WHERE username = ? OR email = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param("ss", $username, $email);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        $error = "Username or email already exists!";
        header("Location: register.php?error=" . urlencode($error));
        $check_stmt->close();
        $conn->close();
        exit();
    }
    $check_stmt->close();

    // Hash password and insert user
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $insert_query = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
    $insert_stmt = $conn->prepare($insert_query);
    $insert_stmt->bind_param("sss", $username, $email, $hashed_password);

    if ($insert_stmt->execute()) {
        header("Location: register.php?success=" . urlencode("Registration successful. Please sign in."));
    } else {
        $error = "Registration failed. Please try again.";
        header("Location: register.php?error=" . urlencode($error));
    }

    $insert_stmt->close();
    $conn->close();
    exit();
} else {
    header("Location: register.php");
    exit();
}
?>