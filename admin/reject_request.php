<?php
// reject_request.php
require_once '../config.php';

// Ensure admin is logged in
if (!is_admin_logged_in()) {
    redirect('login.php');
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    // No request ID provided
    redirect('manage_requests.php');
    exit;
}

$request_id = intval($_GET['id']);

$db = new Database();
$conn = $db->connect();

// Verify the request exists
$stmt = $conn->prepare("SELECT id FROM blood_requests WHERE id = ?");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error'] = "Blood request not found.";
    redirect('manage_requests.php');
    exit;
}

// Update status to rejected
$update = $conn->prepare("UPDATE blood_requests SET status = 'rejected' WHERE id = ?");
$update->bind_param("i", $request_id);

if ($update->execute()) {
    $_SESSION['success'] = "Request rejected successfully.";
} else {
    $_SESSION['error'] = "Failed to reject request. Please try again.";
}

$update->close();
$stmt->close();
$conn->close();

// Redirect back to requests page
redirect('manage_requests.php');
