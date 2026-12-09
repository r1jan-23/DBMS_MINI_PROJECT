<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include __DIR__ . '/conn.php';

if (!isset($_GET['token']) || empty($_GET['token'])) {
    die("❌ Invalid reset link");
}

$token = $_GET['token'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>

    <style>
        body {
            margin: 0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea, #764ba2);
        }

        .container {
            background: #ffffff;
            width: 360px;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.25);
            text-align: center;
        }

        h3 {
            margin-bottom: 20px;
            color: #333;
        }

        input[type="password"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 12px;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 14px;
        }

        input[type="password"]:focus {
            border-color: #185a9d;
            outline: none;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #185a9d;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 15px;
            cursor: pointer;
            transition: 0.3s;
        }

        button:hover {
            background: #0f3d6e;
        }

        a {
            display: block;
            margin-top: 15px;
            text-decoration: none;
            color: #a74a58ff;
            font-weight: bold;
        }

        .error {
            color: red;
            margin-top: 10px;
        }

        .success {
            color: green;
            margin-top: 10px;
        }
    </style>
</head>

<body>

<div class="container">
    <h3>Reset Your Password</h3>

    <form method="POST">
        <input type="password" name="new_password" placeholder="New Password" required>
        <input type="password" name="confirm_password" placeholder="Confirm Password" required>
        <button type="submit" name="reset_password">Reset Password</button>
    </form>

    <?php
    if (isset($_POST['reset_password'])) {

        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if ($new_password !== $confirm_password) {
            echo "<p class='error'>Passwords do not match</p>";
            exit;
        }

        $hashed = password_hash($new_password, PASSWORD_DEFAULT);

        $sql = "UPDATE users 
                SET password = ?, reset_token = NULL 
                WHERE reset_token = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            die("Prepare failed: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "ss", $hashed, $token);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) > 0) {
            echo "<p class='success'>✅ Password reset successful</p>";
            echo "<a href='login.php'>Login Now</a>";
        } else {
            echo "<p class='error'>❌ Invalid or expired token</p>";
        }
    }
    ?>
</div>

</body>
</html>
