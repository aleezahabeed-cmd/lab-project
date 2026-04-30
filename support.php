<?php
session_start();
$uid = $_SESSION['user_id'] ?? $_SESSION['client_id'] ?? null;
if (!$uid) { header('Location: signin.php'); exit; }
$active_page = 'support';
include 'includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Support — ElectroLab Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="includes/shared_styles.css">
</head>
<body>
<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1>Support</h1>
      <p>Contact our lab team</p>
    </div>
  </div>
  <div class="content">
    <div class="card" style="padding: 40px; max-width: 600px; margin: 0 auto;">
      <h2 style="font-family: 'Playfair Display', serif; margin-bottom: 12px; font-size: 24px; color: var(--text-dark);">Need Assistance?</h2>
      <p style="color: var(--text-mid); margin-bottom: 32px; font-size: 15px; line-height: 1.6;">For test re-runs, additional tests, or any queries regarding your product testing records, please get in touch with our technical support team.</p>
      
      <div style="display: flex; flex-direction: column; gap: 20px;">
        <div style="display: flex; align-items: center; gap: 16px; padding: 16px; background: var(--off-white); border: 1px solid var(--light-gray); border-radius: 12px;">
          <div style="width: 48px; height: 48px; background: rgba(13,148,136,0.1); color: var(--teal); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px;">
            <i class="fas fa-envelope"></i>
          </div>
          <div>
            <div style="font-size: 13px; color: var(--text-mid); font-weight: 500; margin-bottom: 4px;">Email Support</div>
            <div style="font-size: 15px; color: var(--text-dark); font-weight: 600;">support@electrolabpro.pk</div>
          </div>
        </div>

        <div style="display: flex; align-items: center; gap: 16px; padding: 16px; background: var(--off-white); border: 1px solid var(--light-gray); border-radius: 12px;">
          <div style="width: 48px; height: 48px; background: rgba(59,130,246,0.1); color: #3b82f6; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px;">
            <i class="fas fa-phone-alt"></i>
          </div>
          <div>
            <div style="font-size: 13px; color: var(--text-mid); font-weight: 500; margin-bottom: 4px;">Call Us</div>
            <div style="font-size: 15px; color: var(--text-dark); font-weight: 600;">+92 300 123 4567</div>
          </div>
        </div>
      </div>
      
    </div>
  </div>
</div>
</body>
</html>
