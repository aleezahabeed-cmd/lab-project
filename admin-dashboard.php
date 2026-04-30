<?php
session_start();
$uid = $_SESSION['user_id'] ?? null;
$role = $_SESSION['user_role'] ?? '';

if (!$uid || $role !== 'admin') {
    header('Location: signin.php');
    exit;
}

require_once 'config/config.php';

// Stats
$total_products = (int)$conn->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_passed   = (int)$conn->query("SELECT COUNT(*) FROM testing_records WHERE result='Pass'")->fetchColumn();
$total_failed   = (int)$conn->query("SELECT COUNT(*) FROM testing_records WHERE result='Fail'")->fetchColumn();
$total_tests    = $total_passed + $total_failed;
$pass_rate      = $total_tests > 0 ? round(($total_passed / $total_tests) * 100) : 0;
$total_staff    = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role IN ('staff','admin')")->fetchColumn();

// Recent records
$stmt = $conn->query(
    "SELECT tr.test_id, tr.product_id, tt.name AS testing_type, tr.result, tr.test_date, p.name as product_name, p.code, p.revision
       FROM testing_records tr
       LEFT JOIN products p ON tr.product_id = p.product_id
       LEFT JOIN testing_types tt ON tr.testing_type_id = tt.id
      ORDER BY tr.test_date DESC, tr.id DESC
      LIMIT 5"
);
$recent_records = $stmt->fetchAll();

// Users
$stmt_users = $conn->query("SELECT * FROM users ORDER BY id DESC LIMIT 4");
$users = $stmt_users->fetchAll();

// Testing Types
$stmt_types = $conn->query("
    SELECT tt.name, tt.icon, COUNT(tr.id) as test_count
    FROM testing_types tt
    LEFT JOIN testing_records tr ON tt.id = tr.testing_type_id
    GROUP BY tt.id, tt.name, tt.icon
    ORDER BY test_count DESC
    LIMIT 5
");
$test_types = $stmt_types->fetchAll();

// User Details
$uname = $_SESSION['user_name'] ?? 'Super Admin';
$parts = explode(' ', trim($uname));
$initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));

// Calculate Donut gradient based on pass rate
$pass_deg = $total_tests > 0 ? round(($total_passed / $total_tests) * 360) : 360;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — ElectroLab Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

  :root {
    --navy: #0a1628; --navy-mid: #112240; --navy-light: #1a3355;
    --gold: #c9a84c; --gold-light: #e8c96e;
    --white: #ffffff; --off-white: #f8f6f1;
    --light-gray: #e8edf5;
    --text-dark: #0d1f33; --text-mid: #4a6080;
    --sidebar-w: 270px;
  }

  body { font-family: 'DM Sans', sans-serif; background: #eef1f8; color: var(--text-dark); display: flex; min-height: 100vh; }

  /* ─── SIDEBAR ─── */
  .sidebar {
    width: var(--sidebar-w); background: var(--navy);
    position: fixed; top: 0; left: 0; bottom: 0;
    display: flex; flex-direction: column;
    border-right: 1px solid rgba(201,168,76,0.15);
    z-index: 100;
  }

  .sidebar-top {
    padding: 20px;
    border-bottom: 1px solid rgba(255,255,255,0.06);
  }

  .logo { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }

  .logo-icon {
    width: 42px; height: 42px;
    background: linear-gradient(135deg, var(--gold), var(--gold-light));
    border-radius: 10px; display: flex; align-items: center;
    justify-content: center; font-size: 18px; color: var(--navy); font-weight: 700;
  }

  .logo-txt span:first-child { display: block; font-family: 'Playfair Display', serif; font-size: 16px; font-weight: 700; color: var(--white); }
  .logo-txt span:last-child { display: block; font-size: 10px; color: var(--gold); letter-spacing: 1.5px; text-transform: uppercase; }

  .admin-badge {
    display: flex; align-items: center; gap: 10px;
    background: rgba(201,168,76,0.1); border: 1px solid rgba(201,168,76,0.2);
    border-radius: 10px; padding: 12px 14px;
  }

  .admin-ava {
    width: 38px; height: 38px; border-radius: 50%;
    background: linear-gradient(135deg, var(--gold), var(--gold-light));
    display: flex; align-items: center; justify-content: center;
    font-size: 14px; font-weight: 700; color: var(--navy);
    font-family: 'Playfair Display', serif; flex-shrink: 0;
  }

  .admin-info span:first-child { display: block; font-size: 14px; font-weight: 500; color: var(--white); }
  .admin-info span:last-child { display: block; font-size: 11px; color: var(--gold); margin-top: 2px; }

  .sidebar-nav { flex: 1; padding: 16px 12px; overflow-y: auto; }

  .nav-section-label {
    font-size: 10px; font-weight: 600; color: rgba(255,255,255,0.2);
    letter-spacing: 2px; text-transform: uppercase;
    padding: 0 8px; margin: 18px 0 8px;
  }

  .nav-item {
    display: flex; align-items: center; gap: 12px;
    padding: 11px 14px; border-radius: 10px; cursor: pointer;
    color: rgba(255,255,255,0.5); font-size: 14px;
    transition: all 0.2s; text-decoration: none; margin-bottom: 2px;
  }

  .nav-item i { width: 18px; text-align: center; font-size: 15px; }
  .nav-item:hover { background: rgba(255,255,255,0.06); color: rgba(255,255,255,0.85); }
  .nav-item.active { background: rgba(201,168,76,0.12); color: var(--gold); border: 1px solid rgba(201,168,76,0.2); }

  .nav-item .badge { margin-left: auto; background: #ef4444; color: var(--white); font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 10px; }
  .nav-item .badge-gold { margin-left: auto; background: var(--gold); color: var(--navy); font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 10px; }

  .sidebar-footer { padding: 16px 12px; border-top: 1px solid rgba(255,255,255,0.06); }

  .logout-btn {
    display: flex; align-items: center; gap: 10px;
    padding: 11px 14px; border-radius: 10px;
    color: rgba(255,100,100,0.6); font-size: 14px;
    cursor: pointer; transition: all 0.2s;
    background: none; border: none; font-family: 'DM Sans', sans-serif; width: 100%; text-decoration: none;
  }

  .logout-btn:hover { background: rgba(255,80,80,0.08); color: #ff6b6b; }

  /* ─── MAIN ─── */
  .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; }

  .topbar {
    background: var(--white); padding: 0 32px; height: 68px;
    display: flex; align-items: center; justify-content: space-between;
    border-bottom: 1px solid var(--light-gray);
    position: sticky; top: 0; z-index: 50;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
  }

  .topbar-left h1 { font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 700; }
  .topbar-left p { font-size: 13px; color: var(--text-mid); }

  .topbar-right { display: flex; align-items: center; gap: 10px; }

  .tb-chip {
    display: flex; align-items: center; gap: 8px;
    padding: 8px 14px; border-radius: 8px;
    background: var(--off-white); border: 1px solid var(--light-gray);
    font-size: 13px; color: var(--text-mid);
  }

  .tb-btn {
    width: 40px; height: 40px; border-radius: 10px;
    background: var(--off-white); border: 1px solid var(--light-gray);
    display: flex; align-items: center; justify-content: center;
    color: var(--text-mid); cursor: pointer; font-size: 15px; position: relative;
  }

  .notif-dot { position: absolute; top: 8px; right: 8px; width: 7px; height: 7px; border-radius: 50%; background: #ef4444; border: 1.5px solid var(--white); }

  .content { padding: 32px; flex: 1; }

  /* ─── ALERT BANNER ─── */
  .alert-banner {
    background: linear-gradient(135deg, rgba(201,168,76,0.12), rgba(201,168,76,0.06));
    border: 1px solid rgba(201,168,76,0.3);
    border-radius: 12px; padding: 16px 20px;
    display: flex; align-items: center; gap: 14px;
    margin-bottom: 28px;
  }

  .alert-icon { font-size: 20px; color: var(--gold); flex-shrink: 0; }
  .alert-text { flex: 1; font-size: 14px; color: var(--text-dark); }
  .alert-text strong { color: var(--gold); }
  .alert-close { color: var(--text-mid); cursor: pointer; font-size: 14px; }

  /* ─── STATS ─── */
  .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 28px; }

  .stat-card {
    background: var(--white); border-radius: 16px; padding: 24px;
    border: 1px solid var(--light-gray); box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    transition: all 0.25s;
  }

  .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.08); }

  .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 16px; }
  .stat-label { font-size: 13px; color: var(--text-mid); margin-bottom: 6px; }
  .stat-number { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 700; line-height: 1; }
  .stat-change { display: flex; align-items: center; gap: 4px; font-size: 12px; margin-top: 8px; font-weight: 500; }
  .up { color: #22c55e; } .down { color: #ef4444; }

  /* ─── GRID LAYOUT ─── */
  .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 24px; margin-bottom: 28px; }
  .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 28px; }
  .span2 { grid-column: span 2; }

  /* ─── CARDS ─── */
  .card { background: var(--white); border-radius: 16px; border: 1px solid var(--light-gray); box-shadow: 0 2px 8px rgba(0,0,0,0.04); overflow: hidden; }

  .card-header { padding: 20px 24px; border-bottom: 1px solid var(--light-gray); display: flex; align-items: center; justify-content: space-between; }

  .card-title { font-family: 'Playfair Display', serif; font-size: 18px; font-weight: 700; }
  .card-sub { font-size: 13px; color: var(--text-mid); margin-top: 2px; }

  .btn { padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 500; cursor: pointer; border: 1px solid var(--light-gray); background: var(--white); color: var(--text-mid); transition: all 0.2s; font-family: 'DM Sans', sans-serif; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; }
  .btn:hover { border-color: var(--navy); color: var(--navy); }
  .btn-navy { background: var(--navy); color: var(--white); border: none; }
  .btn-navy:hover { background: var(--navy-light); color: var(--white); }
  .btn-gold { background: linear-gradient(135deg, var(--gold), var(--gold-light)); color: var(--navy); border: none; }
  .btn-gold:hover { box-shadow: 0 4px 12px rgba(201,168,76,0.4); color: var(--navy); }
  .btn-danger { background: rgba(239,68,68,0.08); color: #dc2626; border: 1px solid rgba(239,68,68,0.2); }
  .btn-danger:hover { background: rgba(239,68,68,0.15); color: #dc2626; }

  /* ─── TABLE ─── */
  .data-table { width: 100%; border-collapse: collapse; }
  .data-table th { padding: 12px 20px; text-align: left; font-size: 11px; font-weight: 600; color: var(--text-mid); letter-spacing: 0.8px; text-transform: uppercase; background: #fafbfd; border-bottom: 1px solid var(--light-gray); }
  .data-table td { padding: 13px 20px; font-size: 14px; border-bottom: 1px solid rgba(0,0,0,0.04); }
  .data-table tr:last-child td { border-bottom: none; }
  .data-table tr:hover td { background: #f8faff; }

  .avatar-sm { width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; color: var(--white); font-family: 'Playfair Display', serif; flex-shrink: 0; }

  .user-cell { display: flex; align-items: center; gap: 10px; }
  .user-cell-name { font-size: 14px; font-weight: 500; color: var(--text-dark); }
  .user-cell-role { font-size: 12px; color: var(--text-mid); }

  .id-code { font-size: 12px; background: var(--light-gray); padding: 3px 8px; border-radius: 6px; color: var(--text-mid); }

  .badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
  .badge-pass { background: rgba(34,197,94,0.1); color: #16a34a; }
  .badge-fail { background: rgba(239,68,68,0.1); color: #dc2626; }
  .badge-staff { background: rgba(59,130,246,0.1); color: #2563eb; }
  .badge-admin { background: rgba(201,168,76,0.12); color: #b45309; }
  .badge-user { background: rgba(34,197,94,0.08); color: #16a34a; }
  .badge-active { background: rgba(34,197,94,0.1); color: #16a34a; }
  .badge-pass::before,.badge-fail::before { content:''; width:6px; height:6px; border-radius:50%; }
  .badge-pass::before { background:#22c55e; }
  .badge-fail::before { background:#ef4444; }

  .btn-row { display: flex; gap: 6px; }

  /* ─── DONUT CHART (CSS) ─── */
  .donut-wrap {
    display: flex; flex-direction: column; align-items: center;
    padding: 24px;
  }

  .donut {
    width: 140px; height: 140px; border-radius: 50%;
    margin-bottom: 20px; position: relative;
    box-shadow: 0 0 0 24px var(--white);
  }

  .donut-inner {
    position: absolute; inset: 20px; border-radius: 50%;
    background: var(--white);
    display: flex; flex-direction: column; align-items: center; justify-content: center;
  }

  .donut-pct { font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 700; color: var(--text-dark); }
  .donut-label { font-size: 11px; color: var(--text-mid); }

  .donut-legend { display: flex; gap: 20px; }
  .legend-item { display: flex; align-items: center; gap: 6px; font-size: 13px; color: var(--text-mid); }
  .legend-dot { width: 10px; height: 10px; border-radius: 50%; }

  /* ─── TESTING TYPES ─── */
  .type-list { padding: 16px 20px; }

  .type-item {
    display: flex; align-items: center; gap: 14px;
    padding: 12px 16px; border-radius: 10px;
    margin-bottom: 8px; border: 1px solid var(--light-gray);
    background: var(--off-white); transition: all 0.2s;
  }

  .type-item:hover { background: var(--light-gray); }

  .type-icon { width: 38px; height: 38px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
  .type-name { font-size: 14px; font-weight: 500; color: var(--text-dark); flex: 1; }
  .type-count { font-size: 12px; color: var(--text-mid); margin-right: 12px; }

  /* TABLE FOOTER */
  .table-footer {
    padding: 14px 20px; border-top: 1px solid var(--light-gray);
    display: flex; align-items: center; justify-content: space-between;
  }

  .table-footer span { font-size: 13px; color: var(--text-mid); }
</style>
</head>
<body>

<!-- ─── SIDEBAR ─── -->
<aside class="sidebar">
  <div class="sidebar-top">
    <div class="logo">
      <div class="logo-icon">⚡</div>
      <div class="logo-txt">
        <span>ElectroLab Pro</span>
        <span>Admin Panel</span>
      </div>
    </div>
    <div class="admin-badge">
      <div class="admin-ava"><?= htmlspecialchars($initials) ?></div>
      <div class="admin-info">
        <span><?= htmlspecialchars($uname) ?></span>
        <span>System Administrator</span>
      </div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Overview</div>
    <a class="nav-item active" href="admin-dashboard.php"><i class="fas fa-th-large"></i> Admin Dashboard</a>

    <div class="nav-section-label">Management</div>
    <a class="nav-item" href="admin_products.php"><i class="fas fa-box"></i> Manage Products</a>
    <a class="nav-item" href="admin_types.php"><i class="fas fa-vials"></i> Manage Test Types</a>
    <a class="nav-item" href="admin_users.php"><i class="fas fa-users"></i> Manage Users <span class="badge"><?= $total_staff ?></span></a>
    <a class="nav-item" href="test_records.php"><i class="fas fa-list-alt"></i> All Test Records</a>

    <div class="nav-section-label">Reports</div>
    <a class="nav-item" href="#"><i class="fas fa-chart-bar"></i> Reports & Analytics</a>
    <a class="nav-item" href="export_records.php"><i class="fas fa-file-pdf"></i> Export Data</a>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
  </div>
</aside>

<!-- ─── MAIN ─── -->
<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1>Admin Dashboard</h1>
      <p>Full system control & analytics overview</p>
    </div>
    <div class="topbar-right">
      <div class="tb-chip"><i class="fas fa-calendar-alt" style="color:var(--gold);"></i> <?= date('D, d M Y') ?></div>
      <div class="tb-chip" style="color:#22c55e;"><i class="fas fa-circle" style="font-size:8px;"></i> System Online</div>
      <div class="tb-btn"><i class="fas fa-bell"></i></div>
      <div class="tb-btn"><i class="fas fa-user-circle"></i></div>
    </div>
  </div>

  <div class="content">

    <!-- ALERT -->
    <?php if ($total_failed > 0): ?>
    <div class="alert-banner">
      <i class="fas fa-exclamation-triangle alert-icon"></i>
      <div class="alert-text"><strong><?= $total_failed ?> tests</strong> have failed quality testing. Review them from the records page.</div>
      <i class="fas fa-times alert-close" onclick="this.parentNode.remove()"></i>
    </div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(59,130,246,0.1);color:#3b82f6;"><i class="fas fa-box"></i></div>
        <div class="stat-label">Total Products</div>
        <div class="stat-number"><?= $total_products ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(34,197,94,0.1);color:#22c55e;"><i class="fas fa-check-circle"></i></div>
        <div class="stat-label">Tests Completed</div>
        <div class="stat-number"><?= $total_tests ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(201,168,76,0.12);color:var(--gold);"><i class="fas fa-users"></i></div>
        <div class="stat-label">Active Staff</div>
        <div class="stat-number"><?= $total_staff ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(239,68,68,0.1);color:#ef4444;"><i class="fas fa-exclamation-circle"></i></div>
        <div class="stat-label">Failed Tests</div>
        <div class="stat-number"><?= $total_failed ?></div>
      </div>
    </div>

    <!-- ROW: chart + donut + progress -->
    <div class="grid-3" style="margin-bottom:28px;">

      <!-- Products Table -->
      <div class="card span2">
        <div class="card-header">
          <div>
            <div class="card-title">Recent Tests</div>
            <div class="card-sub">Latest records in the system</div>
          </div>
          <div style="display:flex;gap:8px;">
            <a href="test_records.php" class="btn"><i class="fas fa-list"></i> View All</a>
          </div>
        </div>
        <?php if (empty($recent_records)): ?>
        <div style="padding:24px;text-align:center;color:var(--text-mid);">No records available.</div>
        <?php else: ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Product Name</th>
              <th>Product ID</th>
              <th>Test Type</th>
              <th>Result</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent_records as $r): ?>
            <tr>
              <td><strong><?= htmlspecialchars($r['product_name'] ?? 'N/A') ?></strong></td>
              <td><span class="id-code"><?= htmlspecialchars($r['product_id']) ?></span></td>
              <td><?= htmlspecialchars($r['testing_type']) ?></td>
              <td><span class="badge <?= $r['result']==='Pass' ? 'badge-pass' : 'badge-fail' ?>"><?= htmlspecialchars($r['result']) ?></span></td>
              <td><?= date('d M Y', strtotime($r['test_date'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>

      <!-- Pass/Fail Donut -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Pass / Fail</div>
            <div class="card-sub">Overall test results</div>
          </div>
        </div>
        <div class="donut-wrap">
          <div class="donut" style="background:conic-gradient(#22c55e 0deg <?= $pass_deg ?>deg, #ef4444 <?= $pass_deg ?>deg 360deg);">
            <div class="donut-inner">
              <span class="donut-pct"><?= $pass_rate ?>%</span>
              <span class="donut-label">Pass Rate</span>
            </div>
          </div>
          <div class="donut-legend">
            <div class="legend-item"><div class="legend-dot" style="background:#22c55e;"></div>Pass (<?= $total_passed ?>)</div>
            <div class="legend-item"><div class="legend-dot" style="background:#ef4444;"></div>Fail (<?= $total_failed ?>)</div>
          </div>
        </div>
      </div>
    </div>

    <!-- USERS + TESTING TYPES -->
    <div class="grid-2">

      <!-- Manage Users -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Manage Users</div>
            <div class="card-sub">All system accounts</div>
          </div>
        </div>
        <table class="data-table">
          <thead>
            <tr><th>User</th><th>Role</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u):
              $u_parts = explode(' ', $u['name']);
              $u_ini = strtoupper(substr($u_parts[0],0,1).(isset($u_parts[1])?substr($u_parts[1],0,1):''));
              $r_class = 'badge-user';
              if ($u['role'] === 'admin') $r_class = 'badge-admin';
              if ($u['role'] === 'staff') $r_class = 'badge-staff';
            ?>
            <tr>
              <td>
                <div class="user-cell">
                  <div class="avatar-sm" style="background:linear-gradient(135deg,#c9a84c,#e8c96e);color:#0a1628;"><?= $u_ini ?></div>
                  <div>
                    <div class="user-cell-name"><?= htmlspecialchars($u['name']) ?></div>
                    <div class="user-cell-role"><?= htmlspecialchars($u['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="badge <?= $r_class ?>"><?= ucfirst(htmlspecialchars($u['role'])) ?></span></td>
              <td><span class="badge badge-active">Active</span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Testing Types -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Testing Types</div>
            <div class="card-sub">Top categories</div>
          </div>
        </div>
        <div class="type-list">
          <?php foreach ($test_types as $tt): ?>
          <div class="type-item">
            <div class="type-icon" style="background:rgba(201,168,76,0.12);color:var(--gold);">
              <i class="<?= htmlspecialchars($tt['icon'] ?: 'fas fa-flask') ?>"></i>
            </div>
            <span class="type-name"><?= htmlspecialchars($tt['name']) ?></span>
            <span class="type-count"><?= $tt['test_count'] ?> tests</span>
          </div>
          <?php endforeach; ?>
          <?php if(empty($test_types)): ?>
            <div style="padding:10px;text-align:center;color:var(--text-mid);">No test types.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

  </div>
</div>

</body>
</html>
