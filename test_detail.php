<?php
session_start();
$uid = $_SESSION['user_id'] ?? $_SESSION['client_id'] ?? null;
if (!$uid) { header('Location: signin.php'); exit; }

require_once 'config/config.php';

$test_id = trim($_GET['test_id'] ?? '');
if (!$test_id) { header('Location: test_records.php'); exit; }

$stmt = $conn->prepare(
    "SELECT tr.*, tt.name AS testing_type, p.name AS product_name, p.code AS product_code,
            p.revision, p.manufacturing_no
       FROM testing_records tr
  LEFT JOIN products p ON tr.product_id = p.product_id
  LEFT JOIN testing_types tt ON tr.testing_type_id = tt.id
      WHERE tr.test_id = ?"
);
$stmt->execute([$test_id]);
$rec = $stmt->fetch();

if (!$rec) { header('Location: test_records.php'); exit; }

$active_page = 'test_records';
include 'includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Test Detail — ElectroLab Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="includes/shared_styles.css">
<style>
  .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px; }
  .detail-row { display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid var(--light-gray); font-size: 14px; }
  .detail-row:last-child { border-bottom: none; }
  .detail-label { color: var(--text-mid); font-size: 13px; }
  .detail-value { font-weight: 500; color: var(--text-dark); text-align: right; }
  .result-banner { border-radius: 16px; padding: 28px 32px; margin-bottom: 24px; display: flex; align-items: center; gap: 20px; }
  .result-pass { background: rgba(34,197,94,0.08); border: 2px solid rgba(34,197,94,0.25); }
  .result-fail { background: rgba(239,68,68,0.08); border: 2px solid rgba(239,68,68,0.25); }
  .result-icon { width: 64px; height: 64px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; flex-shrink: 0; }
  .result-icon-pass { background: rgba(34,197,94,0.15); color: #16a34a; }
  .result-icon-fail { background: rgba(239,68,68,0.15); color: #dc2626; }
  .remarks-box { background: var(--off-white); border: 1px solid var(--light-gray); border-radius: 12px; padding: 16px 20px; font-size: 14px; line-height: 1.6; color: var(--text-dark); min-height: 80px; }
  @media print {
    .sidebar, .topbar, .no-print { display: none !important; }
    .main { margin-left: 0 !important; }
    body { background: white; }
  }
</style>
</head>
<body>

<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1>Test Detail</h1>
      <p>Full record for Test ID: <?= htmlspecialchars($rec['test_id']) ?></p>
    </div>
    <div class="topbar-right">
      <a href="test_records.php" class="btn no-print"><i class="fas fa-arrow-left"></i> Back</a>
      <button onclick="window.print()" class="btn no-print"><i class="fas fa-print"></i> Print</button>
      <a href="export_single.php?test_id=<?= urlencode($rec['test_id']) ?>" class="btn btn-teal no-print"><i class="fas fa-download"></i> Download</a>
    </div>
  </div>

  <div class="content">

    <!-- RESULT BANNER -->
    <div class="result-banner <?= $rec['result']==='Pass' ? 'result-pass' : 'result-fail' ?>">
      <div class="result-icon <?= $rec['result']==='Pass' ? 'result-icon-pass' : 'result-icon-fail' ?>">
        <i class="fas <?= $rec['result']==='Pass' ? 'fa-check' : 'fa-times' ?>"></i>
      </div>
      <div>
        <div style="font-size:13px;color:var(--text-mid);margin-bottom:4px;">Test Result</div>
        <div style="font-family:'Playfair Display',serif;font-size:28px;font-weight:700;color:<?= $rec['result']==='Pass' ? '#16a34a' : '#dc2626' ?>;">
          <?= $rec['result'] === 'Pass' ? 'PASSED' : 'FAILED' ?>
        </div>
        <div style="font-size:13px;color:var(--text-mid);margin-top:4px;"><?= htmlspecialchars($rec['testing_type']) ?> &middot; <?= date('d M Y', strtotime($rec['test_date'])) ?></div>
      </div>
    </div>

    <div class="detail-grid">

      <!-- PRODUCT INFO -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Product Information</div>
            <div class="card-sub">Details of the product tested</div>
          </div>
          <div class="stat-icon" style="background:rgba(13,148,136,0.1);color:var(--teal);width:36px;height:36px;font-size:15px;margin:0;"><i class="fas fa-box"></i></div>
        </div>
        <div style="padding: 4px 24px 20px;">
          <div class="detail-row">
            <span class="detail-label">Product ID</span>
            <span class="detail-value"><span class="id-code"><?= htmlspecialchars($rec['product_id']) ?></span></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Product Name</span>
            <span class="detail-value"><?= htmlspecialchars($rec['product_name'] ?? 'N/A') ?></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Product Code</span>
            <span class="detail-value"><?= htmlspecialchars($rec['product_code'] ?? 'N/A') ?></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Revision No</span>
            <span class="detail-value"><?= htmlspecialchars($rec['revision'] ?? 'N/A') ?></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Manufacturing No</span>
            <span class="detail-value"><?= htmlspecialchars($rec['manufacturing_no'] ?? 'N/A') ?></span>
          </div>
        </div>
      </div>

      <!-- TEST INFO -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Test Information</div>
            <div class="card-sub">Testing record details</div>
          </div>
          <div class="stat-icon" style="background:rgba(201,168,76,0.12);color:var(--gold);width:36px;height:36px;font-size:15px;margin:0;"><i class="fas fa-flask"></i></div>
        </div>
        <div style="padding: 4px 24px 20px;">
          <div class="detail-row">
            <span class="detail-label">Test ID</span>
            <span class="detail-value"><span class="id-code test"><?= htmlspecialchars($rec['test_id']) ?></span></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Testing Type</span>
            <span class="detail-value"><?= htmlspecialchars($rec['testing_type']) ?></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Test Date</span>
            <span class="detail-value"><?= date('d M Y', strtotime($rec['test_date'])) ?></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Tested By</span>
            <span class="detail-value"><?= htmlspecialchars($rec['tested_by'] ?? 'N/A') ?></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Result</span>
            <span class="detail-value">
              <span class="badge <?= $rec['result']==='Pass' ? 'badge-pass' : 'badge-fail' ?>"><?= htmlspecialchars($rec['result']) ?></span>
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- REMARKS -->
    <?php if (!empty($rec['remarks'])): ?>
    <div class="card" style="margin-bottom:24px;">
      <div class="card-header">
        <div>
          <div class="card-title">Remarks</div>
          <div class="card-sub">Notes from the testing engineer</div>
        </div>
      </div>
      <div style="padding:20px 24px;">
        <div class="remarks-box"><?= nl2br(htmlspecialchars($rec['remarks'])) ?></div>
      </div>
    </div>
    <?php endif; ?>

  </div>
</div>
</body>
</html>
