<?php
session_start();
$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$error = ''; $success = '';

if (empty($token)) { $error = "Invalid or missing token!"; }
else {
    $query = "SELECT user_id FROM password_resets WHERE token = ? AND status = 'pending' AND expires_at > NOW()";
    $stmt = $conn->prepare($query); $stmt->bind_param("s", $token); $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $reset = $result->fetch_assoc(); $user_id = $reset['user_id'];
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $new_password = trim($_POST['new_password']);
            $confirm_password = trim($_POST['confirm_password']);
            if (empty($new_password) || empty($confirm_password)) { $error = "Both password fields are required!"; }
            elseif ($new_password !== $confirm_password) { $error = "Passwords do not match!"; }
            elseif (strlen($new_password) < 8) { $error = "Password must be at least 8 characters!"; }
            elseif (!preg_match("/[A-Za-z].*[0-9]|[0-9].*[A-Za-z]/", $new_password)) { $error = "Password must contain both letters and numbers!"; }
            else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $conn->begin_transaction();
                try {
                    $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $hashed_password, $user_id); $update_stmt->execute();
                    $delete_stmt = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
                    $delete_stmt->bind_param("s", $token); $delete_stmt->execute();
                    $conn->commit();
                    $success = "Password reset successfully! Redirecting to login...";
                    $update_stmt->close(); $delete_stmt->close();
                    header("Refresh:2;url=login.php?success=" . urlencode("Password reset successful. Please log in."));
                    exit();
                } catch (Exception $e) { $conn->rollback(); $error = "An error occurred. Please try again."; }
            }
        }
    } else { $error = "Invalid or expired token!"; }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334e88 100%);
        }
        .reset-card {
            width: 440px; max-width: 90vw; background: rgba(255,255,255,0.95); border-radius: 24px;
            box-shadow: 0 24px 80px rgba(0,0,0,0.3); padding: 48px; text-align: center;
        }
        .reset-card img { width: 60px; height: 60px; border-radius: 14px; margin-bottom: 12px; }
        .reset-card h1 { font-size: 24px; font-weight: 800; color: #0f172a; margin-bottom: 4px; }
        .reset-card .subtitle { font-size: 14px; color: #64748b; margin-bottom: 24px; }

        .form-group { margin-bottom: 16px; text-align: left; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px; }
        .form-input {
            width: 100%; padding: 12px 16px; font-family: 'Poppins', sans-serif; font-size: 14px;
            border: 1.5px solid #e2e8f0; border-radius: 10px; background: #f8fafc;
            transition: all 0.2s; outline: none; color: #1e293b;
        }
        .form-input:focus { border-color: #334e88; box-shadow: 0 0 0 3px rgba(51,78,136,0.12); background: #fff; }
        .input-icon-wrap { position: relative; }
        .input-icon-wrap i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
        .input-icon-wrap .form-input { padding-left: 42px; }

        .btn-auth {
            width: 100%; padding: 13px; font-family: 'Poppins', sans-serif; font-size: 15px; font-weight: 700;
            border: none; border-radius: 10px; cursor: pointer; transition: all 0.3s; margin-top: 8px;
            background: linear-gradient(135deg, #0f172a, #334e88); color: #fff;
        }
        .btn-auth:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(51,78,136,0.3); }

        .alert { padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 500; margin-bottom: 20px; text-align: left; display: flex; align-items: center; gap: 8px; }
        .alert-error { background: #fee2e2; color: #dc2626; border-left: 4px solid #ef4444; }
        .alert-success { background: #dcfce7; color: #15803d; border-left: 4px solid #22c55e; }
        .back-link { margin-top: 20px; font-size: 14px; }
        .back-link a { color: #334e88; font-weight: 600; text-decoration: none; }
        .pwd-hint { font-size: 12px; color: #94a3b8; margin-top: 4px; text-align: left; }
    </style>
</head>
<body>
    <div class="reset-card">
        <img src="images/vitapaws.png" alt="Vitapaw">
        <h1>Reset Password</h1>
        <p class="subtitle">Choose a new password for your account</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php else: ?>
            <?php if (empty($error) || strpos($error, 'token') === false): ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <div class="input-icon-wrap"><i class="fas fa-lock"></i><input type="password" class="form-input" name="new_password" placeholder="Enter new password" required></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm Password</label>
                    <div class="input-icon-wrap"><i class="fas fa-lock"></i><input type="password" class="form-input" name="confirm_password" placeholder="Re-enter password" required></div>
                    <div class="pwd-hint">Min 8 characters with letters and numbers</div>
                </div>
                <button type="submit" class="btn-auth"><i class="fas fa-key"></i> Reset Password</button>
            </form>
            <?php endif; ?>
        <?php endif; ?>
        <div class="back-link"><a href="login.php"><i class="fas fa-arrow-left"></i> Back to Sign In</a></div>
    </div>
</body>
</html>