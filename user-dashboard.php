<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

// ── Auth check ──────────────────────────────────────────────────────────────
// Supports both naming conventions (user_* or client_*)
$uid   = $_SESSION['user_id']      ?? $_SESSION['client_id']      ?? null;
$uname = $_SESSION['user_name']    ?? $_SESSION['client_name']    ?? null;
if (!$uid || !$uname) {
    header('Location: signin.php');
    exit;
}

require_once 'config/config.php';

// ── Stats ────────────────────────────────────────────────────────────────────
$total_products = (int)$conn->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_passed   = (int)$conn->query("SELECT COUNT(*) FROM testing_records WHERE result='Pass'")->fetchColumn();
$total_failed   = (int)$conn->query("SELECT COUNT(*) FROM testing_records WHERE result='Fail'")->fetchColumn();
$total_reports  = (int)$conn->query("SELECT COUNT(*) FROM testing_records")->fetchColumn();

// ── Recent 5 test records ────────────────────────────────────────────────────
$stmt = $conn->query(
"SELECT 
    tr.test_id,
    tr.product_id,
    tt.name AS testing_type,
    tr.result,
    tr.test_date
 FROM testing_records tr
 LEFT JOIN testing_types tt 
 ON tr.testing_type_id = tt.id
 ORDER BY tr.test_date DESC, tr.id DESC
 LIMIT 5"
);
$recent_records = $stmt->fetchAll();

// ── Dynamic initials ─────────────────────────────────────────────────────────
$parts    = explode(' ', trim($uname));
$initials = strtoupper(substr($parts[0],0,1) . (isset($parts[1]) ? substr($parts[1],0,1) : ''));
$company  = $_SESSION['user_company'] ?? $_SESSION['client_company'] ?? 'N/A';

$active_page = 'dashboard';
include 'includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — ElectroLab Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="includes/shared_styles.css">
<style>
  .welcome-card { background: linear-gradient(135deg,var(--navy) 0%,var(--navy-light) 60%,#0d2a1f 100%); border-radius: 20px; padding: 36px 40px; margin-bottom: 28px; position: relative; overflow: hidden; display: flex; align-items: center; justify-content: space-between; }
  .wc-bg { position: absolute; inset: 0; background-image: linear-gradient(rgba(201,168,76,0.04) 1px,transparent 1px),linear-gradient(90deg,rgba(201,168,76,0.04) 1px,transparent 1px); background-size: 40px 40px; }
  .wc-left { position: relative; z-index: 1; }
  .wc-greeting { font-size: 13px; color: var(--gold); letter-spacing: 1px; text-transform: uppercase; font-weight: 500; margin-bottom: 8px; }
  .wc-name { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 700; color: var(--white); margin-bottom: 8px; }
  .wc-sub { font-size: 15px; color: rgba(255,255,255,0.55); line-height: 1.6; max-width: 440px; }
  .wc-right { position: relative; z-index: 1; }
  .wc-stat { background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.1); border-radius: 14px; padding: 20px 28px; text-align: center; }
  .wc-stat-num { font-family: 'Playfair Display', serif; font-size: 36px; font-weight: 700; color: var(--gold); line-height: 1; }
  .wc-stat-label { font-size: 13px; color: rgba(255,255,255,0.5); margin-top: 4px; }
  .report-card { background: var(--off-white); border: 1px solid var(--light-gray); border-radius: 12px; padding: 18px 20px; display: flex; align-items: center; gap: 16px; margin: 0 20px 14px; transition: all 0.25s; text-decoration: none; }
  .report-card:hover { background: var(--light-gray); transform: translateX(4px); }
  .report-icon { width: 46px; height: 46px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
  .report-name { font-size: 15px; font-weight: 600; color: var(--text-dark); }
  .report-meta { font-size: 12px; color: var(--text-mid); margin-top: 3px; }
  .report-dl { margin-left: auto; color: var(--text-mid); font-size: 14px; }
  .report-card:hover .report-dl { color: var(--teal); }
  .clickable-result { cursor: pointer; text-decoration: none; }
  .clickable-result:hover .badge { opacity: 0.8; transform: scale(1.05); }
  .badge { transition: all 0.15s; }
</style>
</head>
<body>
<!-- sidebar rendered by include above -->

<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1>Client Portal</h1>
      <p>View your product testing records and reports</p>
    </div>
    <div class="topbar-right">
      <div class="chip"><i class="fas fa-calendar-alt" style="color:var(--gold);"></i> <?= date('D, d M Y') ?></div>
      <a href="notifications.php" class="tb-btn"><i class="fas fa-bell"></i></a>
      <a href="profile.php" class="tb-btn"><i class="fas fa-user-circle"></i></a>
    </div>
  </div>

  <div class="content">

    <!-- WELCOME CARD -->
    <div class="welcome-card">
      <div class="wc-bg"></div>
      <div class="wc-left">
        <div class="wc-greeting">Welcome back</div>
        <div class="wc-name"><?= htmlspecialchars($uname) ?></div>
        <div class="wc-sub">Here's a summary of all your products tested at ElectroLab Pro. You can view detailed records, search by product ID, and download test reports.</div>
      </div>
      <div class="wc-right">
        <div class="wc-stat">
          <div class="wc-stat-num"><?= $total_products ?></div>
          <div class="wc-stat-label">Products Tested</div>
        </div>
      </div>
    </div>

    <!-- READONLY NOTICE -->
    <div class="readonly-notice">
      <i class="fas fa-info-circle"></i>
      You have <strong>read-only access</strong>. You can view and download your test records but cannot add or edit data.
    </div>

    <!-- STATS -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(13,148,136,0.1);color:var(--teal);"><i class="fas fa-box"></i></div>
        <div class="stat-label">My Products</div>
        <div class="stat-number"><?= $total_products ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(34,197,94,0.1);color:#22c55e;"><i class="fas fa-check-circle"></i></div>
        <div class="stat-label">Passed Tests</div>
        <div class="stat-number"><?= $total_passed ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(239,68,68,0.1);color:#ef4444;"><i class="fas fa-times-circle"></i></div>
        <div class="stat-label">Failed Tests</div>
        <div class="stat-number"><?= $total_failed ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(201,168,76,0.12);color:var(--gold);"><i class="fas fa-file-pdf"></i></div>
        <div class="stat-label">Reports Available</div>
        <div class="stat-number"><?= $total_reports ?></div>
      </div>
    </div>

    <!-- QUICK SEARCH -->
    <div class="search-section">
      <div style="font-size:14px;font-weight:600;color:var(--text-dark);margin-bottom:14px;"><i class="fas fa-search" style="color:var(--teal);margin-right:8px;"></i>Quick Search</div>
      <form action="search.php" method="GET">
        <div class="search-row">
          <div class="search-wrap">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="q" class="search-input" placeholder="Search by Product ID, Test ID or product name...">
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
        </div>
      </form>
    </div>

    <!-- TEST RECORDS + DOWNLOAD REPORTS -->
    <div class="grid-2">

      <!-- RECENT TEST RECORDS -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Recent Test Records</div>
            <div class="card-sub">Latest testing results for your products</div>
          </div>
          <a href="export_records.php" class="btn btn-teal"><i class="fas fa-download"></i> Export All</a>
        </div>

        <?php if (empty($recent_records)): ?>
        <div class="empty-state">
          <i class="fas fa-clipboard-list"></i>
          <p>No test records found yet.</p>
        </div>
        <?php else: ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Product ID</th>
              <th>Test ID</th>
              <th>Testing Type</th>
              <th>Result</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent_records as $r): ?>
            <tr>
              <td><span class="id-code"><?= htmlspecialchars($r['product_id']) ?></span></td>
              <td><span class="id-code test"><?= htmlspecialchars($r['test_id']) ?></span></td>
              <td><?= htmlspecialchars($r['testing_type']) ?></td>
              <td>
                <a href="test_detail.php?test_id=<?= urlencode($r['test_id']) ?>" class="clickable-result">
                  <span class="badge <?= $r['result']==='Pass' ? 'badge-pass' : 'badge-fail' ?>">
                    <?= htmlspecialchars($r['result']) ?>
                  </span>
                </a>
              </td>
              <td><?= htmlspecialchars(date('d M Y', strtotime($r['test_date']))) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div class="table-footer">
          <span>Showing 5 of <?= $total_reports ?> records</span>
          <a href="test_records.php" class="btn" style="color:var(--teal);border-color:rgba(13,148,136,0.3);">View All Records</a>
        </div>
        <?php endif; ?>
      </div>

      <!-- DOWNLOAD REPORTS -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Download Reports</div>
            <div class="card-sub">Official test certificates and reports</div>
          </div>
        </div>
        <div style="padding-top:6px;">
          <?php
          // Build monthly report links dynamically (last 3 months)
          $months = [];
          for ($i = 0; $i < 3; $i++) {
              $ts = strtotime("-$i months");
              $months[] = [
                'label' => date('F Y', $ts),
                'month' => date('m', $ts),
                'year'  => date('Y', $ts),
              ];
          }
          foreach ($months as $m):
              $cnt  = (int)$conn->prepare("SELECT COUNT(*) FROM testing_records WHERE MONTH(test_date)=? AND YEAR(test_date)=?")->execute([$m['month'],$m['year']]) ? 0 : 0;
              $stmt2 = $conn->prepare("SELECT COUNT(*) FROM testing_records WHERE MONTH(test_date)=? AND YEAR(test_date)=?");
              $stmt2->execute([$m['month'],$m['year']]);
              $cnt = (int)$stmt2->fetchColumn();
              $pass_cnt = 0; $fail_cnt = 0;
              if ($cnt > 0) {
                  $sp = $conn->prepare("SELECT COUNT(*) FROM testing_records WHERE MONTH(test_date)=? AND YEAR(test_date)=? AND result='Pass'");
                  $sp->execute([$m['month'],$m['year']]);
                  $pass_cnt = (int)$sp->fetchColumn();
                  $fail_cnt = $cnt - $pass_cnt;
              }
          ?>
          <a href="export_records.php?month=<?= $m['month'] ?>&year=<?= $m['year'] ?>" class="report-card">
            <div class="report-icon" style="background:rgba(239,68,68,0.1);color:#dc2626;"><i class="fas fa-file-pdf"></i></div>
            <div>
              <div class="report-name"><?= $m['label'] ?> Report</div>
              <div class="report-meta"><?= $cnt ?> tests &middot; <?= $pass_cnt ?> pass &middot; <?= $fail_cnt ?> fail &middot; CSV</div>
            </div>
            <i class="fas fa-download report-dl"></i>
          </a>
          <?php endforeach; ?>

          <!-- Full export -->
          <a href="export_records.php?format=full" class="report-card">
            <div class="report-icon" style="background:rgba(59,130,246,0.1);color:#2563eb;"><i class="fas fa-file-excel"></i></div>
            <div>
              <div class="report-name">Complete Records Export</div>
              <div class="report-meta"><?= $total_reports ?> total records &middot; CSV</div>
            </div>
            <i class="fas fa-download report-dl"></i>
          </a>

          <!-- Passed certificates bundle -->
          <a href="export_records.php?result=Pass" class="report-card">
            <div class="report-icon" style="background:rgba(34,197,94,0.1);color:#16a34a;"><i class="fas fa-certificate"></i></div>
            <div>
              <div class="report-name">Passed Tests Only</div>
              <div class="report-meta"><?= $total_passed ?> passed records &middot; CSV</div>
            </div>
            <i class="fas fa-download report-dl"></i>
          </a>
        </div>
        <div style="padding:14px 20px;border-top:1px solid var(--light-gray);">
          <a href="export_records.php" class="btn btn-teal" style="width:100%;justify-content:center;"><i class="fas fa-archive"></i> Download All Reports</a>
        </div>
      </div>

    </div>

    <!-- CONTACT SUPPORT -->
    <div style="background:var(--white);border-radius:16px;border:1px solid var(--light-gray);padding:28px 32px;display:flex;align-items:center;justify-content:space-between;box-shadow:0 2px 8px rgba(0,0,0,0.04);">
      <div>
        <div style="font-family:'Playfair Display',serif;font-size:18px;font-weight:700;margin-bottom:6px;">Need assistance?</div>
        <div style="font-size:14px;color:var(--text-mid);">Contact our lab team for test re-runs, additional tests, or any queries about your records.</div>
      </div>
      <div style="display:flex;gap:12px;flex-shrink:0;">
        <a href="support.php" class="btn"><i class="fas fa-envelope"></i> Contact Support</a>
        <a href="support.php#phone" class="btn btn-teal"><i class="fas fa-phone"></i> Call Us</a>
      </div>
    </div>

  </div>
</div>
</body>
</html>
