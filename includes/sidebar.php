<?php
// includes/sidebar.php
// Usage: include 'includes/sidebar.php'; (set $active_page before including)
// $active_page: 'dashboard' | 'my_products' | 'test_records' | 'search' | 'reports' | 'analytics' | 'profile' | 'notifications' | 'support'

if (session_status() === PHP_SESSION_NONE) session_start();

// Get user info from session (set by signin page)
$s_name    = $_SESSION['user_name']    ?? $_SESSION['client_name']    ?? 'User';
$s_company = $_SESSION['user_company'] ?? $_SESSION['client_company'] ?? 'N/A';

// Generate initials
$parts    = explode(' ', trim($s_name));
$initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));

function nav_active($page, $current) {
    return $page === $current ? 'class="nav-item active"' : 'class="nav-item"';
}
$ap = $active_page ?? 'dashboard';
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">⚡</div>
    <div class="logo-txt">
      <span>ElectroLab Pro</span>
      <span>Client Portal</span>
    </div>
  </div>

  <div class="user-info-card">
    <div class="user-ava"><?= htmlspecialchars($initials) ?></div>
    <div class="user-meta">
      <span><?= htmlspecialchars($s_name) ?></span>
      <span><?= htmlspecialchars($s_company) ?></span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section">My Portal</div>
    <a <?= nav_active('dashboard',$ap) ?> href="user-dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
    <a <?= nav_active('my_products',$ap) ?> href="my_products.php"><i class="fas fa-box"></i> My Products <span class="readonly-tag">read only</span></a>
    <a <?= nav_active('test_records',$ap) ?> href="test_records.php"><i class="fas fa-list-alt"></i> Test Records <span class="readonly-tag">read only</span></a>
    <a <?= nav_active('search',$ap) ?> href="search.php"><i class="fas fa-search"></i> Search Records</a>

    <div class="nav-section">Reports</div>
    <a <?= nav_active('reports',$ap) ?> href="reports.php"><i class="fas fa-file-pdf"></i> Download Reports</a>
    <a <?= nav_active('analytics',$ap) ?> href="analytics.php"><i class="fas fa-chart-pie"></i> Analytics View</a>

    <div class="nav-section">Account</div>
    <a <?= nav_active('profile',$ap) ?> href="profile.php"><i class="fas fa-user-circle"></i> My Profile</a>
    <a <?= nav_active('notifications',$ap) ?> href="notifications.php"><i class="fas fa-bell"></i> Notifications</a>
    <a <?= nav_active('support',$ap) ?> href="support.php"><i class="fas fa-life-ring"></i> Support</a>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
  </div>
</aside>