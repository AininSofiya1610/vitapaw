<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$user_id = $_SESSION['user_id'];
$current_page = 'food';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $error = "Please select a cat profile to add a food and drink record.";
} else {
    $cat_id = (int)$_GET['id'];
    $conn = new mysqli("localhost", "root", "", "cat_wellness");
    if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

    $stmt = $conn->prepare("SELECT pet_name FROM cat_profiles WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cat_id, $user_id); $stmt->execute();
    $profile = $stmt->get_result()->fetch_assoc(); $stmt->close();

    if (!$profile) { $error = "Cat profile not found."; }
    else {
        $cat_name = htmlspecialchars($profile['pet_name']);

        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_food'])) {
            $date_recorded = trim($_POST['date_recorded']);
            $food_type = trim($_POST['food_type']);
            $quantity = trim($_POST['quantity']);
            $notes = trim($_POST['notes']);
            $water_intake = trim($_POST['water_intake']);
            if (empty($date_recorded) || empty($food_type) || empty($quantity) || empty($water_intake)) {
                $error = "All required fields must be filled.";
            } elseif (!is_numeric($quantity) || $quantity <= 0) { $error = "Quantity must be a positive number."; }
            elseif (!is_numeric($water_intake) || $water_intake < 0) { $error = "Water intake must be a non-negative number."; }
            else {
                $stmt = $conn->prepare("INSERT INTO food_drink (cat_id, user_id, cat_name, date_recorded, food_type, quantity, notes, water_intake) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iisssisi", $cat_id, $user_id, $cat_name, $date_recorded, $food_type, $quantity, $notes, $water_intake);
                if ($stmt->execute()) { $_SESSION['success_message'] = "Food and drink record added!"; header("Location: food.php?id=$cat_id"); exit(); }
                else { $error = "Failed to save: " . $stmt->error; }
                $stmt->close();
            }
        }

        $stmt = $conn->prepare("SELECT id, date_recorded, food_type, quantity, notes, water_intake, created_at FROM food_drink WHERE cat_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $cat_id); $stmt->execute();
        $food_records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food & Drink <?php echo isset($cat_name) ? "- $cat_name" : ''; ?> | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .page-icon { color: #ca8a04; }
        .vp-table th { background: #fef9c3; color: #854d0e; }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>
    <main class="vp-main">
        <div class="vp-page-header">
            <h1><i class="fas fa-utensils page-icon"></i> Food & Drink</h1>
            <p><?php echo isset($cat_name) ? "Track diet and water intake for $cat_name" : ''; ?></p>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="vp-alert vp-alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success_message']); ?></div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="vp-alert vp-alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
            <a href="owner.php" class="vp-btn vp-btn-outline"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <?php else: ?>

        <div class="vp-card vp-mb-lg">
            <div class="vp-card-header">
                <h3 class="vp-card-title"><i class="fas fa-plus-circle" style="color:#ca8a04;"></i> New Food & Drink Entry</h3>
            </div>
            <form method="POST" action="">
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Cat Name</label>
                        <input type="text" class="vp-form-input" value="<?php echo $cat_name; ?>" readonly>
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Date <span class="required">*</span></label>
                        <input type="date" class="vp-form-input" name="date_recorded" required>
                    </div>
                </div>
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Food Type <span class="required">*</span></label>
                        <input type="text" class="vp-form-input" name="food_type" placeholder="e.g., Wet food, Kibble, Treats" required>
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Quantity <span class="required">*</span></label>
                        <input type="number" class="vp-form-input" name="quantity" placeholder="Amount in grams" required>
                    </div>
                </div>
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Water Intake (ml) <span class="required">*</span></label>
                        <input type="number" class="vp-form-input" name="water_intake" placeholder="e.g., 200" required>
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Notes</label>
                        <input type="text" class="vp-form-input" name="notes" placeholder="Optional notes">
                    </div>
                </div>
                <div style="display:flex;gap:12px;justify-content:flex-end;">
                    <a href="cat_dashboard.php?id=<?php echo $cat_id; ?>" class="vp-btn vp-btn-outline">Cancel</a>
                    <button type="submit" name="save_food" class="vp-btn vp-btn-primary"><i class="fas fa-save"></i> Save Record</button>
                </div>
            </form>
        </div>

        <div class="vp-card">
            <div class="vp-card-header">
                <h3 class="vp-card-title"><i class="fas fa-history" style="color:#ca8a04;"></i> Food & Drink History</h3>
                <span class="vp-badge vp-badge-orange"><?php echo count($food_records); ?> records</span>
            </div>
            <?php if (empty($food_records)): ?>
                <div class="vp-empty-state"><i class="fas fa-utensils"></i><p>No food & drink records yet.</p></div>
            <?php else: ?>
                <div style="overflow-x:auto;">
                <table class="vp-table">
                    <thead><tr><th>Date</th><th>Food Type</th><th>Qty</th><th>Water (ml)</th><th>Notes</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($food_records as $r): ?>
                        <tr>
                            <td><?php echo date('M j, Y', strtotime($r['date_recorded'])); ?></td>
                            <td><strong><?php echo htmlspecialchars($r['food_type']); ?></strong></td>
                            <td><?php echo htmlspecialchars($r['quantity']); ?></td>
                            <td><i class="fas fa-droplet" style="color:#3b82f6;font-size:12px;"></i> <?php echo htmlspecialchars($r['water_intake']); ?></td>
                            <td style="max-width:150px;white-space:normal;"><?php echo htmlspecialchars($r['notes'] ?: '—'); ?></td>
                            <td>
                                <button class="vp-btn vp-btn-outline vp-btn-sm delete-btn" data-id="<?php echo $r['id']; ?>" style="color:#dc2626;border-color:#dc2626;"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </main>
<script>
document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        if (confirm('Are you sure you want to delete this food record?')) {
            window.location.href = `delete_food.php?id=${this.dataset.id}&cat_id=<?php echo $cat_id ?? ''; ?>`;
        }
    });
});
</script>
</body>
</html>