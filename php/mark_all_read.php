<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/notification_functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

markAllAsRead($pdo, $_SESSION['user_id']);

// Redirect back
if (isset($_SERVER['HTTP_REFERER'])) {
    header("Location: " . $_SERVER['HTTP_REFERER']);
} else {
    header("Location: ../dashboard/notifications.php");
}
exit();
?>