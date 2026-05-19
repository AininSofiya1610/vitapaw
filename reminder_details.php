<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if reminder_id and cat_id are provided
if (!isset($_GET['reminder_id']) || !is_numeric($_GET['reminder_id']) || !isset($_GET['cat_id']) || !is_numeric($_GET['cat_id'])) {
    header("Location: owner.php");
    exit();
}

$reminder_id = (int)$_GET['reminder_id'];
$cat_id = (int)$_GET['cat_id'];

// Database connection
$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch the cat profile to verify ownership
$stmt = $conn->prepare("SELECT pet_name FROM cat_profiles WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $cat_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$cat = $result->fetch_assoc();
$stmt->close();

if (!$cat) {
    header("Location: owner.php");
    exit();
}

$cat_name = htmlspecialchars($cat['pet_name']);

// In a real application, you would fetch the reminder details from a database table
// For this example, we'll simulate the reminder details based on the reminder_id
$reminder_details = [
    1 => [
        'title' => 'Vet Appointment',
        'description' => "Schedule a vet checkup for $cat_name on March 25, 2025, at 10:00 AM.",
        'venue' => '350 5th Ave, New York, NY 118 United States',
        'date' => 'March 25, 2025'
    ],
    2 => [
        'title' => 'Feeding Schedule',
        'description' => "Feed $cat_name at 8:00 AM and 6:00 PM daily with 1/2 cup of dry food.",
        'venue' => '350 5th Ave, New York, NY 118 United States',
        'date' => 'Daily'
    ],
    3 => [
        'title' => 'Grooming',
        'description' => "Groom $cat_name this weekend to keep their coat shiny and healthy.",
        'venue' => '350 5th Ave, New York, NY 118 United States',
        'date' => 'This Weekend'
    ],
    4 => [
        'title' => 'Vaccination',
        'description' => "$cat_name's next vaccination is due on April 1, 2025.",
        'venue' => '350 5th Ave, New York, NY 118 United States',
        'date' => 'April 1, 2025'
    ]
];

// Get the reminder details based on the reminder_id
$reminder = isset($reminder_details[$reminder_id]) ? $reminder_details[$reminder_id] : null;

if (!$reminder) {
    header("Location: owner.php");
    exit();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reminder Details - <?php echo $reminder['title']; ?></title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }
        .reminder-details-container {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        .reminder-details-container h2 {
            font-size: 36px;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
        }
        .reminder-details-container p {
            font-size: 16px;
            color: #555;
            line-height: 1.6;
            margin-bottom: 10px;
        }
        .reminder-details-container .label {
            font-weight: 600;
            color: #333;
        }
        .back-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #ff9800;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .back-btn:hover {
            background-color: #f9a825;
        }
    </style>
</head>
<body>
    <div class="reminder-details-container">
        <h2><?php echo htmlspecialchars($reminder['title']); ?></h2>
        <p><span class="label">Description:</span> <?php echo htmlspecialchars($reminder['description']); ?></p>
        <p><span class="label">Date:</span> <?php echo htmlspecialchars($reminder['date']); ?></p>
        <p><span class="label">Venue:</span> <?php echo htmlspecialchars($reminder['venue']); ?></p>
        <a href="owner.php?id=<?php echo $cat_id; ?>" class="back-btn">Back to Profile</a>
    </div>
</body>
</html>