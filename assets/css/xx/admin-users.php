<?php
require_once '../config/db.php';
requireRole('admin');
$db = getDB();
$activePage = 'users';
$pageTitle = 'Manage Users';
$pageSubtitle = 'Add, edit, and manage system accounts';

// ─── DELETE/TOGGLE ────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id != $_SESSION['user_id']) {
        $row = $db->query("SELECT name FROM users WHERE id=$id")->fetch_assoc();
        $db->query("DELETE FROM users WHERE id=$id");
        logActivity('Delete User', "Deleted user: {$row['name']}");
        header('Location: users.php?success=User+deleted+successfully'); exit;
    }
}
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $row = $db->query("SELECT name,is_active FROM users WHERE id=$id")->fetch_assoc();
    $new = $row['is_active'] ? 0 : 1;
    $db->query("UPDATE users SET is_active=$new WHERE id=$id");
    logActivity('Toggle User', "Set {$row['name']} to ".($new?'active':'inactive'));
    header('Location: users.php?success=User+status+updated'); exit;
}

// ─── ADD / EDIT ────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = (int)($_POST['id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $role = sanitize($_POST['role'] ?? '');
    $dept = sanitize($_POST['department'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$name || !$email || !$role) { $msg = 'Name, email and role are required.'; $msgType = 'danger'; }
    else {
        if ($uid) {
            $passSQL = $password ? ",password='".password_hash($password,PASSWORD_DEFAULT)."'" : '';
            $db->query("UPDATE users SET name='$name',email='$email',role='$role',department='$dept',phone='$phone'$passSQL WHERE id=$uid");
            logActivity('Edit User', "Updated user: $name");
            header('Location: users.php?success=User+updated+successfully'); exit;
        } else {
            if (!$password) { $msg = 'Password is required for new users.'; $msgType = 'danger'; }
            else {
                $check = $db->query("SELECT id FROM users WHERE email='$email'")->num_rows;
                if ($check) { $msg = 'Email already exists.'; $msgType = 'danger'; }
                else {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $db->query("INSERT INTO users (name,email,password,role,department,phone) VALUES ('$name','$email','$hashed','$role','$dept','$phone')");
                    logActivity('Add User', "Created user: $name ($role)");
                    header('Location: users.php?success=User+created+successfully'); exit;
                }
            }
        }
    }
}

$editUser = null;
if (isset($_GET['edit'])) {
    $editUser = $db->query("SELECT * FROM users WHERE id=".(int)$_GET['edit'])->fetch_assoc();
}

$filter = sanitize($_GET['filter'] ?? '');
$search = sanitize($_GET['search'] ?? '');
$where = [];
if ($filter) $where[] = "role='$filter'";
if ($search) $where[] = "(name LIKE '%$search%' OR email LIKE '%$search%')";
$whereSQL = $where ? 'WHERE '.implode(' AND ',$where) : '';
$users = $db->query("SELECT *, (SELECT COUNT(*) FROM testing_records WHERE user_id=users.id) as test_count FROM users $whereSQL ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Manage Users — ElectroLab Pro</title>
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
<?php if (isset($msg)): ?>
<div class="alert alert-<?= $msgType ?>"><i class="fas fa-info-circle"></i><?= $msg ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <div>
      <div class="card-title">All Users</div>
      <div class="card-sub"><?= count($users) ?> accounts in system</div>
    </div>
    <button class="btn btn-gold" onclick="openModal('userModal')"><i class="fas fa-user-plus"></i> Add User</button>
  </div>

  <form method="GET" class="search-bar">
    <div class="search-input-wrap">
      <i class="fas fa-search search-icon-i"></i>
      <input type="text" name="search" class="search-input" placeholder="Search by name or email..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <select name="filter" class="search-select-s">
      <option value="">All Roles</option>
      <option value="admin" <?= $filter==='admin'?'selected':'' ?>>Admin</option>
      <option value="staff" <?= $filter==='staff'?'selected':'' ?>>Staff</option>
      <option value="user" <?= $filter==='user'?'selected':'' ?>>Client</option>
    </select>
    <button type="submit" class="search-btn"><i class="fas fa-search"></i> Filter</button>
    <?php if ($search||$filter): ?><a href="users.php" class="btn"><i class="fas fa-times"></i> Clear</a><?php endif; ?>
  </form>

  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>User</th><th>Role</th><th>Department</th><th>Tests Done</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
      <?php
      $avBgs = ['admin'=>'linear-gradient(135deg,#c9a84c,#e8c96e)','staff'=>'linear-gradient(135deg,#1a4080,#2d6aaa)','user'=>'linear-gradient(135deg,#0d9488,#0f766e)'];
      foreach ($users as $u):
        $ini = strtoupper(substr($u['name'],0,1).(strpos($u['name'],' ')!==false?$u['name'][strpos($u['name'],' ')+1]:''));
      ?>
      <tr>
        <td>
          <div class="user-cell">
            <div class="avatar-sm" style="background:<?= $avBgs[$u['role']] ?>;<?= $u['role']==='admin'?'color:#0a1628;':'' ?>"><?= htmlspecialchars(substr($ini,0,2)) ?></div>
            <div>
              <div style="font-weight:500;"><?= htmlspecialchars($u['name']) ?></div>
              <div style="font-size:12px;color:var(--text-mid);"><?= htmlspecialchars($u['email']) ?></div>
            </div>
          </div>
        </td>
        <td><span class="badge badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
        <td><?= htmlspecialchars($u['department'] ?: '—') ?></td>
        <td><?= $u['test_count'] ?></td>
        <td>
          <span class="badge badge-<?= $u['is_active']?'active':'inactive' ?>"><?= $u['is_active']?'Active':'Inactive' ?></span>
        </td>
        <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
        <td>
          <div class="flex gap-8">
            <button class="btn btn-sm" onclick='editUser(<?= json_encode($u) ?>)' title="Edit"><i class="fas fa-pen"></i></button>
            <a href="users.php?toggle=<?= $u['id'] ?>" class="btn btn-sm" title="Toggle Active" style="<?= $u['is_active']?'':'color:#16a34a;' ?>"><i class="fas fa-<?= $u['is_active']?'ban':'check' ?>"></i></a>
            <?php if ($u['id'] != $_SESSION['user_id']): ?>
            <a href="users.php?delete=<?= $u['id'] ?>" class="btn btn-sm btn-red" onclick="return confirm('Delete user <?= htmlspecialchars($u['name']) ?>?')" title="Delete"><i class="fas fa-trash"></i></a>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($users)): ?>
      <tr><td colspan="7"><div class="empty-state"><div class="empty-icon"><i class="fas fa-users"></i></div><div class="empty-title">No users found</div></div></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

</div></div>

<!-- ADD/EDIT USER MODAL -->
<div class="modal-overlay" id="userModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="userModalTitle">Add New User</div>
      <div class="modal-close" onclick="closeModal('userModal')"><i class="fas fa-times"></i></div>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="id" id="userId">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="name" id="uName" class="form-control" placeholder="Ahmed Khan" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address *</label>
            <input type="email" name="email" id="uEmail" class="form-control" placeholder="ahmed@lab.pk" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Role *</label>
            <select name="role" id="uRole" class="form-select" required>
              <option value="staff">Lab Staff</option>
              <option value="admin">Admin</option>
              <option value="user">Client/User</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Department</label>
            <input type="text" name="department" id="uDept" class="form-control" placeholder="HV Division">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" id="uPhone" class="form-control" placeholder="+92 321 1234567">
        </div>
        <div class="form-group">
          <label class="form-label" id="passLabel">Password *</label>
          <input type="password" name="password" class="form-control" placeholder="Min 6 characters" id="uPassField">
          <div id="passHint" style="font-size:12px;color:var(--text-mid);margin-top:5px;display:none;">Leave blank to keep current password</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn" onclick="closeModal('userModal')">Cancel</button>
        <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> Save User</button>
      </div>
    </form>
  </div>
</div>

<div id="toastContainer" class="toast-container"></div>
<script src="../assets/js/dashboard.js"></script>
<script>
function editUser(u) {
  document.getElementById('userModalTitle').textContent = 'Edit User';
  document.getElementById('userId').value = u.id;
  document.getElementById('uName').value = u.name;
  document.getElementById('uEmail').value = u.email;
  document.getElementById('uRole').value = u.role;
  document.getElementById('uDept').value = u.department || '';
  document.getElementById('uPhone').value = u.phone || '';
  document.getElementById('passLabel').textContent = 'New Password';
  document.getElementById('uPassField').placeholder = 'Leave blank to keep current';
  document.getElementById('uPassField').removeAttribute('required');
  document.getElementById('passHint').style.display = 'block';
  openModal('userModal');
}
</script>
</body></html>