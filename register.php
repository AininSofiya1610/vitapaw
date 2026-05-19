<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Vitapaw</title>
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
            content: ''; position: absolute; top: -50%; left: -30%; width: 600px; height: 600px;
            background: radial-gradient(circle, rgba(244,196,48,0.15) 0%, transparent 70%);
            border-radius: 50%; animation: floatGlow 8s ease-in-out infinite;
        }
        @keyframes floatGlow { 0%, 100% { transform: translate(0,0); } 50% { transform: translate(30px,-20px); } }

        .auth-container {
            display: flex; width: 900px; max-width: 95vw;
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
            background: url('https://images.unsplash.com/photo-1573865526739-10659fec78a5?w=600') center/cover;
            opacity: 0.12;
        }
        .auth-visual-content { position: relative; text-align: center; }
        .auth-visual-content img { width: 80px; height: 80px; border-radius: 16px; margin-bottom: 16px; }
        .auth-visual-content h2 { font-size: 28px; font-weight: 800; margin-bottom: 8px; color: #f4c430; }
        .auth-visual-content p { font-size: 14px; color: rgba(255,255,255,0.7); line-height: 1.6; }

        .auth-form-side { width: 55%; padding: 40px 48px; display: flex; flex-direction: column; justify-content: center; }
        .auth-form-side h1 { font-size: 26px; font-weight: 800; color: #0f172a; margin-bottom: 4px; }
        .auth-form-side .subtitle { font-size: 14px; color: #64748b; margin-bottom: 24px; }

        /* Tab switching */
        .auth-tabs { display: flex; gap: 0; margin-bottom: 24px; border-radius: 10px; background: #f1f5f9; padding: 4px; }
        .auth-tab { flex: 1; padding: 10px; text-align: center; font-size: 14px; font-weight: 600; border: none; background: transparent; color: #64748b; cursor: pointer; border-radius: 8px; transition: all 0.2s; font-family: 'Poppins', sans-serif; }
        .auth-tab.active { background: #fff; color: #0f172a; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }

        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px; }
        .form-input {
            width: 100%; padding: 11px 16px; font-family: 'Poppins', sans-serif; font-size: 14px;
            border: 1.5px solid #e2e8f0; border-radius: 10px; background: #f8fafc;
            transition: all 0.2s; outline: none; color: #1e293b;
        }
        .form-input:focus { border-color: #334e88; box-shadow: 0 0 0 3px rgba(51,78,136,0.12); background: #fff; }
        .input-icon-wrap { position: relative; }
        .input-icon-wrap i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 15px; }
        .input-icon-wrap .form-input { padding-left: 42px; }

        .btn-auth {
            width: 100%; padding: 13px; font-family: 'Poppins', sans-serif; font-size: 15px; font-weight: 700;
            border: none; border-radius: 10px; cursor: pointer; transition: all 0.3s; margin-top: 4px;
            background: linear-gradient(135deg, #0f172a, #334e88); color: #fff;
        }
        .btn-auth:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(51,78,136,0.3); }

        .auth-link { text-align: center; margin-top: 16px; font-size: 14px; color: #64748b; }
        .auth-link a { color: #334e88; font-weight: 600; text-decoration: none; }
        .auth-link a:hover { text-decoration: underline; }

        .alert { padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 500; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
        .alert-error { background: #fee2e2; color: #dc2626; border-left: 4px solid #ef4444; }
        .alert-success { background: #dcfce7; color: #15803d; border-left: 4px solid #22c55e; }

        .auth-panel { display: none; }
        .auth-panel.active { display: block; }

        .forgot-link { text-align: right; margin-top: -8px; margin-bottom: 4px; }
        .forgot-link a { font-size: 13px; color: #64748b; text-decoration: none; }
        .forgot-link a:hover { color: #334e88; }

        .pwd-hint { font-size: 12px; color: #94a3b8; margin-top: 4px; }
        .divider { text-align: center; color: #94a3b8; font-size: 12px; margin: 16px 0; position: relative; }
        .divider::before, .divider::after { content: ''; position: absolute; top: 50%; width: 40%; height: 1px; background: #e2e8f0; }
        .divider::before { left: 0; } .divider::after { right: 0; }

        /* Forgot password form */
        .forgot-panel { display: none; }
        .forgot-panel.active { display: block; }

        @media (max-width: 768px) {
            .auth-container { flex-direction: column; }
            .auth-visual { width: 100%; padding: 28px; min-height: 160px; }
            .auth-form-side { width: 100%; padding: 28px; }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-visual">
            <div class="auth-visual-content">
                <img src="images/vitapaws.png" alt="Vitapaw">
                <h2>Vitapaw</h2>
                <p>Join thousands of cat owners tracking health, nutrition, and wellness for their furry companions.</p>
            </div>
        </div>
        <div class="auth-form-side">
            <!-- Tab Header -->
            <div class="auth-tabs" id="mainTabs">
                <button class="auth-tab" data-panel="signin" id="tabSignin">Sign In</button>
                <button class="auth-tab active" data-panel="signup" id="tabSignup">Create Account</button>
            </div>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_GET['error']); ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?></div>
            <?php endif; ?>

            <!-- Sign In Panel -->
            <div class="auth-panel" id="panel-signin">
                <h1>Welcome back</h1>
                <p class="subtitle">Sign in to continue</p>
                <form method="POST" action="signin.php">
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <div class="input-icon-wrap"><i class="fas fa-user"></i><input type="text" class="form-input" name="username" placeholder="Enter username" required></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <div class="input-icon-wrap"><i class="fas fa-lock"></i><input type="password" class="form-input" name="password" placeholder="Enter password" required></div>
                    </div>
                    <div class="forgot-link"><a href="#" id="showForgot">Forgot password?</a></div>
                    <button type="submit" class="btn-auth"><i class="fas fa-sign-in-alt"></i> Sign In</button>
                </form>
            </div>

            <!-- Sign Up Panel -->
            <div class="auth-panel active" id="panel-signup">
                <h1>Create account</h1>
                <p class="subtitle">Start tracking your cat's wellness</p>
                <form method="POST" action="signup.php">
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <div class="input-icon-wrap"><i class="fas fa-user"></i><input type="text" class="form-input" name="username" placeholder="Choose a username" required></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <div class="input-icon-wrap"><i class="fas fa-envelope"></i><input type="email" class="form-input" name="email" placeholder="Enter your email" required></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <div class="input-icon-wrap"><i class="fas fa-lock"></i><input type="password" class="form-input" name="password" placeholder="Minimum 8 characters" required></div>
                        <div class="pwd-hint">Must contain letters and numbers, min 8 chars</div>
                    </div>
                    <button type="submit" class="btn-auth"><i class="fas fa-user-plus"></i> Create Account</button>
                </form>
            </div>

            <!-- Forgot Password Panel -->
            <div class="forgot-panel" id="panel-forgot">
                <h1>Reset Password</h1>
                <p class="subtitle">Enter your email to receive a reset link</p>
                <form method="POST" action="forgot_password.php">
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <div class="input-icon-wrap"><i class="fas fa-envelope"></i><input type="email" class="form-input" name="email" placeholder="Enter your registered email" required></div>
                    </div>
                    <button type="submit" class="btn-auth"><i class="fas fa-paper-plane"></i> Send Reset Link</button>
                </form>
                <div class="auth-link" style="margin-top:16px;"><a href="#" id="backToLogin"><i class="fas fa-arrow-left"></i> Back to Sign In</a></div>
            </div>
        </div>
    </div>

<script>
// Tab switching
document.querySelectorAll('.auth-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.auth-panel').forEach(p => p.classList.remove('active'));
        document.getElementById('panel-forgot').classList.remove('active');
        document.getElementById('mainTabs').style.display = '';
        this.classList.add('active');
        document.getElementById('panel-' + this.dataset.panel).classList.add('active');
    });
});

// Forgot password
document.getElementById('showForgot').addEventListener('click', function(e) {
    e.preventDefault();
    document.querySelectorAll('.auth-panel').forEach(p => p.classList.remove('active'));
    document.getElementById('mainTabs').style.display = 'none';
    document.getElementById('panel-forgot').classList.add('active');
});
document.getElementById('backToLogin').addEventListener('click', function(e) {
    e.preventDefault();
    document.getElementById('panel-forgot').classList.remove('active');
    document.getElementById('mainTabs').style.display = '';
    document.getElementById('tabSignin').click();
});

// Auto-show sign in tab if URL has #forgot or error/success from signin
const hash = window.location.hash;
if (hash === '#forgot') { document.getElementById('showForgot').click(); }
const params = new URLSearchParams(window.location.search);
if (params.has('error') || params.has('success')) {
    // If the message mentions password reset, stay on appropriate tab
    const msg = (params.get('error') || params.get('success') || '').toLowerCase();
    if (msg.includes('sign in') || msg.includes('invalid') || msg.includes('password')) {
        document.getElementById('tabSignin').click();
    }
}
</script>
</body>
</html>