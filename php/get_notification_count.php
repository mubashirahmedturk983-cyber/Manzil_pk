<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/notification_functions.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['count' => 0]);
    exit();
}

$count = getUnreadCount($pdo, $_SESSION['user_id']);
echo json_encode(['count' => $count]);
?>