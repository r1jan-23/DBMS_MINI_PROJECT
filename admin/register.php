<?php
// admin/register.php
require_once '../config.php';

// Security: Only allow registration with a secret key
$REGISTRATION_KEY = "BLOODBANK2026"; // Change this to your secret key

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $secret_key = sanitize_input($_POST['secret_key']);
    
    // Verify secret key
    if ($secret_key !== $REGISTRATION_KEY) {
        $error = "Invalid registration key! Admin registration is restricted.";
    } else {
        $db = new Database();
        $conn = $db->connect();
        
        $username = sanitize_input($_POST['username']);
        $email = sanitize_input($_POST['email']);
        $name = sanitize_input($_POST['name']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        // Check if username or email exists
        $check_query = "SELECT id FROM admin WHERE username = ? OR email = ?";
        $stmt = $conn->prepare($check_query);
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Username or email already exists!";
        } else {
            $insert_query = "INSERT INTO admin (username, email, password, name) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("ssss", $username, $email, $password, $name);
            
            if ($stmt->execute()) {
                $success = "Admin account created successfully! You can now login.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Registration - Blood Bank</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .register-container {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            max-width: 500px;
            width: 100%;
        }
        
        .admin-icon {
            text-align: center;
            font-size: 4rem;
            margin-bottom: 20px;
        }
        
        h2 {
            color: #333;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }
        
        .warning-box {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            color: #856404;
        }
        
        .warning-box strong {
            display: block;
            margin-bottom: 5px;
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
        
        label .required {
            color: #dc3545;
        }
        
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #1e3c72;
        }
        
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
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
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        
        .login-link a {
            color: #1e3c72;
            text-decoration: none;
            font-weight: bold;
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #1e3c72;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <a href="../index.php" class="back-link">← Back to Home</a>
        <div class="admin-icon">🔐</div>
        <h2>Admin Registration</h2>
        <p class="subtitle">Create a new administrator account</p>
        
        <div class="warning-box">
            <strong>⚠️ Security Notice:</strong>
            Admin registration requires a secret registration key. This key should only be shared with authorized personnel.
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="secret_key">
                    Registration Key <span class="required">*</span>
                </label>
                <input type="password" id="secret_key" name="secret_key" 
                       placeholder="Enter secret registration key" required>
            </div>
            
            <div class="form-group">
                <label for="name">
                    Full Name <span class="required">*</span>
                </label>
                <input type="text" id="name" name="name" 
                       placeholder="Enter your full name" required>
            </div>
            
            <div class="form-group">
                <label for="username">
                    Username <span class="required">*</span>
                </label>
                <input type="text" id="username" name="username" 
                       placeholder="Choose a username" required minlength="4">
            </div>
            
            <div class="form-group">
                <label for="email">
                    Email Address <span class="required">*</span>
                </label>
                <input type="email" id="email" name="email" 
                       placeholder="Enter your email" required>
            </div>
            
            <div class="form-group">
                <label for="password">
                    Password <span class="required">*</span>
                </label>
                <input type="password" id="password" name="password" 
                       placeholder="Create a strong password" required minlength="8">
            </div>
            
            <button type="submit" class="btn">Create Admin Account</button>
        </form>
        
        <div class="login-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>
</body>
</html>