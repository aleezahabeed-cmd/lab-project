<?php
// ─── Database Configuration ───────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Change to your MySQL username
define('DB_PASS', '');            // Change to your MySQL password
define('DB_NAME', 'electrolab_pro');
define('BASE_URL', 'http://localhost/electrolab/');

// ─── Connect to Database ──────────────────
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

// ─── Session Start ────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── Auth Check Functions ─────────────────
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: ' . BASE_URL . 'index.php?error=unauthorized');
        exit;
    }
}

function requireAnyRole($roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], $roles)) {
        header('Location: ' . BASE_URL . 'index.php?error=unauthorized');
        exit;
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function currentUser() {
    return $_SESSION ?? [];
}

// ─── Helper Functions ─────────────────────
function generateProductId() {
    $db = getDB();
    do {
        $id = (string)rand(1000000000, 9999999999);
        $res = $db->query("SELECT id FROM products WHERE product_id='$id'");
    } while ($res->num_rows > 0);
    return $id;
}

function generateTestId() {
    $db = getDB();
    do {
        $id = (string)rand(100000000000, 999999999999);
        $res = $db->query("SELECT id FROM testing_records WHERE test_id='$id'");
    } while ($res->num_rows > 0);
    return $id;
}

function logActivity($action, $description = '') {
    if (!isset($_SESSION['user_id'])) return;
    $db = getDB();
    $uid = (int)$_SESSION['user_id'];
    $uname = $db->real_escape_string($_SESSION['name'] ?? 'Unknown');
    $action = $db->real_escape_string($action);
    $description = $db->real_escape_string($description);
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $db->query("INSERT INTO activity_logs (user_id, user_name, action, description, ip_address) VALUES ($uid, '$uname', '$action', '$description', '$ip')");
}

function addNotification($title, $message, $type = 'info', $role_target = 'all', $user_id = null) {
    $db = getDB();
    $title = $db->real_escape_string($title);
    $message = $db->real_escape_string($message);
    $uid = $user_id ? (int)$user_id : 'NULL';
    $db->query("INSERT INTO notifications (user_id, role_target, title, message, type) VALUES ($uid, '$role_target', '$title', '$message', '$type')");
}

function getUnreadNotifications($user_id, $role) {
    $db = getDB();
    $uid = (int)$user_id;
    $role = $db->real_escape_string($role);
    $res = $db->query("SELECT * FROM notifications WHERE (user_id=$uid OR role_target='all' OR role_target='$role') AND is_read=0 ORDER BY created_at DESC LIMIT 10");
    return $res->fetch_all(MYSQLI_ASSOC);
}

function sanitize($data) {
    $db = getDB();
    return $db->real_escape_string(htmlspecialchars(trim($data)));
}

function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->d > 0) return $diff->d . 'd ago';
    if ($diff->h > 0) return $diff->h . 'h ago';
    if ($diff->i > 0) return $diff->i . 'm ago';
    return 'Just now';
}
?>