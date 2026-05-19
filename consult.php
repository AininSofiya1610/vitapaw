<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$user_id = $_SESSION['user_id'];
$current_page = 'consult';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $error = "Please select a cat profile to add a consultation record.";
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

        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_consultation'])) {
            $consultation_date = $_POST['consultation_date'];
            $details = $_POST['details'];
            $veterinarian = $_POST['veterinarian'];
            if (empty($consultation_date) || empty($details) || empty($veterinarian)) {
                $error = "All fields are required.";
            } else {
                $stmt = $conn->prepare("INSERT INTO consultations (user_id, cat_id, consultation_date, details, veterinarian) VALUES (?, ?, ?, ?, ?)");
                if ($stmt === false) { $error = "Prepare failed: " . $conn->error; }
                else {
                    $stmt->bind_param("iisss", $user_id, $cat_id, $consultation_date, $details, $veterinarian);
                    if ($stmt->execute()) { header("Location: consult.php?id=$cat_id"); exit(); }
                    else { $error = "Failed to save consultation: " . $stmt->error; }
                    $stmt->close();
                }
            }
        }

        $stmt = $conn->prepare("SELECT id, consultation_date, details, veterinarian, created_at FROM consultations WHERE cat_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $cat_id); $stmt->execute();
        $consultations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultations <?php echo isset($cat_name) ? "- $cat_name" : ''; ?> | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .page-icon { color: #2563eb; }
        .vp-table th { background: #dbeafe; color: #1e40af; }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>
    <main class="vp-main">
        <div class="vp-page-header">
            <h1><i class="fas fa-stethoscope page-icon"></i> Consultations</h1>
            <p><?php echo isset($cat_name) ? "Manage consultation records for $cat_name" : ''; ?></p>
        </div>

        <?php if (isset($error)): ?>
            <div class="vp-alert vp-alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
            <a href="owner.php" class="vp-btn vp-btn-outline"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <?php else: ?>

        <!-- Add Consultation Form -->
        <div class="vp-card vp-mb-lg">
            <div class="vp-card-header">
                <h3 class="vp-card-title"><i class="fas fa-plus-circle" style="color:#2563eb;"></i> New Consultation</h3>
            </div>
            <form method="POST" action="">
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Cat Name</label>
                        <input type="text" class="vp-form-input" value="<?php echo $cat_name; ?>" readonly>
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Consultation Date <span class="required">*</span></label>
                        <input type="date" class="vp-form-input" name="consultation_date" required>
                    </div>
                </div>
                <div class="vp-form-group">
                    <label class="vp-form-label">Details <span class="required">*</span></label>
                    <textarea class="vp-form-textarea" name="details" placeholder="Describe the consultation..." required></textarea>
                </div>
                <div class="vp-form-group">
                    <label class="vp-form-label">Veterinarian <span class="required">*</span></label>
                    <input type="text" class="vp-form-input" name="veterinarian" placeholder="Enter veterinarian's name" required>
                </div>
                <div style="display:flex;gap:12px;justify-content:flex-end;">
                    <a href="cat_dashboard.php?id=<?php echo $cat_id; ?>" class="vp-btn vp-btn-outline">Cancel</a>
                    <button type="submit" name="save_consultation" class="vp-btn vp-btn-primary"><i class="fas fa-save"></i> Save Consultation</button>
                </div>
            </form>
        </div>

        <!-- Records Table -->
        <div class="vp-card">
            <div class="vp-card-header">
                <h3 class="vp-card-title"><i class="fas fa-history" style="color:#2563eb;"></i> Consultation History</h3>
                <span class="vp-badge vp-badge-blue"><?php echo count($consultations); ?> records</span>
            </div>
            <?php if (empty($consultations)): ?>
                <div class="vp-empty-state"><i class="fas fa-stethoscope"></i><p>No consultation records yet.</p></div>
            <?php else: ?>
                <div style="overflow-x:auto;">
                <table class="vp-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Details</th>
                            <th>Veterinarian</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($consultations as $c): ?>
                        <tr>
                            <td><?php echo date('M j, Y', strtotime($c['consultation_date'])); ?></td>
                            <td style="max-width:250px;white-space:normal;"><?php echo htmlspecialchars($c['details']); ?></td>
                            <td><?php echo htmlspecialchars($c['veterinarian']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($c['created_at'])); ?></td>
                            <td>
                                <div style="display:flex;gap:6px;">
                                    <button class="vp-btn vp-btn-outline vp-btn-sm delete-btn" data-id="<?php echo $c['id']; ?>"><i class="fas fa-trash"></i></button>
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
        if (confirm('Are you sure you want to delete this consultation record?')) {
            window.location.href = `delete_consultation.php?id=${this.dataset.id}&cat_id=<?php echo $cat_id ?? ''; ?>`;
        }
    });
});
</script>
</body>
</html>