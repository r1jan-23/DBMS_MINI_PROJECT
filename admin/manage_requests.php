<?php
// admin/manage_requests.php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->connect();

// Handle approve/complete actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $request_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'approve') {
        // Get request details
        $query = "SELECT * FROM blood_requests WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        
        if ($request) {
            // Check blood availability
            $inventory_query = "SELECT units_available FROM blood_inventory WHERE blood_group = ?";
            $stmt = $conn->prepare($inventory_query);
            $stmt->bind_param("s", $request['blood_group']);
            $stmt->execute();
            $inventory = $stmt->get_result()->fetch_assoc();
            
            if ($inventory && $inventory['units_available'] >= $request['units']) {
                // Update request status
                $update_query = "UPDATE blood_requests SET status = 'approved', admin_remarks = 'Approved. Blood ready for collection.' WHERE id = ?";
                $stmt = $conn->prepare($update_query);
                $stmt->bind_param("i", $request_id);
                $stmt->execute();
                
                $_SESSION['success'] = "Request approved successfully!";
            } else {
                $_SESSION['error'] = "Insufficient blood units available!";
            }
        }
    } elseif ($action == 'complete') {
        // Get request details
        $query = "SELECT * FROM blood_requests WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        
        if ($request && $request['status'] == 'approved') {
            // Update request status
            $update_query = "UPDATE blood_requests SET status = 'completed', admin_remarks = 'Blood delivered successfully.' WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("i", $request_id);
            $stmt->execute();
            
            // Deduct from inventory
            $inventory_query = "UPDATE blood_inventory SET units_available = units_available - ? WHERE blood_group = ?";
            $stmt = $conn->prepare($inventory_query);
            $stmt->bind_param("is", $request['units'], $request['blood_group']);
            $stmt->execute();
            
            $_SESSION['success'] = "Request marked as completed!";
        }
    } elseif ($action == 'reject') {
        $update_query = "UPDATE blood_requests SET status = 'rejected', admin_remarks = 'Request rejected by admin.' WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        
        $_SESSION['success'] = "Request rejected successfully!";
    }
    
    redirect('manage_requests.php');
}

// Get all requests
$requests_query = "
    SELECT r.*, u.name, u.email, u.phone 
    FROM blood_requests r 
    JOIN users u ON r.user_id = u.id 
    ORDER BY 
        CASE 
            WHEN r.status = 'pending' THEN 1 
            WHEN r.status = 'approved' THEN 2
            ELSE 3 
        END,
        CASE 
            WHEN r.urgency = 'Critical' THEN 1
            WHEN r.urgency = 'Urgent' THEN 2
            ELSE 3
        END,
        r.request_date DESC
";
$requests = $conn->query($requests_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Blood Requests - Admin</title>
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
            overflow-x: auto;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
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
            position: sticky;
            top: 0;
        }
        
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 13px;
            margin-right: 5px;
            margin-bottom: 5px;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-primary {
            background: #007bff;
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
        
        .status-completed {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        
        .urgency {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        
        .urgency-Critical {
            background: #dc3545;
            color: white;
        }
        
        .urgency-Urgent {
            background: #ffc107;
            color: #000;
        }
        
        .urgency-Normal {
            background: #6c757d;
            color: white;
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
            <li><a href="manage_donations.php">Manage Donations</a></li>
            <li><a href="manage_requests.php" class="active">Manage Requests</a></li>
            <li><a href="blood_inventory.php">Blood Inventory</a></li>
            <li><a href="reports.php">Reports</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Manage Blood Requests</h1>
            <p>Review and process blood requests</p>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php 
                echo $_SESSION['error'];
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>
        
        <div class="section">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Patient</th>
                        <th>Contact</th>
                        <th>Blood</th>
                        <th>Units</th>
                        <th>Urgency</th>
                        <th>Hospital</th>
                        <th>Doctor</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($request = $requests->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo $request['id']; ?></td>
                        <td><?php echo $request['name']; ?></td>
                        <td>
                            <?php echo $request['email']; ?><br>
                            <small><?php echo $request['phone']; ?></small>
                        </td>
                        <td><strong><?php echo $request['blood_group']; ?></strong></td>
                        <td><?php echo $request['units']; ?></td>
                        <td>
                            <span class="urgency urgency-<?php echo $request['urgency']; ?>">
                                <?php echo $request['urgency']; ?>
                            </span>
                        </td>
                        <td><?php echo $request['hospital_name']; ?></td>
                        <td><?php echo $request['doctor_name']; ?></td>
                        <td><?php echo date('d M Y', strtotime($request['request_date'])); ?></td>
                        <td>
                            <span class="status status-<?php echo $request['status']; ?>">
                                <?php echo ucfirst($request['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($request['status'] == 'pending'): ?>
                                <a href="?action=approve&id=<?php echo $request['id']; ?>" 
                                   class="btn btn-success"
                                   onclick="return confirm('Approve this request?')">
                                    Approve
                                </a>
                                <a href="?action=reject&id=<?php echo $request['id']; ?>" 
                                   class="btn btn-danger"
                                   onclick="return confirm('Reject this request?')">
                                    Reject
                                </a>
                            <?php elseif ($request['status'] == 'approved'): ?>
                                <a href="?action=complete&id=<?php echo $request['id']; ?>" 
                                   class="btn btn-primary"
                                   onclick="return confirm('Mark as completed?')">
                                    Complete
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