<?php
session_start();
$uid = $_SESSION['user_id'] ?? null;
$role = $_SESSION['user_role'] ?? '';

if (!$uid || $role !== 'staff') {
    header('Location: signin.php');
    exit;
}

require_once 'config/config.php';

// Stats
$total_products = (int)$conn->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_passed   = (int)$conn->query("SELECT COUNT(*) FROM testing_records WHERE result='Pass'")->fetchColumn();
$total_failed   = (int)$conn->query("SELECT COUNT(*) FROM testing_records WHERE result='Fail'")->fetchColumn();
$tests_today    = (int)$conn->query("SELECT COUNT(*) FROM testing_records WHERE test_date=CURDATE()")->fetchColumn();

// Recent records
$stmt = $conn->query(
    "SELECT tr.test_id, tr.product_id, tt.name AS testing_type, tr.result, tr.test_date
       FROM testing_records tr
       LEFT JOIN testing_types tt ON tr.testing_type_id = tt.id
      ORDER BY tr.test_date DESC, tr.id DESC
      LIMIT 5"
);
$recent_records = $stmt->fetchAll();

// User Details
$uname = $_SESSION['user_name'] ?? 'Staff User';
$parts = explode(' ', trim($uname));
$initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Dashboard — ElectroLab Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

  :root {
    --navy: #0a1628; --navy-mid: #112240; --navy-light: #1a3355;
    --gold: #c9a84c; --gold-light: #e8c96e;
    --white: #ffffff; --off-white: #f8f6f1;
    --gray: #8899aa; --light-gray: #e8edf5;
    --text-dark: #0d1f33; --text-mid: #4a6080;
    --sidebar-w: 260px;
    --green: #22c55e; --red: #ef4444; --blue: #3b82f6;
  }

  body { font-family: 'DM Sans', sans-serif; background: #f0f4fa; color: var(--text-dark); display: flex; min-height: 100vh; }

  /* ─── SIDEBAR ─── */
  .sidebar {
    width: var(--sidebar-w); background: var(--navy);
    position: fixed; top: 0; left: 0; bottom: 0;
    display: flex; flex-direction: column;
    border-right: 1px solid rgba(201,168,76,0.12);
    z-index: 100;
  }

  .sidebar-logo {
    padding: 24px 20px; display: flex; align-items: center; gap: 12px;
    border-bottom: 1px solid rgba(255,255,255,0.07);
  }

  .logo-icon {
    width: 40px; height: 40px;
    background: linear-gradient(135deg, var(--gold), var(--gold-light));
    border-radius: 10px; display: flex; align-items: center;
    justify-content: center; font-size: 18px; color: var(--navy); font-weight: 700;
  }

  .logo-txt span:first-child {
    display: block; font-family: 'Playfair Display', serif;
    font-size: 16px; font-weight: 700; color: var(--white);
  }

  .logo-txt span:last-child {
    display: block; font-size: 10px; color: var(--gold);
    letter-spacing: 1.5px; text-transform: uppercase;
  }

  .user-badge {
    margin: 16px 16px 0;
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 12px; padding: 14px 16px;
    display: flex; align-items: center; gap: 12px;
  }

  .user-ava {
    width: 40px; height: 40px; border-radius: 50%;
    background: linear-gradient(135deg, #1a6aff, #0a3aaa);
    display: flex; align-items: center; justify-content: center;
    font-size: 15px; font-weight: 700; color: var(--white);
    font-family: 'Playfair Display', serif; flex-shrink: 0;
  }

  .user-info span:first-child { display: block; font-size: 14px; font-weight: 500; color: var(--white); }
  .user-info span:last-child { display: block; font-size: 11px; color: var(--gold); margin-top: 2px; }

  .sidebar-nav { flex: 1; padding: 20px 12px; overflow-y: auto; }

  .nav-section-label {
    font-size: 10px; font-weight: 600; color: rgba(255,255,255,0.25);
    letter-spacing: 2px; text-transform: uppercase;
    padding: 0 8px; margin: 20px 0 8px;
  }

  .nav-item {
    display: flex; align-items: center; gap: 12px;
    padding: 11px 14px; border-radius: 10px; cursor: pointer;
    color: rgba(255,255,255,0.5); font-size: 14px; font-weight: 400;
    transition: all 0.2s; text-decoration: none; margin-bottom: 2px;
  }

  .nav-item i { width: 18px; text-align: center; font-size: 15px; }

  .nav-item:hover { background: rgba(255,255,255,0.06); color: rgba(255,255,255,0.85); }

  .nav-item.active {
    background: rgba(201,168,76,0.12);
    color: var(--gold);
    border: 1px solid rgba(201,168,76,0.2);
  }

  .nav-item .badge {
    margin-left: auto; background: var(--gold); color: var(--navy);
    font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 10px;
  }

  .sidebar-footer {
    padding: 16px 12px;
    border-top: 1px solid rgba(255,255,255,0.07);
  }

  .logout-btn {
    display: flex; align-items: center; gap: 10px;
    padding: 11px 14px; border-radius: 10px;
    color: rgba(255,100,100,0.6); font-size: 14px;
    cursor: pointer; transition: all 0.2s;
    text-decoration: none; width: 100%;
    background: none; border: none; font-family: 'DM Sans', sans-serif;
  }

  .logout-btn:hover { background: rgba(255,80,80,0.08); color: #ff6b6b; }

  /* ─── MAIN ─── */
  .main {
    margin-left: var(--sidebar-w); flex: 1;
    display: flex; flex-direction: column; min-height: 100vh;
  }

  /* ─── TOPBAR ─── */
  .topbar {
    background: var(--white); padding: 0 32px;
    height: 68px; display: flex; align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid var(--light-gray);
    position: sticky; top: 0; z-index: 50;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
  }

  .page-title h1 { font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 700; color: var(--text-dark); }
  .page-title p { font-size: 13px; color: var(--text-mid); margin-top: 2px; }

  .topbar-right { display: flex; align-items: center; gap: 12px; }

  .topbar-btn {
    width: 40px; height: 40px; border-radius: 10px;
    background: var(--off-white); border: 1px solid var(--light-gray);
    display: flex; align-items: center; justify-content: center;
    color: var(--text-mid); cursor: pointer; font-size: 16px;
    transition: all 0.2s; position: relative;
  }

  .topbar-btn:hover { background: var(--light-gray); color: var(--text-dark); }

  .notif-dot {
    position: absolute; top: 8px; right: 8px;
    width: 7px; height: 7px; border-radius: 50%;
    background: #ef4444; border: 1.5px solid var(--white);
  }

  .date-chip {
    padding: 8px 16px; background: var(--off-white);
    border: 1px solid var(--light-gray); border-radius: 8px;
    font-size: 13px; color: var(--text-mid);
  }

  /* ─── CONTENT ─── */
  .content { padding: 32px; flex: 1; }

  /* ─── STATS ─── */
  .stats-grid {
    display: grid; grid-template-columns: repeat(4, 1fr);
    gap: 20px; margin-bottom: 28px;
  }

  .stat-card {
    background: var(--white); border-radius: 16px;
    padding: 24px; border: 1px solid var(--light-gray);
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    transition: all 0.25s;
  }

  .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.08); }

  .stat-icon-wrap {
    width: 48px; height: 48px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; margin-bottom: 16px;
  }

  .stat-label { font-size: 13px; color: var(--text-mid); font-weight: 400; margin-bottom: 6px; }

  .stat-number {
    font-family: 'Playfair Display', serif;
    font-size: 30px; font-weight: 700; color: var(--text-dark); line-height: 1;
  }

  .stat-change {
    display: flex; align-items: center; gap: 4px;
    font-size: 12px; margin-top: 8px; font-weight: 500;
  }

  .change-up { color: var(--green); }
  .change-down { color: var(--red); }

  /* ─── TWO-COL LAYOUT ─── */
  .two-col { display: grid; grid-template-columns: 1fr 360px; gap: 24px; margin-bottom: 28px; }

  /* ─── TABLE CARD ─── */
  .card {
    background: var(--white); border-radius: 16px;
    border: 1px solid var(--light-gray);
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    overflow: hidden;
  }

  .card-header {
    padding: 20px 24px; border-bottom: 1px solid var(--light-gray);
    display: flex; align-items: center; justify-content: space-between;
  }

  .card-title {
    font-family: 'Playfair Display', serif;
    font-size: 18px; font-weight: 700; color: var(--text-dark);
  }

  .card-sub { font-size: 13px; color: var(--text-mid); margin-top: 2px; }

  .card-action {
    padding: 8px 16px; border-radius: 8px;
    background: var(--navy); color: var(--white);
    border: none; font-size: 13px; font-weight: 500;
    cursor: pointer; font-family: 'DM Sans', sans-serif;
    transition: all 0.2s; display: flex; align-items: center; gap: 6px;
  }

  .card-action:hover { background: var(--navy-light); }

  .card-action.gold {
    background: linear-gradient(135deg, var(--gold), var(--gold-light));
    color: var(--navy);
  }

  /* ─── TABLE ─── */
  .data-table { width: 100%; border-collapse: collapse; }

  .data-table th {
    padding: 12px 20px; text-align: left;
    font-size: 11px; font-weight: 600; color: var(--text-mid);
    letter-spacing: 0.8px; text-transform: uppercase;
    background: #fafbfd; border-bottom: 1px solid var(--light-gray);
  }

  .data-table td {
    padding: 14px 20px; font-size: 14px; color: var(--text-dark);
    border-bottom: 1px solid rgba(0,0,0,0.04);
  }

  .data-table tr:last-child td { border-bottom: none; }
  .data-table tr:hover td { background: #f8faff; }

  .badge-pass {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 10px; border-radius: 20px;
    background: rgba(34,197,94,0.1); color: #16a34a;
    font-size: 12px; font-weight: 600;
  }

  .badge-fail {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 10px; border-radius: 20px;
    background: rgba(239,68,68,0.1); color: #dc2626;
    font-size: 12px; font-weight: 600;
  }

  .badge-pass::before { content:''; width:6px; height:6px; border-radius:50%; background:#22c55e; }
  .badge-fail::before { content:''; width:6px; height:6px; border-radius:50%; background:#ef4444; }

  .id-code {
    font-family: 'DM Mono', monospace; font-size: 12px;
    background: var(--light-gray); padding: 3px 8px; border-radius: 6px;
    color: var(--text-mid);
  }

  .row-action {
    padding: 6px 12px; border-radius: 6px; font-size: 12px;
    cursor: pointer; border: 1px solid var(--light-gray);
    background: var(--white); color: var(--text-mid);
    transition: all 0.2s; font-family: 'DM Sans', sans-serif;
    text-decoration: none;
  }

  .row-action:hover { border-color: var(--navy); color: var(--navy); }

  /* ─── QUICK ACTIONS ─── */
  .quick-actions { display: flex; flex-direction: column; gap: 12px; padding: 20px; }

  .qa-btn {
    display: flex; align-items: center; gap: 14px;
    padding: 16px 18px; border-radius: 12px;
    cursor: pointer; transition: all 0.25s;
    border: 1px solid var(--light-gray); background: var(--white);
    text-decoration: none;
  }

  .qa-btn:hover { transform: translateX(4px); border-color: var(--gold); }

  .qa-icon {
    width: 42px; height: 42px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; flex-shrink: 0;
  }

  .qa-text span:first-child { display: block; font-size: 14px; font-weight: 600; color: var(--text-dark); }
  .qa-text span:last-child { display: block; font-size: 12px; color: var(--text-mid); margin-top: 2px; }

  .qa-arrow { margin-left: auto; color: var(--text-mid); font-size: 12px; }

  /* ─── SEARCH BAR ─── */
  .search-section {
    background: var(--white); border-radius: 16px;
    border: 1px solid var(--light-gray); padding: 24px;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
  }

  .search-row { display: flex; gap: 12px; }

  .search-input {
    flex: 1; padding: 12px 16px 12px 44px;
    border: 1.5px solid var(--light-gray); border-radius: 10px;
    font-size: 14px; font-family: 'DM Sans', sans-serif;
    color: var(--text-dark); outline: none; transition: all 0.25s;
    background: var(--off-white);
  }

  .search-input:focus { border-color: var(--gold); background: var(--white); box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }

  .search-wrap { position: relative; flex: 1; }
  .search-icon { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-mid); font-size: 14px; }

  .search-select {
    padding: 12px 16px; border: 1.5px solid var(--light-gray);
    border-radius: 10px; font-size: 14px;
    font-family: 'DM Sans', sans-serif; color: var(--text-dark);
    background: var(--off-white); outline: none; cursor: pointer;
    min-width: 160px;
  }

  .search-btn {
    padding: 12px 24px; background: var(--navy); color: var(--white);
    border: none; border-radius: 10px; font-size: 14px;
    font-weight: 500; cursor: pointer; font-family: 'DM Sans', sans-serif;
    transition: all 0.2s; display: flex; align-items: center; gap: 8px;
  }

  .search-btn:hover { background: var(--navy-light); }

  /* ─── ADD FORM MODAL LOOK ─── */
  .quick-add { padding: 20px; }

  .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px; }

  .field-group { display: flex; flex-direction: column; gap: 6px; }

  .field-label { font-size: 12px; font-weight: 500; color: var(--text-mid); }

  .field-input, .field-select {
    padding: 10px 12px; border: 1.5px solid var(--light-gray);
    border-radius: 8px; font-size: 13px; font-family: 'DM Sans', sans-serif;
    color: var(--text-dark); outline: none; transition: border 0.2s;
    background: var(--off-white);
  }

  .field-input:focus, .field-select:focus { border-color: var(--gold); background: var(--white); }

  .result-toggle { display: flex; gap: 8px; margin-top: 2px; }

  .result-btn {
    flex: 1; padding: 10px; border-radius: 8px; font-size: 13px;
    font-weight: 500; cursor: pointer; border: 1.5px solid var(--light-gray);
    background: var(--white); color: var(--text-mid); transition: all 0.2s;
    font-family: 'DM Sans', sans-serif;
  }

  .result-btn.pass-active { border-color: #22c55e; background: rgba(34,197,94,0.1); color: #16a34a; }
  .result-btn.fail-active { border-color: #ef4444; background: rgba(239,68,68,0.1); color: #dc2626; }

  .submit-btn {
    width: 100%; padding: 12px; margin-top: 16px;
    background: linear-gradient(135deg, var(--gold), var(--gold-light));
    color: var(--navy); border: none; border-radius: 10px;
    font-size: 14px; font-weight: 600; cursor: pointer;
    font-family: 'DM Sans', sans-serif; transition: all 0.25s;
  }

  .submit-btn:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(201,168,76,0.4); }

  @media (max-width: 1100px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .two-col { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<!-- ─── SIDEBAR ─── -->
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">⚡</div>
    <div class="logo-txt">
      <span>ElectroLab Pro</span>
      <span>Lab Staff Portal</span>
    </div>
  </div>

  <div class="user-badge">
    <div class="user-ava"><?= htmlspecialchars($initials) ?></div>
    <div class="user-info">
      <span><?= htmlspecialchars($uname) ?></span>
      <span>Lab Staff</span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a class="nav-item active" href="staff-dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
    <a class="nav-item" href="my_products.php"><i class="fas fa-box"></i> Products</a>
    <a class="nav-item" href="add_record.php"><i class="fas fa-flask"></i> Add Test Record</a>
    <a class="nav-item" href="test_records.php"><i class="fas fa-list-alt"></i> Testing Records</a>

    <div class="nav-section-label">Search</div>
    <a class="nav-item" href="search.php"><i class="fas fa-search"></i> Advanced Search</a>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
  </div>
</aside>

<!-- ─── MAIN ─── -->
<div class="main">

  <!-- TOPBAR -->
  <div class="topbar">
    <div class="page-title">
      <h1>Lab Dashboard</h1>
      <p>Welcome back, <?= htmlspecialchars($parts[0] ?? $uname) ?> — here's today's summary</p>
    </div>
    <div class="topbar-right">
      <div class="date-chip"><i class="fas fa-calendar-alt" style="margin-right:6px;color:var(--gold);"></i><?= date('l, d M Y') ?></div>
      <div class="topbar-btn"><i class="fas fa-bell"></i><span class="notif-dot"></span></div>
      <div class="topbar-btn"><i class="fas fa-user-circle"></i></div>
    </div>
  </div>

  <div class="content">

    <!-- STATS -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon-wrap" style="background:rgba(59,130,246,0.1);color:#3b82f6;"><i class="fas fa-box"></i></div>
        <div class="stat-label">Total Products</div>
        <div class="stat-number"><?= $total_products ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon-wrap" style="background:rgba(34,197,94,0.1);color:#22c55e;"><i class="fas fa-check-circle"></i></div>
        <div class="stat-label">Tests Passed</div>
        <div class="stat-number"><?= $total_passed ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon-wrap" style="background:rgba(239,68,68,0.1);color:#ef4444;"><i class="fas fa-times-circle"></i></div>
        <div class="stat-label">Tests Failed</div>
        <div class="stat-number"><?= $total_failed ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon-wrap" style="background:rgba(201,168,76,0.12);color:var(--gold);"><i class="fas fa-flask"></i></div>
        <div class="stat-label">Tests Today</div>
        <div class="stat-number"><?= $tests_today ?></div>
      </div>
    </div>

    <!-- SEARCH BAR -->
    <div class="search-section">
      <div style="font-size:14px;font-weight:600;color:var(--text-dark);margin-bottom:14px;"><i class="fas fa-search" style="color:var(--gold);margin-right:8px;"></i>Advanced Search</div>
      <form action="search.php" method="GET" class="search-row">
        <div class="search-wrap">
          <i class="fas fa-search search-icon"></i>
          <input type="text" name="q" class="search-input" placeholder="Search by Product ID, Test ID, or product name...">
        </div>
        <select name="type" class="search-select">
          <option value="">All Test Types</option>
          <?php
            $types = $conn->query("SELECT name FROM testing_types ORDER BY name")->fetchAll();
            foreach ($types as $t): ?>
            <option value="<?= htmlspecialchars($t['name']) ?>"><?= htmlspecialchars($t['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="result" class="search-select">
          <option value="">All Results</option>
          <option value="Pass">Pass</option>
          <option value="Fail">Fail</option>
        </select>
        <button type="submit" class="search-btn"><i class="fas fa-search"></i> Search</button>
      </form>
    </div>

    <!-- TWO-COL -->
    <div class="two-col">

      <!-- RECENT RECORDS TABLE -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Recent Testing Records</div>
            <div class="card-sub">Latest product test results</div>
          </div>
          <a href="add_record.php" class="card-action gold" style="text-decoration:none;"><i class="fas fa-plus"></i> Add Record</a>
        </div>
        <?php if (empty($recent_records)): ?>
        <div style="padding:20px;text-align:center;color:var(--text-mid);">No test records found.</div>
        <?php else: ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Product ID</th>
              <th>Test ID</th>
              <th>Test Type</th>
              <th>Date</th>
              <th>Result</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent_records as $r): ?>
            <tr>
              <td><span class="id-code"><?= htmlspecialchars($r['product_id']) ?></span></td>
              <td><span class="id-code"><?= htmlspecialchars($r['test_id']) ?></span></td>
              <td><?= htmlspecialchars($r['testing_type']) ?></td>
              <td><?= htmlspecialchars(date('d M Y', strtotime($r['test_date']))) ?></td>
              <td><span class="<?= $r['result']==='Pass' ? 'badge-pass' : 'badge-fail' ?>"><?= htmlspecialchars($r['result']) ?></span></td>
              <td><a href="test_detail.php?test_id=<?= urlencode($r['test_id']) ?>" class="row-action">View</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
        <div style="padding:14px 20px;border-top:1px solid var(--light-gray);display:flex;align-items:center;justify-content:space-between;">
          <span style="font-size:13px;color:var(--text-mid);">Showing recent 5 records</span>
          <a href="test_records.php" class="card-action" style="text-decoration:none;background:var(--off-white);color:var(--text-dark);border:1px solid var(--light-gray);"><i class="fas fa-list"></i> View All Records</a>
        </div>
      </div>

      <!-- QUICK ACTIONS & ADD RECORD -->
      <div style="display:flex;flex-direction:column;gap:24px;">

        <!-- Quick Actions -->
        <div class="card">
          <div class="card-header">
            <div>
              <div class="card-title">Quick Actions</div>
              <div class="card-sub">Common tasks</div>
            </div>
          </div>
          <div class="quick-actions">
            <a href="actions.php?action=add_product" class="qa-btn">
              <div class="qa-icon" style="background:rgba(201,168,76,0.12);color:var(--gold);"><i class="fas fa-box-open"></i></div>
              <div class="qa-text"><span>Add New Product</span><span>Register product for testing</span></div>
              <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
            <a href="actions.php?action=add_record" class="qa-btn">
              <div class="qa-icon" style="background:rgba(34,197,94,0.1);color:#16a34a;"><i class="fas fa-vials"></i></div>
              <div class="qa-text"><span>Add Test Record</span><span>Record testing result</span></div>
              <i class="fas fa-chevron-right qa-arrow"></i>
            </a>
          </div>
        </div>

        <!-- Quick Add Test Record -->
        <div class="card">
          <div class="card-header">
            <div>
              <div class="card-title">Quick Add Record</div>
              <div class="card-sub">Fast test entry</div>
            </div>
          </div>
          <form action="actions.php" method="POST" class="quick-add">
            <input type="hidden" name="action" value="quick_add_record">
            <input type="hidden" name="result" id="quickResult" value="Pass">
            <div class="form-row">
              <div class="field-group">
                <label class="field-label">Product ID</label>
                <input type="text" name="product_id" class="field-input" placeholder="10-digit ID" required>
              </div>
              <div class="field-group">
                <label class="field-label">Test Type</label>
                <select name="testing_type" class="field-select" required>
                  <?php foreach ($types as $t): ?>
                    <option value="<?= htmlspecialchars($t['name']) ?>"><?= htmlspecialchars($t['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="field-group" style="margin-bottom:12px;">
              <label class="field-label">Tested By</label>
              <input type="text" name="tested_by" class="field-input" placeholder="Engineer name" value="<?= htmlspecialchars($uname) ?>" required>
            </div>
            <div class="field-group">
              <label class="field-label">Result</label>
              <div class="result-toggle">
                <button type="button" class="result-btn pass-active" onclick="setResult(this,'Pass')"><i class="fas fa-check"></i> Pass</button>
                <button type="button" class="result-btn" onclick="setResult(this,'Fail')"><i class="fas fa-times"></i> Fail</button>
              </div>
            </div>
            <button type="submit" class="submit-btn"><i class="fas fa-plus" style="margin-right:6px;"></i>Submit Record</button>
          </form>
        </div>

      </div>
    </div>

  </div>
</div>

<script>
  function setResult(btn, type) {
    const btns = btn.parentNode.querySelectorAll('.result-btn');
    btns.forEach(b => { b.className = 'result-btn'; });
    btn.classList.add(type === 'Pass' ? 'pass-active' : 'fail-active');
    document.getElementById('quickResult').value = type;
  }
</script>
</body>
</html>
