<?php
session_start();
$uid = $_SESSION['user_id'] ?? $_SESSION['client_id'] ?? null;
if (!$uid) { header('Location: signin.php'); exit; }

require_once 'config/config.php';

$test_id = trim($_GET['test_id'] ?? '');
if (!$test_id) { header('Location: test_records.php'); exit; }

$stmt = $conn->prepare(
    "SELECT tr.*, tt.name AS testing_type, p.name AS product_name, p.code AS product_code,
            p.revision, p.manufacturing_no
       FROM testing_records tr
  LEFT JOIN products p ON tr.product_id = p.product_id
  LEFT JOIN testing_types tt ON tr.testing_type_id = tt.id
      WHERE tr.test_id = ?"
);
$stmt->execute([$test_id]);
$rec = $stmt->fetch();
if (!$rec) { header('Location: test_records.php'); exit; }

$filename = 'TestRecord_' . $test_id . '_' . date('Ymd') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');

$out = fopen('php://output', 'w');
fputcsv($out, ['Field', 'Value']);
fputcsv($out, ['Test ID',        $rec['test_id']]);
fputcsv($out, ['Product ID',     $rec['product_id']]);
fputcsv($out, ['Product Name',   $rec['product_name']   ?? 'N/A']);
fputcsv($out, ['Product Code',   $rec['product_code']   ?? 'N/A']);
fputcsv($out, ['Revision No',    $rec['revision']       ?? 'N/A']);
fputcsv($out, ['Manufacturing No', $rec['manufacturing_no'] ?? 'N/A']);
fputcsv($out, ['Testing Type',   $rec['testing_type']]);
fputcsv($out, ['Result',         $rec['result']]);
fputcsv($out, ['Tested By',      $rec['tested_by']      ?? '']);
fputcsv($out, ['Date',           date('d M Y', strtotime($rec['test_date']))]);
fputcsv($out, ['Remarks',        $rec['remarks']        ?? '']);
fclose($out);
exit;
