<?php
// admin/view_user.php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('login.php');
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('manage_users.php');
}

$user_id = intval($_GET['id']);

$db = new Database();
$conn = $db->connect();

/* Fetch user details */
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "User not found!";
    redirect('manage_users.php');
}

$user = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View User - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            padding: 30px;
        }
        .card {
            background: #fff;
            padding: 30px;
            max-width: 700px;
            margin: auto;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            margin-bottom: 20px;
            color: #1e3c72;
        }
        .row {
            display: flex;
            margin-bottom: 12px;
        }
        .label {
            width: 200px;
            font-weight: bold;
            color: #555;
        }
        .value {
            color: #000;
        }
        .btn {
            display: inline-block;
            padding: 10px 18px;
            background: #1e3c72;
            color: #fff;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
    </style>
</head>
<body>

<div class="card">
    <h2>User Details</h2>

    <div class="row">
        <div class="label">User ID</div>
        <div class="value">#<?php echo $user['id']; ?></div>
    </div>

    <div class="row">
        <div class="label">Name</div>
        <div class="value"><?php echo htmlspecialchars($user['name']); ?></div>
    </div>

    <div class="row">
        <div class="label">Email</div>
        <div class="value"><?php echo htmlspecialchars($user['email']); ?></div>
    </div>

    <div class="row">
        <div class="label">Phone</div>
        <div class="value"><?php echo htmlspecialchars($user['phone']); ?></div>
    </div>

    <div class="row">
        <div class="label">Role</div>
        <div class="value"><?php echo ucfirst($user['role']); ?></div>
    </div>

    <div class="row">
        <div class="label">Blood Group</div>
        <div class="value"><?php echo $user['blood_group']; ?></div>
    </div>

    <div class="row">
        <div class="label">City</div>
        <div class="value"><?php echo htmlspecialchars($user['city']); ?></div>
    </div>

    <div class="row">
        <div class="label">State</div>
        <div class="value"><?php echo htmlspecialchars($user['state']); ?></div>
    </div>

    <div class="row">
        <div class="label">Registered On</div>
        <div class="value"><?php echo date('d M Y, h:i A', strtotime($user['created_at'])); ?></div>
    </div>

    <a href="manage_users.php" class="btn">⬅ Back to Manage Users</a>
</div>

</body>
</html>
