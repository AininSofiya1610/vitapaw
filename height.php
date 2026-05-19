<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if cat_id is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $error = "Please select a cat profile to add a height record.";
} else {
    $cat_id = (int)$_GET['id'];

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

        // Handle form submission
        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_height'])) {
            $height = trim($_POST['height']);
            $date_measured = trim($_POST['date_measured']);

            // Validate inputs
            if (empty($height) || empty($date_measured)) {
                $error = "All fields are required.";
            } elseif (!is_numeric($height) || $height <= 0) {
                $error = "Height must be a positive number.";
            } else {
                // Insert into heights table
                $stmt = $conn->prepare("INSERT INTO heights (cat_id, user_id, cat_name, height, date_measured) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iissd", $cat_id, $user_id, $cat_name, $height, $date_measured);

                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Height record added successfully!";
                    header("Location: height.php?id=$cat_id");
                    exit();
                } else {
                    $error = "Failed to save height record: " . $stmt->error;
                }
                $stmt->close();
            }
        }

        // Fetch stored height records for this cat
        $stmt = $conn->prepare("SELECT id, height, date_measured, created_at FROM heights WHERE cat_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $cat_id);
        $stmt->execute();
        $heights = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Height Record</title>

    <link rel="icon" type="image/png" href="images/catfav.png">

    <!-- Bootstrap CSS -->
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css" rel="stylesheet">

    <!-- AOS (Animate on Scroll) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">

    <!-- Google Fonts (Poppins and Great Vibes) -->
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Dancing+Script&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
    body {
        font-family: 'Poppins', sans-serif;
        margin: 0;
        padding: 0;
        overflow-x: hidden;
        background: linear-gradient(135deg, #e6f0fa 0%, #b3d4fc 100%);
        background-size: cover;
        background-attachment: fixed;
        color: #333;
    }

    /* Navbar Styles */
    .navbar {
        background-color: rgba(0, 123, 255, 0.9);
        padding: 15px 20px;
        font-size: 18px;
        height: 97px;
        position: fixed;
        width: 100%;
        top: 0;
        z-index: 1000;
        display: flex;
        align-items: center;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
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
        font-family: 'Poppins', sans-serif;
        font-weight: 700;
        font-size: 28px;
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
        background-color: #0056b3;
        color: #fff;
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

    /* Form Container Styles */
    .form-container {
        max-width: 600px;
        margin: 150px auto 40px auto; /* Increased margin-top for more spacing */
        padding: 30px;
        background: rgba(255, 255, 255, 0.9);
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    }

    .form-container h2 {
        font-size: 24px;
        font-weight: 700;
        color: #004085;
        margin-bottom: 20px;
        text-align: center;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        font-size: 16px;
        font-weight: 600;
        color: #004085;
        margin-bottom: 5px;
    }

    .form-group input,
    .form-group textarea {
        width: 100%;
        padding: 10px;
        font-size: 14px;
        color: #333;
        background-color: #e9ecef;
        border: 1px solid #ced4da;
        border-radius: 5px;
        box-sizing: border-box;
        transition: border-color 0.3s ease;
    }

    .form-group input:focus,
    .form-group textarea:focus {
        border-color: #007bff;
        outline: none;
        box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
    }

    .form-group textarea {
        height: 100px;
        resize: none;
    }

    .form-group input::placeholder,
    .form-group textarea::placeholder {
        color: #6c757d;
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
        transition: background 0.3s ease, transform 0.2s ease;
    }

    .form-buttons button.close-btn {
        background-color: #6c757d;
    }

    .form-buttons button.close-btn:hover {
        background-color: #5a6268;
        transform: translateY(-2px);
    }

    .form-buttons button.save-btn:hover {
        background-color: #0056b3;
        transform: translateY(-2px);
    }

    .error-message,
    .success-message {
        font-size: 14px;
        margin-bottom: 20px;
        text-align: center;
        padding: 10px;
        border-radius: 5px;
    }

    .error-message {
        color: #721c24;
        background-color: #f8d7da;
        border: 1px solid #f5c6cb;
    }

    .success-message {
        color: #155724;
        background-color: #d4edda;
        border: 1px solid #c3e6cb;
    }

    /* Height Records Table Styles */
    .records-container {
        max-width: 800px;
        margin: 40px auto;
        padding: 20px;
        background: rgba(255, 255, 255, 0.9);
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    }

    .records-container h3 {
        font-size: 20px;
        font-weight: 700;
        color: #004085;
        margin-bottom: 20px;
        text-align: center;
    }

    .height-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
        color: #555;
        display: block;
        overflow-x: auto;
        white-space: nowrap;
        -webkit-overflow-scrolling: touch;
    }

    .height-table::-webkit-scrollbar {
        height: 8px;
    }

    .height-table::-webkit-scrollbar-thumb {
        background-color: #007bff;
        border-radius: 4px;
    }

    .height-table::-webkit-scrollbar-track {
        background-color: #e9ecef;
    }

    .height-table th,
    .height-table td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #dee2e6;
    }

    .height-table th {
        background-color: #e9ecef;
        font-weight: 600;
        color: #004085;
        text-transform: uppercase;
    }

    .height-table td {
        background-color: #fff;
    }

    .height-table tr:hover td {
        background-color: #e9ecef;
    }

    .height-table td:last-child {
        display: flex;
        gap: 5px;
        align-items: center;
    }

    .height-table .edit-btn,
    .height-table .delete-btn {
        padding: 5px 10px;
        font-size: 12px;
        color: #fff;
        border: none;
        border-radius: 3px;
        cursor: pointer;
        transition: background 0.3s ease, transform 0.2s ease;
    }

    .height-table .edit-btn {
        background-color: #007bff;
    }

    .height-table .edit-btn:hover {
        background-color: #0056b3;
        transform: translateY(-2px);
    }

    .height-table .delete-btn {
        background-color: #dc3545;
    }

    .height-table .delete-btn:hover {
        background-color: #c82333;
        transform: translateY(-2px);
    }

    .no-records {
        text-align: center;
        color: #6c757d;
        font-size: 14px;
        padding: 20px;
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

        .form-container {
            margin: 140px 20px 20px 20px; /* Adjusted margin-top for mobile */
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

        .records-container {
            margin: 20px;
            padding: 15px;
        }

        .records-container h3 {
            font-size: 18px;
        }

        .height-table {
            font-size: 12px;
        }

        .height-table th,
        .height-table td {
            padding: 8px 10px;
        }
    }
    </style>
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <div class="navbar-content">
                <a class="navbar-brand" href="#">Vitapaw</a>
                <div class="navbar-nav-container">
                    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" title="Toggle navigation">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="navbarNav">
                        <ul class="navbar-nav">
                            
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Height Form or Error Message -->
    <div class="form-container">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="success-message"><?php echo htmlspecialchars($_SESSION['success_message']); ?></div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="error-message"><?php echo htmlspecialchars($_SESSION['error_message']); ?></div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <div class="form-buttons">
                <button type="button" class="close-btn" onclick="window.location.href='cat_dashboard.php'">Close</button>
            </div>
        <?php else: ?>
            <h2>Add Height Record</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="cat_name">Cat Name</label>
                    <input type="text" id="cat_name" name="cat_name" value="<?php echo $cat_name; ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="height">Height (cm)</label>
                    <input type="number" step="0.01" id="height" name="height" placeholder="Enter cat height" required>
                </div>
                <div class="form-group">
                    <label for="date_measured">Date</label>
                    <input type="date" id="date_measured" name="date_measured" required>
                </div>
                <div class="form-buttons">
                    <button type="button" class="close-btn" onclick="window.location.href='cat_dashboard.php?id=<?php echo $cat_id; ?>'">Close</button>
                    <button type="submit" class="save-btn" name="save_height">Save</button>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <!-- Display Stored Height Records -->
    <?php if (!isset($error) && !empty($heights)): ?>
        <div class="records-container" data-aos="fade-up" data-aos-duration="1000">
            <h3>Height History for <?php echo $cat_name; ?></h3>
            <table class="height-table">
                <thead>
                    <tr>
                        <th>Height (cm)</th>
                        <th>Date Measured</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($heights as $height): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($height['height']); ?></td>
                            <td><?php echo htmlspecialchars($height['date_measured']); ?></td>
                            <td><?php echo htmlspecialchars($height['created_at']); ?></td>
                            <td>
                                <button class="edit-btn" data-id="<?php echo htmlspecialchars($height['id']); ?>">Edit</button>
                                <button class="delete-btn" data-id="<?php echo htmlspecialchars($height['id']); ?>">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif (!isset($error)): ?>
        <div class="records-container" data-aos="fade-up" data-aos-duration="1000">
            <h3>Height History for <?php echo $cat_name; ?></h3>
            <p class="no-records">No height records found.</p>
        </div>
    <?php endif; ?>

    <!-- jQuery (Needed for Bootstrap) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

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

        // Handle edit button click
        $('.edit-btn').click(function() {
            const heightId = $(this).data('id');
            window.location.href = `edit_height.php?id=${heightId}&cat_id=<?php echo $cat_id; ?>`;
        });

        // Handle delete button click
        $('.delete-btn').click(function() {
            if (confirm('Are you sure you want to delete this height record?')) {
                const heightId = $(this).data('id');
                window.location.href = `delete_height.php?id=${heightId}&cat_id=<?php echo $cat_id; ?>`;
            }
        });
    });
    </script>
</body>
</html>