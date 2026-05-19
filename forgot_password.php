<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli("localhost", "root", "", "cat_wellness");
    if ($conn->connect_error) {
        header("Location: register.php?error=" . urlencode("Database connection failed."));
        exit();
    }

    $email = trim($_POST['email']);

    // Validate email
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: register.php?error=" . urlencode("Please enter a valid email address."));
        exit();
    }

    // Check if user exists
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $user_id = $user['id'];

        // Delete any existing pending resets for this user (clean slate)
        $del = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
        $del->bind_param("i", $user_id);
        $del->execute();
        $del->close();

        // Generate a new token
        $token = bin2hex(random_bytes(32));
        $request_date = date('Y-m-d H:i:s');
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Insert reset request
        $insert = $conn->prepare("INSERT INTO password_resets (user_id, email, token, status, request_date, expires_at) VALUES (?, ?, ?, 'pending', ?, ?)");
        $insert->bind_param("issss", $user_id, $email, $token, $request_date, $expires_at);

        if ($insert->execute()) {
            $insert->close();
            $stmt->close();
            $conn->close();

            // Redirect directly to the reset password page with the token
            header("Location: http://localhost/cat_wellness%20-%20Copy/reset_password.php?token=" . $token);
            exit();
        } else {
            header("Location: register.php?error=" . urlencode("Failed to process reset request. Try again."));
        }
    } else {
        // Don't reveal whether email exists or not (security best practice)
        // But for a school project, we can be helpful:
        header("Location: register.php?error=" . urlencode("No account found with that email address."));
    }

    $stmt->close();
    $conn->close();
} else {
    // If accessed directly via GET, redirect to register page's forgot panel
    header("Location: register.php#forgot");
}
?>