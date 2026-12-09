<?php
// reports.php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('login.php');
    exit;
}

$db = new Database();
$conn = $db->connect();

// Total donations by status
$donations_by_status = $conn->query("
    SELECT status, COUNT(*) AS count
    FROM donations
    GROUP BY status
");

// Total requests by status
$requests_by_status = $conn->query("
    SELECT status, COUNT(*) AS count
    FROM blood_requests
    GROUP BY status
");

// Urgent requests
$urgent_requests = $conn->query("
    SELECT urgency, COUNT(*) AS count
    FROM blood_requests
    GROUP BY urgency
");

// Donations by blood group
$donations_by_group = $conn->query("
    SELECT blood_group, COUNT(*) AS count
    FROM donations
    GROUP BY blood_group
");

// Requests by blood group
$requests_by_group = $conn->query("
    SELECT blood_group, COUNT(*) AS count
    FROM blood_requests
    GROUP BY blood_group
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Blood Bank</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }
        h1 {
            color: #1e3c72;
        }
        .report-section {
            background: white;
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        th {
            background: #f0f0f0;
            font-weight: bold;
        }
        .export-btn {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 15px;
            background: #1e3c72;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <h1>Reports</h1>

    <div class="report-section">
        <h2>Donations by Status</h2>
        <table>
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Count</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $donations_by_status->fetch_assoc()): ?>
                <tr>
                    <td><?php echo ucfirst($row['status']); ?></td>
                    <td><?php echo $row['count']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="report-section">
        <h2>Blood Requests by Status</h2>
        <table>
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Count</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $requests_by_status->fetch_assoc()): ?>
                <tr>
                    <td><?php echo ucfirst($row['status']); ?></td>
                    <td><?php echo $row['count']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="report-section">
        <h2>Urgent Blood Requests</h2>
        <table>
            <thead>
                <tr>
                    <th>Urgency</th>
                    <th>Count</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $urgent_requests->fetch_assoc()): ?>
                <tr>
                    <td><?php echo ucfirst($row['urgency']); ?></td>
                    <td><?php echo $row['count']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="report-section">
        <h2>Donations by Blood Group</h2>
        <table>
            <thead>
                <tr>
                    <th>Blood Group</th>
                    <th>Donations</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $donations_by_group->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['blood_group']; ?></td>
                    <td><?php echo $row['count']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="report-section">
        <h2>Requests by Blood Group</h2>
        <table>
            <thead>
                <tr>
                    <th>Blood Group</th>
                    <th>Requests</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $requests_by_group->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['blood_group']; ?></td>
                    <td><?php echo $row['count']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

</body>
</html>
