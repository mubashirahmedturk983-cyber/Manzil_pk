<?php
/**
 * Notification Functions
 * All notification related helper functions
 */

// ===== CREATE NOTIFICATION =====
function createNotification($pdo, $user_id, $message, $type = 'info', $link = null) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, message, type, link, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$user_id, $message, $type, $link]);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Notification Error: " . $e->getMessage());
        return false;
    }
}

// ===== GET UNREAD COUNT =====
function getUnreadCount($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetch()['total'];
}

// ===== GET RECENT NOTIFICATIONS =====
function getRecentNotifications($pdo, $user_id, $limit = 10) {
    $stmt = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

// ===== GET ALL NOTIFICATIONS =====
function getAllNotifications($pdo, $user_id) {
    $stmt = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// ===== MARK AS READ =====
function markAsRead($pdo, $notification_id, $user_id) {
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET is_read = 1, read_at = NOW() 
        WHERE id = ? AND user_id = ?
    ");
    return $stmt->execute([$notification_id, $user_id]);
}

// ===== MARK ALL AS READ =====
function markAllAsRead($pdo, $user_id) {
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET is_read = 1, read_at = NOW() 
        WHERE user_id = ? AND is_read = 0
    ");
    return $stmt->execute([$user_id]);
}

// ===== DELETE NOTIFICATION =====
function deleteNotification($pdo, $notification_id, $user_id) {
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    return $stmt->execute([$notification_id, $user_id]);
}

// ===== NOTIFICATION TYPES =====
function getNotificationIcon($type) {
    switch($type) {
        case 'success': return 'fa-check-circle';
        case 'warning': return 'fa-exclamation-triangle';
        case 'danger': return 'fa-times-circle';
        default: return 'fa-info-circle';
    }
}

function getNotificationColor($type) {
    switch($type) {
        case 'success': return '#10B981';
        case 'warning': return '#F59E0B';
        case 'danger': return '#EF4444';
        default: return '#3B82F6';
    }
}

// ===== NOTIFICATION MESSAGES =====
function getNotificationMessages() {
    return [
        'property_listed' => 'Your property has been listed successfully!',
        'property_approved' => 'Your property has been approved by admin!',
        'property_rejected' => 'Your property has been rejected. Please check details.',
        'visit_requested' => 'A buyer has requested a visit to your property.',
        'visit_confirmed' => 'Your visit has been confirmed!',
        'negotiation_started' => 'A buyer has started negotiation on your property.',
        'offer_made' => 'An offer has been made on your property.',
        'offer_accepted' => 'Your offer has been accepted! 🎉',
        'offer_rejected' => 'Your offer has been rejected.',
        'transaction_step' => 'Transaction step completed!',
        'transaction_complete' => 'Transaction completed successfully! 🎉',
        'wishlist_added' => 'Property added to wishlist!',
    ];
}
?>