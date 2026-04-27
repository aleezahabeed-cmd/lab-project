<?php
require_once '../config/db.php';
requireRole('admin');
$db = getDB();
$activePage = 'dashboard';
$pageTitle = 'Admin Dashboard';
$pageSubtitle = 'Full system overview & analytics';

// Stats
$totalProducts = $db->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
$totalTests = $db->query("SELECT COUNT(*) as c FROM testing_records")->fetch_assoc()['c'];
$passedTests = $db->query("SELECT COUNT(*) as c FROM testing_records WHERE result='Pass'")->fetch_assoc()['c'];
$failedTests = $db->query("SELECT COUNT(*) as c FROM testing_records WHERE result='Fail'")->fetch_assoc()['c'];
$totalUsers = $db->query("SELECT COUNT(*) as c FROM users WHERE is_active=1")->fetch_assoc()['c'];
$todayTests = $db->query("SELECT COUNT(*) as c FROM testing_records WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['c'];
$passRate = $totalTests > 0 ? round(($passedTests/$totalTests)*100, 1) : 0;
$failDeg = $totalTests > 0 ? round(($failedTests/$totalTests)*360) : 0;
$passDeg = 360 - $failDeg;

// Recent records
$recentRecords = $db->query("SELECT tr.*, p.name as pname, tt.name as ttype FROM testing_records tr JOIN products p ON tr.product_id=p.product_id JOIN testing_types tt ON tr.testing_type_id=tt.id ORDER BY tr.created_at DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);

// Recent products
$recentProducts = $db->query("SELECT * FROM products ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// Test type stats
$typeStats = $db->query("SELECT tt.name, COUNT(tr.id) as total, SUM(tr.result='Pass') as passed FROM testing_types tt LEFT JOIN testing_records tr ON tt.id=tr.testing_type_id GROUP BY tt.id ORDER BY total DESC")->fetch_all(MYSQLI_ASSOC);

// Activity logs
$logs = $db->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Dashboard — ElectroLab Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/dashboard.css">
</head><body>

<?php include '../includes/sidebar.php'; ?>

<div class="main">
<?php include '../includes/topbar.php'; ?>

<div class="content">

<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($_GET['success']) ?></div>
<?php endif; ?>

<!-- STATS ROW 1 -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--blue-bg);color:var(--blue);"><i class="fas fa-box"></i></div>
    <div class="stat-label">Total Products</div>
    <div class="stat-number"><?= number_format($totalProducts) ?></div>
    <div class="stat-change change-up"><i class="fas fa-database"></i> In system</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--green-bg);color:var(--green);"><i class="fas fa-check-circle"></i></div>
    <div class="stat-label">Tests Passed</div>
    <div class="stat-number"><?= number_format($passedTests) ?></div>
    <div class="stat-change change-up"><i class="fas fa-arrow-up"></i> <?= $passRate ?>% pass rate</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--red-bg);color:var(--red);"><i class="fas fa-times-circle"></i></div>
    <div class="stat-label">Tests Failed</div>
    <div class="stat-number"><?= number_format($failedTests) ?></div>
    <div class="stat-change change-down"><i class="fas fa-exclamation"></i> Needs attention</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(201,168,76,0.12);color:var(--gold);"><i class="fas fa-users"></i></div>
    <div class="stat-label">Active Users</div>
    <div class="stat-number"><?= $totalUsers ?></div>
    <div class="stat-change change-up"><i class="fas fa-user-check"></i> <?= $todayTests ?> tests today</div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 320px;gap:22px;">

  <!-- RECENT TEST RECORDS TABLE -->
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Recent Testing Records</div>
        <div class="card-sub">Latest product test results across all staff</div>
      </div>
      <a href="records.php" class="btn btn-gold"><i class="fas fa-list"></i> View All</a>
    </div>
    <div class="search-bar">
      <div class="search-input-wrap">
        <i class="fas fa-search search-icon-i"></i>
        <input type="text" class="search-input" id="dashSearch" placeholder="Quick search records...">
      </div>
    </div>
    <div class="table-wrap">
      <table class="data-table" id="dashTable">
        <thead><tr>
          <th>Product</th><th>Test ID</th><th>Type</th><th>Tested By</th><th>Date</th><th>Result</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($recentRecords as $r): ?>
        <tr>
          <td>
            <div style="font-weight:500;"><?= htmlspecialchars($r['pname']) ?></div>
            <div class="id-code"><?= $r['product_id'] ?></div>
          </td>
          <td><span class="id-code"><?= $r['test_id'] ?></span></td>
          <td><?= htmlspecialchars($r['ttype']) ?></td>
          <td><?= htmlspecialchars($r['tested_by']) ?></td>
          <td><?= date('d M Y', strtotime($r['testing_date'])) ?></td>
          <td><span class="badge badge-<?= strtolower($r['result']) ?>"><?= $r['result'] ?></span></td>
          <td>
            <a href="view_record.php?id=<?= $r['id'] ?>" class="btn btn-sm"><i class="fas fa-eye"></i></a>
            <a href="records.php?delete=<?= $r['id'] ?>" class="btn btn-sm btn-red" onclick="return confirm('Delete this record?')"><i class="fas fa-trash"></i></a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($recentRecords)): ?>
        <tr><td colspan="7"><div class="empty-state"><div class="empty-icon"><i class="fas fa-flask"></i></div><div class="empty-title">No records yet</div></div></td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="table-footer">
      <span>Showing <?= count($recentRecords) ?> of <?= $totalTests ?> records</span>
      <a href="records.php" class="btn btn-navy"><i class="fas fa-list-alt"></i> All Records</a>
    </div>
  </div>

  <!-- RIGHT COLUMN -->
  <div>

    <!-- DONUT CHART -->
    <div class="card" style="margin-bottom:22px;">
      <div class="card-header">
        <div><div class="card-title">Pass / Fail</div><div class="card-sub">Overall results</div></div>
      </div>
      <div style="padding:22px;text-align:center;">
        <div style="width:150px;height:150px;border-radius:50%;background:conic-gradient(#22c55e 0deg <?= $passDeg ?>deg,#ef4444 <?= $passDeg ?>deg 360deg);margin:0 auto 16px;position:relative;box-shadow:0 0 0 26px #fff;">
          <div style="position:absolute;inset:22px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;">
            <span style="font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:var(--text-dark);"><?= $passRate ?>%</span>
            <span style="font-size:11px;color:var(--text-mid);">Pass Rate</span>
          </div>
        </div>
        <div style="display:flex;gap:20px;justify-content:center;font-size:13px;color:var(--text-mid);">
          <div style="display:flex;align-items:center;gap:6px;"><div style="width:10px;height:10px;border-radius:50%;background:#22c55e;"></div>Pass (<?= $passedTests ?>)</div>
          <div style="display:flex;align-items:center;gap:6px;"><div style="width:10px;height:10px;border-radius:50%;background:#ef4444;"></div>Fail (<?= $failedTests ?>)</div>
        </div>
      </div>
      <!-- Test Type Bars -->
      <div style="padding:0 20px 20px;border-top:1px solid var(--light-gray);padding-top:16px;">
        <?php foreach (array_slice($typeStats,0,4) as $ts):
          $pct = $ts['total'] > 0 ? round(($ts['passed']/$ts['total'])*100) : 0;
          $colors = ['#22c55e','#3b82f6','#f59e0b','#8b5cf6','#ef4444'];
          $ci = array_search($ts, array_slice($typeStats,0,4));
        ?>
        <div style="margin-bottom:12px;">
          <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px;">
            <span style="font-weight:500;color:var(--text-dark);"><?= htmlspecialchars($ts['name']) ?></span>
            <span style="color:var(--text-mid);"><?= $pct ?>% (<?= $ts['total'] ?>)</span>
          </div>
          <div style="height:5px;background:var(--light-gray);border-radius:3px;">
            <div style="height:100%;border-radius:3px;width:<?= $pct ?>%;background:<?= $colors[$ci%5] ?>;"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- QUICK LINKS -->
    <div class="card">
      <div class="card-header"><div class="card-title">Quick Actions</div></div>
      <div style="padding:14px;">
        <?php $actions = [
          ['href'=>'products.php?action=add','icon'=>'fa-box-open','color'=>'var(--gold)','bg'=>'rgba(201,168,76,0.12)','title'=>'Add Product','sub'=>'Register new product'],
          ['href'=>'users.php?action=add','icon'=>'fa-user-plus','color'=>'var(--blue)','bg'=>'var(--blue-bg)','title'=>'Add User','sub'=>'Create staff/user account'],
          ['href'=>'test_types.php?action=add','icon'=>'fa-vials','color'=>'var(--green)','bg'=>'var(--green-bg)','title'=>'Add Test Type','sub'=>'New test category'],
          ['href'=>'reports.php','icon'=>'fa-chart-bar','color'=>'var(--purple)','bg'=>'var(--purple-bg)','title'=>'View Reports','sub'=>'Analytics & exports'],
        ]; foreach ($actions as $a): ?>
        <a href="<?= $a['href'] ?>" style="display:flex;align-items:center;gap:12px;padding:11px 14px;border-radius:10px;border:1px solid var(--light-gray);background:var(--off-white);margin-bottom:8px;text-decoration:none;transition:all .2s;" onmouseover="this.style.background='var(--light-gray)'" onmouseout="this.style.background='var(--off-white)'">
          <div style="width:38px;height:38px;border-radius:9px;background:<?= $a['bg'] ?>;color:<?= $a['color'] ?>;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;"><i class="fas <?= $a['icon'] ?>"></i></div>
          <div><div style="font-size:14px;font-weight:500;color:var(--text-dark);"><?= $a['title'] ?></div><div style="font-size:12px;color:var(--text-mid);"><?= $a['sub'] ?></div></div>
          <i class="fas fa-chevron-right" style="margin-left:auto;color:var(--text-light);font-size:11px;"></i>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

  </div>
</div>

</div><!-- /content -->
</div><!-- /main -->

<div id="toastContainer" class="toast-container"></div>
<script src="../assets/js/dashboard.js"></script>
<script>setupLiveSearch('dashSearch','dashTable');</script>
</body></html>