<?php
session_start();
$uid = $_SESSION['user_id'] ?? $_SESSION['client_id'] ?? null;
if (!$uid) { header('Location: signin.php'); exit; }
$active_page = 'reports';
include 'includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports — ElectroLab Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="includes/shared_styles.css">
</head>
<body>
<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1>Reports</h1>
      <p>Download your testing reports</p>
    </div>
  </div>
  <div class="content">
    <div class="card" style="padding: 60px 40px; text-align: center; max-width: 600px; margin: 0 auto;">
      <i class="fas fa-file-pdf" style="font-size: 56px; color: var(--teal); margin-bottom: 20px;"></i>
      <h2 style="font-family: 'Playfair Display', serif; margin-bottom: 12px; color: var(--text-dark);">Export Data</h2>
      <p style="color: var(--text-mid); margin-bottom: 30px; font-size: 15px;">Download all your historical testing records as a CSV spreadsheet for offline analysis.</p>
      <a href="export_records.php" class="btn btn-teal" style="padding: 14px 28px; font-size: 15px;"><i class="fas fa-download"></i> Download All Records</a>
    </div>
  </div>
</div>
</body>
</html>
