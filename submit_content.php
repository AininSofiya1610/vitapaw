<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$user_id = $_SESSION['user_id'];
$current_page = 'articles';

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }
mysqli_report(MYSQLI_REPORT_OFF);

$success = null; $error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submission_type = $_POST['submission_type'] ?? '';

    if ($submission_type === 'article') {
        $article_link = trim($_POST['article_link'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        if (empty($article_link) || empty($notes)) { $error = "Both article link and notes are required."; }
        elseif (!filter_var($article_link, FILTER_VALIDATE_URL)) { $error = "Please enter a valid URL."; }
        else {
            $stmt = $conn->prepare("INSERT INTO pending_articles (user_id, article_link, notes, status, submitted_at) VALUES (?, ?, ?, 'approved', NOW())");
            $stmt->bind_param("iss", $user_id, $article_link, $notes);
            if ($stmt->execute()) { $success = "Article added successfully!"; }
            else { $error = "Failed to submit. Please try again."; }
            $stmt->close();
        }
    } elseif ($submission_type === 'wellness_tip') {
        $title = trim($_POST['tip_title'] ?? '');
        $description = trim($_POST['tip_description'] ?? '');
        if (empty($title) || empty($description)) { $error = "Both title and description are required."; }
        else {
            $stmt = $conn->prepare("INSERT INTO wellness_tips (user_id, title, description, status, submitted_at) VALUES (?, ?, ?, 'approved', NOW())");
            $stmt->bind_param("iss", $user_id, $title, $description);
            if ($stmt->execute()) { $success = "Wellness tip published successfully!"; }
            else { $error = "Failed to submit. Please try again."; }
            $stmt->close();
        }
    } else { $error = "Please select a submission type."; }
}

// Fetch user's own submissions
$my_articles = [];
$stmt = $conn->prepare("SELECT article_link, notes, status, submitted_at FROM pending_articles WHERE user_id = ? ORDER BY submitted_at DESC LIMIT 10");
if ($stmt) { $stmt->bind_param("i", $user_id); $stmt->execute(); $my_articles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); }

$my_tips = [];
$stmt = $conn->prepare("SELECT title, description, status, submitted_at FROM wellness_tips WHERE user_id = ? ORDER BY submitted_at DESC LIMIT 10");
if ($stmt) { $stmt->bind_param("i", $user_id); $stmt->execute(); $my_tips = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); }

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Content | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .page-icon { color: var(--vp-gold-dark); }
        .type-tabs { display: flex; gap: 12px; margin-bottom: var(--vp-space-lg); }
        .type-tab { flex: 1; padding: 16px; background: #fff; border: 2px solid var(--vp-gray-200); border-radius: var(--vp-radius-md); cursor: pointer; text-align: center; transition: var(--vp-transition); font-family: var(--vp-font); }
        .type-tab:hover { border-color: var(--vp-slate); }
        .type-tab.active { border-color: var(--vp-slate); background: var(--vp-navy); color: #fff; }
        .type-tab i { font-size: 24px; display: block; margin-bottom: 6px; }
        .type-tab span { font-size: 14px; font-weight: 600; }
        .type-tab small { font-size: 12px; display: block; margin-top: 2px; opacity: 0.7; }
        .form-section { display: none; }
        .form-section.active { display: block; }
        .submission-layout { display: grid; grid-template-columns: 1fr 360px; gap: var(--vp-space-xl); }

        .my-sub-item { padding: 12px; border-bottom: 1px solid var(--vp-gray-100); }
        .my-sub-item:last-child { border-bottom: none; }
        .my-sub-item h4 { font-size: 14px; font-weight: 600; color: var(--vp-navy); margin-bottom: 2px; }
        .my-sub-item p { font-size: 12px; color: var(--vp-gray-500); margin: 0; }
        @media (max-width: 900px) { .submission-layout { grid-template-columns: 1fr; } .type-tabs { flex-direction: column; } }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>
    <main class="vp-main">
        <div class="vp-page-header">
            <h1><i class="fas fa-pen-to-square page-icon"></i> Submit Content</h1>
            <p>Share helpful articles or wellness tips with the Vitapaw community</p>
        </div>

        <?php if ($success): ?>
            <div class="vp-alert vp-alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="vp-alert vp-alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>

        <div class="submission-layout">
            <div>
                <!-- Type Selector -->
                <div class="type-tabs">
                    <div class="type-tab active" data-type="article">
                        <i class="fas fa-link"></i>
                        <span>Article Link</span>
                        <small>Share a useful URL</small>
                    </div>
                    <div class="type-tab" data-type="tip">
                        <i class="fas fa-lightbulb"></i>
                        <span>Wellness Tip</span>
                        <small>Write your own advice</small>
                    </div>
                </div>

                <!-- Article Form -->
                <div class="form-section active" id="form-article">
                    <div class="vp-card">
                        <div class="vp-card-header">
                            <h3 class="vp-card-title"><i class="fas fa-link" style="color:var(--vp-blue);"></i> Submit Article Link</h3>
                        </div>
                        <form method="POST" action="">
                            <input type="hidden" name="submission_type" value="article">
                            <div class="vp-form-group">
                                <label class="vp-form-label">Article URL <span class="required">*</span></label>
                                <input type="url" class="vp-form-input" name="article_link" placeholder="https://example.com/cat-health-tips" required>
                            </div>
                            <div class="vp-form-group">
                                <label class="vp-form-label">Why is this article helpful? <span class="required">*</span></label>
                                <textarea class="vp-form-textarea" name="notes" placeholder="Briefly describe what this article covers and why it's useful for cat owners..." required></textarea>
                            </div>
                            <div style="display:flex;gap:12px;justify-content:flex-end;">
                                <a href="all_articles.php" class="vp-btn vp-btn-outline">Cancel</a>
                                <button type="submit" class="vp-btn vp-btn-primary"><i class="fas fa-paper-plane"></i> Submit Article</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Wellness Tip Form -->
                <div class="form-section" id="form-tip">
                    <div class="vp-card">
                        <div class="vp-card-header">
                            <h3 class="vp-card-title"><i class="fas fa-lightbulb" style="color:var(--vp-gold);"></i> Submit Wellness Tip</h3>
                        </div>
                        <form method="POST" action="">
                            <input type="hidden" name="submission_type" value="wellness_tip">
                            <div class="vp-form-group">
                                <label class="vp-form-label">Tip Title <span class="required">*</span></label>
                                <input type="text" class="vp-form-input" name="tip_title" placeholder="e.g., How to help a shy cat gain confidence" required>
                            </div>
                            <div class="vp-form-group">
                                <label class="vp-form-label">Description <span class="required">*</span></label>
                                <textarea class="vp-form-textarea" name="tip_description" placeholder="Share your experience or advice in detail..." style="min-height:150px;" required></textarea>
                            </div>
                            <div style="display:flex;gap:12px;justify-content:flex-end;">
                                <a href="all_articles.php" class="vp-btn vp-btn-outline">Cancel</a>
                                <button type="submit" class="vp-btn vp-btn-primary"><i class="fas fa-paper-plane"></i> Submit Tip</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Sidebar: My Submissions -->
            <div>
                <div class="vp-card vp-mb-lg">
                    <div class="vp-card-header">
                        <h3 class="vp-card-title"><i class="fas fa-clock-rotate-left" style="color:var(--vp-slate);"></i> My Submissions</h3>
                    </div>
                    <?php $all_subs = array_merge(
                        array_map(fn($a) => ['type'=>'Article','title'=>substr($a['notes'],0,40),'status'=>$a['status'],'date'=>$a['submitted_at']], $my_articles),
                        array_map(fn($t) => ['type'=>'Tip','title'=>$t['title'],'status'=>$t['status'],'date'=>$t['submitted_at']], $my_tips)
                    );
                    usort($all_subs, fn($a,$b) => strtotime($b['date']) - strtotime($a['date']));
                    ?>
                    <?php if (empty($all_subs)): ?>
                        <div class="vp-empty-state" style="padding:24px;"><i class="fas fa-inbox"></i><p>No submissions yet.</p></div>
                    <?php else: ?>
                        <?php foreach (array_slice($all_subs, 0, 8) as $sub): ?>
                        <div class="my-sub-item">
                            <h4><i class="fas <?php echo $sub['type']==='Article' ? 'fa-link' : 'fa-lightbulb'; ?>" style="font-size:12px;color:var(--vp-gray-400);"></i> <?php echo htmlspecialchars($sub['title']); ?></h4>
                            <p><?php echo date('M j, Y', strtotime($sub['date'])); ?> · <?php echo $sub['type']; ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="vp-card" style="background:var(--vp-gray-50);border:1px dashed var(--vp-gray-300);">
                    <h4 style="font-size:14px;font-weight:700;color:var(--vp-navy);margin-bottom:8px;"><i class="fas fa-info-circle" style="color:var(--vp-blue);"></i> How it works</h4>
                    <ul style="font-size:13px;color:var(--vp-gray-600);padding-left:18px;line-height:2;">
                        <li>Submit an article link or wellness tip</li>
                        <li>It goes live instantly on the Articles page</li>
                        <li>Help other cat owners with your knowledge!</li>
                    </ul>
                </div>
            </div>
        </div>
    </main>

<script>
document.querySelectorAll('.type-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.type-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.form-section').forEach(f => f.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('form-' + this.dataset.type).classList.add('active');
    });
});
</script>
</body>
</html>