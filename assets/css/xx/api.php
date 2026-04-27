<?php
require_once 'config/db.php';
requireLogin();
header('Content-Type: application/json');
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$db = getDB();

switch ($action) {

  case 'mark_notif_read':
    $id = (int)($_GET['id'] ?? 0);
    $uid = (int)$_SESSION['user_id'];
    $db->query("UPDATE notifications SET is_read=1 WHERE id=$id");
    echo json_encode(['success' => true]);
    break;

  case 'mark_all_read':
    $uid = (int)$_SESSION['user_id'];
    $role = $db->real_escape_string($_SESSION['role']);
    $db->query("UPDATE notifications SET is_read=1 WHERE user_id=$uid OR role_target='all' OR role_target='$role'");
    echo json_encode(['success' => true]);
    break;

  case 'get_notif_count':
    $uid = (int)$_SESSION['user_id'];
    $role = $db->real_escape_string($_SESSION['role']);
    $res = $db->query("SELECT COUNT(*) as c FROM notifications WHERE (user_id=$uid OR role_target='all' OR role_target='$role') AND is_read=0");
    $row = $res->fetch_assoc();
    echo json_encode(['count' => $row['c']]);
    break;

  case 'check_product_id':
    $pid = $db->real_escape_string($_GET['product_id'] ?? '');
    $res = $db->query("SELECT name, code FROM products WHERE product_id='$pid'");
    $row = $res->fetch_assoc();
    echo json_encode($row ?: ['error' => 'Product not found']);
    break;

  default:
    echo json_encode(['error' => 'Unknown action']);
}
?>