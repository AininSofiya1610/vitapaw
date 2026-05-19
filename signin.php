<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli("localhost", "root", "", "cat_wellness");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Validate inputs
    if (empty($username) || empty($password)) {
        $error = "Username and password are required!";
        header("Location: register.php?error=" . urlencode($error));
        exit();
    }

    // Check user credentials
    $query = "SELECT id, username, password, role FROM users WHERE username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] == 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: owner.php");
            }
        } else {
            $error = "Invalid password!";
            header("Location: register.php?error=" . urlencode($error));
        }
    } else {
        $error = "No user found with that username!";
        header("Location: register.php?error=" . urlencode($error));
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: register.php");
}
?>