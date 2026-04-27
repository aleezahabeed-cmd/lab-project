<?php
require_once '../config/db.php';
requireRole('admin');
$db = getDB();
$activePage = 'products';
$pageTitle = 'Manage Products';
$pageSubtitle = 'Add, edit, and delete products';
$msg = ''; $msgType = '';

// ─── DELETE ────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $row = $db->query("SELECT product_id,name FROM products WHERE id=$id")->fetch_assoc();
    if ($row) {
        $db->query("DELETE FROM products WHERE id=$id");
        logActivity('Delete Product', "Deleted product: {$row['name']} ({$row['product_id']})");
        addNotification("Product Deleted", "{$row['name']} was removed from the system.", 'warning', 'admin');
        header('Location: products.php?success=Product+deleted+successfully'); exit;
    }
}

// ─── ADD / EDIT ────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid_db = (int)($_POST['id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $code = sanitize($_POST['code'] ?? '');
    $rev = sanitize($_POST['revision_no'] ?? '');
    $mfg = sanitize($_POST['manufacturing_no'] ?? '');
    $desc = sanitize($_POST['description'] ?? '');
    $cat = sanitize($_POST['category'] ?? '');

    if (!$name || !$code) { $msg = 'Product name and code are required.'; $msgType = 'danger'; }
    else {
        if ($pid_db) {
            $db->query("UPDATE products SET name='$name',code='$code',revision_no='$rev',manufacturing_no='$mfg',description='$desc',category='$cat' WHERE id=$pid_db");
            logActivity('Edit Product', "Updated product: $name");
            header('Location: products.php?success=Product+updated+successfully'); exit;
        } else {
            $product_id = generateProductId();
            $uid = (int)$_SESSION['user_id'];
            $db->query("INSERT INTO products (product_id,name,code,revision_no,manufacturing_no,description,category,created_by) VALUES ('$product_id','$name','$code','$rev','$mfg','$desc','$cat',$uid)");
            logActivity('Add Product', "Added product: $name ($product_id)");
            addNotification("New Product Added", "$name has been registered (ID: $product_id).", 'success', 'staff');
            header('Location: products.php?success=Product+added+successfully'); exit;
        }
    }
}

// ─── FETCH FOR EDIT ────────────────────
$editProduct = null;
if (isset($_GET['edit'])) {
    $editProduct = $db->query("SELECT * FROM products WHERE id=".(int)$_GET['edit'])->fetch_assoc();
}

// ─── SEARCH ───────────────────────────
$search = sanitize($_GET['search'] ?? '');
$where = $search ? "WHERE p.name LIKE '%$search%' OR p.product_id LIKE '%$search%' OR p.code LIKE '%$search%'" : '';
$products = $db->query("SELECT p.*, u.name as creator, (SELECT result FROM testing_records WHERE product_id=p.product_id ORDER BY created_at DESC LIMIT 1) as last_result, (SELECT COUNT(*) FROM testing_records WHERE product_id=p.product_id) as test_count FROM products p LEFT JOIN users u ON p.created_by=u.id $where ORDER BY p.created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Manage Products — ElectroLab Pro</title>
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
<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><i class="fas fa-info-circle"></i><?= $msg ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <div>
      <div class="card-title">All Products</div>
      <div class="card-sub"><?= count($products) ?> product<?= count($products)!=1?'s':'' ?> in system</div>
    </div>
    <button class="btn btn-gold" onclick="openModal('productModal')"><i class="fas fa-plus"></i> Add Product</button>
  </div>

  <!-- SEARCH BAR -->
  <form method="GET" class="search-bar">
    <div class="search-input-wrap">
      <i class="fas fa-search search-icon-i"></i>
      <input type="text" name="search" class="search-input" placeholder="Search by name, ID, or code..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <button type="submit" class="search-btn"><i class="fas fa-search"></i> Search</button>
    <?php if ($search): ?><a href="products.php" class="btn"><i class="fas fa-times"></i> Clear</a><?php endif; ?>
  </form>

  <div class="table-wrap">
    <table class="data-table">
      <thead><tr>
        <th>Product Name</th><th>Product ID</th><th>Code</th><th>Rev No</th><th>Category</th><th>Tests</th><th>Last Result</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php foreach ($products as $p): ?>
      <tr>
        <td>
          <div style="font-weight:600;color:var(--text-dark);"><?= htmlspecialchars($p['name']) ?></div>
          <?php if ($p['description']): ?><div style="font-size:12px;color:var(--text-mid);margin-top:2px;"><?= htmlspecialchars(substr($p['description'],0,50)) ?>...</div><?php endif; ?>
        </td>
        <td><span class="id-code"><?= $p['product_id'] ?></span></td>
        <td><?= htmlspecialchars($p['code']) ?></td>
        <td><?= htmlspecialchars($p['revision_no'] ?: '—') ?></td>
        <td><?= htmlspecialchars($p['category'] ?: '—') ?></td>
        <td><span style="font-weight:600;"><?= $p['test_count'] ?></span></td>
        <td>
          <?php if ($p['last_result']): ?>
          <span class="badge badge-<?= strtolower($p['last_result']) ?>"><?= $p['last_result'] ?></span>
          <?php else: ?><span style="color:var(--text-light);font-size:12px;">None yet</span><?php endif; ?>
        </td>
        <td>
          <div class="flex gap-8">
            <a href="view_product.php?id=<?= $p['id'] ?>" class="btn btn-sm" title="View"><i class="fas fa-eye"></i></a>
            <button class="btn btn-sm" title="Edit" onclick='editProduct(<?= json_encode($p) ?>)'><i class="fas fa-pen"></i></button>
            <a href="products.php?delete=<?= $p['id'] ?>" class="btn btn-sm btn-red" title="Delete" onclick="return confirm('Delete product <?= htmlspecialchars($p['name']) ?>? All its test records will also be deleted.')"><i class="fas fa-trash"></i></a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($products)): ?>
      <tr><td colspan="8"><div class="empty-state"><div class="empty-icon"><i class="fas fa-box-open"></i></div><div class="empty-title">No products found</div><div class="empty-sub">Click "Add Product" to register the first product.</div></div></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="table-footer">
    <span><?= count($products) ?> products <?= $search ? "matching '$search'" : 'total' ?></span>
  </div>
</div>

</div>
</div>

<!-- ─── ADD/EDIT MODAL ─── -->
<div class="modal-overlay <?= ($editProduct || $_SERVER['REQUEST_METHOD']==='POST') ? 'open' : '' ?>" id="productModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="modalTitle"><?= $editProduct ? 'Edit Product' : 'Add New Product' ?></div>
      <div class="modal-close" onclick="closeModal('productModal')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="id" id="prodId" value="<?= $editProduct['id'] ?? '' ?>">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Product Name *</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Circuit Breaker CB-400" value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Product Code *</label>
            <input type="text" name="code" class="form-control" placeholder="e.g. CB-400-A" value="<?= htmlspecialchars($editProduct['code'] ?? '') ?>" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Revision No</label>
            <input type="text" name="revision_no" class="form-control" placeholder="e.g. Rev 3" value="<?= htmlspecialchars($editProduct['revision_no'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Manufacturing No</label>
            <input type="text" name="manufacturing_no" class="form-control" placeholder="e.g. MFG-2024-001" value="<?= htmlspecialchars($editProduct['manufacturing_no'] ?? '') ?>">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category" class="form-select">
              <option value="">Select category</option>
              <?php foreach (['Protection Devices','Power Equipment','Drive Systems','Control Devices','PCB & Electronics','Other'] as $cat): ?>
              <option value="<?= $cat ?>" <?= ($editProduct['category']??'')===$cat?'selected':'' ?>><?= $cat ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="active" <?= ($editProduct['status']??'active')==='active'?'selected':'' ?>>Active</option>
              <option value="inactive" <?= ($editProduct['status']??'')==='inactive'?'selected':'' ?>>Inactive</option>
              <option value="re-manufacture" <?= ($editProduct['status']??'')==='re-manufacture'?'selected':'' ?>>Re-Manufacture</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3" placeholder="Optional product description..."><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>
        </div>
        <?php if (!$editProduct): ?>
        <div class="alert alert-info"><i class="fas fa-info-circle"></i> Product ID will be auto-generated (10 digits)</div>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn" onclick="closeModal('productModal')">Cancel</button>
        <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> <?= $editProduct ? 'Update Product' : 'Add Product' ?></button>
      </div>
    </form>
  </div>
</div>

<div id="toastContainer" class="toast-container"></div>
<script src="../assets/js/dashboard.js"></script>
<script>
function editProduct(p) {
  document.getElementById('modalTitle').textContent = 'Edit Product';
  document.getElementById('prodId').value = p.id;
  document.querySelector('[name="name"]').value = p.name;
  document.querySelector('[name="code"]').value = p.code;
  document.querySelector('[name="revision_no"]').value = p.revision_no || '';
  document.querySelector('[name="manufacturing_no"]').value = p.manufacturing_no || '';
  document.querySelector('[name="category"]').value = p.category || '';
  document.querySelector('[name="description"]').value = p.description || '';
  openModal('productModal');
}
<?php if ($editProduct): ?>openModal('productModal');<?php endif; ?>
</script>
</body></html>