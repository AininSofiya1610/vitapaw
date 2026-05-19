<?php
error_reporting(E_ERROR | E_PARSE);
session_start();

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Redirect if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'authuser';
$cat_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;

if (!$cat_id) {
    header("Location: owner.php");
    exit();
}

// Set timezone
date_default_timezone_set('Asia/Kuala_Lumpur');
$today = date('Y-m-d');

// Database connection
$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }
mysqli_report(MYSQLI_REPORT_OFF);

// Fetch cat profile
$stmt = $conn->prepare("SELECT id, pet_name, image, age, sex, breed, weight, colour, status FROM cat_profiles WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $cat_id, $user_id);
$stmt->execute();
$cat = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cat) { header("Location: owner.php"); exit(); }

$catName = htmlspecialchars($cat['pet_name']);
$catImage = $cat['image'] ?? '';

// Fetch announcements
$announcements = [];
$stmt = $conn->prepare("SELECT id, title, description, announcement_date FROM announcements ORDER BY announcement_date DESC LIMIT 5");
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) { $announcements[] = $row; }
    $stmt->close();
}

// Fetch all reminders/records for this cat
$notification_reminders = [];

// Consultations
$stmt = $conn->prepare("SELECT id, 'Consult' AS type, notes, details, consultation_date AS reminder_date FROM consultations WHERE user_id = ? AND cat_id = ?");
if ($stmt) { $stmt->bind_param("ii", $user_id, $cat_id); $stmt->execute(); $r = $stmt->get_result(); while ($row = $r->fetch_assoc()) { $notification_reminders[] = $row; } $stmt->close(); }

// Medications
$stmt = $conn->prepare("SELECT id, 'Medication' AS type, medication_name, dosage, date_administered AS reminder_date FROM medications WHERE user_id = ? AND cat_id = ?");
if ($stmt) { $stmt->bind_param("ii", $user_id, $cat_id); $stmt->execute(); $r = $stmt->get_result(); while ($row = $r->fetch_assoc()) { $notification_reminders[] = $row; } $stmt->close(); }

// Vaccinations
$stmt = $conn->prepare("SELECT id, 'Vaccination' AS type, vaccine_details, veterinarian, vaccine_date AS reminder_date FROM vaccinations WHERE user_id = ? AND cat_id = ?");
if ($stmt) { $stmt->bind_param("ii", $user_id, $cat_id); $stmt->execute(); $r = $stmt->get_result(); while ($row = $r->fetch_assoc()) { $notification_reminders[] = $row; } $stmt->close(); }

// Food & Drink
$stmt = $conn->prepare("SELECT id, 'Food' AS type, notes, food_type, water_intake, date_recorded AS reminder_date FROM food_drink WHERE user_id = ? AND cat_id = ?");
if ($stmt) { $stmt->bind_param("ii", $user_id, $cat_id); $stmt->execute(); $r = $stmt->get_result(); while ($row = $r->fetch_assoc()) { $notification_reminders[] = $row; } $stmt->close(); }

// Nutrition Plans
$stmt = $conn->prepare("SELECT np.id, 'Nutrition Plan' AS type, np.plan_name AS notes, np.supplement_name, np.supplement_dosage, np.plan_start_date AS reminder_date FROM nutrition_plans np INNER JOIN cat_profiles cp ON np.cat_id = cp.id WHERE cp.user_id = ? AND np.cat_id = ?");
if ($stmt) { $stmt->bind_param("ii", $user_id, $cat_id); $stmt->execute(); $r = $stmt->get_result(); while ($row = $r->fetch_assoc()) { $notification_reminders[] = $row; } $stmt->close(); }

// Sort by date
usort($notification_reminders, function ($a, $b) {
    return strtotime($b['reminder_date'] ?? '1970-01-01') - strtotime($a['reminder_date'] ?? '1970-01-01');
});

$_SESSION['notification_reminders'] = $notification_reminders;
$reminders = $notification_reminders;

// Count records by type
$consult_count = count(array_filter($reminders, fn($r) => $r['type'] === 'Consult'));
$medication_count = count(array_filter($reminders, fn($r) => $r['type'] === 'Medication'));
$vaccination_count = count(array_filter($reminders, fn($r) => $r['type'] === 'Vaccination'));
$food_count = count(array_filter($reminders, fn($r) => $r['type'] === 'Food'));
$nutrition_count = count(array_filter($reminders, fn($r) => $r['type'] === 'Nutrition Plan'));

// Get latest weight
$latest_weight = null;
$stmt = $conn->prepare("SELECT weight, date_measured FROM weights WHERE cat_id = ? ORDER BY date_measured DESC LIMIT 1");
if ($stmt) { $stmt->bind_param("i", $cat_id); $stmt->execute(); $latest_weight = $stmt->get_result()->fetch_assoc(); $stmt->close(); }

// Get upcoming vaccinations
$upcoming_vacc = [];
$stmt = $conn->prepare("SELECT vaccine_details, next_vacc_date FROM vaccinations WHERE cat_id = ? AND next_vacc_date >= CURDATE() ORDER BY next_vacc_date ASC LIMIT 3");
if ($stmt) { $stmt->bind_param("i", $cat_id); $stmt->execute(); $upcoming_vacc = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); }

// Fetch approved articles (latest 5)
$articles = [];
$stmt = $conn->prepare("SELECT article_link, notes, submitted_at FROM pending_articles WHERE status = 'approved' ORDER BY submitted_at DESC LIMIT 5");
if ($stmt) { $stmt->execute(); $articles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); }

// Fetch approved wellness tips (latest 3)
$tips = [];
$stmt = $conn->prepare("SELECT title, description FROM wellness_tips WHERE status = 'approved' ORDER BY submitted_at DESC LIMIT 3");
if ($stmt) { $stmt->execute(); $tips = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); }

$conn->close();

// Calculate cat age in human years
function catToHumanYears($catAge) {
    if ($catAge <= 0) return 0;
    if ($catAge <= 1) return round($catAge * 15);
    if ($catAge <= 2) return 15 + round(($catAge - 1) * 9);
    return 24 + round(($catAge - 2) * 4);
}
$humanAge = $cat['age'] ? catToHumanYears($cat['age']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vitapaw - <?php echo $catName; ?></title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .cat-hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #334e88 100%);
            border-radius: var(--vp-radius-lg);
            padding: var(--vp-space-xl);
            color: #fff;
            display: flex;
            gap: var(--vp-space-xl);
            align-items: center;
            margin-bottom: var(--vp-space-xl);
            position: relative;
            overflow: hidden;
        }
        .cat-hero::after { content: ''; position: absolute; right: -60px; bottom: -60px; width: 200px; height: 200px; background: rgba(244,196,48,0.08); border-radius: 50%; }
        .cat-hero-img { width: 120px; height: 120px; border-radius: var(--vp-radius-lg); object-fit: cover; border: 3px solid rgba(255,255,255,0.2); flex-shrink: 0; }
        .cat-hero-placeholder { width: 120px; height: 120px; border-radius: var(--vp-radius-lg); background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; font-size: 56px; flex-shrink: 0; }
        .cat-hero-info h1 { font-size: 28px; font-weight: 800; margin-bottom: 2px; }
        .cat-hero-info .meta { font-size: 14px; color: var(--vp-gray-300); margin-bottom: 12px; }
        .cat-hero-stats { display: flex; gap: 24px; flex-wrap: wrap; }
        .cat-hero-stat { text-align: center; }
        .cat-hero-stat .val { font-size: 22px; font-weight: 800; color: var(--vp-gold); display: block; }
        .cat-hero-stat .lbl { font-size: 11px; color: var(--vp-gray-300); text-transform: uppercase; letter-spacing: 1px; }

        .dashboard-grid { display: grid; grid-template-columns: 1fr 1fr; gap: var(--vp-space-lg); }
        .dashboard-grid .full-width { grid-column: 1 / -1; }

        .timeline-item { display: flex; gap: 12px; padding: 14px 0; border-bottom: 1px solid var(--vp-gray-100); }
        .timeline-item:last-child { border-bottom: none; }
        .timeline-icon { width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
        .timeline-text { font-size: 14px; color: var(--vp-gray-700); }
        .timeline-text strong { color: var(--vp-navy); }
        .timeline-date { font-size: 12px; color: var(--vp-gray-400); }

        .announce-card { padding: 14px; background: #fffbeb; border-radius: 8px; border-left: 3px solid var(--vp-gold); margin-bottom: 8px; }
        .announce-card h4 { font-size: 14px; color: var(--vp-navy); margin-bottom: 2px; }
        .announce-card p { font-size: 13px; color: var(--vp-gray-600); margin: 0; }
        .announce-card .date { font-size: 11px; color: var(--vp-gray-400); }

        .article-item { display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--vp-gray-100); align-items: center; }
        .article-item:last-child { border-bottom: none; }
        .article-item a { font-size: 14px; color: var(--vp-slate); font-weight: 600; text-decoration: none; word-break: break-all; }
        .article-item a:hover { text-decoration: underline; }
        .article-item .notes { font-size: 13px; color: var(--vp-gray-500); }

        .tip-mini { padding: 12px; background: var(--vp-gray-50); border-radius: 8px; margin-bottom: 6px; border-left: 3px solid var(--vp-teal); }
        .tip-mini h4 { font-size: 13px; font-weight: 700; color: var(--vp-navy); margin-bottom: 2px; }
        .tip-mini p { font-size: 12px; color: var(--vp-gray-600); margin: 0; line-height: 1.5; }

        @media (max-width: 768px) {
            .cat-hero { flex-direction: column; text-align: center; }
            .cat-hero-stats { justify-content: center; }
            .dashboard-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>

    <main class="vp-main">
        <!-- Cat Hero Card -->
        <div class="cat-hero">
            <?php if (!empty($catImage) && file_exists($catImage)): ?>
                <img class="cat-hero-img" src="<?php echo htmlspecialchars($catImage); ?>" alt="<?php echo $catName; ?>">
            <?php else: ?>
                <div class="cat-hero-placeholder">🐱</div>
            <?php endif; ?>
            <div class="cat-hero-info">
                <h1><?php echo $catName; ?></h1>
                <div class="meta">
                    <?php echo htmlspecialchars($cat['breed'] ?? 'Unknown breed'); ?>
                    • <?php echo htmlspecialchars($cat['sex'] ?? 'Unknown'); ?>
                    • <?php echo htmlspecialchars($cat['colour'] ?? ''); ?>
                    <span class="vp-badge <?php echo $cat['status'] === 'Active' ? 'vp-badge-green' : 'vp-badge-gray'; ?>" style="margin-left:8px;"><?php echo htmlspecialchars($cat['status']); ?></span>
                </div>
                <div class="cat-hero-stats">
                    <div class="cat-hero-stat">
                        <span class="val"><?php echo $cat['age'] !== null ? $cat['age'] : '—'; ?></span>
                        <span class="lbl"><?php echo ($cat['age'] == 1) ? 'Year Old' : 'Years Old'; ?></span>
                    </div>
                    <div class="cat-hero-stat">
                        <span class="val"><?php echo $latest_weight ? $latest_weight['weight'] . 'kg' : ($cat['weight'] ? $cat['weight'] . 'kg' : '—'); ?></span>
                        <span class="lbl">Weight</span>
                    </div>
                    <?php if ($humanAge): ?>
                    <div class="cat-hero-stat">
                        <span class="val">≈<?php echo $humanAge; ?></span>
                        <span class="lbl">Human Years</span>
                    </div>
                    <?php endif; ?>
                    <div class="cat-hero-stat">
                        <span class="val"><?php echo count($reminders); ?></span>
                        <span class="lbl">Total Records</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="vp-card full-width vp-mb-lg">
            <div class="vp-card-header">
                <h3 class="vp-card-title">⚡ Quick Actions</h3>
            </div>
            <div class="vp-action-grid">
                <a href="consult.php?id=<?php echo $cat_id; ?>" class="vp-action-card">
                    <i class="fas fa-stethoscope" style="color:#2563eb;"></i><span>Consultation</span>
                </a>
                <a href="vacc.php?id=<?php echo $cat_id; ?>" class="vp-action-card">
                    <i class="fas fa-syringe" style="color:#7c3aed;"></i><span>Vaccination</span>
                </a>
                <a href="medication.php?id=<?php echo $cat_id; ?>" class="vp-action-card">
                    <i class="fas fa-pills" style="color:#059669;"></i><span>Medication</span>
                </a>
                <a href="weight.php?id=<?php echo $cat_id; ?>" class="vp-action-card">
                    <i class="fas fa-weight" style="color:#ea580c;"></i><span>Weight</span>
                </a>
                <a href="food.php?id=<?php echo $cat_id; ?>" class="vp-action-card">
                    <i class="fas fa-utensils" style="color:#ca8a04;"></i><span>Food & Drink</span>
                </a>
                <a href="nutrition_plans.php?id=<?php echo $cat_id; ?>" class="vp-action-card">
                    <i class="fas fa-clipboard-list" style="color:#0891b2;"></i><span>Nutrition Plans</span>
                </a>
                <a href="symptom_checker.php?id=<?php echo $cat_id; ?>" class="vp-action-card">
                    <i class="fas fa-heartbeat" style="color:#dc2626;"></i><span>Symptom Checker</span>
                </a>
                <a href="visualization.php?id=<?php echo $cat_id; ?>" class="vp-action-card">
                    <i class="fas fa-chart-line" style="color:#4f46e5;"></i><span>Health Charts</span>
                </a>
                <a href="feeding_calculator.php?id=<?php echo $cat_id; ?>" class="vp-action-card">
                    <i class="fas fa-calculator" style="color:#be185d;"></i><span>Feeding Calculator</span>
                </a>
                <a href="toxic_foods.php?id=<?php echo $cat_id; ?>" class="vp-action-card">
                    <i class="fas fa-skull-crossbones" style="color:#991b1b;"></i><span>Toxic Foods</span>
                </a>
                <a href="emergency.php?id=<?php echo $cat_id; ?>" class="vp-action-card">
                    <i class="fas fa-exclamation-triangle" style="color:#dc2626;"></i><span>Emergency Help</span>
                </a>
                <a href="all_articles.php?id=<?php echo $cat_id; ?>" class="vp-action-card">
                    <i class="fas fa-newspaper" style="color:#334e88;"></i><span>Articles</span>
                </a>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="vp-stat-grid vp-mb-lg">
            <div class="vp-stat-card health">
                <div class="vp-stat-icon health"><i class="fas fa-stethoscope"></i></div>
                <div class="vp-stat-value"><?php echo $consult_count; ?></div>
                <div class="vp-stat-label">Consultations</div>
            </div>
            <div class="vp-stat-card health">
                <div class="vp-stat-icon" style="background:#ede9fe;color:#7c3aed;"><i class="fas fa-syringe"></i></div>
                <div class="vp-stat-value"><?php echo $vaccination_count; ?></div>
                <div class="vp-stat-label">Vaccinations</div>
            </div>
            <div class="vp-stat-card diet">
                <div class="vp-stat-icon diet"><i class="fas fa-pills"></i></div>
                <div class="vp-stat-value"><?php echo $medication_count; ?></div>
                <div class="vp-stat-label">Medications</div>
            </div>
            <div class="vp-stat-card reminder">
                <div class="vp-stat-icon reminder"><i class="fas fa-utensils"></i></div>
                <div class="vp-stat-value"><?php echo $food_count; ?></div>
                <div class="vp-stat-label">Food Logs</div>
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- Upcoming Vaccinations -->
            <div class="vp-card">
                <div class="vp-card-header">
                    <h3 class="vp-card-title"><i class="fas fa-calendar-check" style="color:var(--vp-blue);"></i> Upcoming Vaccinations</h3>
                </div>
                <?php if (empty($upcoming_vacc)): ?>
                    <div class="vp-empty-state" style="padding:24px;"><i class="fas fa-check-circle" style="color:var(--vp-green);font-size:28px;"></i><p style="margin-top:8px;">All vaccinations up to date!</p></div>
                <?php else: ?>
                    <?php foreach ($upcoming_vacc as $v): ?>
                    <div class="timeline-item">
                        <div class="timeline-icon" style="background:#ede9fe;color:#7c3aed;"><i class="fas fa-syringe"></i></div>
                        <div>
                            <div class="timeline-text"><strong><?php echo htmlspecialchars($v['vaccine_details']); ?></strong></div>
                            <div class="timeline-date">Due: <?php echo date('M j, Y', strtotime($v['next_vacc_date'])); ?>
                                <?php
                                $days_until = (strtotime($v['next_vacc_date']) - strtotime($today)) / 86400;
                                if ($days_until <= 7) echo ' <span class="vp-badge vp-badge-red">Due soon!</span>';
                                elseif ($days_until <= 30) echo ' <span class="vp-badge vp-badge-orange">This month</span>';
                                ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Recent Activity Timeline -->
            <div class="vp-card">
                <div class="vp-card-header">
                    <h3 class="vp-card-title"><i class="fas fa-clock" style="color:var(--vp-teal);"></i> Recent Activity</h3>
                    <?php if (count($reminders) > 5): ?>
                    <a href="all_reminders.php?id=<?php echo $cat_id; ?>" class="vp-btn vp-btn-outline vp-btn-sm">View All</a>
                    <?php endif; ?>
                </div>
                <?php if (empty($reminders)): ?>
                    <div class="vp-empty-state" style="padding:24px;"><i class="fas fa-history"></i><p>No records yet. Start tracking!</p></div>
                <?php else: ?>
                    <?php foreach (array_slice($reminders, 0, 6) as $r):
                        $typeColors = ['Consult' => ['#dbeafe','#2563eb','fa-stethoscope'], 'Medication' => ['#dcfce7','#059669','fa-pills'], 'Vaccination' => ['#ede9fe','#7c3aed','fa-syringe'], 'Food' => ['#fef9c3','#ca8a04','fa-utensils'], 'Nutrition Plan' => ['#ccfbf1','#0891b2','fa-clipboard-list']];
                        $tc = $typeColors[$r['type']] ?? ['#f1f5f9','#64748b','fa-circle'];
                    ?>
                    <div class="timeline-item">
                        <div class="timeline-icon" style="background:<?php echo $tc[0]; ?>;color:<?php echo $tc[1]; ?>;"><i class="fas <?php echo $tc[2]; ?>"></i></div>
                        <div>
                            <div class="timeline-text">
                                <strong><?php echo htmlspecialchars($r['type']); ?></strong> —
                                <?php echo htmlspecialchars(substr($r['notes'] ?? $r['medication_name'] ?? $r['vaccine_details'] ?? $r['food_type'] ?? '', 0, 60)); ?>
                            </div>
                            <div class="timeline-date"><?php echo $r['reminder_date'] ? date('M j, Y', strtotime($r['reminder_date'])) : '—'; ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Announcements -->
            <div class="vp-card">
                <div class="vp-card-header">
                    <h3 class="vp-card-title"><i class="fas fa-bullhorn" style="color:var(--vp-gold);"></i> Announcements</h3>
                </div>
                <?php if (empty($announcements)): ?>
                    <p style="font-size:14px;color:var(--vp-gray-400);">No announcements.</p>
                <?php else: ?>
                    <?php foreach (array_slice($announcements, 0, 3) as $a): ?>
                    <div class="announce-card">
                        <h4><?php echo htmlspecialchars($a['title']); ?></h4>
                        <p><?php echo htmlspecialchars(substr($a['description'], 0, 100)); ?></p>
                        <div class="date"><?php echo date('M j, Y', strtotime($a['announcement_date'])); ?></div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Articles & Tips -->
            <div class="vp-card">
                <div class="vp-card-header">
                    <h3 class="vp-card-title"><i class="fas fa-lightbulb" style="color:var(--vp-teal);"></i> Wellness Tips</h3>
                </div>
                <?php if (empty($tips)): ?>
                    <p style="font-size:14px;color:var(--vp-gray-400);">No tips available.</p>
                <?php else: ?>
                    <?php foreach ($tips as $tip): ?>
                    <div class="tip-mini">
                        <h4><?php echo htmlspecialchars($tip['title']); ?></h4>
                        <p><?php echo htmlspecialchars(substr($tip['description'], 0, 100)); ?></p>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if (!empty($articles)): ?>
                <h4 style="font-size:14px;font-weight:700;color:var(--vp-navy);margin-top:16px;margin-bottom:8px;">📰 Latest Articles</h4>
                <?php foreach (array_slice($articles, 0, 3) as $art): ?>
                <div class="article-item">
                    <i class="fas fa-external-link-alt" style="color:var(--vp-gray-400);"></i>
                    <div>
                        <a href="<?php echo htmlspecialchars($art['article_link']); ?>" target="_blank"><?php echo htmlspecialchars(substr($art['notes'], 0, 60)); ?></a>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
