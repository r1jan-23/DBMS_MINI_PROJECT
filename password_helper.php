<?php
// password_helper.php - Use this to generate password hashes and test login

require_once 'config.php';

echo "<h2>Password Hash Generator & Login Tester</h2>";
echo "<style>
body { font-family: Arial; padding: 20px; }
.section { background: #f5f5f5; padding: 15px; margin: 20px 0; border-radius: 5px; }
.success { color: green; font-weight: bold; }
.error { color: red; font-weight: bold; }
code { background: #333; color: #fff; padding: 5px 10px; border-radius: 3px; display: block; margin: 10px 0; }
</style>";

// SECTION 1: Generate new password hash
echo "<div class='section'>";
echo "<h3>1. Generate New Password Hash</h3>";
$new_password = "admin123";
$new_hash = password_hash($new_password, PASSWORD_DEFAULT);
echo "Password: <strong>$new_password</strong><br>";
echo "Generated Hash:<br>";
echo "<code>$new_hash</code>";
echo "<p>Use this SQL to update admin password:</p>";
echo "<code>UPDATE admin SET password = '$new_hash' WHERE username = 'admin';</code>";
echo "</div>";

// SECTION 2: Test current admin in database
echo "<div class='section'>";
echo "<h3>2. Test Current Admin Account</h3>";

$db = new Database();
$conn = $db->connect();

// Check if admin exists
$query = "SELECT * FROM admin WHERE username = 'admin'";
$result = $conn->query($query);

if ($result->num_rows > 0) {
    $admin = $result->fetch_assoc();
    echo "<p class='success'>✓ Admin account found in database</p>";
    echo "Username: <strong>" . $admin['username'] . "</strong><br>";
    echo "Email: <strong>" . $admin['email'] . "</strong><br>";
    echo "Name: <strong>" . $admin['name'] . "</strong><br>";
    echo "Current Hash: <code>" . $admin['password'] . "</code>";
    
    // Test password verification
    $test_password = "admin123";
    if (password_verify($test_password, $admin['password'])) {
        echo "<p class='success'>✓ Password verification SUCCESSFUL for '$test_password'</p>";
    } else {
        echo "<p class='error'>✗ Password verification FAILED for '$test_password'</p>";
        echo "<p><strong>Solution:</strong> Run this SQL command to fix the password:</p>";
        $correct_hash = password_hash($test_password, PASSWORD_DEFAULT);
        echo "<code>UPDATE admin SET password = '$correct_hash' WHERE username = 'admin';</code>";
    }
} else {
    echo "<p class='error'>✗ No admin account found with username 'admin'</p>";
    echo "<p><strong>Solution:</strong> Run this SQL to create admin account:</p>";
    $hash = password_hash("admin123", PASSWORD_DEFAULT);
    echo "<code>INSERT INTO admin (username, email, password, name) VALUES ('admin', 'admin@bloodbank.com', '$hash', 'System Administrator');</code>";
}
echo "</div>";

// SECTION 3: List all admin accounts
echo "<div class='section'>";
echo "<h3>3. All Admin Accounts</h3>";
$query = "SELECT id, username, email, name FROM admin";
$result = $conn->query($query);

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Name</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['name'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No admin accounts found</p>";
}
echo "</div>";

// SECTION 4: Quick fix button
echo "<div class='section'>";
echo "<h3>4. Quick Fix</h3>";
if (isset($_GET['fix'])) {
    $correct_hash = password_hash("admin123", PASSWORD_DEFAULT);
    $update = "UPDATE admin SET password = ? WHERE username = 'admin'";
    $stmt = $conn->prepare($update);
    $stmt->bind_param("s", $correct_hash);
    
    if ($stmt->execute()) {
        echo "<p class='success'>✓ Admin password has been reset to 'admin123'</p>";
        echo "<p>You can now login with:</p>";
        echo "<p>Username: <strong>admin</strong><br>Password: <strong>admin123</strong></p>";
    } else {
        echo "<p class='error'>✗ Failed to update password</p>";
    }
} else {
    echo "<p>Click the button below to automatically fix the admin password:</p>";
    echo "<a href='?fix=true' style='display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px;'>Reset Admin Password to 'admin123'</a>";
}
echo "</div>";

echo "<hr>";
echo "<p><strong>Note:</strong> Delete this file after fixing the login issue for security reasons.</p>";
?>