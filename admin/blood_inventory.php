<?php
// admin/blood_inventory.php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->connect();

// Handle manual inventory update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_inventory'])) {
    $blood_group = $_POST['blood_group'];
    $units = intval($_POST['units']);
    $action = $_POST['action'];
    
    if ($action == 'add') {
        $query = "UPDATE blood_inventory SET units_available = units_available + ? WHERE blood_group = ?";
    } else {
        $query = "UPDATE blood_inventory SET units_available = units_available - ? WHERE blood_group = ?";
    }
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $units, $blood_group);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Inventory updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update inventory!";
    }
    
    redirect('blood_inventory.php');
}

// Get inventory data
$inventory = $conn->query("SELECT * FROM blood_inventory ORDER BY blood_group");

// Get total units
$total_units = $conn->query("SELECT SUM(units_available) as total FROM blood_inventory")->fetch_assoc()['total'];

// Get recent activity
$recent_donations = $conn->query("
    SELECT d.*, u.name, u.blood_group 
    FROM donations d 
    JOIN users u ON d.donor_id = u.id 
    WHERE d.status = 'approved' 
    ORDER BY d.donation_date DESC 
    LIMIT 5
");

$recent_requests = $conn->query("
    SELECT r.*, u.name 
    FROM blood_requests r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.status = 'completed' 
    ORDER BY r.request_date DESC 
    LIMIT 5
");

// Get blood group statistics
$blood_stats = [];
$stats_query = "SELECT blood_group, units_available FROM blood_inventory ORDER BY blood_group";
$stats_result = $conn->query($stats_query);
while ($row = $stats_result->fetch_assoc()) {
    $blood_stats[$row['blood_group']] = $row['units_available'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Inventory - Admin</title>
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
        
        .inventory-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .blood-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }
        
        .blood-card:hover {
            transform: translateY(-5px);
        }
        
        .blood-type {
            font-size: 2.5rem;
            font-weight: bold;
            color: #c0392b;
            margin-bottom: 10px;
        }
        
        .units {
            font-size: 2rem;
            color: #333;
            margin-bottom: 5px;
        }
        
        .units-label {
            color: #666;
            font-size: 14px;
        }
        
        .stock-status {
            margin-top: 10px;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .stock-high {
            background: #d4edda;
            color: #155724;
        }
        
        .stock-medium {
            background: #fff3cd;
            color: #856404;
        }
        
        .stock-low {
            background: #f8d7da;
            color: #721c24;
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
            border-bottom: 2px solid #1e3c72;
        }
        
        .update-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        
        input, select {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn {
            padding: 10px 20px;
            background: #1e3c72;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }
        
        .btn:hover {
            background: #2a5298;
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
        
        .total-card {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .total-card h2 {
            font-size: 3rem;
            margin-bottom: 10px;
        }
        
        .activity-columns {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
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
            <li><a href="manage_requests.php">Manage Requests</a></li>
            <li><a href="blood_inventory.php" class="active">Blood Inventory</a></li>
            <li><a href="reports.php">Reports</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Blood Inventory Management</h1>
            <p>Monitor and manage blood stock levels</p>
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
        
        <div class="total-card">
            <h2><?php echo $total_units; ?></h2>
            <p>Total Blood Units Available</p>
        </div>
        
        <div class="inventory-grid">
            <?php 
            $inventory->data_seek(0);
            while ($blood = $inventory->fetch_assoc()): 
                $units = $blood['units_available'];
                if ($units >= 10) {
                    $status = 'stock-high';
                    $status_text = 'Good Stock';
                } elseif ($units >= 5) {
                    $status = 'stock-medium';
                    $status_text = 'Low Stock';
                } else {
                    $status = 'stock-low';
                    $status_text = 'Critical';
                }
            ?>
                <div class="blood-card">
                    <div class="blood-type"><?php echo $blood['blood_group']; ?></div>
                    <div class="units"><?php echo $blood['units_available']; ?></div>
                    <div class="units-label">Units Available</div>
                    <div class="stock-status <?php echo $status; ?>"><?php echo $status_text; ?></div>
                </div>
            <?php endwhile; ?>
        </div>
        
        <div class="section">
            <h3>Manual Inventory Update</h3>
            <p style="color: #666; margin-bottom: 20px;">Add or remove blood units manually (for external donations or emergency use)</p>
            <form method="POST" action="">
                <div class="update-form">
                    <div class="form-group">
                        <label>Blood Group</label>
                        <select name="blood_group" required>
                            <option value="">Select Blood Group</option>
                            <?php foreach (get_blood_groups() as $bg): ?>
                                <option value="<?php echo $bg; ?>"><?php echo $bg; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Units</label>
                        <input type="number" name="units" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Action</label>
                        <select name="action" required>
                            <option value="add">Add Units</option>
                            <option value="remove">Remove Units</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="update_inventory" class="btn">Update Inventory</button>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="activity-columns">
            <div class="section">
                <h3>Recent Donations (Approved)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Donor</th>
                            <th>Blood</th>
                            <th>Units</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_donations->num_rows > 0): ?>
                            <?php while ($donation = $recent_donations->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $donation['name']; ?></td>
                                <td><strong><?php echo $donation['blood_group']; ?></strong></td>
                                <td>+<?php echo $donation['units']; ?></td>
                                <td><?php echo date('d M Y', strtotime($donation['donation_date'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center;">No recent donations</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="section">
                <h3>Recent Requests (Completed)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Blood</th>
                            <th>Units</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_requests->num_rows > 0): ?>
                            <?php while ($request = $recent_requests->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $request['name']; ?></td>
                                <td><strong><?php echo $request['blood_group']; ?></strong></td>
                                <td>-<?php echo $request['units']; ?></td>
                                <td><?php echo date('d M Y', strtotime($request['request_date'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center;">No recent requests</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>