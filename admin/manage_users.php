<?php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->connect();

/* DELETE USER */
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'delete') {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $_SESSION['success'] = "User deleted successfully!";
    redirect('manage_users.php');
}

/* FILTERS */
$search = $_GET['search'] ?? '';
$role   = $_GET['role'] ?? 'all';
$blood  = $_GET['blood'] ?? 'all';

$query = "SELECT * FROM users WHERE 1=1";

if ($search) {
    $query .= " AND (name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
}
if ($role !== 'all') {
    $query .= " AND role='$role'";
}
if ($blood !== 'all') {
    $query .= " AND blood_group='$blood'";
}

$query .= " ORDER BY created_at DESC";
$users = $conn->query($query);

/* STATS */
$total_users = $conn->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'];
$total_donors = $conn->query("SELECT COUNT(*) c FROM users WHERE role='donor'")->fetch_assoc()['c'];
$total_recipients = $conn->query("SELECT COUNT(*) c FROM users WHERE role='recipient'")->fetch_assoc()['c'];
?>

<!DOCTYPE html>
<html>
<head>
<title>Manage Users</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:Segoe UI;background:#f4f6f9}

/* SIDEBAR */
.sidebar{
    width:250px;height:100vh;position:fixed;left:0;top:0;
    background:linear-gradient(135deg,#1e3c72,#2a5298);
    color:#fff;
}
.sidebar-header{padding:20px;background:rgba(0,0,0,.2)}
.sidebar-menu a{
    display:block;padding:15px 20px;color:#fff;text-decoration:none
}
.sidebar-menu a:hover,.sidebar-menu a.active{background:rgba(255,255,255,.15)}

/* MAIN */
.main-content{
    margin-left:250px;padding:30px;width:calc(100% - 250px)
}
.card{
    background:#fff;padding:25px;border-radius:12px;
    box-shadow:0 5px 15px rgba(0,0,0,.08);margin-bottom:25px
}

/* STATS */
.stats{
    display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px
}
.stat h1{font-size:48px;color:#1e3c72;text-align:center}
.stat p{text-align:center;color:#666}

/* FILTER */
.filters{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:15px;align-items:end
}
.filters input,.filters select{
    padding:12px;border:2px solid #ddd;border-radius:8px
}
.filters button{
    padding:12px;border:none;border-radius:8px;
    background:#1e3c72;color:#fff;cursor:pointer
}

/* TABLE */
.section{background:#fff;padding:20px;border-radius:12px;overflow-x:auto}
table{width:100%;min-width:1100px;border-collapse:collapse}
th,td{padding:12px;border-bottom:1px solid #ddd;white-space:nowrap}
th{background:#f8f9fa;position:sticky;top:0;z-index:10}

/* BADGES */
.blood{background:#c0392b;color:#fff;padding:5px 10px;border-radius:6px}
.donor{background:#d4edda;color:#155724;padding:5px 10px;border-radius:6px}
.recipient{background:#d1ecf1;color:#0c5460;padding:5px 10px;border-radius:6px}

/* BUTTONS */
.btn{padding:6px 12px;border-radius:6px;color:#fff;text-decoration:none}
.info{background:#17a2b8}
.danger{background:#dc3545}

/* MOBILE */
@media(max-width:768px){
    .sidebar{position:relative;width:100%;height:auto}
    .main-content{margin-left:0;width:100%}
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
            <li><a href="manage_users.php"class="active">Manage Users</a></li>
            <li><a href="manage_donations.php">Manage Donations</a></li>
            <li><a href="manage_requests.php">Manage Requests</a></li>
            <li><a href="blood_inventory.php">Blood Inventory</a></li>
            <li><a href="reports.php">Reports</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </div>

<div class="main-content">
<div class="card">
    <h1>Manage Users</h1>
    <p>View and manage all registered users</p>
</div>

<div class="stats">
    <div class="card stat"><h1><?= $total_users ?></h1><p>Total Users</p></div>
    <div class="card stat"><h1><?= $total_donors ?></h1><p>Donors</p></div>
    <div class="card stat"><h1><?= $total_recipients ?></h1><p>Recipients</p></div>
</div>

<div class="card">
<form method="GET">
<div class="filters">
    <div>
        <label>Search</label>
        <input name="search" value="<?= $search ?>" placeholder="Name, email, or phone">
    </div>
    <div>
        <label>Role</label>
        <select name="role">
            <option value="all">All Roles</option>
            <option value="donor" <?= $role=='donor'?'selected':'' ?>>Donor</option>
            <option value="recipient" <?= $role=='recipient'?'selected':'' ?>>Recipient</option>
        </select>
    </div>
    <div>
        <label>Blood Group</label>
        <select name="blood">
            <option value="all">All Blood Groups</option>
            <?php foreach(get_blood_groups() as $bg): ?>
            <option <?= $blood==$bg?'selected':'' ?>><?= $bg ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div><button>Apply Filters</button></div>
</div>
</form>
</div>

<h3>User List (<?= $users->num_rows ?> results)</h3>

<div class="section">
<table>
<tr>
<th>ID</th><th>Name</th><th>Email</th><th>Phone</th>
<th>Blood</th><th>Role</th><th>Location</th><th>Registered</th><th>Action</th>
</tr>

<?php while($u=$users->fetch_assoc()): ?>
<tr>
<td>#<?= $u['id'] ?></td>
<td><?= $u['name'] ?></td>
<td><?= $u['email'] ?></td>
<td><?= $u['phone'] ?></td>
<td><span class="blood"><?= $u['blood_group'] ?></span></td>
<td><span class="<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
<td><?= $u['city'].', '.$u['state'] ?></td>
<td><?= date('d M Y',strtotime($u['created_at'])) ?></td>
<td>
<a class="btn info" href="view_user.php?id=<?= $u['id'] ?>">View</a>
<a class="btn danger" href="?action=delete&id=<?= $u['id'] ?>"
onclick="return confirm('Delete user?')">Delete</a>
</td>
</tr>
<?php endwhile; ?>
</table>
</div>

</div>
</body>
</html>
