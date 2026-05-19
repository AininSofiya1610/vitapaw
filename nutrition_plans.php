<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$user_id = $_SESSION['user_id'];
$current_page = 'nutrition';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $error = "Please select a cat profile to add a nutrition plan.";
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

        if (!isset($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
        $csrf_token = $_SESSION['csrf_token'];

        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_nutrition_plan'])) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                $error = "Invalid CSRF token.";
            } else {
                $plan_name = trim($_POST['plan_name']);
                $supplement_name = trim($_POST['supplement_name']);
                $supplement_dosage = trim($_POST['supplement_dosage']);
                $supplement_start_date = trim($_POST['supplement_start_date']);
                $supplement_end_date = trim($_POST['supplement_end_date']);
                $health_objective = trim($_POST['health_objective']);
                $dietary_notes = trim($_POST['dietary_notes']);
                $plan_start_date = trim($_POST['plan_start_date']);
                $plan_end_date = trim($_POST['plan_end_date']);
                $review_date = trim($_POST['review_date']);
                $vet_notes = trim($_POST['vet_notes']);

                if (empty($plan_name) || empty($plan_start_date) || empty($plan_end_date)) {
                    $error = "Please fill in all required fields.";
                } else {
                    $stmt = $conn->prepare("INSERT INTO nutrition_plans (cat_id, plan_name, supplement_name, supplement_dosage, supplement_start_date, supplement_end_date, health_objective, dietary_notes, plan_start_date, plan_end_date, review_date, vet_notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("isssssssssss", $cat_id, $plan_name, $supplement_name, $supplement_dosage, $supplement_start_date, $supplement_end_date, $health_objective, $dietary_notes, $plan_start_date, $plan_end_date, $review_date, $vet_notes);
                    if ($stmt->execute()) { $_SESSION['success_message'] = "Nutrition plan added!"; header("Location: nutrition_plans.php?id=$cat_id"); exit(); }
                    else { $error = "Failed to save: " . $stmt->error; }
                    $stmt->close();
                }
            }
        }

        $stmt = $conn->prepare("SELECT id, plan_name, supplement_name, supplement_dosage, supplement_start_date, supplement_end_date, health_objective, dietary_notes, plan_start_date, plan_end_date, review_date, vet_notes, created_at FROM nutrition_plans WHERE cat_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $cat_id); $stmt->execute();
        $nutrition_plans = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nutrition Plans <?php echo isset($cat_name) ? "- $cat_name" : ''; ?> | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .page-icon { color: #0891b2; }
        .vp-table th { background: #ccfbf1; color: #115e59; }
        .plan-card { background: #fff; border: 1px solid var(--vp-gray-200); border-radius: var(--vp-radius-md); padding: 20px; margin-bottom: 12px; transition: var(--vp-transition); }
        .plan-card:hover { box-shadow: var(--vp-shadow-lg); transform: translateY(-2px); }
        .plan-card h4 { font-size: 16px; font-weight: 700; color: var(--vp-navy); margin-bottom: 8px; }
        .plan-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 8px; font-size: 13px; }
        .plan-meta-item { padding: 8px 12px; background: var(--vp-gray-50); border-radius: 6px; }
        .plan-meta-item .lbl { font-size: 11px; color: var(--vp-gray-400); text-transform: uppercase; letter-spacing: 0.5px; }
        .plan-meta-item .val { font-weight: 600; color: var(--vp-gray-700); }
        .section-divider { font-size: 13px; font-weight: 700; color: var(--vp-teal); margin: 16px 0 8px; padding-bottom: 4px; border-bottom: 1px solid var(--vp-gray-200); }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>
    <main class="vp-main">
        <div class="vp-page-header">
            <h1><i class="fas fa-clipboard-list page-icon"></i> Nutrition Plans</h1>
            <p><?php echo isset($cat_name) ? "Create and manage nutrition plans for $cat_name" : ''; ?></p>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="vp-alert vp-alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success_message']); ?></div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="vp-alert vp-alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php if (!isset($cat_name)): ?>
                <a href="owner.php" class="vp-btn vp-btn-outline"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (isset($cat_name)): ?>
        <div class="vp-card vp-mb-lg">
            <div class="vp-card-header">
                <h3 class="vp-card-title"><i class="fas fa-plus-circle" style="color:#0891b2;"></i> New Nutrition Plan</h3>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div class="section-divider"><i class="fas fa-clipboard"></i> Plan Details</div>
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Plan Name <span class="required">*</span></label>
                        <input type="text" class="vp-form-input" name="plan_name" placeholder="e.g., Weight Management Plan" required>
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Health Objective</label>
                        <input type="text" class="vp-form-input" name="health_objective" placeholder="e.g., Reduce weight to 4kg">
                    </div>
                </div>
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Plan Start Date <span class="required">*</span></label>
                        <input type="date" class="vp-form-input" name="plan_start_date" required>
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Plan End Date <span class="required">*</span></label>
                        <input type="date" class="vp-form-input" name="plan_end_date" required>
                    </div>
                </div>

                <div class="section-divider"><i class="fas fa-capsules"></i> Supplement Info</div>
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Supplement Name</label>
                        <input type="text" class="vp-form-input" name="supplement_name" placeholder="e.g., Omega-3 Fish Oil">
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Dosage</label>
                        <input type="text" class="vp-form-input" name="supplement_dosage" placeholder="e.g., 1 capsule daily">
                    </div>
                </div>
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Supplement Start</label>
                        <input type="date" class="vp-form-input" name="supplement_start_date">
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Supplement End</label>
                        <input type="date" class="vp-form-input" name="supplement_end_date">
                    </div>
                </div>

                <div class="section-divider"><i class="fas fa-notes-medical"></i> Notes</div>
                <div class="vp-form-group">
                    <label class="vp-form-label">Dietary Notes</label>
                    <textarea class="vp-form-textarea" name="dietary_notes" placeholder="Special dietary requirements or instructions..."></textarea>
                </div>
                <div class="vp-form-row">
                    <div class="vp-form-group">
                        <label class="vp-form-label">Review Date</label>
                        <input type="date" class="vp-form-input" name="review_date">
                    </div>
                    <div class="vp-form-group">
                        <label class="vp-form-label">Vet Notes</label>
                        <input type="text" class="vp-form-input" name="vet_notes" placeholder="Notes from veterinarian">
                    </div>
                </div>

                <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px;">
                    <a href="cat_dashboard.php?id=<?php echo $cat_id; ?>" class="vp-btn vp-btn-outline">Cancel</a>
                    <button type="submit" name="save_nutrition_plan" class="vp-btn vp-btn-primary"><i class="fas fa-save"></i> Save Plan</button>
                </div>
            </form>
        </div>

        <!-- Display Existing Plans -->
        <div class="vp-card">
            <div class="vp-card-header">
                <h3 class="vp-card-title"><i class="fas fa-history" style="color:#0891b2;"></i> Nutrition Plan History</h3>
                <span class="vp-badge vp-badge-blue"><?php echo count($nutrition_plans); ?> plans</span>
            </div>
            <?php if (empty($nutrition_plans)): ?>
                <div class="vp-empty-state"><i class="fas fa-clipboard-list"></i><p>No nutrition plans yet.</p></div>
            <?php else: ?>
                <?php foreach ($nutrition_plans as $np): ?>
                <div class="plan-card">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                        <h4><i class="fas fa-clipboard-list" style="color:#0891b2;"></i> <?php echo htmlspecialchars($np['plan_name']); ?></h4>
                        <span class="vp-badge vp-badge-gray"><?php echo date('M j, Y', strtotime($np['created_at'])); ?></span>
                    </div>
                    <?php if (!empty($np['health_objective'])): ?>
                        <p style="font-size:14px;color:var(--vp-gray-600);margin:0 0 8px;">🎯 <?php echo htmlspecialchars($np['health_objective']); ?></p>
                    <?php endif; ?>
                    <div class="plan-meta">
                        <div class="plan-meta-item"><div class="lbl">Plan Period</div><div class="val"><?php echo date('M j', strtotime($np['plan_start_date'])); ?> — <?php echo date('M j, Y', strtotime($np['plan_end_date'])); ?></div></div>
                        <?php if (!empty($np['supplement_name'])): ?>
                        <div class="plan-meta-item"><div class="lbl">Supplement</div><div class="val"><?php echo htmlspecialchars($np['supplement_name']); ?> (<?php echo htmlspecialchars($np['supplement_dosage']); ?>)</div></div>
                        <?php endif; ?>
                        <?php if (!empty($np['dietary_notes'])): ?>
                        <div class="plan-meta-item" style="grid-column:1/-1;"><div class="lbl">Dietary Notes</div><div class="val"><?php echo htmlspecialchars($np['dietary_notes']); ?></div></div>
                        <?php endif; ?>
                        <?php if (!empty($np['vet_notes'])): ?>
                        <div class="plan-meta-item" style="grid-column:1/-1;"><div class="lbl">Vet Notes</div><div class="val"><?php echo htmlspecialchars($np['vet_notes']); ?></div></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </main>
</body>
</html>