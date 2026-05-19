<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$user_id = $_SESSION['user_id'];
$current_page = 'reminders';
$cat_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;
if (!$cat_id) { header("Location: owner.php"); exit(); }

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }
mysqli_report(MYSQLI_REPORT_OFF);

// --- Safe cat lookup with full error checking ---
$stmt = $conn->prepare("SELECT pet_name FROM cat_profiles WHERE id = ?");
if (!$stmt) { die("Prepare failed: " . $conn->error); }
$stmt->bind_param("i", $cat_id);
$stmt->execute();
$result = $stmt->get_result();
if (!$result) { die("Query failed: " . $stmt->error); }
$cat = $result->fetch_assoc();
$stmt->close();
if (!$cat) { header("Location: owner.php"); exit(); }
$catName = htmlspecialchars($cat['pet_name']);

$all_reminders = [];

// Consultations
$stmt = $conn->prepare("SELECT id, 'Consult' AS type, notes, details, consultation_date AS reminder_date FROM consultations WHERE user_id = ? AND cat_id = ? AND is_acknowledged = 0");
if ($stmt) {
    $stmt->bind_param("ii", $user_id, $cat_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) { while ($r = $res->fetch_assoc()) $all_reminders[] = $r; }
    $stmt->close();
}

// Medications
$stmt = $conn->prepare("SELECT id, 'Medication' AS type, medication_name, dosage, date_administered AS reminder_date FROM medications WHERE user_id = ? AND cat_id = ? AND is_acknowledged = 0");
if ($stmt) {
    $stmt->bind_param("ii", $user_id, $cat_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) { while ($r = $res->fetch_assoc()) $all_reminders[] = $r; }
    $stmt->close();
}

// Vaccinations
$stmt = $conn->prepare("SELECT id, 'Vaccination' AS type, vaccine_details, veterinarian, vaccine_date AS reminder_date FROM vaccinations WHERE user_id = ? AND cat_id = ? AND is_acknowledged = 0");
if ($stmt) {
    $stmt->bind_param("ii", $user_id, $cat_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) { while ($r = $res->fetch_assoc()) $all_reminders[] = $r; }
    $stmt->close();
}

// Food & Drink
$stmt = $conn->prepare("SELECT id, 'Food' AS type, notes, food_type, water_intake, quantity, date_recorded AS reminder_date FROM food_drink WHERE user_id = ? AND cat_id = ? AND is_acknowledged = 0");
if ($stmt) {
    $stmt->bind_param("ii", $user_id, $cat_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) { while ($r = $res->fetch_assoc()) $all_reminders[] = $r; }
    $stmt->close();
}

usort($all_reminders, fn($a, $b) => strtotime($a['reminder_date']) - strtotime($b['reminder_date']));
$conn->close();

function getTypeIcon($type) {
    return match($type) {
        'Consult'     => 'fa-stethoscope',
        'Medication'  => 'fa-pills',
        'Vaccination' => 'fa-syringe',
        'Food'        => 'fa-utensils',
        default       => 'fa-bell'
    };
}
function getTypeColor($type) {
    return match($type) {
        'Consult'     => '#2563eb',
        'Medication'  => '#059669',
        'Vaccination' => '#7c3aed',
        'Food'        => '#ca8a04',
        default       => '#64748b'
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reminders - <?php echo $catName; ?> | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .page-icon { color: var(--vp-gold-dark); }
        .reminder-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: var(--vp-space-md); }
        .reminder-item {
            background: #fff;
            border-radius: var(--vp-radius-md);
            padding: 20px;
            border: 1px solid var(--vp-gray-200);
            transition: var(--vp-transition);
            position: relative;
            overflow: hidden;
        }
        .reminder-item:hover { transform: translateY(-2px); box-shadow: var(--vp-shadow-lg); }
        .reminder-item .type-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 10px; border-radius: var(--vp-radius-full);
            font-size: 11px; font-weight: 700; text-transform: uppercase;
            color: #fff; margin-bottom: 10px;
        }
        .reminder-item h4 { font-size: 15px; font-weight: 600; color: var(--vp-navy); margin-bottom: 6px; }
        .reminder-item .detail { font-size: 13px; color: var(--vp-gray-600); margin-bottom: 4px; }
        .reminder-item .detail i { width: 18px; color: var(--vp-gray-400); }
        .reminder-item .date-label {
            font-size: 12px; color: var(--vp-gray-400);
            margin-top: 10px; padding-top: 10px;
            border-top: 1px solid var(--vp-gray-100);
        }
        .reminder-item .delete-btn {
            position: absolute; top: 12px; right: 12px;
            background: none; border: none; color: var(--vp-gray-300);
            cursor: pointer; font-size: 14px; transition: var(--vp-transition-fast);
        }
        .reminder-item .delete-btn:hover { color: #dc2626; }
        .filter-bar { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: var(--vp-space-lg); }
        .filter-tab {
            padding: 8px 16px; border-radius: var(--vp-radius-full);
            border: 1.5px solid var(--vp-gray-300); background: #fff;
            color: var(--vp-gray-600); font-size: 13px; font-weight: 600;
            cursor: pointer; transition: var(--vp-transition-fast); font-family: var(--vp-font);
        }
        .filter-tab:hover, .filter-tab.active { background: var(--vp-navy); color: #fff; border-color: var(--vp-navy); }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>
    <main class="vp-main">
        <div class="vp-page-header">
            <h1><i class="fas fa-bell page-icon"></i> Reminders</h1>
            <p>All upcoming and pending reminders for <?php echo $catName; ?></p>
        </div>

        <div class="filter-bar">
            <button class="filter-tab active" data-filter="all">All (<?php echo count($all_reminders); ?>)</button>
            <button class="filter-tab" data-filter="Consult"><i class="fas fa-stethoscope"></i> Consults</button>
            <button class="filter-tab" data-filter="Medication"><i class="fas fa-pills"></i> Meds</button>
            <button class="filter-tab" data-filter="Vaccination"><i class="fas fa-syringe"></i> Vaccinations</button>
            <button class="filter-tab" data-filter="Food"><i class="fas fa-utensils"></i> Food</button>
        </div>

        <?php if (empty($all_reminders)): ?>
            <div class="vp-card">
                <div class="vp-empty-state">
                    <i class="fas fa-bell-slash"></i>
                    <p>No pending reminders. You're all caught up!</p>
                </div>
            </div>
        <?php else: ?>
            <div class="reminder-grid">
                <?php foreach ($all_reminders as $rem):
                    $color = getTypeColor($rem['type']);
                    $icon  = getTypeIcon($rem['type']);
                    $title = $rem['notes'] ?? $rem['medication_name'] ?? $rem['vaccine_details'] ?? $rem['food_type'] ?? 'Untitled';
                ?>
                <div class="reminder-item" data-type="<?php echo $rem['type']; ?>" style="border-left: 4px solid <?php echo $color; ?>;">

                    <?php if ($rem['type'] === 'Food'): ?>
                        <button class="delete-btn" data-id="<?php echo $rem['id']; ?>" data-type="food_drink">
                            <i class="fas fa-times"></i>
                        </button>
                    <?php endif; ?>

                    <span class="type-badge" style="background:<?php echo $color; ?>;">
                        <i class="fas <?php echo $icon; ?>"></i> <?php echo $rem['type']; ?>
                    </span>

                    <h4><?php echo htmlspecialchars($title); ?></h4>

                    <?php if (!empty($rem['dosage'])): ?>
                        <div class="detail"><i class="fas fa-prescription"></i> <?php echo htmlspecialchars($rem['dosage']); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($rem['veterinarian'])): ?>
                        <div class="detail"><i class="fas fa-user-md"></i> <?php echo htmlspecialchars($rem['veterinarian']); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($rem['details'])): ?>
                        <div class="detail"><i class="fas fa-info-circle"></i> <?php echo htmlspecialchars(substr($rem['details'], 0, 80)); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($rem['food_type'])): ?>
                        <div class="detail">
                            <i class="fas fa-utensils"></i>
                            <?php echo htmlspecialchars($rem['food_type']); ?> — <?php echo htmlspecialchars($rem['quantity']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($rem['water_intake'])): ?>
                        <div class="detail"><i class="fas fa-droplet"></i> Water: <?php echo htmlspecialchars($rem['water_intake']); ?>ml</div>
                    <?php endif; ?>

                    <div class="date-label">
                        <i class="fas fa-calendar"></i>
                        <?php
                            $d = strtotime($rem['reminder_date']);
                            echo $d ? date('M j, Y', $d) : 'No date';
                        ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

<script>
// Filter tabs
document.querySelectorAll('.filter-tab').forEach(tab => {
    tab.addEventListener('click', function () {
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        const f = this.dataset.filter;
        document.querySelectorAll('.reminder-item').forEach(item => {
            item.style.display = (f === 'all' || item.dataset.type === f) ? '' : 'none';
        });
    });
});

// Delete reminder
document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        if (!confirm('Delete this reminder?')) return;
        const id   = this.dataset.id;
        const type = this.dataset.type;
        const card = this.closest('.reminder-item');

        fetch('delete_reminder.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${encodeURIComponent(id)}&table=${encodeURIComponent(type)}`
        })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                card.remove();
            } else {
                alert(d.error || 'Could not delete reminder.');
            }
        })
        .catch(() => alert('Network error. Please try again.'));
    });
});
</script>
</body>
</html>