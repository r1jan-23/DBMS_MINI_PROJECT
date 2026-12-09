<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include __DIR__ . '/conn.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password</title>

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
            width: 350px;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
            text-align: center;
        }

        h3 {
            margin-bottom: 20px;
            color: #333;
        }

        input[type="email"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 14px;
        }

        input[type="email"]:focus {
            border-color: #667eea;
            outline: none;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 15px;
            cursor: pointer;
            transition: 0.3s;
        }

        button:hover {
            background: #5563c1;
        }

        .error {
            color: red;
            margin-top: 10px;
        }

        .success {
            margin-top: 10px;
        }
    </style>
</head>

<body>

<div class="container">
    <h3>Forgot Password</h3>

    <form method="POST">
        <input type="email" name="email" placeholder="Enter your email" required>
        <button type="submit" name="send_link">Send Reset Link</button>
    </form>

    <?php
    if (isset($_POST['send_link'])) {

        $email = $_POST['email'];
        $token = bin2hex(random_bytes(32));

        $sql = "UPDATE users SET reset_token=? WHERE email=?";
        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            die("Prepare failed: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "ss", $token, $email);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) > 0) {

            //  REDIRECT to reset password page
            echo "<script>
                    window.location.href = 'reset_password.php?token=$token';
                  </script>";
            exit;

        } else {
            echo "<p class='error'>Email not found</p>";
        }
    }
    ?>
</div>

</body>
</html>
