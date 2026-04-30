<?php
session_start();
$uid = $_SESSION['user_id'] ?? $_SESSION['client_id'] ?? null;
if (!$uid) { header('Location: signin.php'); exit; }

require_once 'config/config.php';

$per_page = 15;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $per_page;

$total = (int)$conn->query("SELECT COUNT(*) FROM testing_records")->fetchColumn();
$pages = max(1, ceil($total / $per_page));

$stmt = $conn->prepare(
    "SELECT tr.test_id, tr.product_id, tt.name AS testing_type, tr.result, tr.test_date, tr.tested_by,
            p.name AS product_name
       FROM testing_records tr
  LEFT JOIN products p ON tr.product_id = p.product_id
  LEFT JOIN testing_types tt ON tr.testing_type_id = tt.id
      ORDER BY tr.test_date DESC, tr.id DESC
      LIMIT $per_page OFFSET $offset"
);
$stmt->execute();
$records = $stmt->fetchAll();

$active_page = 'test_records';
include 'includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Test Records — ElectroLab Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="includes/shared_styles.css">
<style>
  .page-btns { display: flex; gap: 6px; }
  .page-btn { width: 34px; height: 34px; border-radius: 8px; border: 1px solid var(--light-gray); background: var(--white); display: flex; align-items: center; justify-content: center; font-size: 13px; text-decoration: none; color: var(--text-mid); }
  .page-btn.active { background: var(--teal); color: var(--white); border-color: var(--teal); }
  .page-btn:hover:not(.active) { border-color: var(--teal); color: var(--teal); }
</style>
</head>
<body>

<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1>Test Records</h1>
      <p>All testing results for your products</p>
    </div>
    <div class="topbar-right">
      <div class="chip"><i class="fas fa-list-alt" style="color:var(--teal);"></i> <?= $total ?> records</div>
      <a href="export_records.php" class="btn btn-teal"><i class="fas fa-download"></i> Export All</a>
    </div>
  </div>

  <div class="content">
    <div class="readonly-notice" style="margin-bottom:24px;">
      <i class="fas fa-info-circle"></i> Read-only view. Click on any result badge to view full test details.
    </div>

    <div class="card">
      <div class="card-header">
        <div>
          <div class="card-title">All Test Records</div>
          <div class="card-sub">Complete testing history — click result to view details</div>
        </div>
      </div>

      <?php if (empty($records)): ?>
      <div class="empty-state"><i class="fas fa-clipboard-list"></i><p>No test records found yet.</p></div>
      <?php else: ?>
      <table class="data-table">
        <thead>
          <tr>
            <th>Product ID</th>
            <th>Test ID</th>
            <th>Product Name</th>
            <th>Testing Type</th>
            <th>Result</th>
            <th>Date</th>
            <th>Tested By</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($records as $r): ?>
          <tr>
            <td><span class="id-code"><?= htmlspecialchars($r['product_id']) ?></span></td>
            <td><span class="id-code test"><?= htmlspecialchars($r['test_id']) ?></span></td>
            <td style="font-weight:500;"><?= htmlspecialchars($r['product_name'] ?? 'N/A') ?></td>
            <td><?= htmlspecialchars($r['testing_type']) ?></td>
            <td>
              <a href="test_detail.php?test_id=<?= urlencode($r['test_id']) ?>" style="text-decoration:none;">
                <span class="badge <?= $r['result']==='Pass' ? 'badge-pass' : 'badge-fail' ?>"><?= htmlspecialchars($r['result']) ?></span>
              </a>
            </td>
            <td><?= htmlspecialchars(date('d M Y', strtotime($r['test_date']))) ?></td>
            <td style="color:var(--text-mid);"><?= htmlspecialchars($r['tested_by'] ?? 'N/A') ?></td>
            <td>
              <a href="export_single.php?test_id=<?= urlencode($r['test_id']) ?>" class="btn btn-sm"><i class="fas fa-download"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="table-footer">
        <span>Page <?= $page ?> of <?= $pages ?> &middot; <?= $total ?> records total</span>
        <div class="page-btns">
          <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
          <?php for ($pg = max(1,$page-2); $pg <= min($pages,$page+2); $pg++): ?>
          <a href="?page=<?= $pg ?>" class="page-btn <?= $pg==$page?'active':'' ?>"><?= $pg ?></a>
          <?php endfor; ?>
          <?php if ($page < $pages): ?><a href="?page=<?= $page+1 ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
