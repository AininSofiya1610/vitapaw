<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$user_id = $_SESSION['user_id'];
$current_page = 'profile';

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }
mysqli_report(MYSQLI_REPORT_OFF);

$id = isset($_GET['profileId']) ? (int)$_GET['profileId'] : (isset($_POST['profileId']) ? (int)$_POST['profileId'] : 0);
if ($id === 0) { header("Location: owner.php?error=" . urlencode("Profile ID is missing.")); exit(); }

$valid_breeds = [
    'Persian', 'Maine Coon', 'Siamese', 'Ragdoll', 'British Shorthair',
    'Bengal', 'Sphynx', 'Scottish Fold', 'Birman', 'Abyssinian',
    'American Shorthair', 'Norwegian Forest Cat', 'Burmese', 'Himalayan',
    'Russian Blue', 'Tonkinese', 'Turkish Angora', 'Exotic Shorthair',
    'Domestic Shorthair', 'Domestic Longhair', 'Mixed / Unknown', 'Other'
];
$valid_statuses = ['Active', 'Inactive', 'Deceased', 'Rehomed'];
$valid_sexes    = ['Male', 'Female'];
$valid_colours  = ['Black', 'White', 'Orange', 'Gray', 'Brown', 'Calico', 'Tabby', 'Tuxedo', 'Tortoiseshell', 'Other'];

// ── HANDLE POST (save) ──
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pet_name = trim($_POST['petName'] ?? '');
    $age      = !empty($_POST['age'])    ? (int)$_POST['age']      : null;
    $sex      = !empty($_POST['sex'])    ? $_POST['sex']            : null;
    $breed    = trim($_POST['breed']     ?? '');
    $weight   = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
    $colour   = !empty($_POST['colour']) ? $_POST['colour']         : null;
    $status   = !empty($_POST['status']) ? $_POST['status']         : 'Active';

    if (empty($pet_name)) {
        $error = "Pet name is required.";
    } elseif ($age !== null && ($age < 0 || $age > 30)) {
        $error = "Age must be between 0 and 30.";
    } elseif (!empty($breed) && !in_array($breed, $valid_breeds)) {
        $error = "Invalid breed selected.";
    } elseif (!in_array($status, $valid_statuses)) {
        $error = "Invalid status.";
    } else {
        // Fetch current image
        $stmt = $conn->prepare("SELECT image FROM cat_profiles WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        $current = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$current) { header("Location: owner.php?error=" . urlencode("Profile not found.")); exit(); }
        $image = $current['image'] ?? '';

        // Handle file upload
        if (isset($_FILES['petPhoto']) && $_FILES['petPhoto']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/';
            if (!file_exists($uploadDir)) { mkdir($uploadDir, 0777, true); }
            $allowed   = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type = mime_content_type($_FILES['petPhoto']['tmp_name']);
            if (in_array($file_type, $allowed) && $_FILES['petPhoto']['size'] <= 5 * 1024 * 1024) {
                $ext   = pathinfo($_FILES['petPhoto']['name'], PATHINFO_EXTENSION);
                $image = $uploadDir . 'cat_' . $id . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['petPhoto']['tmp_name'], $image);
            }
        }

        // UPDATE — columns match database exactly (no veterinarian column)
        $stmt = $conn->prepare("UPDATE cat_profiles SET pet_name=?, age=?, sex=?, breed=?, weight=?, colour=?, status=?, image=? WHERE id=? AND user_id=?");
        $stmt->bind_param("sissdsssii", $pet_name, $age, $sex, $breed, $weight, $colour, $status, $image, $id, $user_id);

        if ($stmt->execute()) {
            header("Location: owner.php?success=" . urlencode("Profile updated successfully!"));
            exit();
        } else {
            $error = "Update failed: " . $conn->error;
        }
        $stmt->close();
    }
}

// ── FETCH PROFILE FOR FORM ──
$stmt = $conn->prepare("SELECT * FROM cat_profiles WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$cat = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$cat) { header("Location: owner.php?error=" . urlencode("Profile not found.")); exit(); }
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit <?php echo htmlspecialchars($cat['pet_name']); ?> | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .page-icon { color: var(--vp-gold-dark); }
        .edit-layout { display: grid; grid-template-columns: 280px 1fr; gap: var(--vp-space-xl); }
        .photo-panel { text-align: center; }
        .photo-preview { width: 200px; height: 200px; border-radius: 50%; object-fit: cover; border: 4px solid var(--vp-gray-200); margin-bottom: 16px; }
        .photo-upload-label { display: inline-flex; align-items: center; gap: 6px; padding: 10px 20px; background: var(--vp-gray-100); border-radius: var(--vp-radius-md); cursor: pointer; font-size: 13px; font-weight: 600; color: var(--vp-gray-700); transition: var(--vp-transition-fast); }
        .photo-upload-label:hover { background: var(--vp-gray-200); }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-full { grid-column: 1 / -1; }
        @media (max-width: 768px) { .edit-layout { grid-template-columns: 1fr; } .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>
    <main class="vp-main">
        <div class="vp-page-header">
            <h1><i class="fas fa-pen page-icon"></i> Edit Profile</h1>
            <p>Update <?php echo htmlspecialchars($cat['pet_name']); ?>'s information</p>
        </div>

        <?php if ($error): ?>
            <div class="vp-alert vp-alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="edit_profile.php?profileId=<?php echo $id; ?>" enctype="multipart/form-data">
            <input type="hidden" name="profileId" value="<?php echo $id; ?>">

            <div class="edit-layout">
                <!-- Photo Panel -->
                <div class="photo-panel">
                    <div class="vp-card" style="padding:24px;">
                        <?php $img = !empty($cat['image']) && file_exists($cat['image']) ? $cat['image'] : 'images/default-cat.png'; ?>
                        <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($cat['pet_name']); ?>" class="photo-preview" id="photoPreview">
                        <br>
                        <label class="photo-upload-label">
                            <i class="fas fa-camera"></i> Change Photo
                            <input type="file" name="petPhoto" accept="image/*" style="display:none;" onchange="previewPhoto(this)">
                        </label>
                        <p style="font-size:12px;color:var(--vp-gray-400);margin-top:8px;">JPG, PNG, GIF or WEBP · Max 5MB</p>
                    </div>
                </div>

                <!-- Form Panel -->
                <div class="vp-card" style="padding:24px;">
                    <div class="form-grid">

                        <!-- Pet Name -->
                        <div class="vp-form-group form-full">
                            <label class="vp-form-label">Pet Name <span class="required">*</span></label>
                            <input type="text" class="vp-form-input" name="petName" value="<?php echo htmlspecialchars($cat['pet_name']); ?>" required>
                        </div>

                        <!-- Age -->
                        <div class="vp-form-group">
                            <label class="vp-form-label">Age (years)</label>
                            <input type="number" class="vp-form-input" name="age" min="0" max="30" value="<?php echo $cat['age'] !== null ? (int)$cat['age'] : ''; ?>">
                        </div>

                        <!-- Weight -->
                        <div class="vp-form-group">
                            <label class="vp-form-label">Weight (kg)</label>
                            <input type="number" step="0.01" class="vp-form-input" name="weight" min="0" max="30" value="<?php echo $cat['weight'] !== null ? $cat['weight'] : ''; ?>">
                        </div>

                        <!-- Sex -->
                        <div class="vp-form-group">
                            <label class="vp-form-label">Sex</label>
                            <select class="vp-form-select" name="sex">
                                <option value="">Select...</option>
                                <?php foreach ($valid_sexes as $s): ?>
                                    <option value="<?php echo $s; ?>" <?php echo ($cat['sex'] === $s) ? 'selected' : ''; ?>><?php echo $s; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Breed -->
                        <div class="vp-form-group">
                            <label class="vp-form-label">Breed</label>
                            <select class="vp-form-select" name="breed">
                                <option value="">Select...</option>
                                <optgroup label="Popular Breeds">
                                    <?php foreach (['Persian','Maine Coon','Siamese','Ragdoll','British Shorthair','Bengal','Sphynx','Scottish Fold','Birman','Abyssinian'] as $b): ?>
                                        <option value="<?php echo $b; ?>" <?php echo ($cat['breed'] === $b) ? 'selected' : ''; ?>><?php echo $b; ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <optgroup label="Other Breeds">
                                    <?php foreach (['American Shorthair','Norwegian Forest Cat','Burmese','Himalayan','Russian Blue','Tonkinese','Turkish Angora','Exotic Shorthair'] as $b): ?>
                                        <option value="<?php echo $b; ?>" <?php echo ($cat['breed'] === $b) ? 'selected' : ''; ?>><?php echo $b; ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <optgroup label="Common">
                                    <?php foreach (['Domestic Shorthair','Domestic Longhair','Mixed / Unknown','Other'] as $b): ?>
                                        <option value="<?php echo $b; ?>" <?php echo ($cat['breed'] === $b) ? 'selected' : ''; ?>><?php echo $b; ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                        </div>

                        <!-- Colour -->
                        <div class="vp-form-group">
                            <label class="vp-form-label">Colour</label>
                            <select class="vp-form-select" name="colour">
                                <option value="">Select...</option>
                                <?php foreach ($valid_colours as $c): ?>
                                    <option value="<?php echo $c; ?>" <?php echo ($cat['colour'] === $c) ? 'selected' : ''; ?>><?php echo $c; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Status -->
                        <div class="vp-form-group">
                            <label class="vp-form-label">Status <span class="required">*</span></label>
                            <select class="vp-form-select" name="status" required>
                                <?php foreach ($valid_statuses as $st): ?>
                                    <option value="<?php echo $st; ?>" <?php echo ($cat['status'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                    </div>

                    <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:20px;">
                        <a href="owner.php" class="vp-btn vp-btn-outline">Cancel</a>
                        <button type="submit" class="vp-btn vp-btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                    </div>
                </div>
            </div>
        </form>
    </main>

<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) { document.getElementById('photoPreview').src = e.target.result; };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>