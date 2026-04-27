<?php
require_once 'config/db.php';
if (isset($_SESSION['user_id'])) {
    logActivity('Logout', 'User logged out');
}
session_destroy();
header('Location: index.php?success=You+have+been+signed+out+successfully');
exit;
?>