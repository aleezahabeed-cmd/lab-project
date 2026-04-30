<?php
session_start();
$uid = $_SESSION['user_id'] ?? $_SESSION['client_id'] ?? null;
if (!$uid) { header('Location: signin.php'); exit; }

require_once 'config/config.php';
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$uid]);
$user = $stmt->fetch();

$active_page = 'profile';
include 'includes/sidebar.php';

$s_name    = $_SESSION['user_name']    ?? $_SESSION['client_name']    ?? 'User';
$parts    = explode(' ', trim($s_name));
$initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile — ElectroLab Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="includes/shared_styles.css">
</head>
<body>
<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1>My Profile</h1>
      <p>Manage your account settings</p>
    </div>
  </div>
  <div class="content">
    <div class="card" style="padding: 40px; max-width: 600px; margin: 0 auto;">
      <div style="display:flex; align-items:center; gap: 24px; margin-bottom: 32px; padding-bottom: 24px; border-bottom: 1px solid var(--light-gray);">
        <div style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--gold), var(--gold-light)); color: var(--navy); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 700; font-family: 'Playfair Display', serif;">
          <?= htmlspecialchars($initials) ?>
        </div>
        <div>
          <h2 style="font-family: 'Playfair Display', serif; margin: 0 0 6px; font-size: 24px; color: var(--text-dark);"><?= htmlspecialchars($user['name'] ?? 'User') ?></h2>
          <span class="badge badge-pass" style="background: rgba(13,148,136,0.1); color: var(--teal); border: none; font-size: 13px;"><?= ucfirst(htmlspecialchars($user['role'] ?? 'Client')) ?></span>
        </div>
      </div>
      
      <div style="margin-bottom: 24px;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-mid); margin-bottom: 8px;">Email Address</label>
        <div style="padding: 14px 16px; background: var(--off-white); border: 1px solid var(--light-gray); border-radius: 10px; font-size: 15px; color: var(--text-dark);">
          <?= htmlspecialchars($user['email'] ?? 'Not set') ?>
        </div>
      </div>

      <div style="margin-bottom: 24px;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text-mid); margin-bottom: 8px;">Account Created</label>
        <div style="padding: 14px 16px; background: var(--off-white); border: 1px solid var(--light-gray); border-radius: 10px; font-size: 15px; color: var(--text-dark);">
          <?= htmlspecialchars(isset($user['created_at']) ? date('d M Y, h:i A', strtotime($user['created_at'])) : 'Unknown') ?>
        </div>
      </div>

    </div>
  </div>
</div>
</body>
</html>
