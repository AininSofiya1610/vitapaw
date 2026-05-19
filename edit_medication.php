<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if medication ID and cat ID are provided
if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_GET['cat_id']) || !is_numeric($_GET['cat_id'])) {
    $error = "Invalid medication record or cat profile.";
} else {
    $medication_id = (int)$_GET['id'];
    $cat_id = (int)$_GET['cat_id'];

    // Database connection
    $conn = new mysqli("localhost", "root", "", "cat_wellness");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Fetch the cat profile to get the cat's name
    $stmt = $conn->prepare("SELECT pet_name FROM cat_profiles WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cat_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $profile = $result->fetch_assoc();
    $stmt->close();

    if (!$profile) {
        $error = "Cat profile not found.";
    } else {
        $cat_name = htmlspecialchars($profile['pet_name']);

        // Fetch the medication record
        $stmt = $conn->prepare("SELECT medication_name, date_administered, dosage FROM medications WHERE id = ? AND cat_id = ?");
        $stmt->bind_param("ii", $medication_id, $cat_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $medication = $result->fetch_assoc();
        $stmt->close();

        if (!$medication) {
            $error = "Medication record not found.";
        } else {
            // Convert date_administered to mm/dd/yy format for display
            $date_administered = DateTime::createFromFormat('Y-m-d', $medication['date_administered'])->format('m/d/y');
            $medication_name = htmlspecialchars($medication['medication_name']);
            $dosage = htmlspecialchars($medication['dosage']);

            // Handle form submission
            if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_medication'])) {
                $new_medication_name = trim($_POST['medication_name']);
                $new_date_administered = trim($_POST['date_administered']);
                $new_dosage = trim($_POST['dosage']);

                // Validate inputs
                if (empty($new_medication_name) || empty($new_date_administered) || empty($new_dosage)) {
                    $error = "All fields are required.";
                } else {
                    // Convert date from mm/dd/yy to MySQL format (YYYY-MM-DD)
                    $date_administered_obj = DateTime::createFromFormat('m/d/y', $new_date_administered);
                    if (!$date_administered_obj) {
                        $error = "Invalid date. Please select a valid date.";
                    } else {
                        $date_administered_mysql = $date_administered_obj->format('Y-m-d');

                        // Update the medication record
                        $stmt = $conn->prepare("UPDATE medications SET medication_name = ?, date_administered = ?, dosage = ? WHERE id = ? AND cat_id = ?");
                        $stmt->bind_param("sssii", $new_medication_name, $date_administered_mysql, $new_dosage, $medication_id, $cat_id);

                        if ($stmt->execute()) {
                            $_SESSION['success_message'] = "Medication record updated successfully!";
                            header("Location: medication.php?id=$cat_id");
                            exit();
                        } else {
                            $error = "Failed to update medication record. Please try again.";
                        }
                        $stmt->close();
                    }
                }
            }
        }
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Medication Record</title>

    <link rel="icon" type="image/png" href="images/catfav.png">

    <!-- Bootstrap CSS -->
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css" rel="stylesheet">

    <!-- AOS (Animate on Scroll) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">

    <!-- Google Fonts (Poppins and Great Vibes) -->
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Dancing+Script&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- jQuery UI CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-ui/1.12.1/jquery-ui.min.css">

    <style>
    body {
        font-family: 'Poppins', sans-serif;
        margin: 0;
        padding: 0;
        overflow-x: hidden;
        background-color: #f5f5f5;
    }

    /* Navbar Styles */
    .navbar {
        background-color: rgba(0, 0, 0, 0.8);
        padding: 15px 20px;
        font-size: 18px;
        height: auto;
        position: fixed;
        width: 100%;
        top: 0;
        z-index: 1000;
        display: flex;
        align-items: center;
    }

    .navbar .container {
        display: flex;
        align-items: center;
        width: 100%;
    }

    .navbar-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 100%;
    }

    .navbar-nav-container {
        display: flex;
        align-items: center;
        width: 100%;
        justify-content: center;
    }

    .navbar-brand {
        font-family: 'Great Vibes', 'Dancing Script', cursive;
        font-size: 32px;
        color: #fff;
        text-decoration: none;
        margin-left: 0;
        display: flex;
        align-items: center;
        height: 40px;
        letter-spacing: 1px;
        margin-bottom: 10px;
    }

    .navbar-nav {
        display: flex;
        align-items: center;
        height: 100%;
        margin-top: 0;
    }

    .navbar-nav .nav-link {
        color: #fff;
        margin: 0 15px;
        cursor: pointer;
        text-align: center;
        display: flex;
        align-items: center;
        justify-content: center;
        height: 40px;
        padding: 0 10px;
        font-size: 14px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
        transition: background 0.3s ease, color 0.3s ease;
    }

    .navbar-nav .nav-link:hover {
        background-color: #d4a536;
        color: #333;
    }

    .nav-item {
        height: 100%;
        display: flex;
        align-items: center;
        position: relative;
    }

    .navbar-toggler {
        margin-right: 15px;
        padding: 5px;
    }

    .navbar-toggler-icon {
        background-image: url("data:image/svg+xml;charset=utf8,%3Csvg viewBox='0 0 30 30' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath stroke='rgba(255, 255, 255, 0.8)' stroke-width='2' stroke-linecap='round' stroke-miterlimit='10' d='M4 7h22M4 15h22M4 23h22'/%3E%3C/svg%3E");
    }

    .dropdown-menu {
        background-color: #fff;
        border: 1px solid #ddd;
        border-radius: 0;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        padding: 0;
        margin: 0;
        min-width: 200px;
        font-family: 'Poppins', sans-serif;
        position: absolute;
        top: 100%;
        left: 0;
        margin-top: 5px;
    }

    .dropdown-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 20px;
        color: #333;
        font-size: 14px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
        border-bottom: 1px solid #eee;
        transition: background 0.3s ease;
    }

    .dropdown-item:last-child {
        border-bottom: none;
    }

    .dropdown-item:hover {
        background-color: #d4a536;
        color: #333;
    }

    .dropdown-item::after {
        content: '>';
        font-size: 14px;
        color: #333;
        margin-left: 10px;
    }

    /* Form Container Styles */
    .form-container {
        max-width: 600px;
        margin: 120px auto 40px auto;
        padding: 30px;
        background: #ffffff;
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    }

    .form-container h2 {
        font-size: 24px;
        font-weight: 700;
        color: #333;
        margin-bottom: 20px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        font-size: 16px;
        font-weight: 600;
        color: #333;
        margin-bottom: 5px;
    }

    .form-group input,
    .form-group textarea {
        width: 100%;
        padding: 10px;
        font-size: 14px;
        color: #555;
        background-color: #e9ecef;
        border: 1px solid #ced4da;
        border-radius: 5px;
        box-sizing: border-box;
    }

    .form-group textarea {
        height: 100px;
        resize: none;
    }

    .form-group input::placeholder,
    .form-group textarea::placeholder {
        color: #999;
    }

    .form-buttons {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    .form-buttons button {
        padding: 10px 20px;
        font-size: 14px;
        font-weight: 600;
        color: #fff;
        background-color: #007bff;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        transition: background 0.3s ease;
    }

    .form-buttons button.close-btn {
        background-color: #6c757d;
    }

    .form-buttons button.close-btn:hover {
        background-color: #5a6268;
    }

    .form-buttons button.save-btn:hover {
        background-color: #0056b3;
    }

    .error-message,
    .success-message {
        font-size: 14px;
        margin-bottom: 20px;
        text-align: center;
    }

    .error-message {
        color: #dc3545;
    }

    .success-message {
        color: #28a745;
    }

    /* Datepicker Custom Styles */
    .ui-datepicker {
        font-family: 'Poppins', sans-serif;
        font-size: 14px;
        border: 1px solid #ced4da;
        border-radius: 5px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        background-color: #fff;
        z-index: 1050 !important;
    }

    .ui-datepicker-header {
        background-color: #007bff;
        color: #fff;
        border: none;
        border-radius: 5px 5px 0 0;
    }

    .ui-datepicker-title {
        font-weight: 600;
    }

    .ui-datepicker-prev,
    .ui-datepicker-next {
        cursor: pointer;
    }

    .ui-datepicker-prev:hover,
    .ui-datepicker-next:hover {
        background-color: #0056b3;
    }

    .ui-datepicker-calendar td a {
        text-align: center;
        color: #333;
        background-color: #e9ecef;
        border: none;
        border-radius: 3px;
    }

    .ui-datepicker-calendar td a:hover {
        background-color: #d4a536;
        color: #333;
    }

    .ui-datepicker-calendar .ui-state-active {
        background-color: #007bff;
        color: #fff;
    }

    @media (max-width: 768px) {
        .navbar {
            height: auto;
            padding: 5px 10px;
        }

        .navbar-content {
            align-items: flex-start;
        }

        .navbar-nav-container {
            justify-content: flex-start;
        }

        .navbar-brand {
            font-size: 24px;
            padding: 5px 0;
            height: auto;
        }

        .navbar-nav {
            margin-top: 5px;
            width: 100%;
            flex-direction: column;
            height: auto;
        }

        .navbar-nav .nav-link {
            margin: 5px 0;
            padding: 10px 15px;
            font-size: 16px;
            height: auto;
            display: block;
            text-align: center;
        }

        .nav-item {
            width: 100%;
            justify-content: center;
            height: auto;
        }

        .navbar-toggler {
            margin: 5px 0;
            padding: 5px;
        }

        .dropdown-menu {
            min-width: 100%;
            left: 0;
            right: 0;
        }

        .form-container {
            margin: 110px 20px 20px 20px;
            padding: 20px;
        }

        .form-container h2 {
            font-size: 20px;
        }

        .form-group label {
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea {
            font-size: 12px;
            padding: 8px;
        }

        .form-buttons button {
            padding: 8px 15px;
            font-size: 12px;
        }
    }
    </style>
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <div class="navbar-content">
                <a class="navbar-brand" href="#">Cat Health and Wellness</a>
                <div class="navbar-nav-container">
                    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" title="Toggle navigation">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="navbarNav">
                        <ul class="navbar-nav">
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="healthDropdown" role="button" data-toggle="dropdown" aria-expanded="false">
                                    Health Tracking
                                </a>
                                <ul class="dropdown-menu" aria-labelledby="healthDropdown">
                                    <li><a class="dropdown-item" href="consult.php?id=<?php echo isset($cat_id) ? $cat_id : ''; ?>">Consultation</a></li>
                                    <li><a class="dropdown-item" href="vacc.php?id=<?php echo isset($cat_id) ? $cat_id : ''; ?>">Vaccination</a></li>
                                    <li><a class="dropdown-item" href="medication.php?id=<?php echo isset($cat_id) ? $cat_id : ''; ?>">Medication</a></li>
                                </ul>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="dietDropdown" role="button" data-toggle="dropdown" aria-expanded="false">
                                    Diet Tracking
                                </a>
                                <ul class="dropdown-menu" aria-labelledby="dietDropdown">
                                    <li><a class="dropdown-item" href="#">Height</a></li>
                                    <li><a class="dropdown-item" href="#">Weight</a></li>
                                    <li><a class="dropdown-item" href="#">Food and Drink</a></li>
                                </ul>
                            </li>
                            <li class="nav-item"><a class="nav-link" id="articleLink" href="#">Wellness Tips</a></li>
                            <li class="nav-item"><a class="nav-link" href="#">Reminders</a></li>
                            <li class="nav-item"><a class="nav-link" href="#">Data Visualization</a></li>
                            <li class="nav-item"><a class="nav-link" id="wellnessLink" href="#">Article</a></li>
                            <li class="nav-item"><a class="nav-link" id="faqLink" href="#">FAQ</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Edit Medication Form or Error Message -->
    <div class="form-container">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="success-message"><?php echo htmlspecialchars($_SESSION['success_message']); ?></div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <div class="form-buttons">
                <button type="button" class="close-btn" onclick="window.location.href='medication.php?id=<?php echo isset($cat_id) ? $cat_id : ''; ?>'">Close</button>
            </div>
        <?php else: ?>
            <h2>Edit Medication Record</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="cat_name">Cat Name</label>
                    <input type="text" id="cat_name" name="cat_name" value="<?php echo $cat_name; ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="medication_name">Medication Name</label>
                    <input type="text" id="medication_name" name="medication_name" value="<?php echo $medication_name; ?>" placeholder="Enter medication name" required>
                </div>
                <div class="form-group">
                    <label for="date_administered">Date Administered</label>
                    <input type="text" id="date_administered" name="date_administered" class="datepicker" value="<?php echo $date_administered; ?>" placeholder="mm/dd/yy" required>
                </div>
                <div class="form-group">
                    <label for="dosage">Dosage</label>
                    <input type="text" id="dosage" name="dosage" value="<?php echo $dosage; ?>" placeholder="Enter dosage" required>
                </div>
                <div class="form-buttons">
                    <button type="button" class="close-btn" onclick="window.location.href='medication.php?id=<?php echo $cat_id; ?>'">Cancel</button>
                    <button type="submit" class="save-btn" name="update_medication">Update</button>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <!-- jQuery (Needed for Bootstrap and jQuery UI) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

    <!-- jQuery UI JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-ui/1.12.1/jquery-ui.min.js"></script>

    <!-- Popper.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>

    <!-- Bootstrap JS -->
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.1.1/js/bootstrap.min.js"></script>

    <!-- AOS Animation -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>

    <script>
    $(document).ready(function () {
        // Initialize AOS
        AOS.init();

        // Initialize jQuery UI Datepicker
        $('.datepicker').datepicker({
            dateFormat: 'mm/dd/yy',
            changeMonth: true,
            changeYear: true,
            yearRange: '2000:2030',
            maxDate: 0
        });

        // Form submission validation
        $('form').on('submit', function(e) {
            const dateAdministered = $('#date_administered').val();
            if (!dateAdministered) {
                e.preventDefault();
                alert('Please select a date for Date Administered.');
            }
        });
    });
    </script>
</body>
</html>