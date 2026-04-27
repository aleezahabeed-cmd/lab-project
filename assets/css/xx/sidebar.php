<?php
// includes/sidebar.php
// Usage: include with $role set, $activePage set
$role = $_SESSION['role'] ?? 'user';
$name = $_SESSION['name'] ?? 'User';
$dept = $_SESSION['department'] ?? '';
$initials = strtoupper(implode('', array_map(fn($w) => $w[0], explode(' ', trim($name)))));
$initials = substr($initials, 0, 2);

$avatarBg = match($role) {
    'admin' => 'linear-gradient(135deg,#c9a84c,#e8c96e)',
    'staff' => 'linear-gradient(135deg,#1a4080,#2d6aaa)',
    default => 'linear-gradient(135deg,#0d9488,#0f766e)',
};
$roleLabel = match($role) {
    'admin' => 'Administrator',
    'staff' => 'Lab Staff',
    default => 'Client',
};
$portalLabel = match($role) {
    'admin' => 'Admin Panel',
    'staff' => 'Staff Portal',
    default => 'Client Portal',
};
$base = match($role) {
    'admin' => '../admin/',
    'staff' => '../staff/',
    default => '../user/',
};
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">⚡</div>
    <div class="logo-txt">
      <div class="name">ElectroLab Pro</div>
      <div class="sub"><?= $portalLabel ?></div>
    </div>
  </div>

  <div class="user-badge">
    <div class="user-ava" style="background:<?= $avatarBg ?>;<?= $role==='admin'?'color:#0a1628;':'' ?>"><?= $initials ?></div>
    <div class="user-info">
      <div class="uname"><?= htmlspecialchars($name) ?></div>
      <div class="urole"><?= $roleLabel ?><?= $dept ? " · $dept" : '' ?></div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <?php if ($role === 'admin'): ?>
      <div class="nav-section">Overview</div>
      <a class="nav-item <?= ($activePage??'')==='dashboard'?'active':'' ?>" href="<?= $base ?>dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
      <div class="nav-section">Management</div>
      <a class="nav-item <?= ($activePage??'')==='products'?'active':'' ?>" href="<?= $base ?>products.php"><i class="fas fa-box"></i> Manage Products</a>
      <a class="nav-item <?= ($activePage??'')==='test-types'?'active':'' ?>" href="<?= $base ?>test_types.php"><i class="fas fa-vials"></i> Testing Types</a>
      <a class="nav-item <?= ($activePage??'')==='users'?'active':'' ?>" href="<?= $base ?>users.php"><i class="fas fa-users"></i> Manage Users</a>
      <a class="nav-item <?= ($activePage??'')==='records'?'active':'' ?>" href="<?= $base ?>records.php"><i class="fas fa-list-alt"></i> All Records</a>
      <div class="nav-section">Reports</div>
      <a class="nav-item <?= ($activePage??'')==='reports'?'active':'' ?>" href="<?= $base ?>reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
      <a class="nav-item <?= ($activePage??'')==='logs'?'active':'' ?>" href="<?= $base ?>logs.php"><i class="fas fa-history"></i> Activity Logs</a>
      <div class="nav-section">Account</div>
      <a class="nav-item <?= ($activePage??'')==='profile'?'active':'' ?>" href="<?= $base ?>profile.php"><i class="fas fa-user-circle"></i> My Profile</a>
      <a class="nav-item notif-link" href="<?= $base ?>notifications.php"><i class="fas fa-bell"></i> Notifications <span class="nav-badge nb-red notif-count" id="notifCount" style="display:none">0</span></a>

    <?php elseif ($role === 'staff'): ?>
      <div class="nav-section">Main</div>
      <a class="nav-item <?= ($activePage??'')==='dashboard'?'active':'' ?>" href="<?= $base ?>dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
      <a class="nav-item <?= ($activePage??'')==='products'?'active':'' ?>" href="<?= $base ?>products.php"><i class="fas fa-box"></i> Products</a>
      <a class="nav-item <?= ($activePage??'')==='add-record'?'active':'' ?>" href="<?= $base ?>add_record.php"><i class="fas fa-flask"></i> Add Test Record</a>
      <a class="nav-item <?= ($activePage??'')==='records'?'active':'' ?>" href="<?= $base ?>records.php"><i class="fas fa-list-alt"></i> Testing Records</a>
      <div class="nav-section">Search</div>
      <a class="nav-item <?= ($activePage??'')==='search'?'active':'' ?>" href="<?= $base ?>search.php"><i class="fas fa-search"></i> Advanced Search</a>
      <div class="nav-section">Account</div>
      <a class="nav-item <?= ($activePage??'')==='profile'?'active':'' ?>" href="<?= $base ?>profile.php"><i class="fas fa-user-circle"></i> My Profile</a>
      <a class="nav-item notif-link" href="<?= $base ?>notifications.php"><i class="fas fa-bell"></i> Notifications <span class="nav-badge nb-red notif-count" id="notifCount" style="display:none">0</span></a>

    <?php else: ?>
      <div class="nav-section">My Portal</div>
      <a class="nav-item <?= ($activePage??'')==='dashboard'?'active':'' ?>" href="<?= $base ?>dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
      <a class="nav-item <?= ($activePage??'')==='records'?'active':'' ?>" href="<?= $base ?>records.php"><i class="fas fa-list-alt"></i> My Test Records</a>
      <a class="nav-item <?= ($activePage??'')==='search'?'active':'' ?>" href="<?= $base ?>search.php"><i class="fas fa-search"></i> Search Records</a>
      <div class="nav-section">Account</div>
      <a class="nav-item <?= ($activePage??'')==='profile'?'active':'' ?>" href="<?= $base ?>profile.php"><i class="fas fa-user-circle"></i> My Profile</a>
      <a class="nav-item notif-link" href="<?= $base ?>notifications.php"><i class="fas fa-bell"></i> Notifications <span class="nav-badge nb-red notif-count" id="notifCount" style="display:none">0</span></a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <button class="logout-btn" onclick="confirmLogout()">
      <i class="fas fa-sign-out-alt"></i> Sign Out
    </button>
  </div>
</aside>