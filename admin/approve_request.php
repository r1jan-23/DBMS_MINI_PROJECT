<?php
// approve_request.php
require_once '../config.php';

// Check admin authentication
if (!is_admin_logged_in()) {
    redirect('login.php');
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    // If no ID passed, redirect back
    redirect('manage_requests.php');
    exit;
}

$request_id = intval($_GET['id']);

$db = new Database();
$conn = $db->connect();

// Check if the request exists
$stmt = $conn->prepare("SELECT * FROM blood_requests WHERE id = ?");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows <= 0) {
    // No such request
    $_SESSION['error'] = "Blood request not found.";
    redirect('manage_requests.php');
    exit;
}

// Update status to approved
$update = $conn->prepare("UPDATE blood_requests SET status = 'approved' WHERE id = ?");
$update->bind_param("i", $request_id);

if ($update->execute()) {
    $_SESSION['success'] = "Request approved successfully!";
} else {
    $_SESSION['error'] = "Failed to approve request. Try again.";
}

$update->close();
$stmt->close();
$conn->close();

// Redirect back
redirect('manage_requests.php');
