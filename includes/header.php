<!DOCTYPE html>
<html lang="ur">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manzil.pk - ہر منزل کی تلاش ایک جگہ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <span class="text-gold">Manzil</span>.pk
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="pages/property_listing.php">Properties</a></li>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <!-- Dashboard -->
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard/<?php echo $_SESSION['role']; ?>.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        
                        <!-- Notification Bell -->
                        <?php 
                        require_once 'includes/notification_functions.php';
                        $unread_count = getUnreadCount($pdo, $_SESSION['user_id']);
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
                                    <a href="php/mark_all_read.php" class="text-decoration-none" style="font-size: 12px; color: #D4A843;">
                                        Mark all as read
                                    </a>
                                    <?php endif; ?>
                                </li>
                                
                                <?php 
                                $recent_notifications = getRecentNotifications($pdo, $_SESSION['user_id'], 5);
                                if(count($recent_notifications) > 0): 
                                ?>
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
                                        <a href="dashboard/notifications.php" class="text-decoration-none" style="color: #D4A843; font-size: 0.85rem; font-weight: 500;">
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
                        
                        <!-- Logout -->
                        <li class="nav-item">
                            <a class="nav-link btn-gold px-3" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    <?php else: ?>
                        <!-- Login / Register for non-logged in users -->
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link btn-gold px-3" href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>