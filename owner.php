<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: register.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$current_page = 'owner';

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }
mysqli_report(MYSQLI_REPORT_OFF); // Disable strict exception throwing

// Fetch cat profiles
$stmt = $conn->prepare("SELECT id, user_id, pet_name, sex, breed, weight, colour, image, age, status FROM cat_profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profiles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch upcoming reminders count across all cats
$upcoming_count = 0;
$recent_activities = [];
foreach ($profiles as $profile) {
    $cid = $profile['id'];

    // Count upcoming vaccinations
    $q = $conn->prepare("SELECT COUNT(*) as cnt FROM vaccinations WHERE cat_id = ? AND next_vacc_date >= CURDATE()");
    $q->bind_param("i", $cid); $q->execute();
    $upcoming_count += $q->get_result()->fetch_assoc()['cnt'];
    $q->close();

    // Count active medications (no end_date — count all for this cat)
    $q = $conn->prepare("SELECT COUNT(*) as cnt FROM medications WHERE cat_id = ?");
    $q->bind_param("i", $cid); $q->execute();
    $upcoming_count += $q->get_result()->fetch_assoc()['cnt'];
    $q->close();

    // Recent consultations
    $q = $conn->prepare("SELECT 'Consultation' as type, details as detail, consultation_date as activity_date FROM consultations WHERE cat_id = ? ORDER BY consultation_date DESC LIMIT 2");
    $q->bind_param("i", $cid); $q->execute();
    $rows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as $r) { $r['cat_name'] = $profile['pet_name']; $recent_activities[] = $r; }
    $q->close();

    // Recent weight entries (corrected table & column names)
    $q = $conn->prepare("SELECT 'Weight Log' as type, CONCAT(weight, ' kg') as detail, date_measured as activity_date FROM weights WHERE cat_id = ? ORDER BY date_measured DESC LIMIT 2");
    $q->bind_param("i", $cid); $q->execute();
    $rows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as $r) { $r['cat_name'] = $profile['pet_name']; $recent_activities[] = $r; }
    $q->close();
}

// Sort recent activities by date desc, limit 5
usort($recent_activities, function($a, $b) {
    return strtotime($b['activity_date']) - strtotime($a['activity_date']);
});
$recent_activities = array_slice($recent_activities, 0, 5);

// Fetch approved wellness tips (latest 3)
$tips_result = $conn->query("SELECT title, description FROM wellness_tips WHERE status='approved' ORDER BY submitted_at DESC LIMIT 3");
$wellness_tips = $tips_result ? $tips_result->fetch_all(MYSQLI_ASSOC) : [];

$conn->close();

// Time-based greeting
$hour = (int)date('H');
if ($hour < 12) $greeting = 'Good Morning';
elseif ($hour < 17) $greeting = 'Good Afternoon';
else $greeting = 'Good Evening';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .welcome-banner {
            background: linear-gradient(135deg, #0f172a 0%, #334e88 50%, #4a6fa5 100%);
            border-radius: var(--vp-radius-lg);
            padding: var(--vp-space-xl) var(--vp-space-2xl);
            color: #fff;
            margin-bottom: var(--vp-space-xl);
            position: relative;
            overflow: hidden;
        }
        .welcome-banner::after {
            content: '🐱';
            position: absolute;
            right: 40px; top: 50%;
            transform: translateY(-50%);
            font-size: 80px;
            opacity: 0.15;
        }
        .welcome-banner h1 { font-size: 26px; font-weight: 700; margin-bottom: 4px; }
        .welcome-banner p { color: var(--vp-gray-300); font-size: 15px; }
        .welcome-banner .stats {
            display: flex; gap: 32px; margin-top: 16px;
        }
        .welcome-banner .stat-item span { display: block; }
        .welcome-banner .stat-item .num { font-size: 24px; font-weight: 800; color: var(--vp-gold); }
        .welcome-banner .stat-item .lbl { font-size: 12px; color: var(--vp-gray-300); }

        .cats-section-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: var(--vp-space-lg);
        }
        .cats-section-header h2 { font-size: 22px; font-weight: 700; color: var(--vp-navy); }

        .cat-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: var(--vp-space-lg);
        }

        .cat-profile-card {
            background: #fff;
            border-radius: var(--vp-radius-lg);
            overflow: hidden;
            border: 1px solid var(--vp-gray-200);
            transition: var(--vp-transition);
            position: relative;
        }
        .cat-profile-card:hover { transform: translateY(-4px); box-shadow: var(--vp-shadow-xl); }

        .cat-card-image {
            height: 200px;
            background: linear-gradient(135deg, var(--vp-gray-200), var(--vp-gray-100));
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }
        .cat-card-image img { width: 100%; height: 100%; object-fit: cover; }
        .cat-card-image .no-photo { font-size: 64px; color: var(--vp-gray-300); }

        .cat-card-status {
            position: absolute;
            top: 12px; right: 12px;
        }

        .cat-card-body { padding: var(--vp-space-lg); }
        .cat-card-body h3 { font-size: 20px; font-weight: 700; color: var(--vp-navy); margin-bottom: 4px; }
        .cat-card-body .breed { font-size: 14px; color: var(--vp-gray-500); margin-bottom: 12px; }

        .cat-card-details {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 8px;
            margin-bottom: 16px;
        }
        .cat-card-detail {
            text-align: center;
            padding: 8px;
            background: var(--vp-gray-50);
            border-radius: var(--vp-radius-sm);
        }
        .cat-card-detail .val { font-size: 16px; font-weight: 700; color: var(--vp-navy); }
        .cat-card-detail .lbl { font-size: 11px; color: var(--vp-gray-400); text-transform: uppercase; letter-spacing: 0.5px; }

        .cat-card-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .cat-card-actions .vp-btn { font-size: 13px; justify-content: center; padding: 8px; }
        .cat-card-actions .vp-btn-primary { grid-column: 1 / -1; }

        .add-cat-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: var(--vp-gray-50);
            border: 2px dashed var(--vp-gray-300);
            border-radius: var(--vp-radius-lg);
            min-height: 420px;
            cursor: pointer;
            transition: var(--vp-transition);
            color: var(--vp-gray-400);
        }
        .add-cat-card:hover { border-color: var(--vp-slate); color: var(--vp-slate); transform: translateY(-4px); }
        .add-cat-card i { font-size: 48px; margin-bottom: 12px; }
        .add-cat-card span { font-size: 16px; font-weight: 600; }

        .bottom-grid { display: grid; grid-template-columns: 1fr 1fr; gap: var(--vp-space-lg); margin-top: var(--vp-space-xl); }
        .activity-item {
            display: flex; gap: 12px; padding: 12px 0;
            border-bottom: 1px solid var(--vp-gray-100);
            align-items: flex-start;
        }
        .activity-item:last-child { border-bottom: none; }
        .activity-icon {
            width: 36px; height: 36px;
            border-radius: var(--vp-radius-sm);
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; flex-shrink: 0;
        }
        .activity-text { font-size: 14px; color: var(--vp-gray-700); }
        .activity-text strong { color: var(--vp-navy); }
        .activity-date { font-size: 12px; color: var(--vp-gray-400); }

        .tip-card {
            padding: 16px;
            background: var(--vp-gray-50);
            border-radius: var(--vp-radius-sm);
            margin-bottom: 8px;
            border-left: 3px solid var(--vp-gold);
        }
        .tip-card h4 { font-size: 14px; font-weight: 700; color: var(--vp-navy); margin-bottom: 4px; }
        .tip-card p { font-size: 13px; color: var(--vp-gray-600); line-height: 1.5; margin: 0; }

        @media (max-width: 768px) {
            .cat-cards-grid { grid-template-columns: 1fr; }
            .bottom-grid { grid-template-columns: 1fr; }
            .welcome-banner .stats { gap: 20px; }
            .welcome-banner::after { display: none; }
        }

        /* Modal */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); z-index: 2000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-content { background: #fff; border-radius: var(--vp-radius-lg); padding: var(--vp-space-xl); width: 90%; max-width: 520px; max-height: 85vh; overflow-y: auto; box-shadow: var(--vp-shadow-xl); animation: vpSlideUp 0.3s ease; }
        .modal-content h3 { font-size: 20px; font-weight: 700; color: var(--vp-navy); margin-bottom: 20px; }
        @keyframes vpSlideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>

    <main class="vp-main">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <h1><?php echo $greeting; ?>, <?php echo htmlspecialchars($username); ?>! 👋</h1>
            <p>Here's how your fur babies are doing today.</p>
            <div class="stats">
                <div class="stat-item">
                    <span class="num"><?php echo count($profiles); ?></span>
                    <span class="lbl">Cats Registered</span>
                </div>
                <div class="stat-item">
                    <span class="num"><?php echo $upcoming_count; ?></span>
                    <span class="lbl">Upcoming Events</span>
                </div>
                <div class="stat-item">
                    <span class="num"><?php echo count($recent_activities); ?></span>
                    <span class="lbl">Recent Activities</span>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="vp-alert vp-alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div class="vp-alert vp-alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_GET['error']); ?></div>
        <?php endif; ?>

        <!-- Cat Profiles Section -->
        <div class="cats-section-header">
            <h2><i class="fas fa-paw" style="color:var(--vp-gold);"></i> My Cats</h2>
            <button class="vp-btn vp-btn-gold" onclick="document.getElementById('addCatModal').classList.add('active')">
                <i class="fas fa-plus"></i> Add Cat
            </button>
        </div>

        <div class="cat-cards-grid">
            <?php foreach ($profiles as $cat): ?>
            <div class="cat-profile-card">
                <div class="cat-card-image">
                    <?php if (!empty($cat['image']) && file_exists($cat['image'])): ?>
                        <img src="<?php echo htmlspecialchars($cat['image']); ?>" alt="<?php echo htmlspecialchars($cat['pet_name']); ?>">
                    <?php else: ?>
                        <div class="no-photo">🐱</div>
                    <?php endif; ?>
                    <div class="cat-card-status">
                        <?php
                        $statusClass = $cat['status'] === 'Active' ? 'vp-badge-green' : 'vp-badge-gray';
                        ?>
                        <span class="vp-badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($cat['status']); ?></span>
                    </div>
                </div>
                <div class="cat-card-body">
                    <h3><?php echo htmlspecialchars($cat['pet_name']); ?></h3>
                    <div class="breed"><?php echo htmlspecialchars($cat['breed']); ?> • <?php echo htmlspecialchars($cat['sex'] ?? 'Unknown'); ?></div>
                    <div class="cat-card-details">
                        <div class="cat-card-detail">
                            <div class="val"><?php echo $cat['age'] !== null ? $cat['age'] : '—'; ?></div>
                            <div class="lbl"><?php echo ($cat['age'] == 1) ? 'Year' : 'Years'; ?></div>
                        </div>
                        <div class="cat-card-detail">
                            <div class="val"><?php echo $cat['weight'] ? $cat['weight'] . 'kg' : '—'; ?></div>
                            <div class="lbl">Weight</div>
                        </div>
                        <div class="cat-card-detail">
                            <div class="val"><?php echo $cat['colour'] ? htmlspecialchars($cat['colour']) : '—'; ?></div>
                            <div class="lbl">Colour</div>
                        </div>
                    </div>
                    <div class="cat-card-actions">
                        <a href="cat_dashboard.php?id=<?php echo $cat['id']; ?>" class="vp-btn vp-btn-primary">
                            <i class="fas fa-cat"></i> Dashboard
                        </a>
                        <a href="symptom_checker.php?id=<?php echo $cat['id']; ?>" class="vp-btn vp-btn-outline" style="font-size:13px;">
                            <i class="fas fa-heartbeat"></i> Symptoms
                        </a>
                        <a href="feeding_calculator.php?id=<?php echo $cat['id']; ?>" class="vp-btn vp-btn-outline" style="font-size:13px;">
                            <i class="fas fa-calculator"></i> Feeding
                        </a>
                        
                        <a href="edit_profile.php?profileId=<?php echo $cat['id']; ?>" class="vp-btn vp-btn-outline" style="font-size:13px;">
    <i class="fas fa-pen"></i> Edit
</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Add Cat Card -->
            <div class="add-cat-card" onclick="document.getElementById('addCatModal').classList.add('active')">
                <i class="fas fa-plus-circle"></i>
                <span>Add a New Cat</span>
            </div>
        </div>

        <!-- Bottom Grid: Activity + Tips -->
        <div class="bottom-grid">
            <div class="vp-card">
                <div class="vp-card-header">
                    <h3 class="vp-card-title"><i class="fas fa-clock" style="color:var(--vp-blue);"></i> Recent Activity</h3>
                </div>
                <?php if (empty($recent_activities)): ?>
                    <div class="vp-empty-state">
                        <i class="fas fa-history"></i>
                        <p>No recent activity yet. Start by adding health records for your cats!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recent_activities as $act): ?>
                    <div class="activity-item">
                        <div class="activity-icon" style="background:<?php echo $act['type'] === 'Consultation' ? '#dbeafe' : '#dcfce7'; ?>;color:<?php echo $act['type'] === 'Consultation' ? '#2563eb' : '#16a34a'; ?>;">
                            <i class="fas <?php echo $act['type'] === 'Consultation' ? 'fa-stethoscope' : 'fa-weight'; ?>"></i>
                        </div>
                        <div>
                            <div class="activity-text"><strong><?php echo htmlspecialchars($act['cat_name']); ?></strong> — <?php echo htmlspecialchars($act['type']); ?>: <?php echo htmlspecialchars(substr($act['detail'] ?? '', 0, 50)); ?></div>
                            <div class="activity-date"><?php echo date('M j, Y', strtotime($act['activity_date'])); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="vp-card">
                <div class="vp-card-header">
                    <h3 class="vp-card-title"><i class="fas fa-lightbulb" style="color:var(--vp-gold);"></i> Wellness Tips</h3>
                </div>
                <?php if (empty($wellness_tips)): ?>
                    <div class="vp-empty-state">
                        <i class="fas fa-lightbulb"></i>
                        <p>No wellness tips available yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($wellness_tips as $tip): ?>
                    <div class="tip-card">
                        <h4><?php echo htmlspecialchars($tip['title']); ?></h4>
                        <p><?php echo htmlspecialchars(substr($tip['description'], 0, 120)); ?><?php echo strlen($tip['description']) > 120 ? '...' : ''; ?></p>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add Cat Modal -->
    <div class="modal-overlay" id="addCatModal">
        <div class="modal-content">
            <div class="vp-flex-between vp-mb-lg">
                <h3 style="margin:0;">Add New Cat</h3>
                <button class="vp-btn vp-btn-outline vp-btn-sm" onclick="document.getElementById('addCatModal').classList.remove('active')" style="border:none;font-size:20px;">✕</button>
            </div>
            <form action="add_profile.php" method="POST" enctype="multipart/form-data">
                <div class="vp-form-group">
                    <label class="vp-form-label">Pet Name <span class="required">*</span></label>
                    <input type="text" class="vp-form-input" name="petName" required placeholder="e.g., Mimi">
                </div>
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Breed <span class="required">*</span></label>
                        <select class="vp-form-select" name="breed" required>
    <option value="">-- Select Breed --</option>
    <optgroup label="Popular Breeds">
        <option value="Persian">Persian</option>
        <option value="Maine Coon">Maine Coon</option>
        <option value="Siamese">Siamese</option>
        <option value="Ragdoll">Ragdoll</option>
        <option value="British Shorthair">British Shorthair</option>
        <option value="Bengal">Bengal</option>
        <option value="Sphynx">Sphynx</option>
        <option value="Scottish Fold">Scottish Fold</option>
        <option value="Birman">Birman</option>
        <option value="Abyssinian">Abyssinian</option>
    </optgroup>
    <optgroup label="Other Breeds">
        <option value="American Shorthair">American Shorthair</option>
        <option value="Norwegian Forest Cat">Norwegian Forest Cat</option>
        <option value="Burmese">Burmese</option>
        <option value="Himalayan">Himalayan</option>
        <option value="Russian Blue">Russian Blue</option>
        <option value="Tonkinese">Tonkinese</option>
        <option value="Turkish Angora">Turkish Angora</option>
        <option value="Exotic Shorthair">Exotic Shorthair</option>
    </optgroup>
    <optgroup label="Common">
        <option value="Domestic Shorthair">Domestic Shorthair</option>
        <option value="Domestic Longhair">Domestic Longhair</option>
        <option value="Mixed / Unknown">Mixed / Unknown</option>
        <option value="Other">Other</option>
    </optgroup>
</select>
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Sex</label>
                        <select class="vp-form-select" name="sex">
                            <option value="">Select</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                </div>
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Age (years)</label>
                        <input type="number" class="vp-form-input" name="age" min="0" max="30" placeholder="e.g., 3">
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Weight (kg)</label>
                        <input type="number" class="vp-form-input" name="weight" step="0.1" min="0" max="15" placeholder="e.g., 4.5">
                    </div>
                </div>
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Colour</label>
                        <select class="vp-form-select" name="colour">
    <option value="">Select...</option>
    <option value="Black">Black</option>
    <option value="White">White</option>
    <option value="Orange">Orange</option>
    <option value="Gray">Gray</option>
    <option value="Brown">Brown</option>
    <option value="Calico">Calico</option>
    <option value="Tabby">Tabby</option>
    <option value="Tuxedo">Tuxedo</option>
    <option value="Tortoiseshell">Tortoiseshell</option>
    <option value="Other">Other</option>
</select>
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Status <span class="required">*</span></label>
                        <select class="vp-form-select" name="status" required>
                            <option value="Active" selected>Active</option>
                            <option value="Deceased">Deceased</option>
                            <option value="Rehomed">Rehomed</option>
                        </select>
                    </div>
                </div>
                <div class="vp-form-group">
                    <label class="vp-form-label">Photo</label>
                    <input type="file" class="vp-form-input" name="petPhoto" accept="image/*">
                </div>
                <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px;">
                    <button type="button" class="vp-btn vp-btn-outline" onclick="document.getElementById('addCatModal').classList.remove('active')">Cancel</button>
                    <button type="submit" class="vp-btn vp-btn-gold"><i class="fas fa-plus"></i> Add Cat</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Close modal on overlay click
    document.getElementById('addCatModal').addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('active');
    });
    </script>
</body>
</html>