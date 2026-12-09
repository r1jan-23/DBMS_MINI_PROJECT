<?php
require_once 'config.php';

$db = new Database();
$conn = $db->connect();

// Get blood inventory stats
$inventory_query = "SELECT * FROM blood_inventory ORDER BY blood_group";
$inventory_result = $conn->query($inventory_query);

// Get total stats
$stats = [
    'total_donors' => $conn->query("SELECT COUNT(*) as count FROM users WHERE role='donor'")->fetch_assoc()['count'],
    'total_donations' => $conn->query("SELECT COUNT(*) as count FROM donations WHERE status='approved'")->fetch_assoc()['count'],
    'total_requests' => $conn->query("SELECT COUNT(*) as count FROM blood_requests")->fetch_assoc()['count'],
    'pending_requests' => $conn->query("SELECT COUNT(*) as count FROM blood_requests WHERE status='pending'")->fetch_assoc()['count']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            background: #f4f4f4;
        }
        
        header {
            background: linear-gradient(135deg, #c0392b 0%, #8e44ad 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        nav ul {
            list-style: none;
            display: flex;
            gap: 30px;
        }
        
        nav a {
            color: white;
            text-decoration: none;
            transition: opacity 0.3s;
        }
        
        nav a:hover {
            opacity: 0.8;
        }
        
        .hero {
            background: linear-gradient(rgba(192, 57, 43, 0.9), rgba(142, 68, 173, 0.9)),
                        url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 600"><rect fill="%23c0392b" width="1200" height="600"/></svg>');
            color: white;
            padding: 100px 20px;
            text-align: center;
        }
        
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 20px;
        }
        
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 30px;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: white;
            color: #c0392b;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            color: #c0392b;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .stat-card p {
            color: #666;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 40px;
            color: #333;
        }
        
        .inventory-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .blood-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .blood-group {
            font-size: 2rem;
            font-weight: bold;
            color: #c0392b;
            margin-bottom: 10px;
        }
        
        .units {
            font-size: 1.5rem;
            color: #666;
        }
        
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        .feature-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .feature-card h3 {
            color: #c0392b;
            margin-bottom: 15px;
        }
        
        footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">🩸 Blood Bank System</div>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="user/register.php">Register</a></li>
                <li><a href="user/login.php">User Login</a></li>
                <li><a href="admin/login.php">Admin Login</a></li>
            </ul>
        </nav>
    </header>
    
    <div class="hero">
        <h1>Save Lives Through Blood Donation</h1>
        <p>Every donation can save up to three lives. Join us in making a difference.</p>
        <a href="user/register.php" class="btn">Become a Donor</a>
    </div>
    
    <div class="container">
        <h2 class="section-title">System Statistics</h2>
        <div class="stats">
            <div class="stat-card">
                <h3><?php echo $stats['total_donors']; ?></h3>
                <p>Registered Donors</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['total_donations']; ?></h3>
                <p>Total Donations</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['total_requests']; ?></h3>
                <p>Blood Requests</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['pending_requests']; ?></h3>
                <p>Pending Requests</p>
            </div>
        </div>
        
        
        <h2 class="section-title">Why Donate Blood?</h2>
        <div class="features">
            <div class="feature-card">
                <h3>Save Lives</h3>
                <p>One blood donation can save up to three lives. Your contribution makes a real difference in emergency situations and ongoing treatments.</p>
            </div>
            <div class="feature-card">
                <h3>Health Benefits</h3>
                <p>Regular blood donation helps maintain healthy iron levels, reduces the risk of heart disease, and provides free health screening.</p>
            </div>
            <div class="feature-card">
                <h3>Community Impact</h3>
                <p>Be part of a life-saving community. Your donation helps patients with cancer, blood disorders, and those undergoing surgery.</p>
            </div>
        </div>
    </div>

    <footer>
        <p> Contact Us    
                Phone : +91 111111111
                Email : bloodbank@gmail.com</p><p>
                &copy; 2026 Blood Bank Management System. All rights reserved.</p>
    </footer>
</body> 
</html>