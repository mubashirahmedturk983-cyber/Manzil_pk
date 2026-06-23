<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/notification_functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Handle actions
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action == 'read' && isset($_GET['id'])) {
    markAsRead($pdo, (int)$_GET['id'], $user_id);
    header("Location: notifications.php");
    exit();
}

if ($action == 'read_all') {
    markAllAsRead($pdo, $user_id);
    header("Location: notifications.php");
    exit();
}

if ($action == 'delete' && isset($_GET['id'])) {
    deleteNotification($pdo, (int)$_GET['id'], $user_id);
    header("Location: notifications.php");
    exit();
}

// Get all notifications
$notifications = getAllNotifications($pdo, $user_id);
$unread_count = getUnreadCount($pdo, $user_id);

// Group by date
$grouped = [];
foreach ($notifications as $notif) {
    $date = date('Y-m-d', strtotime($notif['created_at']));
    if (!isset($grouped[$date])) {
        $grouped[$date] = [];
    }
    $grouped[$date][] = $notif;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Manzil.pk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1A2A6C;
            --gold: #D4A843;
            --light-bg: #F0F4F8;
            --shadow-sm: 0 2px 12px rgba(26,42,108,0.08);
            --shadow-md: 0 8px 32px rgba(26,42,108,0.12);
            --radius: 16px;
            --transition: all 0.3s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--light-bg);
            color: #1F2A3E;
        }
        .navbar-custom {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(20px);
            padding: 12px 0;
            box-shadow: 0 2px 30px rgba(26,42,108,0.08);
            border-bottom: 1px solid rgba(212,168,67,0.1);
        }
        .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1.8rem;
            color: var(--primary);
        }
        .navbar-brand span { color: var(--gold); }
        .navbar-brand i { color: var(--gold); }
        .nav-link {
            color: #6B7A8F !important;
            font-weight: 500;
            padding: 8px 20px !important;
        }
        .nav-link:hover { color: var(--primary) !important; }
        .btn-outline-primary-custom {
            background: transparent;
            color: var(--primary);
            padding: 10px 30px;
            border-radius: 50px;
            font-weight: 600;
            border: 2px solid var(--primary);
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        .btn-outline-primary-custom:hover { background: var(--primary); color: white; }
        .btn-gold {
            background: var(--gold);
            color: white;
            padding: 10px 30px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }
        .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(212,168,67,0.3); color: white; }
        .text-gold { color: var(--gold); }
        .dashboard-section { padding: 100px 0 60px 0; }
        .section-card {
            background: white;
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 30px;
            border: 1px solid rgba(26,42,108,0.04);
        }
        .section-card .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .section-card .section-header h5 {
            font-weight: 600;
            color: #1F2A3E;
            margin: 0;
        }
        .notification-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 16px 20px;
            border-bottom: 1px solid #E8EDF4;
            transition: var(--transition);
            cursor: pointer;
            border-radius: 8px;
            margin: 2px 0;
        }
        .notification-item:hover {
            background: #F8F9FA;
        }
        .notification-item.unread {
            background: rgba(212, 168, 67, 0.04);
            border-left: 3px solid var(--gold);
        }
        .notification-item .icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 1.1rem;
        }
        .notification-item .content {
            flex: 1;
        }
        .notification-item .content .message {
            font-size: 0.95rem;
        }
        .notification-item .content .message.unread-text {
            font-weight: 600;
        }
        .notification-item .content .time {
            font-size: 0.75rem;
            color: #6B7A8F;
            margin-top: 3px;
        }
        .notification-item .actions {
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }
        .notification-item .actions .btn-sm {
            padding: 4px 10px;
            font-size: 11px;
            border-radius: 50px;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6B7A8F;
        }
        .empty-state .icon { font-size: 4rem; color: #D5DCE6; margin-bottom: 15px; }
        .date-divider {
            padding: 10px 20px 5px 20px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #6B7A8F;
            background: #F8F9FA;
            border-bottom: 1px solid #E8EDF4;
        }
        .badge-unread {
            background: #D4A843;
            color: white;
            font-size: 11px;
            padding: 2px 10px;
            border-radius: 50px;
        }
        @media (max-width: 576px) {
            .notification-item { flex-wrap: wrap; }
            .notification-item .actions { margin-left: auto; }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom fixed-top">
    <div class="container">
        <a class="navbar-brand" href="../index.php"><i class="fas fa-building"></i> Manzil<span>.pk</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="../index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="../pages/property_listing.php">Properties</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo $user_role; ?>.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="notifications.php">Notifications</a></li>
                <li class="nav-item"><a class="btn btn-outline-primary-custom" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<section class="dashboard-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="section-card">
                    <div class="section-header">
                        <h5>
                            <i class="fas fa-bell text-gold"></i> Notifications
                            <?php if($unread_count > 0): ?>
                            <span class="badge-unread"><?php echo $unread_count; ?> unread</span>
                            <?php endif; ?>
                        </h5>
                        <div>
                            <?php if($unread_count > 0): ?>
                            <a href="notifications.php?action=read_all" class="btn-sm-gold" style="padding: 6px 16px; font-size: 12px; border-radius: 50px; background: var(--gold); color: white; text-decoration: none; display: inline-block;">
                                <i class="fas fa-check-double"></i> Mark All Read
                            </a>
                            <?php endif; ?>
                            <a href="<?php echo $user_role; ?>.php" class="btn-outline-primary-custom" style="padding: 6px 16px; font-size: 12px; border-radius: 50px; border: 2px solid var(--primary); color: var(--primary); text-decoration: none; display: inline-block;">
                                <i class="fas fa-arrow-left"></i> Back
                            </a>
                        </div>
                    </div>

                    <?php if(count($notifications) > 0): ?>
                        <?php foreach($grouped as $date => $items): ?>
                            <div class="date-divider">
                                <?php 
                                if($date == date('Y-m-d')) echo 'Today';
                                elseif($date == date('Y-m-d', strtotime('-1 day'))) echo 'Yesterday';
                                else echo date('l, F j, Y', strtotime($date));
                                ?>
                            </div>
                            <?php foreach($items as $notif): ?>
                            <div class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>" 
                                 onclick="window.location.href='notifications.php?action=read&id=<?php echo $notif['id']; ?>'">
                                <div class="icon" style="background: <?php echo getNotificationColor($notif['type']); ?>20;">
                                    <i class="fas <?php echo getNotificationIcon($notif['type']); ?>" style="color: <?php echo getNotificationColor($notif['type']); ?>;"></i>
                                </div>
                                <div class="content">
                                    <div class="message <?php echo $notif['is_read'] ? '' : 'unread-text'; ?>">
                                        <?php echo htmlspecialchars($notif['message']); ?>
                                    </div>
                                    <div class="time">
                                        <i class="far fa-clock"></i> <?php echo date('h:i A', strtotime($notif['created_at'])); ?>
                                    </div>
                                </div>
                                <div class="actions">
                                    <?php if(!$notif['is_read']): ?>
                                    <a href="notifications.php?action=read&id=<?php echo $notif['id']; ?>" class="btn-sm-gold" style="padding: 4px 12px; font-size: 10px; border-radius: 50px; background: var(--gold); color: white; text-decoration: none; display: inline-block;" onclick="event.stopPropagation();">
                                        <i class="fas fa-check"></i>
                                    </a>
                                    <?php endif; ?>
                                    <a href="notifications.php?action=delete&id=<?php echo $notif['id']; ?>" class="btn-sm-danger" style="padding: 4px 12px; font-size: 10px; border-radius: 50px; background: #EF4444; color: white; text-decoration: none; display: inline-block;" onclick="event.stopPropagation(); return confirm('Delete this notification?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="icon"><i class="fas fa-bell-slash"></i></div>
                            <h6>No notifications yet</h6>
                            <p class="text-muted">You'll see notifications here when something happens</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<footer style="background: #0D1A4C; padding: 20px 0;">
    <div class="container">
        <p style="color: rgba(255,255,255,0.2); font-size: 0.85rem; text-align: center; margin: 0;">
            &copy; 2025 Manzil.pk — All Rights Reserved.
        </p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>