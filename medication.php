<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$user_id = $_SESSION['user_id'];
$current_page = 'medication';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $error = "Please select a cat profile to add a medication record.";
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

        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_medication'])) {
            $medication_name = trim($_POST['medication_name']);
            $date_administered = trim($_POST['date_administered']);
            $dosage = trim($_POST['dosage']);
            if (empty($medication_name) || empty($date_administered) || empty($dosage)) {
                $error = "All fields are required.";
            } else {
                $stmt = $conn->prepare("INSERT INTO medications (cat_id, user_id, cat_name, medication_name, date_administered, dosage) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iissss", $cat_id, $user_id, $cat_name, $medication_name, $date_administered, $dosage);
                if ($stmt->execute()) { $_SESSION['success_message'] = "Medication record added successfully!"; header("Location: medication.php?id=$cat_id"); exit(); }
                else { $error = "Failed to save medication record: " . $stmt->error; }
                $stmt->close();
            }
        }

        $stmt = $conn->prepare("SELECT id, medication_name, date_administered, dosage, created_at FROM medications WHERE cat_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $cat_id); $stmt->execute();
        $medications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medication <?php echo isset($cat_name) ? "- $cat_name" : ''; ?> | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .page-icon { color: #059669; }
        .vp-table th { background: #dcfce7; color: #166534; }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>
    <main class="vp-main">
        <div class="vp-page-header">
            <h1><i class="fas fa-pills page-icon"></i> Medication</h1>
            <p><?php echo isset($cat_name) ? "Manage medication records for $cat_name" : ''; ?></p>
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
                <h3 class="vp-card-title"><i class="fas fa-plus-circle" style="color:#059669;"></i> New Medication</h3>
            </div>
            <form method="POST" action="">
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Cat Name</label>
                        <input type="text" class="vp-form-input" value="<?php echo $cat_name; ?>" readonly>
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Medication Name <span class="required">*</span></label>
                        <input type="text" class="vp-form-input" name="medication_name" placeholder="e.g., Amoxicillin" required>
                    </div>
                </div>
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Date Administered <span class="required">*</span></label>
                        <input type="date" class="vp-form-input" name="date_administered" required>
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Dosage <span class="required">*</span></label>
                        <input type="text" class="vp-form-input" name="dosage" placeholder="e.g., 5mg twice daily" required>
                    </div>
                </div>
                <div style="display:flex;gap:12px;justify-content:flex-end;">
                    <a href="cat_dashboard.php?id=<?php echo $cat_id; ?>" class="vp-btn vp-btn-outline">Cancel</a>
                    <button type="submit" name="save_medication" class="vp-btn vp-btn-primary"><i class="fas fa-save"></i> Save Medication</button>
                </div>
            </form>
        </div>

        <div class="vp-card">
            <div class="vp-card-header">
                <h3 class="vp-card-title"><i class="fas fa-history" style="color:#059669;"></i> Medication History</h3>
                <span class="vp-badge vp-badge-green"><?php echo count($medications); ?> records</span>
            </div>
            <?php if (empty($medications)): ?>
                <div class="vp-empty-state"><i class="fas fa-pills"></i><p>No medication records yet.</p></div>
            <?php else: ?>
                <div style="overflow-x:auto;">
                <table class="vp-table">
                    <thead><tr><th>Medication</th><th>Date</th><th>Dosage</th><th>Created</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($medications as $m): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($m['medication_name']); ?></strong></td>
                            <td><?php echo date('M j, Y', strtotime($m['date_administered'])); ?></td>
                            <td><?php echo htmlspecialchars($m['dosage']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($m['created_at'])); ?></td>
                            <td>
                                <div style="display:flex;gap:6px;">
                                    <a href="edit_medication.php?id=<?php echo $m['id']; ?>&cat_id=<?php echo $cat_id; ?>" class="vp-btn vp-btn-outline vp-btn-sm"><i class="fas fa-pen"></i></a>
                                    <button class="vp-btn vp-btn-outline vp-btn-sm delete-btn" data-id="<?php echo $m['id']; ?>" style="color:#dc2626;border-color:#dc2626;"><i class="fas fa-trash"></i></button>
                                </div>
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
        if (confirm('Are you sure you want to delete this medication record?')) {
            window.location.href = `delete_medication.php?id=${this.dataset.id}&cat_id=<?php echo $cat_id ?? ''; ?>`;
        }
    });
});
</script>
</body>
</html>