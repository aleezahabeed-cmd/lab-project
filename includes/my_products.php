<?php
session_start();
$uid = $_SESSION['user_id'] ?? $_SESSION['client_id'] ?? null;
if (!$uid) { header('Location: signin.php'); exit; }

require_once __DIR__ . '/../config/config.php';

// Pagination
$per_page = 10;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $per_page;

$total    = (int)$conn->query("SELECT COUNT(*) FROM products")->fetchColumn();
$pages    = max(1, ceil($total / $per_page));

$stmt = $conn->prepare("SELECT * FROM products ORDER BY id DESC LIMIT $per_page OFFSET $offset");
$stmt->execute();
$products = $stmt->fetchAll();

$active_page = 'my_products';
include 'includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Products — ElectroLab Pro</title>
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
      <h1>My Products</h1>
      <p>All products registered for testing</p>
    </div>
    <div class="topbar-right">
      <div class="chip"><i class="fas fa-box" style="color:var(--teal);"></i> <?= $total ?> products</div>
      <a href="export_records.php?type=products" class="btn btn-teal"><i class="fas fa-download"></i> Export</a>
    </div>
  </div>

  <div class="content">
    <div class="readonly-notice" style="margin-bottom:24px;">
      <i class="fas fa-info-circle"></i> Read-only view. Products are managed by lab staff.
    </div>

    <div class="card">
      <div class="card-header">
        <div>
          <div class="card-title">Product List</div>
          <div class="card-sub">All products submitted for testing at ElectroLab Pro</div>
        </div>
      </div>

      <?php if (empty($products)): ?>
      <div class="empty-state"><i class="fas fa-box"></i><p>No products found.</p></div>
      <?php else: ?>
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Product ID</th>
            <th>Product Name</th>
            <th>Code</th>
            <th>Revision No</th>
            <th>Manufacturing No</th>
            <th>Tests</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $i => $p):
            $test_count = (int)$conn->prepare("SELECT COUNT(*) FROM testing_records WHERE product_id=?")->execute([$p['product_id']]) ? 0 : 0;
            $tc = $conn->prepare("SELECT COUNT(*) FROM testing_records WHERE product_id=?");
            $tc->execute([$p['product_id']]);
            $test_count = (int)$tc->fetchColumn();
          ?>
          <tr>
            <td style="color:var(--text-mid);"><?= $offset + $i + 1 ?></td>
            <td><span class="id-code"><?= htmlspecialchars($p['product_id']) ?></span></td>
            <td style="font-weight:500;"><?= htmlspecialchars($p['name']) ?></td>
            <td><?= htmlspecialchars($p['code'] ?? 'N/A') ?></td>
            <td><?= htmlspecialchars($p['revision'] ?? 'N/A') ?></td>
            <td><?= htmlspecialchars($p['manufacturing_no'] ?? 'N/A') ?></td>
            <td><a href="search.php?q=<?= urlencode($p['product_id']) ?>" class="btn btn-sm" style="color:var(--teal);border-color:rgba(13,148,136,0.3);"><?= $test_count ?> records</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="table-footer">
        <span>Page <?= $page ?> of <?= $pages ?> &middot; <?= $total ?> products total</span>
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