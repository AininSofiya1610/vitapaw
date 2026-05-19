<?php
// Start session at the very top before any output
session_start();

// Check if session is valid and user is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // Destroy session and redirect if not authorized
    session_destroy();
    header("Location: register.php?error=" . urlencode("Unauthorized access! Please log in."));
    exit();
}

// Regenerate session ID to prevent session fixation
if (!isset($_SESSION['created'])) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
} elseif (time() - $_SESSION['created'] > 1800) { // 30 minutes timeout
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Rest of your existing code remains the same until HTML...
// Fetch all users
$user_query = "SELECT id, username, email, role FROM users ORDER BY role, username";
$user_result = $conn->query($user_query);
if ($user_result === false) {
    error_log("Query failed for users: " . $conn->connect_error, 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
    $user_result = false; // Empty result fallback
}

// Fetch all cat profiles
$cat_query = "SELECT c.id, c.pet_name, c.age, c.sex, u.username 
              FROM cat_profiles c 
              JOIN users u ON c.user_id = u.id 
              ORDER BY u.username, c.pet_name";
$cat_result = $conn->query($cat_query);
if ($cat_result === false) {
    error_log("Query failed for cat profiles: " . $conn->connect_error, 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
    $cat_result = false; // Empty result fallback
}

// Fetch password reset requests
$reset_query = "SELECT pr.id, pr.user_id, pr.status, pr.request_date, u.username, u.email 
                FROM password_resets pr 
                JOIN users u ON pr.user_id = u.id 
                WHERE pr.status = 'pending' 
                ORDER BY pr.request_date DESC";
$reset_result = $conn->query($reset_query);
if ($reset_result === false) {
    error_log("Query failed for password resets: " . $conn->connect_error, 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
    $reset_result = false; // Empty result fallback
}

// Fetch announcements
$announce_query = "SELECT id, title, description, announcement_date FROM announcements ORDER BY announcement_date DESC";
$announce_result = $conn->query($announce_query);
if ($announce_result === false) {
    error_log("Query failed for announcements: " . $conn->connect_error, 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
    $announcements = [];
} else {
    while ($row = $announce_result->fetch_assoc()) {
        $announcements[] = $row;
    }
}

// Handle new announcement submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_announcement'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $announcement_date = trim($_POST['announcement_date']);
    
    if (!empty($title) && !empty($description) && !empty($announcement_date)) {
        $stmt = $conn->prepare("INSERT INTO announcements (title, description, announcement_date) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $title, $description, $announcement_date);
        $stmt->execute();
        $stmt->close();
        header("Location: admin.php?success=" . urlencode("Announcement posted successfully!"));
        exit();
    } else {
        $error = "All fields are required!";
    }
}

// Handle edit announcement (fetch data for editing)
$edit_announcement = null;
if (isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
    $stmt = $conn->prepare("SELECT id, title, description, announcement_date FROM announcements WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_announcement = $result->fetch_assoc();
    }
    $stmt->close();
}

// Handle update announcement
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_announcement'])) {
    $id = $_POST['id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $announcement_date = trim($_POST['announcement_date']);
    
    if (!empty($title) && !empty($description) && !empty($announcement_date)) {
        $stmt = $conn->prepare("UPDATE announcements SET title = ?, description = ?, announcement_date = ? WHERE id = ?");
        $stmt->bind_param("sssi", $title, $description, $announcement_date, $id);
        $stmt->execute();
        $stmt->close();
        header("Location: admin.php?success=" . urlencode("Announcement updated successfully!"));
        exit();
    } else {
        $error = "All fields are required!";
    }
}

// Handle approve password reset request
if (isset($_GET['approve_reset_id'])) {
    $reset_id = $_GET['approve_reset_id'];

    // Generate a unique token and expiration (1 hour from now)
    $token = bin2hex(random_bytes(32));
    $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); // 1 hour from now (e.g., 2025-06-02 12:37:00)

    $stmt = $conn->prepare("UPDATE password_resets SET status = 'approved', token = ?, expires_at = ? WHERE id = ?");
    if ($stmt === false) {
        $error = "Prepare failed: " . $conn->error;
    } else {
        $stmt->bind_param("ssi", $token, $expires_at, $reset_id);
        if ($stmt->execute()) {
            $stmt->close();
            error_log("Reset token for request $reset_id: $token", 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
            header("Location: admin.php#manage-password-resets&success=" . urlencode("Reset request approved. Token logged for testing."));
            exit();
        } else {
            $error = "Failed to approve reset: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle deny password reset request
if (isset($_GET['deny_reset_id'])) {
    $reset_id = $_GET['deny_reset_id'];

    $stmt = $conn->prepare("DELETE FROM password_resets WHERE id = ?");
    if ($stmt === false) {
        $error = "Prepare failed: " . $conn->error;
    } else {
        $stmt->bind_param("i", $reset_id);
        if ($stmt->execute()) {
            $stmt->close();
            header("Location: admin.php#manage-password-resets&success=" . urlencode("Reset request denied and removed."));
            exit();
        } else {
            $error = "Failed to deny reset: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle manual password reset
if (isset($_GET['manual_reset_id'])) {
    $user_id = $_GET['manual_reset_id'];
    $new_password = bin2hex(random_bytes(8)); // Temporary password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    if ($stmt === false) {
        $error = "Prepare failed: " . $conn->error;
    } else {
        $stmt->bind_param("si", $hashed_password, $user_id);
        if ($stmt->execute()) {
            $stmt->close();
            $stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ? AND status = 'pending'");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();
            error_log("Manual reset for user $user_id: New password $new_password", 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
            header("Location: admin.php#manage-password-resets&success=" . urlencode("Password manually reset. New password logged."));
            exit();
        } else {
            $error = "Failed to reset password: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle delete announcement
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();
    header("Location: admin.php?success=" . urlencode("Announcement deleted successfully!"));
    exit();
}
// Handle approve/reject article suggestion
if ($_SERVER["REQUEST_METHOD"] == "POST" && (isset($_POST['approve']) || isset($_POST['reject']))) {
    $article_id = $_POST['article_id'];
    $status = isset($_POST['approve']) ? 'approved' : 'rejected';
    $page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;

    $stmt = $conn->prepare("UPDATE pending_articles SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $article_id);
    if ($stmt->execute()) {
        $message = $status === 'approved' ? "Article suggestion approved successfully!" : "Article suggestion rejected successfully!";
        header("Location: admin.php?page=$page#manage-article-suggestions&success=" . urlencode($message));
    } else {
        $error = "Failed to update article suggestion: " . $stmt->error;
    }
    $stmt->close();
    exit();
}



// Handle approve/reject wellness tip
if ($_SERVER["REQUEST_METHOD"] == "POST" && (isset($_POST['approve_tip']) || isset($_POST['reject_tip']))) {
    $tip_id = $_POST['tip_id'];
    $status = isset($_POST['approve_tip']) ? 'approved' : 'rejected';
    $tip_page = isset($_GET['tip_page']) && is_numeric($_GET['tip_page']) ? (int)$_GET['tip_page'] : 1;

    $stmt = $conn->prepare("UPDATE wellness_tips SET status = ? WHERE id = ?");
    if ($stmt === false) {
        $error = "Prepare failed: " . $conn->error;
    } else {
        $stmt->bind_param("si", $status, $tip_id);
        if ($stmt->execute()) {
            $message = $status === 'approved' ? "Wellness tip approved successfully!" : "Wellness tip rejected successfully!";
            header("Location: admin.php?tip_page=$tip_page#manage-wellness-tips&success=" . urlencode($message));
        } else {
            $error = "Failed to update wellness tip: " . $stmt->error;
        }
        $stmt->close();
    }
    exit();
}

// Handle approve/reject wellness tip
if ($_SERVER["REQUEST_METHOD"] == "POST" && (isset($_POST['approve_tip']) || isset($_POST['reject_tip']))) {
    $tip_id = $_POST['tip_id'];
    $status = isset($_POST['approve_tip']) ? 'approved' : 'rejected';
    $tip_page = isset($_GET['tip_page']) && is_numeric($_GET['tip_page']) ? (int)$_GET['tip_page'] : 1;

    $stmt = $conn->prepare("UPDATE wellness_tips SET status = ? WHERE id = ?");
    if ($stmt === false) {
        $error = "Prepare failed: " . $conn->error;
    } else {
        $stmt->bind_param("si", $status, $tip_id);
        if ($stmt->execute()) {
            $message = $status === 'approved' ? "Wellness tip approved successfully!" : "Wellness tip rejected successfully!";
            header("Location: admin.php?tip_page=$tip_page&success=" . urlencode($message));
        } else {
            $error = "Failed to update wellness tip: " . $stmt->error;
        }
        $stmt->close();
    }
    exit();
}

// Handle admin adding an article
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_article'])) {
    $article_link = trim($_POST['article_link']);
    $notes = trim($_POST['notes']);
    $category = trim($_POST['category']) ?: 'Admin Added';

    if (!empty($article_link) && !empty($notes)) {
        if (!filter_var($article_link, FILTER_VALIDATE_URL)) {
            $error = "Invalid article link!";
        } else {
            $user_id = $_SESSION['user_id'];
            $status = 'approved'; // Admin adds as approved
            $submitted_at = date('Y-m-d H:i:s');
            $stmt = $conn->prepare("INSERT INTO pending_articles (user_id, article_link, notes, status, submitted_at) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issss", $user_id, $article_link, $notes, $status, $submitted_at);
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: admin.php?success=" . urlencode("Article added successfully!"));
                exit();
            } else {
                $error = "Failed to add article: " . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $error = "Article link and notes are required!";
    }
}

// Handle admin adding a wellness tip
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_wellness_tip'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);

    if (!empty($title) && !empty($description)) {
        $user_id = $_SESSION['user_id'];
        $status = 'approved'; // Admin adds as approved
        $submitted_at = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("INSERT INTO wellness_tips (user_id, title, description, status, submitted_at) VALUES (?, ?, ?, ?, ?)");
        if ($stmt === false) {
            $error = "Prepare failed: " . $conn->error;
        } else {
            $stmt->bind_param("issss", $user_id, $title, $description, $status, $submitted_at);
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: admin.php?success=" . urlencode("Wellness tip added successfully!"));
                exit();
            } else {
                $error = "Failed to add wellness tip: " . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $error = "Title and description are required!";
    }
}

// Count stats
$total_users = $user_result->num_rows;
$total_cats = $cat_result->num_rows;

$total_articles_query = "SELECT COUNT(*) FROM pending_articles";
$total_articles_result = $conn->query($total_articles_query);
if ($total_articles_result === false) {
    error_log("Query failed for total articles count: " . $conn->connect_error, 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
    $total_articles_count = 0;
} else {
    $total_articles_count = $total_articles_result->fetch_row()[0];
}

$total_tips_query = "SELECT COUNT(*) FROM wellness_tips";
$total_tips_result = $conn->query($total_tips_query);
if ($total_tips_result === false) {
    error_log("Query failed for total tips count: " . $conn->connect_error, 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
    $total_tips_count = 0;
} else {
    $total_tips_count = $total_tips_result->fetch_row()[0];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&display=swap" rel="stylesheet">
    <style>
        /* Your existing CSS remains unchanged */
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #E3F2FD;
            color: #333;
            margin: 0;
            display: flex;
            min-height: 100vh;
            overflow-x: hidden;
        }

        .nav-pane {
            width: 250px;
            background-color: rgb(0, 105, 162);
            position: fixed;
            height: 100%;
            padding: 20px 0;
            color: #fff;
            transition: all 0.3s;
            z-index: 999;
            display: flex;
            flex-direction: column;
        }

        .nav-pane .nav-brand {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 32px;
            color: rgb(255, 131, 54);
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 0 20px;
            margin-bottom: 30px;
        }

        .nav-pane .nav-brand .logo {
            width: 30px;
            height: 30px;
            margin-right: 10px;
        }

        .nav-pane .nav-item {
            padding: 15px 20px;
            margin: 5px 0;
            cursor: pointer;
            display: flex;
            align-items: center;
            color: #fff;
            transition: background 0.3s;
        }

        .nav-pane .nav-item:hover {
            background-color: rgb(255, 175, 89);
        }

        .nav-pane .nav-item.active {
            background-color: rgb(240, 124, 53);
            color: #fff;
        }

        .nav-pane .nav-item i {
            margin-right: 10px;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
            flex-grow: 1;
            max-width: calc(100% - 250px);
            overflow-x: auto;
        }

        .card, .manage-card, .form-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
            width: 100%;
            color: #333;
            border-left: 5px solid #0288D1;
        }

        .manage-card, .form-card {
            min-height: 0;
        }

        .stat-card {
            background: #E1F5FE;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 15px;
            text-align: center;
            transition: transform 0.2s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #333;
            margin: 10px;
            flex: 1 1 calc(25% - 20px);
            border: 1px solid #0288D1;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: #FF6200;
        }

        .stat-card .icon {
            font-size: 30px;
            margin-bottom: 10px;
            color: #0288D1;
        }

        .stat-card .value {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 5px;
            color: #FF6200;
        }

        .stat-card .label {
            font-size: 14px;
            color: #333;
        }

        .stat-row {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .table {
            background: #fff;
            color: #333;
            border-radius: 5px;
            width: 100%;
        }

        .manage-card .table th,
        .manage-card .table td,
        .card table th,
        .card table td {
            border-color: #B3E5FC !important;
        }

        .manage-card .table {
            max-height: 300px;
            overflow-y: auto;
        }

        .btn-primary {
            background-color: #FF6200;
            border: none;
        }

        .btn-primary:hover {
            background-color: #FF9800;
        }

        .btn-danger {
            background-color: #D81B60;
        }

        .btn-danger:hover {
            background-color: #C2185B;
        }

        .btn-success {
            background-color: #0288D1;
        }

        .btn-success:hover {
            background-color: #03A9F4;
        }

        .error {
            color: #D81B60;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .success {
            color: #0288D1;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .form-group {
            margin-bottom: 15px;
            flex: 1;
        }

        .form-group label {
            font-weight: 600;
            color: #333;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #B3E5FC;
            border-radius: 5px;
            background-color: #E1F5FE;
            color: #333;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #FF6200;
            outline: none;
        }

        .pagination {
            text-align: center;
            margin-top: 20px;
        }

        .pagination a {
            padding: 5px 10px;
            margin: 0 5px;
            background: #0288D1;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .pagination a.active {
            background: #FF6200;
        }

        .manage-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            width: 100%;
        }

        .form-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            width: 100%;
        }

        .dashboard-title {
            text-align: center;
            font-size: 32px;
            color: #FF6200;
            margin: 20px 0;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
        }

        @media (max-width: 1200px) {
            .manage-container, .form-container {
                grid-template-columns: 1fr;
            }
            .stat-card {
                flex: 1 1 calc(33.33% - 20px);
            }
        }

        @media (max-width: 768px) {
            .nav-pane {
                width: 100%;
                height: auto;
                position: relative;
                padding: 10px 0;
                flex-direction: row;
                justify-content: space-around;
                align-items: center;
            }

            .nav-pane .nav-brand {
                display: none;
            }

            .nav-pane .nav-item {
                padding: 10px;
                margin: 0 5px;
                font-size: 14px;
            }

            .main-content {
                margin-left: 0;
                padding: 10px;
                width: 100%;
            }

            .stat-card {
                flex: 1 1 calc(50% - 20px);
            }

            .dashboard-title {
                font-size: 24px;
            }
        }

        @media (max-width: 480px) {
            .stat-card {
                flex: 1 1 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Pane -->
    <div class="nav-pane">
        <a class="nav-brand" href="register.php">
            <svg class="logo" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M15 15 Q 12 18, 15 21 Q 18 24, 21 21 Q 24 18, 21 15 Q 18 12, 15 15 Z" fill="#FF6200"/>
                <path d="M18 18 Q 16 20, 18 22 Q 20 20, 18 18" fill="#FF6200"/>
                <path d="M15 15 L 12 18 L 15 21 L 18 18 L 15 15" stroke="#FF6200" stroke-width="2" fill="none"/>
                <path d="M12 18 Q 10 20, 12 22" stroke="#FF6200" stroke-width="2" fill="none"/>
                <path d="M18 18 Q 20 20, 18 22" stroke="#FF6200" stroke-width="2" fill="none"/>
            </svg>
            Vitapaw
        </a>
        <div class="nav-item active" data-section="dashboard-stats">Dashboard Stats</div>
        <div class="nav-item" data-section="manage-users">Manage Users</div>
        <div class="nav-item" data-section="manage-cat-profiles">Manage Cat Profiles</div>
        <div class="nav-item" data-section="manage-password-resets">Manage Password Resets</div>
        <div class="nav-item" data-section="manage-article-suggestions">Manage Article Suggestions</div>
        <div class="nav-item" data-section="manage-wellness-tips">Manage Wellness Tips</div>
        <div class="nav-item" data-section="add-content">Add Content</div>
        <div class="nav-item" data-section="manage-announcements">Manage Announcements</div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <?php
            if (isset($_GET['success'])) {
                echo '<div class="success">' . htmlspecialchars($_GET['success']) . '</div>';
            }
            if (isset($error)) {
                echo '<div class="error">' . htmlspecialchars($error) . '</div>';
            }
            ?>

            <!-- Dashboard Title -->
            <h2 class="dashboard-title">Admin Dashboard</h2>

            <!-- Dashboard Stats -->
            <div class="card" id="dashboard-stats">
                <h3>Dashboard Stats</h3>
                <div class="row stat-row">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="icon">👤</div>
                            <div class="value"><?php echo $total_users; ?></div>
                            <div class="label">Total Users</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="icon">🐱</div>
                            <div class="value"><?php echo $total_cats; ?></div>
                            <div class="label">Total Cat Profiles</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="icon">📝</div>
                            <div class="value"><?php echo $total_articles_count; ?></div>
                            <div class="label">Total Articles</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="icon">💡</div>
                            <div class="value"><?php echo $total_tips_count; ?></div>
                            <div class="label">Total Wellness Tips</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Manage Users and Manage Cat Profiles Side by Side -->
            <div class="manage-container" id="manage-users">
                <!-- Manage Users -->
                <div class="card manage-card">
                    <h3>Manage Users</h3>
                    <?php if ($user_result && $user_result->num_rows > 0) { ?>
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($user = $user_result->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo htmlspecialchars($user['role']); ?></td>
                                        <td>
                                            <a href="delete_user.php?id=<?php echo $user['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    <?php } else { ?>
                        <p>No users found.</p>
                    <?php } ?>
                </div>

                <!-- Manage Cat Profiles -->
                <div class="card manage-card" id="manage-cat-profiles">
                    <h3>Manage Cat Profiles</h3>
                    <?php if ($cat_result->num_rows > 0) { ?>
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Pet Name</th>
                                    <th>Age</th>
                                    <th>Sex</th>
                                    <th>Owner</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($cat = $cat_result->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?php echo $cat['id']; ?></td>
                                        <td><?php echo htmlspecialchars($cat['pet_name']); ?></td>
                                        <td><?php echo $cat['age']; ?></td>
                                        <td><?php echo htmlspecialchars($cat['sex']); ?></td>
                                        <td><?php echo htmlspecialchars($cat['username']); ?></td>
                                        <td>
                                            <a href="delete_cat.php?id=<?php echo $cat['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    <?php } else { ?>
                        <p>No cat profiles found.</p>
                    <?php } ?>
                </div>
            </div>

            <!-- Manage Password Reset Requests -->
            <div class="card" id="manage-password-resets">
                <h3>Manage Password Reset Requests</h3>
                <?php if ($reset_result->num_rows > 0) { ?>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Request Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($reset = $reset_result->fetch_assoc()) { ?>
                                <tr>
                                    <td><?php echo $reset['id']; ?></td>
                                    <td><?php echo htmlspecialchars($reset['username']); ?></td>
                                    <td><?php echo htmlspecialchars($reset['email']); ?></td>
                                    <td><?php echo $reset['request_date']; ?></td>
                                    <td><?php echo htmlspecialchars($reset['status']); ?></td>
                                    <td>
                                        <a href="admin.php?approve_reset_id=<?php echo $reset['id']; ?>#manage-password-resets" class="btn btn-success btn-sm" onclick="return confirm('Are you sure?')">Approve</a>
                                        <a href="admin.php?deny_reset_id=<?php echo $reset['id']; ?>#manage-password-resets" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Deny</a>
                                        <a href="admin.php?manual_reset_id=<?php echo $reset['user_id']; ?>#manage-password-resets" class="btn btn-primary btn-sm" onclick="return confirm('Are you sure?')">Manual Reset</a>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                <?php } else { ?>
                    <p>No pending password reset requests.</p>
                <?php } ?>
            </div>

            <!-- Manage Article Suggestions -->
<div class="card" id="manage-article-suggestions">
    <h3>Manage All Articles</h3>
    <?php
    $articles_per_page = 5;
    $page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($page - 1) * $articles_per_page;

    $count_query = "SELECT COUNT(*) FROM pending_articles";
    $count_result = $conn->query($count_query);
    if ($count_result === false) {
        error_log("Query failed for article count: " . $conn->connect_error, 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
        $total_articles = 0;
    } else {
        $total_articles = $count_result->fetch_row()[0];
    }
    $total_pages = ceil($total_articles / $articles_per_page);

    $pending_query = "SELECT pa.id, pa.user_id, pa.article_link, pa.notes, pa.status, pa.submitted_at, u.username 
                     FROM pending_articles pa 
                     JOIN users u ON pa.user_id = u.id 
                     ORDER BY pa.submitted_at DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($pending_query);
    if ($stmt === false) {
        error_log("Prepare failed for articles: " . $conn->connect_error, 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
    } else {
        $stmt->bind_param("ii", $articles_per_page, $offset);
        $stmt->execute();
        $pending_result = $stmt->get_result();
    }

    if ($pending_result && $pending_result->num_rows > 0) { ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Article Link</th>
                    <th>Notes</th>
                    <th>Status</th>
                    <th>Submitted On</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($article = $pending_result->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo $article['id']; ?></td>
                        <td><?php echo htmlspecialchars($article['username']); ?></td>
                        <td><a href="<?php echo htmlspecialchars($article['article_link']); ?>" target="_blank"><?php echo htmlspecialchars($article['article_link']); ?></a></td>
                        <td><?php echo nl2br(htmlspecialchars($article['notes'])); ?></td>
                        <td><?php echo htmlspecialchars($article['status']); ?></td>
                        <td><?php echo date('d M Y H:i', strtotime($article['submitted_at'])); ?></td>
                        <td>
                            <?php if ($article['status'] === 'pending') { ?>
                                <form method="POST" action="admin.php?page=<?php echo $page; ?>#manage-article-suggestions" style="display:inline;">
                                    <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                                    <button type="submit" name="approve" class="btn btn-success btn-sm">Approve</button>
                                    <button type="submit" name="reject" class="btn btn-danger btn-sm">Reject</button>
                                </form>
                            <?php } else { ?>
                                <a href="delete_article.php?id=<?php echo $article['id']; ?>#manage-article-suggestions" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <div class="pagination">
            <?php if ($page > 1) { ?>
                <a href="?page=<?php echo $page - 1; ?>#manage-article-suggestions">Previous</a>
            <?php } ?>
            <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                <a href="?page=<?php echo $i; ?>#manage-article-suggestions" class="<?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php } ?>
            <?php if ($page < $total_pages) { ?>
                <a href="?page=<?php echo $page + 1; ?>#manage-article-suggestions">Next</a>
            <?php } ?>
        </div>
    <?php } else { ?>
        <p>No articles found.</p>
    <?php } ?>
    <?php if ($stmt) $stmt->close(); ?>
</div>

            <!-- Manage Wellness Tips -->
<div class="card" id="manage-wellness-tips">
    <h3>Manage All Wellness Tips</h3>
    <?php
    $tips_per_page = 5;
    $tip_page = isset($_GET['tip_page']) && is_numeric($_GET['tip_page']) ? (int)$_GET['tip_page'] : 1;
    $tip_offset = ($tip_page - 1) * $tips_per_page;

    $tip_count_query = "SELECT COUNT(*) FROM wellness_tips";
    $tip_count_result = $conn->query($tip_count_query);
    if ($tip_count_result === false) {
        error_log("Query failed for wellness tips count: " . $conn->connect_error, 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
        $total_tips = 0;
    } else {
        $total_tips = $tip_count_result->fetch_row()[0];
    }
    $total_tip_pages = ceil($total_tips / $tips_per_page);

    $tip_query = "SELECT wt.id, wt.user_id, wt.title, wt.description, wt.status, wt.submitted_at, u.username 
                  FROM wellness_tips wt 
                  JOIN users u ON wt.user_id = u.id 
                  ORDER BY wt.submitted_at DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($tip_query);
    if ($stmt === false) {
        error_log("Prepare failed for wellness tips: " . $conn->connect_error, 3, 'C:/xampp/htdocs/cat_wellness/debug.log');
    } else {
        $stmt->bind_param("ii", $tips_per_page, $tip_offset);
        $stmt->execute();
        $tip_result = $stmt->get_result();
    }

    if ($tip_result && $tip_result->num_rows > 0) { ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Title</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th>Submitted On</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($tip = $tip_result->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo $tip['id']; ?></td>
                        <td><?php echo htmlspecialchars($tip['username']); ?></td>
                        <td><?php echo htmlspecialchars($tip['title']); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($tip['description'])); ?></td>
                        <td><?php echo htmlspecialchars($tip['status']); ?></td>
                        <td><?php echo date('d M Y H:i', strtotime($tip['submitted_at'])); ?></td>
                        <td>
                            <?php if ($tip['status'] === 'pending') { ?>
                                <form method="POST" action="admin.php?tip_page=<?php echo $tip_page; ?>#manage-wellness-tips" style="display:inline;">
                                    <input type="hidden" name="tip_id" value="<?php echo $tip['id']; ?>">
                                    <button type="submit" name="approve_tip" class="btn btn-success btn-sm">Approve</button>
                                    <button type="submit" name="reject_tip" class="btn btn-danger btn-sm">Reject</button>
                                </form>
                            <?php } else { ?>
                                <a href="delete_tip.php?id=<?php echo $tip['id']; ?>#manage-wellness-tips" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <div class="pagination">
            <?php if ($tip_page > 1) { ?>
                <a href="?tip_page=<?php echo $tip_page - 1; ?>#manage-wellness-tips">Previous</a>
            <?php } ?>
            <?php for ($i = 1; $i <= $total_tip_pages; $i++) { ?>
                <a href="?tip_page=<?php echo $i; ?>#manage-wellness-tips" class="<?php echo $i === $tip_page ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php } ?>
            <?php if ($tip_page < $total_tip_pages) { ?>
                <a href="?tip_page=<?php echo $tip_page + 1; ?>#manage-wellness-tips">Next</a>
            <?php } ?>
        </div>
    <?php } else { ?>
        <p>No wellness tips found.</p>
    <?php } ?>
    <?php if ($stmt) $stmt->close(); ?>
</div>

            <!-- Add Article and Add Wellness Tip Side by Side -->
            <div class="form-container" id="add-content">
                <div class="form-card">
                    <h3>Add Article to Get to Know Cat Wellness</h3>
                    <form method="POST" action="admin.php">
                        <div class="form-group">
                            <label for="article_link">Article Link</label>
                            <input type="url" id="article_link" name="article_link" required>
                        </div>
                        <div class="form-group">
                            <label for="notes">Notes/Title</label>
                            <textarea id="notes" name="notes" rows="4" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="category">Category (Optional)</label>
                            <input type="text" id="category" name="category" placeholder="e.g., Guide & Resources">
                        </div>
                        <button type="submit" name="add_article" class="btn btn-primary">Add Article</button>
                    </form>
                </div>

                <div class="form-card">
                    <h3>Add Wellness Tip</h3>
                    <form method="POST" action="admin.php">
                        <div class="form-group">
                            <label for="tip_title">Title</label>
                            <input type="text" id="tip_title" name="title" required>
                        </div>
                        <div class="form-group">
                            <label for="tip_description">Description</label>
                            <textarea id="tip_description" name="description" rows="4" required></textarea>
                        </div>
                        <button type="submit" name="add_wellness_tip" class="btn btn-primary">Add Wellness Tip</button>
                    </form>
                </div>
            </div>

            <!-- Manage Announcements -->
            <div class="card" id="manage-announcements">
                <?php if ($edit_announcement): ?>
                    <h3>Edit Announcement</h3>
                    <form method="POST" action="admin.php">
                        <input type="hidden" name="id" value="<?php echo $edit_announcement['id']; ?>">
                        <div class="form-group">
                            <label for="title">Title</label>
                            <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($edit_announcement['title']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="4" required><?php echo htmlspecialchars($edit_announcement['description']); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label for="announcement_date">Announcement Date</label>
                            <input type="datetime-local" id="announcement_date" name="announcement_date" value="<?php echo date('Y-m-d\TH:i', strtotime($edit_announcement['announcement_date'])); ?>" required>
                        </div>
                        <button type="submit" name="update_announcement" class="btn btn-primary">Update Announcement</button>
                        <a href="admin.php" class="btn btn-danger">Cancel</a>
                    </form>
                <?php else: ?>
                    <h3>Post Announcement</h3>
                    <form method="POST" action="admin.php">
                        <div class="form-group">
                            <label for="title">Title</label>
                            <input type="text" id="title" name="title" required>
                        </div>
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="4" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="announcement_date">Announcement Date</label>
                            <input type="datetime-local" id="announcement_date" name="announcement_date" required>
                        </div>
                        <button type="submit" name="submit_announcement" class="btn btn-primary">Post Announcement</button>
                    </form>
                <?php endif; ?>

                <h3 class="mt-4">Announcements</h3>
                <?php if (!empty($announcements)): ?>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Posted On</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($announcements as $announce): ?>
                                <tr>
                                    <td><?php echo $announce['id']; ?></td>
                                    <td><?php echo htmlspecialchars($announce['title']); ?></td>
                                    <td><?php echo htmlspecialchars($announce['description']); ?></td>
                                    <td><?php echo date('d M Y H:i', strtotime($announce['announcement_date'])); ?></td>
                                    <td>
                                        <a href="admin.php?edit_id=<?php echo $announce['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <a href="admin.php?delete_id=<?php echo $announce['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No announcements found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.1.1/js/bootstrap.min.js"></script>
    <script>
        // Smooth scrolling for navigation pane
        document.querySelectorAll('.nav-pane .nav-item').forEach(item => {
            item.addEventListener('click', function() {
                const sectionId = this.getAttribute('data-section');
                const section = document.getElementById(sectionId);
                if (section) {
                    section.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    document.querySelectorAll('.nav-pane .nav-item').forEach(nav => nav.classList.remove('active'));
                    this.classList.add('active');
                }
            });
        });

        // Highlight active section on scroll
        window.addEventListener('scroll', () => {
            const sections = document.querySelectorAll('.card, .manage-container, .form-container');
            const navItems = document.querySelectorAll('.nav-pane .nav-item');
            let currentSection = '';

            sections.forEach(section => {
                const sectionTop = section.getBoundingClientRect().top;
                if (sectionTop <= window.innerHeight / 3) {
                    currentSection = section.getAttribute('id');
                }
            });

            navItems.forEach(item => {
                item.classList.remove('active');
                if (item.getAttribute('data-section') === currentSection) {
                    item.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>