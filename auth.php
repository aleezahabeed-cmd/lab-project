<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once 'config.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

$action = $_POST['action'] ?? '';

/* ================= LOGIN ================= */
if ($action === 'login') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        echo json_encode(['status' => 'error', 'message' => 'Email and password are required']);
        exit;
    }

    try {
        // ❌ status removed (NOT IN YOUR DB)
        $stmt = $pdo->prepare("SELECT id, name, email, password, role FROM userentry WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid email or password']);
            exit;
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];

        echo json_encode([
            'status' => 'success',
            'message' => 'Login successful',
            'role' => $user['role'],
            'name' => $user['name']
        ]);
        exit;

    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Server error: ' . $e->getMessage()
        ]);
        exit;
    }
}

/* ================= REGISTER ================= */
elseif ($action === 'register') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = 'user';

    if ($name === '' || $email === '' || $password === '') {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email']);
        exit;
    }

    if (strlen($password) < 6) {
        echo json_encode(['status' => 'error', 'message' => 'Password too short']);
        exit;
    }

    if (!preg_match('/^[A-Za-z\s]+$/', $name)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid name']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id FROM userentry WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Email already exists']);
            exit;
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        // ❌ status removed
        $stmt = $pdo->prepare("
            INSERT INTO userentry (name, email, password, role)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([$name, $email, $hashed, $role]);

        echo json_encode([
            'status' => 'success',
            'message' => 'Account created successfully'
        ]);
        exit;

    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Server error: ' . $e->getMessage()
        ]);
        exit;
    }
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action']);