<?php
session_start();
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') { header("Location: admin.php"); }
    else { header("Location: owner.php"); }
    exit();
}

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    if (empty($username) || empty($password)) { header("Location: login.php?error=" . urlencode("All fields are required.")); exit(); }
    $query = "SELECT id, username, password, role FROM users WHERE username = ?";
    $stmt = $conn->prepare($query); $stmt->bind_param("s", $username); $stmt->execute();
    $result = $stmt->get_result(); $user = $result->fetch_assoc();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id']; $_SESSION['username'] = $user['username']; $_SESSION['role'] = $user['role'];
        if ($user['role'] === 'admin') { header("Location: admin.php"); } else { header("Location: owner.php"); }
        exit();
    } else { header("Location: login.php?error=" . urlencode("Invalid username or password.")); }
    $stmt->close(); $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334e88 100%);
            position: relative; overflow: hidden;
        }
        body::before {
            content: ''; position: absolute; top: -50%; right: -30%; width: 600px; height: 600px;
            background: radial-gradient(circle, rgba(244,196,48,0.15) 0%, transparent 70%);
            border-radius: 50%; animation: floatGlow 8s ease-in-out infinite;
        }
        body::after {
            content: ''; position: absolute; bottom: -40%; left: -20%; width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(51,78,136,0.2) 0%, transparent 70%);
            border-radius: 50%; animation: floatGlow 10s ease-in-out infinite reverse;
        }
        @keyframes floatGlow { 0%, 100% { transform: translate(0,0); } 50% { transform: translate(30px,-20px); } }

        .auth-container {
            display: flex; width: 900px; max-width: 95vw; min-height: 520px;
            background: rgba(255,255,255,0.95); border-radius: 24px;
            box-shadow: 0 24px 80px rgba(0,0,0,0.3); overflow: hidden; position: relative; z-index: 1;
        }
        .auth-visual {
            width: 45%; background: linear-gradient(135deg, #0f172a 0%, #334e88 100%);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 48px; color: #fff; position: relative;
        }
        .auth-visual::before {
            content: ''; position: absolute; inset: 0;
            background: url('https://images.unsplash.com/photo-1592194996308-7b43878e84a6?w=600') center/cover;
            opacity: 0.12;
        }
        .auth-visual-content { position: relative; text-align: center; }
        .auth-visual-content img { width: 80px; height: 80px; border-radius: 16px; margin-bottom: 16px; }
        .auth-visual-content h2 { font-size: 28px; font-weight: 800; margin-bottom: 8px; color: #f4c430; }
        .auth-visual-content p { font-size: 14px; color: rgba(255,255,255,0.7); line-height: 1.6; }

        .auth-form-side { width: 55%; padding: 48px; display: flex; flex-direction: column; justify-content: center; }
        .auth-form-side h1 { font-size: 28px; font-weight: 800; color: #0f172a; margin-bottom: 6px; }
        .auth-form-side .subtitle { font-size: 14px; color: #64748b; margin-bottom: 28px; }

        .form-group { margin-bottom: 20px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px; }
        .form-input {
            width: 100%; padding: 12px 16px; font-family: 'Poppins', sans-serif; font-size: 14px;
            border: 1.5px solid #e2e8f0; border-radius: 10px; background: #f8fafc;
            transition: all 0.2s; outline: none; color: #1e293b;
        }
        .form-input:focus { border-color: #334e88; box-shadow: 0 0 0 3px rgba(51,78,136,0.12); background: #fff; }
        .input-icon-wrap { position: relative; }
        .input-icon-wrap i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 16px; }
        .input-icon-wrap .form-input { padding-left: 42px; }

        .btn-auth {
            width: 100%; padding: 14px; font-family: 'Poppins', sans-serif; font-size: 15px; font-weight: 700;
            border: none; border-radius: 10px; cursor: pointer; transition: all 0.3s; margin-top: 8px;
            background: linear-gradient(135deg, #0f172a, #334e88); color: #fff;
        }
        .btn-auth:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(51,78,136,0.3); }

        .auth-link { text-align: center; margin-top: 20px; font-size: 14px; color: #64748b; }
        .auth-link a { color: #334e88; font-weight: 600; text-decoration: none; }
        .auth-link a:hover { text-decoration: underline; }

        .alert { padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
        .alert-error { background: #fee2e2; color: #dc2626; border-left: 4px solid #ef4444; }
        .alert-success { background: #dcfce7; color: #15803d; border-left: 4px solid #22c55e; }

        .forgot-link { text-align: right; margin-top: -12px; margin-bottom: 8px; }
        .forgot-link a { font-size: 13px; color: #64748b; text-decoration: none; }
        .forgot-link a:hover { color: #334e88; }

        @media (max-width: 768px) {
            .auth-container { flex-direction: column; max-height: none; }
            .auth-visual { width: 100%; padding: 32px; min-height: 180px; }
            .auth-form-side { width: 100%; padding: 32px; }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-visual">
            <div class="auth-visual-content">
                <img src="images/vitapaws.png" alt="Vitapaw">
                <h2>Vitapaw</h2>
                <p>Your complete cat wellness companion. Track health, nutrition, and keep your furry friend happy.</p>
            </div>
        </div>
        <div class="auth-form-side">
            <h1>Welcome back</h1>
            <p class="subtitle">Sign in to your Vitapaw account</p>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_GET['error']); ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <div class="input-icon-wrap">
                        <i class="fas fa-user"></i>
                        <input type="text" class="form-input" name="username" placeholder="Enter your username" required autofocus>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-icon-wrap">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-input" name="password" placeholder="Enter your password" required>
                    </div>
                </div>
                <div class="forgot-link"><a href="register.php#forgot">Forgot password?</a></div>
                <button type="submit" class="btn-auth"><i class="fas fa-sign-in-alt"></i> Sign In</button>
            </form>
            <div class="auth-link">Don't have an account? <a href="register.php">Create one</a></div>
        </div>
    </div>
</body>
</html>