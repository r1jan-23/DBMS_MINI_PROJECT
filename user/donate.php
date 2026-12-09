<?php
// user/donate.php
require_once '../config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Check if user is a donor
$user_query = "SELECT role, blood_group FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($user['role'] != 'donor') {
    $error = "Only registered donors can donate blood.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $user['role'] == 'donor') {
    $donation_date = $_POST['donation_date'];
    $blood_group = $user['blood_group'];
    $units = intval($_POST['units']);
    
    // Check if last donation was at least 3 months ago
    $last_donation_query = "SELECT MAX(donation_date) as last_date FROM donations 
                           WHERE donor_id = ? AND status = 'approved'";
    $stmt = $conn->prepare($last_donation_query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result['last_date']) {
        $last_date = strtotime($result['last_date']);
        $three_months_ago = strtotime('-3 months');
        
        if ($last_date > $three_months_ago) {
            $error = "You must wait at least 3 months between donations.";
        }
    }
    
    if (!$error) {
        $insert_query = "INSERT INTO donations (donor_id, blood_group, units, donation_date, status) 
                        VALUES (?, ?, ?, ?, 'pending')";
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("isis", $user_id, $blood_group, $units, $donation_date);
        
        if ($stmt->execute()) {
            $success = "Donation request submitted successfully! Waiting for admin approval.";
        } else {
            $error = "Failed to submit donation request.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donate Blood - Blood Bank</title>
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
        
        nav a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
        }
        
        .container {
            max-width: 600px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .form-card {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        h2 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #fee;
            color: #c00;
            border: 1px solid #fcc;
        }
        
        .alert-success {
            background: #efe;
            color: #0a0;
            border: 1px solid #cfc;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #c0392b;
        }
        
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #c0392b 0%, #8e44ad 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .info-box {
            background: #e8f4f8;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        
        .info-box h3 {
            color: #1e88e5;
            margin-bottom: 10px;
        }
        
        .info-box ul {
            margin-left: 20px;
        }
        
        .info-box li {
            margin-bottom: 5px;
            color: #555;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div>
                <h1>🩸 Blood Bank System</h1>
            </div>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="donate.php">Donate Blood</a>
                <a href="request_blood.php">Request Blood</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </div>
    
    <div class="container">
        <div class="form-card">
            <h2>Donate Blood</h2>
            <p class="subtitle">Help save lives by donating blood today</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="info-box">
                <h3>Eligibility Criteria</h3>
                <ul>
                    <li>Age between 18-65 years</li>
                    <li>Weight minimum 50 kg</li>
                    <li>Hemoglobin level minimum 12.5 gm%</li>
                    <li>No fever or illness in past 2 weeks</li>
                    <li>Minimum 3 months gap between donations</li>
                </ul>
            </div>
            
            <?php if ($user['role'] == 'donor'): ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="blood_group">Blood Group</label>
                    <input type="text" id="blood_group" value="<?php echo $user['blood_group']; ?>">
                </div>
                
                <div class="form-group">
                        <label for="request_date">Required Date *</label>
                        <input type="date" id="donation_date" name="donation_date" 
                        min="<?php echo date('Y-m-d'); ?>" required>
                  </div>
                
                <div class="form-group">
                    <label for="units">Units to Donate *</label>
                    <select id="units" name="units" required>
                        <option value="1">1 Unit (450 ml)</option>
                        <option value="2">2 Units (900 ml)</option>
                    </select>
                </div>
                
                <button type="submit" class="btn">Submit Donation Request</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>