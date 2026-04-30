<?php
session_start();
$uid = $_SESSION['user_id'] ?? $_SESSION['client_id'] ?? null;
if (!$uid) { header('Location: signin.php'); exit; }

require_once 'config/config.php';

$q = trim($_GET['q'] ?? '');
$type = trim($_GET['type'] ?? '');
$result = trim($_GET['result'] ?? '');

$where = [];
$params = [];

if ($q) {
    $where[] = "(tr.product_id LIKE ? OR tr.test_id LIKE ? OR p.name LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($type) {
    $where[] = "tr.testing_type = ?";
    $params[] = $type;
}
if ($result) {
    $where[] = "tr.result = ?";
    $params[] = $result;
}

$results = [];
if (!empty($where)) {
    $sql = "SELECT tr.*, tt.name AS testing_type, p.name AS product_name
            FROM testing_records tr
            LEFT JOIN products p ON tr.product_id = p.product_id
            LEFT JOIN testing_types tt ON tr.testing_type_id = tt.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY tr.test_date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
}

$active_page = 'search';
include 'includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Search Records — ElectroLab Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="includes/shared_styles.css">
</head>
<body>
<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1>Search Records</h1>
      <p>Find specific test results and products</p>
    </div>
  </div>
  <div class="content">
    <div class="search-section" style="background:var(--white);border-radius:16px;border:1px solid var(--light-gray);padding:24px;margin-bottom:24px;">
      <form action="search.php" method="GET" class="search-row" style="display:flex;gap:12px;">
        <div class="search-wrap" style="flex:1;position:relative;">
          <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" class="search-input" placeholder="Search by Product ID, Test ID..." style="width:100%;padding:12px 16px;">
        </div>
        <select name="type" class="search-select" style="padding:12px 16px;">
          <option value="">All Types</option>
          <option value="Voltage Test" <?= $type==='Voltage Test'?'selected':'' ?>>Voltage Test</option>
          <option value="Resistance Test" <?= $type==='Resistance Test'?'selected':'' ?>>Resistance Test</option>
        </select>
        <select name="result" class="search-select" style="padding:12px 16px;">
          <option value="">All Results</option>
          <option value="Pass" <?= $result==='Pass'?'selected':'' ?>>Pass</option>
          <option value="Fail" <?= $result==='Fail'?'selected':'' ?>>Fail</option>
        </select>
        <button type="submit" class="btn btn-teal" style="padding:12px 24px;background:var(--teal);color:white;border:none;border-radius:8px;">Search</button>
      </form>
    </div>

    <div class="card">
      <div class="card-header" style="padding:20px;border-bottom:1px solid var(--light-gray);">
        <div class="card-title" style="font-size:18px;font-weight:700;">Search Results</div>
        <div class="card-sub" style="font-size:13px;color:var(--text-mid);">Found <?= count($results) ?> records</div>
      </div>
      <?php if (empty($results) && !empty($where)): ?>
      <div style="padding:40px;text-align:center;color:var(--text-mid);">No matching records found.</div>
      <?php elseif (empty($results)): ?>
      <div style="padding:40px;text-align:center;color:var(--text-mid);">Enter search criteria above.</div>
      <?php else: ?>
      <table class="data-table">
        <thead>
          <tr><th>Product ID</th><th>Test ID</th><th>Test Type</th><th>Result</th><th>Date</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($results as $r): ?>
          <tr>
            <td><span class="id-code"><?= htmlspecialchars($r['product_id']) ?></span></td>
            <td><span class="id-code test"><?= htmlspecialchars($r['test_id']) ?></span></td>
            <td><?= htmlspecialchars($r['testing_type']) ?></td>
            <td><span class="badge <?= $r['result']==='Pass'?'badge-pass':'badge-fail' ?>"><?= $r['result'] ?></span></td>
            <td><?= date('d M Y', strtotime($r['test_date'])) ?></td>
            <td><a href="test_detail.php?test_id=<?= urlencode($r['test_id']) ?>" class="btn">View</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
