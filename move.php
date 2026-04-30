<?php
$files = [
    'includes/dashboard.php' => 'user-dashboard.php',
    'includes/test_records.php' => 'test_records.php',
    'includes/my_products.php' => 'my_products.php',
    'includes/export_records.php' => 'export_records.php',
    'includes/export_single.php' => 'export_single.php',
    'includes/test_detail.php' => 'test_detail.php',
    'includes/search.php' => 'search.php',
    'includes/profile.php' => 'profile.php'
];

foreach ($files as $src => $dest) {
    if (file_exists($src)) {
        if (file_exists($dest)) {
            unlink($dest);
        }
        rename($src, $dest);
    }
}
echo "Done";
