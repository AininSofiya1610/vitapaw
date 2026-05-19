<?php
session_start();

if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

$id = $_POST['id'];
$table = $_POST['table'];

$key = ($table === 'announcements' ? 'announcement_' : '') . $id;
if (!in_array($key, $_SESSION['read_notifications'])) {
    $_SESSION['read_notifications'][] = $key;
}

echo json_encode(['success' => true, 'message' => 'Marked as read']);
?>