<?php
// includes/topbar.php
$role = $_SESSION['role'] ?? 'user';
$name = $_SESSION['name'] ?? 'User';
$uid = $_SESSION['user_id'] ?? 0;
$initials = strtoupper(implode('', array_map(fn($w) => $w[0], explode(' ', trim($name)))));
$initials = substr($initials, 0, 2);
$avatarBg = match($role) {
    'admin' => 'linear-gradient(135deg,#c9a84c,#e8c96e)',
    'staff' => 'linear-gradient(135deg,#1a4080,#2d6aaa)',
    default => 'linear-gradient(135deg,#0d9488,#0f766e)',
};
$notifications = getUnreadNotifications($uid, $role);
$notifCount = count($notifications);
$base = match($role) { 'admin' => '../admin/', 'staff' => '../staff/', default => '../user/' };
?>
<div class="topbar">
  <div class="page-title">
    <h1><?= $pageTitle ?? 'Dashboard' ?></h1>
    <p><?= $pageSubtitle ?? date('l, d M Y') ?></p>
  </div>
  <div class="topbar-right">
    <div class="topbar-chip"><i class="fas fa-calendar-alt" style="color:var(--gold);"></i><?= date('D, d M Y') ?></div>

    <!-- Notification Button -->
    <div style="position:relative;">
      <div class="topbar-btn" id="notifBtn" onclick="toggleDropdown('notifDrop')">
        <i class="fas fa-bell"></i>
        <?php if ($notifCount > 0): ?>
        <span class="notif-dot"></span>
        <?php endif; ?>
      </div>
      <div class="notif-dropdown" id="notifDrop">
        <div class="notif-header">
          <span>Notifications <?php if ($notifCount > 0): ?><span style="background:#ef4444;color:white;font-size:10px;padding:2px 7px;border-radius:10px;margin-left:6px;"><?= $notifCount ?></span><?php endif; ?></span>
          <a href="<?= $base ?>notifications.php">View All</a>
        </div>
        <?php if (empty($notifications)): ?>
        <div style="padding:24px;text-align:center;color:var(--text-mid);font-size:13px;">
          <i class="fas fa-bell-slash" style="font-size:28px;color:var(--light-gray);margin-bottom:8px;display:block;"></i>
          No new notifications
        </div>
        <?php else: ?>
        <?php foreach (array_slice($notifications, 0, 5) as $n):
          $nIcon = match($n['type']) { 'success'=>'fa-check-circle', 'warning'=>'fa-exclamation-triangle', 'danger'=>'fa-times-circle', default=>'fa-info-circle' };
          $nColor = match($n['type']) { 'success'=>'var(--green)', 'warning'=>'#f59e0b', 'danger'=>'var(--red)', default=>'var(--blue)' };
          $nBg = match($n['type']) { 'success'=>'var(--green-bg)', 'warning'=>'rgba(245,158,11,0.1)', 'danger'=>'var(--red-bg)', default=>'var(--blue-bg)' };
        ?>
        <div class="notif-item" onclick="markRead(<?= $n['id'] ?>)">
          <div class="notif-icon" style="background:<?= $nBg ?>;color:<?= $nColor ?>;"><i class="fas <?= $nIcon ?>"></i></div>
          <div class="notif-content">
            <div class="ntitle"><?= htmlspecialchars($n['title']) ?></div>
            <div class="nmsg"><?= htmlspecialchars(substr($n['message'],0,70)) ?>...</div>
            <div class="ntime"><?= timeAgo($n['created_at']) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Profile Button -->
    <div style="position:relative;">
      <div class="topbar-btn" id="profileBtn" onclick="toggleDropdown('profileDrop')">
        <i class="fas fa-user-circle"></i>
      </div>
      <div class="profile-dropdown" id="profileDrop">
        <div class="pd-header">
          <div class="pd-ava" style="background:<?= $avatarBg ?>;<?= $role==='admin'?'color:#0a1628;':'' ?>"><?= $initials ?></div>
          <div class="pd-name"><?= htmlspecialchars($name) ?></div>
          <div class="pd-role"><?= ucfirst($role) ?> · <?= htmlspecialchars($_SESSION['email'] ?? '') ?></div>
        </div>
        <a class="pd-item" href="<?= $base ?>profile.php"><i class="fas fa-user-cog"></i> Edit Profile</a>
        <div class="pd-divider"></div>
        <a class="pd-item logout" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
      </div>
    </div>
  </div>
</div>

<script>
// Update sidebar notification count
document.querySelectorAll('.notif-count').forEach(el => {
  const c = <?= $notifCount ?>;
  if (c > 0) { el.textContent = c; el.style.display = 'inline-flex'; }
});
</script>