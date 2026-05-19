<?php
session_start();

// Redirect if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $category = $_POST['category'] ?? 'User Submitted';
    $pdf_path = null;

    // Handle file upload (PDF)
    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $pdf_path = $upload_dir . basename($_FILES['pdf_file']['name']);
        move_uploaded_file($_FILES['pdf_file']['tmp_name'], $pdf_path);
    }

    // Insert article into database
    $stmt = $conn->prepare("INSERT INTO articles (title, pdf_path, category) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $title, $pdf_path, $category);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Article added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add article']);
    }
    $stmt->close();
    $conn->close();
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Article</title>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 20px;
        }
        .submit-container {
            max-width: 600px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .submit-container h2 {
            font-size: 24px;
            color: #333;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            font-size: 16px;
            color: #333;
            margin-bottom: 5px;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .form-group input[type="file"] {
            padding: 3px;
        }
        .submit-btn {
            padding: 10px 20px;
            background-color: #FF6200;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .submit-btn:hover {
            background-color: #e05500;
        }
    </style>
</head>
<body>
    <div class="submit-container">
        <h2>Add a New Article</h2>
        <form id="articleForm" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title">Article Title</label>
                <input type="text" id="title" name="title" required>
            </div>
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="User Submitted">User Submitted</option>
                    <option value="Guide & Resources">Guide & Resources</option>
                </select>
            </div>
            <div class="form-group">
                <label for="pdf_file">Upload PDF (Optional)</label>
                <input type="file" id="pdf_file" name="pdf_file" accept=".pdf">
            </div>
            <button type="submit" class="submit-btn">Submit Article</button>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#articleForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                $.ajax({
                    url: 'submit_article.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        const result = JSON.parse(response);
                        alert(result.message);
                        if (result.success) {
                            window.location.href = 'index.php'; // Redirect back to the main page
                        }
                    },
                    error: function() {
                        alert('An error occurred while submitting the article.');
                    }
                });
            });
        });
    </script>
</body>
</html>