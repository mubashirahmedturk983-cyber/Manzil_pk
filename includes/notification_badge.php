<?php
// Include this in navbar where you want notification bell
if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/notification_functions.php';
    $unread_count = getUnreadCount($pdo, $_SESSION['user_id']);
    $recent_notifications = getRecentNotifications($pdo, $_SESSION['user_id'], 5);
?>
<li class="nav-item dropdown">
    <a class="nav-link position-relative" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fas fa-bell" style="font-size: 1.2rem;"></i>
        <?php if($unread_count > 0): ?>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 10px;">
            <?php echo $unread_count; ?>
            <span class="visually-hidden">unread notifications</span>
        </span>
        <?php endif; ?>
    </a>
    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown" style="width: 380px; max-height: 450px; overflow-y: auto; padding: 0;">
        <li class="dropdown-header d-flex justify-content-between align-items-center" style="padding: 12px 16px; background: #f8f9fa; border-bottom: 1px solid #e9ecef;">
            <span style="font-weight: 600;">Notifications</span>
            <?php if($unread_count > 0): ?>
            <a href="../php/mark_all_read.php" class="text-decoration-none" style="font-size: 12px; color: var(--gold);">
                Mark all as read
            </a>
            <?php endif; ?>
        </li>
        
        <?php if(count($recent_notifications) > 0): ?>
            <?php foreach($recent_notifications as $notif): ?>
            <li>
                <a href="<?php echo $notif['link'] ?? '#'; ?>" class="dropdown-item d-flex align-items-start gap-3" style="padding: 12px 16px; border-bottom: 1px solid #f1f3f5; <?php echo $notif['is_read'] ? '' : 'background: rgba(212, 168, 67, 0.05);'; ?>">
                    <div style="width: 36px; height: 36px; border-radius: 50%; background: <?php echo getNotificationColor($notif['type']); ?>20; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i class="fas <?php echo getNotificationIcon($notif['type']); ?>" style="color: <?php echo getNotificationColor($notif['type']); ?>;"></i>
                    </div>
                    <div style="flex: 1;">
                        <div style="font-size: 0.9rem; <?php echo $notif['is_read'] ? '' : 'font-weight: 600;'; ?>">
                            <?php echo htmlspecialchars($notif['message']); ?>
                        </div>
                        <div style="font-size: 0.7rem; color: #6B7A8F; margin-top: 2px;">
                            <?php echo timeAgo(strtotime($notif['created_at'])); ?>
                        </div>
                    </div>
                    <?php if(!$notif['is_read']): ?>
                    <div style="width: 8px; height: 8px; border-radius: 50%; background: #D4A843; flex-shrink: 0; margin-top: 5px;"></div>
                    <?php endif; ?>
                </a>
            </li>
            <?php endforeach; ?>
            
            <li class="dropdown-footer text-center" style="padding: 10px; border-top: 1px solid #e9ecef;">
                <a href="../dashboard/notifications.php" class="text-decoration-none" style="color: var(--gold); font-size: 0.85rem; font-weight: 500;">
                    View All Notifications →
                </a>
            </li>
        <?php else: ?>
            <li style="text-align: center; padding: 30px 20px; color: #6B7A8F;">
                <i class="fas fa-bell-slash" style="font-size: 2rem; display: block; margin-bottom: 10px; opacity: 0.3;"></i>
                <span style="font-size: 0.9rem;">No notifications yet</span>
            </li>
        <?php endif; ?>
    </ul>
</li>

<script>
// ===== AUTO REFRESH NOTIFICATIONS =====
setInterval(function() {
    fetch('../php/get_notification_count.php')
        .then(response => response.json())
        .then(data => {
            if (data.count > 0) {
                // Update badge
                const badge = document.querySelector('#notificationDropdown + .dropdown-menu .badge');
                // Or reload page if needed
            }
        })
        .catch(error => console.error('Error:', error));
}, 30000); // Every 30 seconds
</script>

<?php
}
?>

<?php
// ===== HELPER: TIME AGO FUNCTION =====
function timeAgo($timestamp) {
    $diff = time() - $timestamp;
    
    if ($diff < 60) return $diff . ' seconds ago';
    if ($diff < 3600) return round($diff / 60) . ' minutes ago';
    if ($diff < 86400) return round($diff / 3600) . ' hours ago';
    if ($diff < 604800) return round($diff / 86400) . ' days ago';
    if ($diff < 2592000) return round($diff / 604800) . ' weeks ago';
    if ($diff < 31536000) return round($diff / 2592000) . ' months ago';
    return round($diff / 31536000) . ' years ago';
}
?>