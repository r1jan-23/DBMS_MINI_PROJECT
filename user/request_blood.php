<?php
// user/request_blood.php
require_once '../config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $blood_group = $_POST['blood_group'];
    $units = intval($_POST['units']);
    $urgency = $_POST['urgency'];
    $hospital_name = sanitize_input($_POST['hospital_name']);
    $doctor_name = sanitize_input($_POST['doctor_name']);
    $reason = sanitize_input($_POST['reason']);
    $request_date = $_POST['request_date'];
    
    // Check blood availability
    $inventory_query = "SELECT units_available FROM blood_inventory WHERE blood_group = ?";
    $stmt = $conn->prepare($inventory_query);
    $stmt->bind_param("s", $blood_group);
    $stmt->execute();
    $inventory = $stmt->get_result()->fetch_assoc();
    
    if ($inventory && $inventory['units_available'] >= $units) {
        $insert_query = "INSERT INTO blood_requests 
                        (user_id, blood_group, units, urgency, hospital_name, doctor_name, reason, request_date, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("isisssss", $user_id, $blood_group, $units, $urgency, $hospital_name, $doctor_name, $reason, $request_date);
        
        if ($stmt->execute()) {
            $success = "Blood request submitted successfully! Our team will review and contact you soon.";
        } else {
            $error = "Failed to submit blood request.";
        }
    } else {
        $error = "Sorry, the requested blood type is not available in sufficient quantity. Available units: " . 
                 ($inventory ? $inventory['units_available'] : 0);
    }
}

// Get blood inventory
$inventory_query = "SELECT * FROM blood_inventory ORDER BY blood_group";
$inventory_result = $conn->query($inventory_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Blood - Blood Bank</title>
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
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .availability-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .availability-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
            margin-top: 20px;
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
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #c0392b;
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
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
        <div class="availability-section">
            <h2>Current Blood Availability</h2>
            <div class="availability-grid">
                <?php while ($inv = $inventory_result->fetch_assoc()): ?>
                    <div class="blood-item">
                        <div class="blood-type"><?php echo $inv['blood_group']; ?></div>
                        <div><?php echo $inv['units_available']; ?> Units</div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        
        <div class="form-card">
            <h2>Request Blood</h2>
            <p class="subtitle">Fill out this form to request blood from our bank</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="blood_group">Blood Group Required *</label>
                        <select id="blood_group" name="blood_group" required>
                            <option value="">Select Blood Group</option>
                            <?php foreach (get_blood_groups() as $bg): ?>
                                <option value="<?php echo $bg; ?>"><?php echo $bg; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="units">Units Required *</label>
                        <input type="number" id="units" name="units" min="1" max="10" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="urgency">Urgency Level *</label>
                        <select id="urgency" name="urgency" required>
                            <option value="Normal">Normal</option>
                            <option value="Urgent">Urgent</option>
                            <option value="Critical">Critical</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="request_date">Required Date *</label>
                        <input type="date" id="request_date" name="request_date" 
                               min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="hospital_name">Hospital Name *</label>
                        <input type="text" id="hospital_name" name="hospital_name" required>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="doctor_name">Doctor's Name *</label>
                        <input type="text" id="doctor_name" name="doctor_name" required>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="reason">Reason for Request *</label>
                        <textarea id="reason" name="reason" required></textarea>
                    </div>
                </div>
                
                <button type="submit" class="btn">Submit Blood Request</button>
            </form>
        </div>
    </div>
</body>
</html>