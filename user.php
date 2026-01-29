<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header('Location: user_login.php');
    exit;
}

$message = '';

// Handle disposition update via AJAX or form
if (isset($_POST['update_disposition'])) {
    $app_id = $_POST['app_id'];
    $disposition = $_POST['disposition'];
    
    $stmt = $pdo->prepare("UPDATE applications SET disposition = ?, updated_by = ?, updated_at = NOW() WHERE id = ? AND assigned_to = ?");
    if ($stmt->execute([$disposition, $_SESSION['user_id'], $app_id, $_SESSION['user_id']])) {
        if (isset($_POST['ajax'])) {
            echo json_encode(['success' => true]);
            exit;
        }
        $message = "Status updated to $disposition";
    }
}

// Get current bucket filter
$bucket = $_GET['bucket'] ?? 'pending';

// Get assigned applications based on bucket
$where_clause = "assigned_to = ?";
$params = [$_SESSION['user_id']];

switch($bucket) {
    case 'pending':
        $where_clause .= " AND (disposition IS NULL OR disposition = '')";
        break;
    case 'ringing':
        $where_clause .= " AND disposition = 'Ringing'";
        break;
    case 'sales':
        $where_clause .= " AND disposition = 'Sales'";
        break;
    case 'not_interested':
        $where_clause .= " AND disposition = 'Not Interested'";
        break;
    case 'call_back':
        $where_clause .= " AND disposition = 'Call Back'";
        break;
    case 'follow_up':
        $where_clause .= " AND disposition = 'Follow-Up'";
        break;
    case 'already_done':
        $where_clause .= " AND disposition = 'Already Done'";
        break;
    case 'switch_off':
        $where_clause .= " AND disposition = 'Switch Off'";
        break;
    case 'disconnect':
        $where_clause .= " AND disposition = 'Disconnect'";
        break;
    case 'not_eligible':
        $where_clause .= " AND disposition = 'Not Eligible'";
        break;
    default:
        $where_clause .= " AND disposition = ?";
        $params[] = $bucket;
}

$stmt = $pdo->prepare("SELECT * FROM applications WHERE $where_clause ORDER BY uploaded_at DESC");
$stmt->execute($params);
$applications = $stmt->fetchAll();

// Get view type (overall or daily)
$view = $_GET['view'] ?? 'overall';

// Get bucket counts based on view
$buckets = [
    'pending' => 0,
    'ringing' => 0,
    'sales' => 0,
    'not_interested' => 0,
    'call_back' => 0,
    'follow_up' => 0,
    'already_done' => 0,
    'switch_off' => 0,
    'disconnect' => 0,
    'not_eligible' => 0
];

// Add date filter for daily view
$date_filter = "";
if ($view == 'daily') {
    $date_filter = " AND DATE(uploaded_at) = CURDATE()";
}

$stmt = $pdo->prepare("SELECT disposition, COUNT(*) as count FROM applications WHERE assigned_to = ?" . $date_filter . " GROUP BY disposition");
$stmt->execute([$_SESSION['user_id']]);
$counts = $stmt->fetchAll();

foreach($counts as $count) {
    $disp = $count['disposition'];
    if (empty($disp)) {
        $buckets['pending'] = $count['count'];
    } elseif ($disp == 'Ringing') {
        $buckets['ringing'] = $count['count'];
    } elseif ($disp == 'Sales') {
        $buckets['sales'] = $count['count'];
    } elseif ($disp == 'Not Interested') {
        $buckets['not_interested'] = $count['count'];
    } elseif ($disp == 'Call Back') {
        $buckets['call_back'] = $count['count'];
    } elseif ($disp == 'Follow-Up') {
        $buckets['follow_up'] = $count['count'];
    } elseif ($disp == 'Already Done') {
        $buckets['already_done'] = $count['count'];
    } elseif ($disp == 'Switch Off') {
        $buckets['switch_off'] = $count['count'];
    } elseif ($disp == 'Disconnect') {
        $buckets['disconnect'] = $count['count'];
    } elseif ($disp == 'Not Eligible') {
        $buckets['not_eligible'] = $count['count'];
    }
}

// Get user stats
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN disposition IS NOT NULL THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN disposition = 'Sales' THEN 1 ELSE 0 END) as sales
    FROM applications WHERE assigned_to = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard</title>
    <link rel="stylesheet" href="style.css">

</head>
<body>
    <div class="container">
        <div class="header">
            <h1>User Dashboard - <?= htmlspecialchars($_SESSION['username']) ?></h1>
            <a href="logout.php?redirect=user">Logout</a>
        </div>
        
        <?php if ($message) echo "<div class='success'>$message</div>"; ?>
        
        <div class="view-toggle">
            <button class="view-btn <?= $view == 'overall' ? 'active' : '' ?>" onclick="location.href='?view=overall&bucket=<?= $bucket ?>'">
                Overall
            </button>
            <button class="view-btn <?= $view == 'daily' ? 'active' : '' ?>" onclick="location.href='?view=daily&bucket=<?= $bucket ?>'">
                Daily
            </button>
        </div>
        
        <div class="stats">
            <div class="stat-box">
                <h3>Pending</h3>
                <p><?= $buckets['pending'] ?></p>
            </div>
            <div class="stat-box">
                <h3>Ringing</h3>
                <p><?= $buckets['ringing'] ?></p>
            </div>
            <div class="stat-box">
                <h3>Sales</h3>
                <p><?= $buckets['sales'] ?></p>
            </div>
            <div class="stat-box">
                <h3>Not Interested</h3>
                <p><?= $buckets['not_interested'] ?></p>
            </div>
            <div class="stat-box">
                <h3>Call Back</h3>
                <p><?= $buckets['call_back'] ?></p>
            </div>
            <div class="stat-box">
                <h3>Follow-Up</h3>
                <p><?= $buckets['follow_up'] ?></p>
            </div>
            <div class="stat-box">
                <h3>Already Done</h3>
                <p><?= $buckets['already_done'] ?></p>
            </div>
            <div class="stat-box">
                <h3>Switch Off</h3>
                <p><?= $buckets['switch_off'] ?></p>
            </div>
            <div class="stat-box">
                <h3>Disconnect</h3>
                <p><?= $buckets['disconnect'] ?></p>
            </div>
            <div class="stat-box">
                <h3>Not Eligible</h3>
                <p><?= $buckets['not_eligible'] ?></p>
            </div>
        </div>
        
        <div class="buckets">
            <div class="bucket <?= $bucket == 'pending' ? 'active' : '' ?>" onclick="location.href='?view=<?= $view ?>&bucket=pending'">
                <div class="bucket-count"><?= $buckets['pending'] ?></div>
                <div>Pending</div>
            </div>
            <div class="bucket <?= $bucket == 'ringing' ? 'active' : '' ?>" onclick="location.href='?view=<?= $view ?>&bucket=ringing'">
                <div class="bucket-count"><?= $buckets['ringing'] ?></div>
                <div>Ringing</div>
            </div>
            <div class="bucket <?= $bucket == 'sales' ? 'active' : '' ?>" onclick="location.href='?view=<?= $view ?>&bucket=sales'">
                <div class="bucket-count"><?= $buckets['sales'] ?></div>
                <div>Sales</div>
            </div>
            <div class="bucket <?= $bucket == 'not_interested' ? 'active' : '' ?>" onclick="location.href='?view=<?= $view ?>&bucket=not_interested'">
                <div class="bucket-count"><?= $buckets['not_interested'] ?></div>
                <div>Not Interested</div>
            </div>
            <div class="bucket <?= $bucket == 'call_back' ? 'active' : '' ?>" onclick="location.href='?view=<?= $view ?>&bucket=call_back'">
                <div class="bucket-count"><?= $buckets['call_back'] ?></div>
                <div>Call Back</div>
            </div>
            <div class="bucket <?= $bucket == 'follow_up' ? 'active' : '' ?>" onclick="location.href='?view=<?= $view ?>&bucket=follow_up'">
                <div class="bucket-count"><?= $buckets['follow_up'] ?></div>
                <div>Follow-Up</div>
            </div>
            <div class="bucket <?= $bucket == 'already_done' ? 'active' : '' ?>" onclick="location.href='?view=<?= $view ?>&bucket=already_done'">
                <div class="bucket-count"><?= $buckets['already_done'] ?></div>
                <div>Already Done</div>
            </div>
            <div class="bucket <?= $bucket == 'switch_off' ? 'active' : '' ?>" onclick="location.href='?view=<?= $view ?>&bucket=switch_off'">
                <div class="bucket-count"><?= $buckets['switch_off'] ?></div>
                <div>Switch Off</div>
            </div>
            <div class="bucket <?= $bucket == 'disconnect' ? 'active' : '' ?>" onclick="location.href='?view=<?= $view ?>&bucket=disconnect'">
                <div class="bucket-count"><?= $buckets['disconnect'] ?></div>
                <div>Disconnect</div>
            </div>
            <div class="bucket <?= $bucket == 'not_eligible' ? 'active' : '' ?>" onclick="location.href='?view=<?= $view ?>&bucket=not_eligible'">
                <div class="bucket-count"><?= $buckets['not_eligible'] ?></div>
                <div>Not Eligible</div>
            </div>
        </div>
        
        <h3><?= ucfirst(str_replace('_', ' ', $bucket)) ?> Applications (<?= count($applications) ?>)</h3>
        <table>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Location</th>
                <th>Card Type</th>
                <th>Data Type</th>
                <th>Income</th>
                <th>Current Status</th>
                <th>Update Status</th>
            </tr>
            <?php foreach ($applications as $app): ?>
            <tr>
                <td><?= $app['id'] ?></td>
                <td><?= htmlspecialchars($app['name']) ?></td>
                <td><?= htmlspecialchars($app['phone_number']) ?></td>
                <td><?= htmlspecialchars($app['location']) ?></td>
                <td><?= htmlspecialchars($app['card_type']) ?></td>
                <td><?= htmlspecialchars($app['data_type']) ?></td>
                <td><?= htmlspecialchars($app['income']) ?></td>
                <td><?= $app['disposition'] ?? 'Pending' ?></td>
                <td>
                    <?php if (in_array($app['disposition'], ['Sales', 'Already Done', 'Not Eligible'])): ?>
                        <span style="color: #28a745; font-weight: bold;">Final Status</span>
                    <?php else: ?>
                        <select class="disposition-select" onchange="updateDisposition(<?= $app['id'] ?>, this.value)">
                            <option value="">Select Status</option>
                            <option value="Ringing">Ringing</option>
                            <option value="Sales">Sales</option>
                            <option value="Not Interested">Not Interested</option>
                            <option value="Call Back">Call Back</option>
                            <option value="Follow-Up">Follow-Up</option>
                            <option value="Already Done">Already Done</option>
                            <option value="Switch Off">Switch Off</option>
                            <option value="Disconnect">Disconnect</option>
                            <option value="Not Eligible">Not Eligible</option>
                        </select>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        
        <?php if (empty($applications)): ?>
            <p style="text-align: center; padding: 20px; color: #666;">No applications in this bucket.</p>
        <?php endif; ?>
    </div>

    <script>
    function updateDisposition(appId, disposition) {
        if (!disposition) return;
        
        fetch('user.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `update_disposition=1&app_id=${appId}&disposition=${disposition}&ajax=1`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        });
    }
    </script>
</body>
</html>