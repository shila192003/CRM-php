<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teamleader') {
    header('Location: teamleader_login.php');
    exit;
}

$message = '';

// Handle user creation
if (isset($_POST['create_user'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $stmt = $pdo->prepare("INSERT INTO users (username, password, plain_password, role, team_leader_id) VALUES (?, ?, ?, 'user', ?)");
    $stmt->execute([$username, $password, $password, $_SESSION['user_id']]);
    $message = "User '$username' created successfully";
}

// Handle data assignment
if (isset($_POST['assign_data'])) {
    $user_id = $_POST['user_id'];
    $num_records = (int)$_POST['num_records'];
    
    if ($num_records > 0) {
        $stmt = $pdo->prepare("UPDATE applications SET assigned_to = ? WHERE assigned_to IS NULL ORDER BY id LIMIT $num_records");
        $stmt->execute([$user_id]);
        $count = $stmt->rowCount();
        $message = "$count applications assigned successfully";
    } else {
        $message = "Please enter a valid number of records";
    }
}

// Get team members
$stmt = $pdo->prepare("SELECT * FROM users WHERE team_leader_id = ? OR id = ?");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$users = $stmt->fetchAll();

// Get unassigned applications
$stmt = $pdo->query("SELECT * FROM applications WHERE assigned_to IS NULL ORDER BY id DESC LIMIT 20");
$unassigned = $stmt->fetchAll();

// Get performance stats with all dispositions
$stmt = $pdo->prepare("
    SELECT u.username, u.id,
           COUNT(a.id) as assigned,
           SUM(CASE WHEN a.disposition IS NOT NULL THEN 1 ELSE 0 END) as completed,
           SUM(CASE WHEN a.disposition = 'Sales' THEN 1 ELSE 0 END) as sales,
           SUM(CASE WHEN a.disposition = 'Ringing' THEN 1 ELSE 0 END) as ringing,
           SUM(CASE WHEN a.disposition = 'Not Interested' THEN 1 ELSE 0 END) as not_interested,
           SUM(CASE WHEN a.disposition = 'Call Back' THEN 1 ELSE 0 END) as call_back,
           SUM(CASE WHEN a.disposition = 'Follow-Up' THEN 1 ELSE 0 END) as follow_up,
           SUM(CASE WHEN a.disposition = 'Already Done' THEN 1 ELSE 0 END) as already_done,
           SUM(CASE WHEN a.disposition = 'Switch Off' THEN 1 ELSE 0 END) as switch_off,
           SUM(CASE WHEN a.disposition = 'Disconnect' THEN 1 ELSE 0 END) as disconnect,
           SUM(CASE WHEN a.disposition = 'Not Eligible' THEN 1 ELSE 0 END) as not_eligible
    FROM users u 
    LEFT JOIN applications a ON u.id = a.assigned_to 
    WHERE u.team_leader_id = ? 
    GROUP BY u.id, u.username
");
$stmt->execute([$_SESSION['user_id']]);
$performance = $stmt->fetchAll();

// Calculate totals
$totals = [
    'assigned' => 0,
    'completed' => 0,
    'sales' => 0,
    'ringing' => 0,
    'not_interested' => 0,
    'call_back' => 0,
    'follow_up' => 0,
    'already_done' => 0,
    'switch_off' => 0,
    'disconnect' => 0,
    'not_eligible' => 0
];

foreach ($performance as $perf) {
    $totals['assigned'] += $perf['assigned'];
    $totals['completed'] += $perf['completed'];
    $totals['sales'] += $perf['sales'];
    $totals['ringing'] += $perf['ringing'];
    $totals['not_interested'] += $perf['not_interested'];
    $totals['call_back'] += $perf['call_back'];
    $totals['follow_up'] += $perf['follow_up'];
    $totals['already_done'] += $perf['already_done'];
    $totals['switch_off'] += $perf['switch_off'];
    $totals['disconnect'] += $perf['disconnect'];
    $totals['not_eligible'] += $perf['not_eligible'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Team Leader Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Team Leader Dashboard</h1>
            <a href="logout.php">Logout</a>
        </div>
        
        <?php if ($message) echo "<div class='success'>$message</div>"; ?>
        
        <div class="tabs">
            <button onclick="showTab('users')" class="active">Manage Users</button>
            <button onclick="showTab('assign')">Assign Data</button>
            <button onclick="showTab('upload')">Upload Data</button>
            <button onclick="showTab('performance')">Performance</button>
        </div>
        
        <div id="users" class="tab-content">
            <h3>Create New User</h3>
            <form method="POST" style="margin-bottom: 30px;">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" name="create_user">Create User</button>
            </form>
            
            <h3>Team Members</h3>
            <table>
                <tr><th>Username</th><th>Role</th><th>Status</th><th>Created</th></tr>
                <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= htmlspecialchars($user['username']) ?></td>
                    <td><?= htmlspecialchars($user['role']) ?></td>
                    <td><?= $user['is_active'] ? 'Active' : 'Inactive' ?></td>
                    <td><?= date('Y-m-d', strtotime($user['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <div id="assign" class="tab-content" style="display:none">
            <h3>Assign Applications</h3>
            <form method="POST" style="margin-bottom: 30px;">
                <select name="user_id" required>
                    <option value="">Select User</option>
                    <?php foreach ($users as $user): ?>
                        <?php if ($user['role'] == 'user'): ?>
                        <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['username']) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="num_records" placeholder="Number of records (e.g., 50)" min="1" required>
                <button type="submit" name="assign_data">Assign</button>
            </form>
            
            <h3>Unassigned Applications (<?= count($unassigned) ?>)</h3>
            <table>
                <tr><th>ID</th><th>Name</th><th>Phone</th><th>Location</th><th>Card Type</th></tr>
                <?php foreach ($unassigned as $app): ?>
                <tr>
                    <td><?= $app['id'] ?></td>
                    <td><?= htmlspecialchars($app['name']) ?></td>
                    <td><?= htmlspecialchars($app['phone_number']) ?></td>
                    <td><?= htmlspecialchars($app['location']) ?></td>
                    <td><?= htmlspecialchars($app['card_type']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <div id="upload" class="tab-content" style="display:none">
            <iframe src="upload.php" width="100%" height="500" frameborder="0"></iframe>
        </div>
        
        <div id="performance" class="tab-content" style="display:none">
            <h3>Team Performance</h3>
            <table>
                <tr>
                    <th>User</th>
                    <th>Assigned</th>
                    <th>Sales</th>
                    <th>Ringing</th>
                    <th>Not Interested</th>
                    <th>Call Back</th>
                    <th>Follow-Up</th>
                    <th>Already Done</th>
                    <th>Switch Off</th>
                    <th>Disconnect</th>
                    <th>Not Eligible</th>
                    <th>Completion Rate</th>
                </tr>
                <?php foreach ($performance as $perf): ?>
                <tr>
                    <td><?= htmlspecialchars($perf['username']) ?></td>
                    <td><?= $perf['assigned'] ?></td>
                    <td><?= $perf['sales'] ?></td>
                    <td><?= $perf['ringing'] ?></td>
                    <td><?= $perf['not_interested'] ?></td>
                    <td><?= $perf['call_back'] ?></td>
                    <td><?= $perf['follow_up'] ?></td>
                    <td><?= $perf['already_done'] ?></td>
                    <td><?= $perf['switch_off'] ?></td>
                    <td><?= $perf['disconnect'] ?></td>
                    <td><?= $perf['not_eligible'] ?></td>
                    <td><?= $perf['assigned'] > 0 ? round(($perf['completed']/$perf['assigned'])*100, 1) : 0 ?>%</td>
                </tr>
                <?php endforeach; ?>
                <tr style="background: #f8f9fa; font-weight: bold; border-top: 2px solid #667eea;">
                    <td>TOTAL</td>
                    <td><?= $totals['assigned'] ?></td>
                    <td><?= $totals['sales'] ?></td>
                    <td><?= $totals['ringing'] ?></td>
                    <td><?= $totals['not_interested'] ?></td>
                    <td><?= $totals['call_back'] ?></td>
                    <td><?= $totals['follow_up'] ?></td>
                    <td><?= $totals['already_done'] ?></td>
                    <td><?= $totals['switch_off'] ?></td>
                    <td><?= $totals['disconnect'] ?></td>
                    <td><?= $totals['not_eligible'] ?></td>
                    <td><?= $totals['assigned'] > 0 ? round(($totals['completed']/$totals['assigned'])*100, 1) : 0 ?>%</td>
                </tr>
            </table>
        </div>
    </div>
    
    <script>
    function showTab(tab) {
        document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
        document.querySelectorAll('.tabs button').forEach(el => el.classList.remove('active'));
        document.getElementById(tab).style.display = 'block';
        event.target.classList.add('active');
    }
    </script>
</body>
</html>