<?php
session_start();
$uid = $_SESSION['user_id'] ?? $_SESSION['client_id'] ?? null;
if (!$uid) { header('Location: signin.php'); exit; }

require_once 'config/config.php';

$month  = isset($_GET['month'])  ? (int)$_GET['month']  : null;
$year   = isset($_GET['year'])   ? (int)$_GET['year']   : null;
$result = isset($_GET['result']) ? $_GET['result']       : null;

// Build query
$where  = [];
$params = [];

if ($month && $year) {
    $where[]  = "MONTH(tr.test_date) = ?";
    $params[] = $month;
    $where[]  = "YEAR(tr.test_date) = ?";
    $params[] = $year;
}
if ($result === 'Pass' || $result === 'Fail') {
    $where[]  = "tr.result = ?";
    $params[] = $result;
}
$sql = "SELECT tr.test_id,
               tr.product_id,
               p.name AS product_name,
               p.code AS product_code,
               tt.name AS testing_type,
               tr.result,
               tr.remarks,
               tr.tested_by,
               tr.test_date
        FROM testing_records tr
        LEFT JOIN products p ON tr.product_id = p.product_id
        LEFT JOIN testing_types tt ON tr.testing_type_id = tt.id"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . " ORDER BY tr.test_date DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Build filename
if ($month && $year) {
    $label = date('F_Y', mktime(0,0,0,$month,1,$year));
} elseif ($result) {
    $label = $result . '_Records';
} else {
    $label = 'All_Records';
}
$filename = 'ElectroLab_' . $label . '_' . date('Ymd') . '.csv';

// Output CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');

// Header row
fputcsv($out, ['Test ID','Product ID','Product Name','Product Code','Testing Type','Result','Remarks','Tested By','Date']);
foreach ($rows as $row) {
    fputcsv($out, [
        $row['test_id'],
        $row['product_id'],
        $row['product_name'] ?? 'N/A',
        $row['product_code'] ?? 'N/A',
        $row['testing_type'] ?? 'N/A',
        $row['result'],
        $row['remarks'] ?? '',
        $row['tested_by'] ?? '',
        date('d M Y', strtotime($row['test_date'])),
    ]);
}

fclose($out);
exit;
