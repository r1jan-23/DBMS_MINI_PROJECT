<?php
// user/dashboard.php
require_once '../config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->connect();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// Get user info
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("User record not found. Please login again.");
}

$user = $result->fetch_assoc();

// Get user donations if donor
$donations = [];
if ($user['role'] == 'donor') {
    $donations_query = "SELECT * FROM donations WHERE donor_id = ? ORDER BY donation_date DESC";
    $stmt = $conn->prepare($donations_query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $donations = $stmt->get_result();
}

// Get user requests if recipient
$requests = [];
$requests_query = "SELECT * FROM blood_requests WHERE user_id = ? ORDER BY request_date DESC";
$stmt = $conn->prepare($requests_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$requests = $stmt->get_result();

// Get blood inventory
$inventory_query = "SELECT * FROM blood_inventory";
$inventory = $conn->query($inventory_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Blood Bank</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f4f4;
        }
        
        .header {
            background: linear-gradient(135deg, #c0392b 0%, #8e44ad 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        nav a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
            transition: opacity 0.3s;
        }
        
        nav a:hover {
            opacity: 0.8;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .welcome-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .welcome-card h2 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 15px;
            background: #c0392b;
            color: white;
            border-radius: 20px;
            font-size: 14px;
            margin-top: 10px;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .btn {
            padding: 12px 25px;
            background: #c0392b;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: transform 0.3s;
            display: inline-block;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #8e44ad;
        }
        
        .section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .section h3 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #c0392b;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }
        
        .status {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-approved {
            background: #d4edda;
            color: #155724;
        }
        
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-completed {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .inventory-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
        }
        
        .blood-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .blood-type {
            font-size: 1.5rem;
            font-weight: bold;
            color: #c0392b;
        }
        
        .units {
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div>
                <h1>🩸 Blood Bank System</h1>
            </div>
            <div class="user-info">
                <span>Welcome, <?php echo $user['name']; ?></span>
                <nav>
                    <a href="dashboard.php">Dashboard</a>
                    <?php if ($user['role'] == 'donor'): ?>
                        <a href="donate.php">Donate Blood</a>
                    <?php endif; ?>
                    <a href="request_blood.php">Request Blood</a>
                    <a href="profile.php">Profile</a>
                    <a href="logout.php">Logout</a>
                </nav>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="welcome-card">
            <h2>Welcome back,<?= htmlspecialchars($user['name'] ?? 'User') ?> !</h2>
            <p>Blood Group: <strong> <?= htmlspecialchars($user['blood_group'] ?? 'Not Set') ?> </strong></p>
            <span class="badge"><?php echo ucfirst($user['role']); ?></span>
            
            <div class="action-buttons">
                <?php if ($user['role'] == 'donor'): ?>
                    <a href="donate.php" class="btn">Donate Blood</a>
                <?php endif; ?>
                <a href="request_blood.php" class="btn btn-secondary">Request Blood</a>
            </div>
        </div>
        
        <div class="section">
            <h3>Blood Availability</h3>
            <div class="inventory-grid">
                <?php while ($inv = $inventory->fetch_assoc()): ?>
                    <div class="blood-item">
                        <div class="blood-type"><?php echo $inv['blood_group']; ?></div>
                        <div class="units"><?php echo $inv['units_available']; ?> Units</div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        
        <?php if ($user['role'] == 'donor' && $donations->num_rows > 0): ?>
        <div class="section">
            <h3>My Donations</h3>
            <table>
                <thead>
                    <tr>
                        <th>Donation Date</th>
                        <th>Blood Group</th>
                        <th>Units</th>
                        <th>Status</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($donation = $donations->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('d M Y', strtotime($donation['donation_date'])); ?></td>
                        <td><?php echo $donation['blood_group']; ?></td>
                        <td><?php echo $donation['units']; ?></td>
                        <td><span class="status status-<?php echo $donation['status']; ?>"><?php echo ucfirst($donation['status']); ?></span></td>
                        <td><?php echo $donation['remarks'] ?: '-'; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <?php if ($requests->num_rows > 0): ?>
        <div class="section">
            <h3>My Blood Requests</h3>
            <table>
                <thead>
                    <tr>
                        <th>Request Date</th>
                        <th>Blood Group</th>
                        <th>Units</th>
                        <th>Urgency</th>
                        <th>Hospital</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($request = $requests->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('d M Y', strtotime($request['request_date'])); ?></td>
                        <td><?php echo $request['blood_group']; ?></td>
                        <td><?php echo $request['units']; ?></td>
                        <td><?php echo $request['urgency']; ?></td>
                        <td><?php echo $request['hospital_name']; ?></td>
                        <td><span class="status status-<?php echo $request['status']; ?>"><?php echo ucfirst($request['status']); ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>