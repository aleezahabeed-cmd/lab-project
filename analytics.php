<?php
session_start();
$uid = $_SESSION['user_id'] ?? $_SESSION['client_id'] ?? null;
if (!$uid) { header('Location: signin.php'); exit; }
$active_page = 'analytics';
include 'includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Analytics — ElectroLab Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="includes/shared_styles.css">
</head>
<body>
<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1>Analytics View</h1>
      <p>Product testing trends and metrics</p>
    </div>
  </div>
  <div class="content">
    <div class="card" style="padding: 60px 40px; text-align: center; max-width: 600px; margin: 0 auto;">
      <i class="fas fa-chart-pie" style="font-size: 56px; color: var(--gold); margin-bottom: 20px;"></i>
      <h2 style="font-family: 'Playfair Display', serif; margin-bottom: 12px; color: var(--text-dark);">Analytics Dashboard</h2>
      <p style="color: var(--text-mid); font-size: 15px;">Advanced charting and analytics views are currently under development. Please check back later!</p>
    </div>
  </div>
</div>
</body>
</html>
