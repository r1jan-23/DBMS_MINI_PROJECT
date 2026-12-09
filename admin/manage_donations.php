<?php
// admin/manage_donations.php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->connect();

// Handle approve/reject actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $donation_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'approve') {
        // Get donation details
        $query = "SELECT * FROM donations WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $donation_id);
        $stmt->execute();
        $donation = $stmt->get_result()->fetch_assoc();
        
        if ($donation) {
            // Update donation status
            $update_query = "UPDATE donations SET status = 'approved', remarks = 'Approved by admin' WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("i", $donation_id);
            $stmt->execute();
            
            // Update blood inventory
            $inventory_query = "UPDATE blood_inventory SET units_available = units_available + ? WHERE blood_group = ?";
            $stmt = $conn->prepare($inventory_query);
            $stmt->bind_param("is", $donation['units'], $donation['blood_group']);
            $stmt->execute();
            
            $_SESSION['success'] = "Donation approved successfully!";
        }
    } elseif ($action == 'reject') {
        $update_query = "UPDATE donations SET status = 'rejected', remarks = 'Rejected by admin' WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("i", $donation_id);
        $stmt->execute();
        
        $_SESSION['success'] = "Donation rejected successfully!";
    }
    
    redirect('manage_donations.php');
}

// Get all donations
$donations_query = "
    SELECT d.*, u.name, u.email, u.phone 
    FROM donations d 
    JOIN users u ON d.donor_id = u.id 
    ORDER BY 
        CASE WHEN d.status = 'pending' THEN 1 ELSE 2 END,
        d.donation_date DESC
";
$donations = $conn->query($donations_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Donations - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f4f4;
            display: flex;
        }
        
        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            min-height: 100vh;
            position: fixed;
        }
        
        .sidebar-header {
            padding: 20px;
            background: rgba(0,0,0,0.2);
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }
        
        .sidebar-menu li a {
            display: block;
            padding: 15px 20px;
            color: white;
            text-decoration: none;
            transition: background 0.3s;
        }
        
        .sidebar-menu li a:hover,
        .sidebar-menu li a.active {
            background: rgba(255,255,255,0.1);
        }
        
        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 30px;
        }
        
        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .alert-success {
            padding: 15px;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            border-radius: 5px;
            margin-bottom: 20px;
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
        
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            margin-right: 5px;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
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
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>🩸 Blood Bank</h2>
            <p>Admin Panel</p>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="manage_users.php">Manage Users</a></li>
            <li><a href="manage_donations.php" class="active">Manage Donations</a></li>
            <li><a href="manage_requests.php">Manage Requests</a></li>
            <li><a href="blood_inventory.php">Blood Inventory</a></li>
            <li><a href="reports.php">Reports</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Manage Blood Donations</h1>
            <p>Review and approve donation requests</p>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-success">
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>
        
        <div class="section">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Donor Name</th>
                        <th>Contact</th>
                        <th>Blood Group</th>
                        <th>Units</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($donation = $donations->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo $donation['id']; ?></td>
                        <td><?php echo $donation['name']; ?></td>
                        <td>
                            <?php echo $donation['email']; ?><br>
                            <?php echo $donation['phone']; ?>
                        </td>
                        <td><strong><?php echo $donation['blood_group']; ?></strong></td>
                        <td><?php echo $donation['units']; ?></td>
                        <td><?php echo date('d M Y', strtotime($donation['donation_date'])); ?></td>
                        <td>
                            <span class="status status-<?php echo $donation['status']; ?>">
                                <?php echo ucfirst($donation['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($donation['status'] == 'pending'): ?>
                                <a href="?action=approve&id=<?php echo $donation['id']; ?>" 
                                   class="btn btn-success"
                                   onclick="return confirm('Approve this donation?')">
                                    Approve
                                </a>
                                <a href="?action=reject&id=<?php echo $donation['id']; ?>" 
                                   class="btn btn-danger"
                                   onclick="return confirm('Reject this donation?')">
                                    Reject
                                </a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>