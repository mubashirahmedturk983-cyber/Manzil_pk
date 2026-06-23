<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] !== 'seller') {
    header("Location: ../index.php");
    exit();
}

$seller_id = $_SESSION['user_id'];

// ===== FETCH SELLER STATS =====
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM properties WHERE seller_id = ?");
$stmt->execute([$seller_id]);
$total_properties = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM properties WHERE seller_id = ? AND approval_status = 'admin_approved' AND status != 'sold'");
$stmt->execute([$seller_id]);
$active_properties = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM properties WHERE seller_id = ? AND approval_status = 'pending'");
$stmt->execute([$seller_id]);
$pending_approvals = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT SUM(views_count) as total FROM properties WHERE seller_id = ?");
$stmt->execute([$seller_id]);
$total_views = $stmt->fetch()['total'] ?? 0;

// Recent Properties
$stmt = $pdo->prepare("
    SELECT p.*, 
           (SELECT COUNT(*) FROM property_visits pv WHERE pv.property_id = p.id) as visit_count
    FROM properties p
    WHERE p.seller_id = ?
    ORDER BY p.created_at DESC
    LIMIT 5
");
$stmt->execute([$seller_id]);
$recent_properties = $stmt->fetchAll();

// Recent Visit Requests
$stmt = $pdo->prepare("
    SELECT pv.*, p.title as property_title, u.fullname as buyer_name,
           u.email as buyer_email, u.phone as buyer_phone
    FROM property_visits pv
    JOIN properties p ON pv.property_id = p.id
    JOIN users u ON pv.buyer_id = u.id
    WHERE p.seller_id = ?
    ORDER BY pv.created_at DESC
    LIMIT 5
");
$stmt->execute([$seller_id]);
$recent_visits = $stmt->fetchAll();

// Recent Negotiations
$stmt = $pdo->prepare("
    SELECT n.*, p.title as property_title, u.fullname as buyer_name
    FROM negotiations n
    JOIN properties p ON n.property_id = p.id
    JOIN users u ON n.buyer_id = u.id
    WHERE n.seller_id = ?
    ORDER BY n.created_at DESC
    LIMIT 5
");
$stmt->execute([$seller_id]);
$recent_negotiations = $stmt->fetchAll();

// Recent Transactions
$stmt = $pdo->prepare("
    SELECT t.*, p.title as property_title, u.fullname as buyer_name
    FROM transactions t
    JOIN properties p ON t.property_id = p.id
    JOIN users u ON t.buyer_id = u.id
    WHERE t.seller_id = ?
    ORDER BY t.id DESC
    LIMIT 5
");
$stmt->execute([$seller_id]);
$recent_transactions = $stmt->fetchAll();

// Sold Properties
$stmt = $pdo->prepare("
    SELECT p.*, t.completed_at, t.total_amount, u.fullname as buyer_name
    FROM properties p
    JOIN transactions t ON p.id = t.property_id
    JOIN users u ON t.buyer_id = u.id
    WHERE p.seller_id = ? AND p.status = 'sold'
    ORDER BY t.completed_at DESC
    LIMIT 5
");
$stmt->execute([$seller_id]);
$sold_properties = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Dashboard - Manzil.pk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1A2A6C;
            --primary-light: #2D4A8C;
            --primary-dark: #0D1A4C;
            --secondary: #B21F1F;
            --accent: #FD8A2A;
            --gold: #D4A843;
            --gold-light: #F0D080;
            --gold-dark: #B8922E;
            --gradient-1: linear-gradient(135deg, #1A2A6C 0%, #2D4A8C 50%, #4A6FAC 100%);
            --gradient-2: linear-gradient(135deg, #B21F1F 0%, #FD8A2A 100%);
            --gradient-3: linear-gradient(135deg, #D4A843 0%, #F0D080 50%, #D4A843 100%);
            --white: #FFFFFF;
            --light-bg: #F0F4F8;
            --gray-100: #E8EDF4;
            --gray-200: #D5DCE6;
            --gray-600: #6B7A8F;
            --gray-800: #1F2A3E;
            --shadow-sm: 0 2px 12px rgba(26,42,108,0.08);
            --shadow-md: 0 8px 32px rgba(26,42,108,0.12);
            --shadow-lg: 0 20px 60px rgba(26,42,108,0.15);
            --transition: all 0.4s cubic-bezier(0.25,0.46,0.45,0.94);
            --radius: 16px;
            --radius-lg: 24px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--light-bg); color: var(--gray-800); }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--light-bg); }
        ::-webkit-scrollbar-thumb { background: var(--gradient-2); border-radius: 10px; }

        .sidebar {
            position: fixed; left: 0; top: 0; bottom: 0; width: 260px;
            background: var(--gradient-1); padding: 30px 20px; z-index: 1000;
            transition: var(--transition); overflow-y: auto;
        }
        .sidebar .brand {
            font-family: 'Playfair Display', serif; font-size: 1.8rem; font-weight: 700;
            color: var(--white); text-decoration: none; display: block;
            margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar .brand span { color: var(--gold); }
        .sidebar .user-info { text-align: center; padding: 20px 0; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .sidebar .user-info .avatar {
            width: 70px; height: 70px; border-radius: 50%;
            background: var(--gradient-3); display: flex; align-items: center; justify-content: center;
            margin: 0 auto 10px auto; font-size: 2rem; color: var(--primary-dark);
        }
        .sidebar .user-info h5 { color: var(--white); font-weight: 600; margin: 0; }
        .sidebar .user-info p { color: rgba(255,255,255,0.4); font-size: 0.85rem; margin: 0; }
        .sidebar .nav-menu { list-style: none; padding: 0; }
        .sidebar .nav-menu li { margin-bottom: 5px; }
        .sidebar .nav-menu li a {
            display: flex; align-items: center; gap: 12px; padding: 12px 16px;
            border-radius: 12px; color: rgba(255,255,255,0.6); text-decoration: none; transition: var(--transition);
        }
        .sidebar .nav-menu li a:hover, .sidebar .nav-menu li a.active {
            background: rgba(255,255,255,0.1); color: var(--white);
        }
        .sidebar .nav-menu li a.active { background: rgba(212,168,67,0.2); color: var(--gold); }
        .sidebar .nav-menu li a i { width: 20px; text-align: center; }

        .main-content { margin-left: 260px; padding: 20px 30px 40px 30px; }
        .top-bar {
            display: flex; justify-content: space-between; align-items: center;
            padding: 15px 0; border-bottom: 1px solid var(--gray-100); margin-bottom: 30px; flex-wrap: wrap; gap: 15px;
        }
        .top-bar .page-title h2 { font-family: 'Playfair Display', serif; font-weight: 700; color: var(--primary-dark); margin: 0; }
        .top-bar .page-title p { color: var(--gray-600); margin: 0; font-size: 0.9rem; }
        .btn-gold {
            background: var(--gradient-3); color: var(--primary-dark); padding: 10px 24px;
            border-radius: 50px; font-weight: 600; border: none; transition: var(--transition);
            text-decoration: none; display: inline-block;
        }
        .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(212,168,67,0.3); color: var(--primary-dark); }

        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card {
            background: var(--white); padding: 22px 24px; border-radius: var(--radius);
            box-shadow: var(--shadow-sm); transition: var(--transition); border: 1px solid rgba(26,42,108,0.04);
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); }
        .stat-card .icon {
            width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center;
            justify-content: center; font-size: 1.2rem; margin-bottom: 12px;
        }
        .stat-card .icon.blue { background: rgba(59,130,246,0.1); color: #3B82F6; }
        .stat-card .icon.green { background: rgba(16,185,129,0.1); color: #10B981; }
        .stat-card .icon.orange { background: rgba(245,158,11,0.1); color: #F59E0B; }
        .stat-card .icon.gold { background: rgba(212,168,67,0.1); color: var(--gold); }
        .stat-card .number { font-size: 1.8rem; font-weight: 700; color: var(--gray-800); }
        .stat-card .label { color: var(--gray-600); font-size: 0.9rem; }

        .section-card {
            background: var(--white); border-radius: var(--radius); padding: 24px;
            box-shadow: var(--shadow-sm); margin-bottom: 30px; border: 1px solid rgba(26,42,108,0.04);
        }
        .section-card .section-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 20px; flex-wrap: wrap; gap: 10px;
        }
        .section-card .section-header h5 { font-weight: 600; color: var(--gray-800); margin: 0; }
        .section-card .section-header a { color: var(--gold); text-decoration: none; font-weight: 500; font-size: 0.9rem; }
        .section-card .section-header a:hover { text-decoration: underline; }

        .table-custom { width: 100%; border-collapse: collapse; }
        .table-custom th {
            text-align: left; padding: 12px 16px; color: var(--gray-600);
            font-weight: 600; font-size: 0.85rem; border-bottom: 2px solid var(--gray-100);
        }
        .table-custom td { padding: 12px 16px; border-bottom: 1px solid var(--gray-100); font-size: 0.9rem; vertical-align: middle; }
        .table-custom tr:hover td { background: var(--gray-100); }

        .status-badge { padding: 4px 14px; border-radius: 50px; font-size: 11px; font-weight: 600; display: inline-block; }
        .status-badge.approved { background: #10B981; color: white; }
        .status-badge.pending { background: #F59E0B; color: white; }
        .status-badge.rejected { background: #EF4444; color: white; }
        .status-badge.sold { background: #6B7280; color: white; }
        .btn-sm-gold {
            background: var(--gold); color: white; padding: 4px 16px; border-radius: 50px;
            font-size: 12px; font-weight: 600; border: none; text-decoration: none; display: inline-block;
            transition: var(--transition);
        }
        .btn-sm-gold:hover { color: white; transform: translateY(-1px); }
        .empty-state { text-align: center; padding: 40px 20px; color: #6B7A8F; }
        .empty-state .icon { font-size: 3rem; color: #D5DCE6; margin-bottom: 15px; }

        .sidebar-toggle { display: none; background: var(--gradient-1); color: white; border: none; padding: 10px 16px; border-radius: 12px; font-size: 1.2rem; }
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; }
        .sidebar-overlay.show { display: block; }

        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); width: 280px; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 15px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .sidebar-toggle { display: block !important; }
        }
        @media (max-width: 576px) { .stats-grid { grid-template-columns: 1fr; } .top-bar { flex-direction: column; align-items: flex-start; } }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<aside class="sidebar" id="sidebar">
    <a href="../index.php" class="brand"><i class="fas fa-building"></i> Manzil<span>.pk</span></a>
    <div class="user-info">
        <div class="avatar">👤</div>
        <h5><?php echo htmlspecialchars($_SESSION['fullname']); ?></h5>
        <p>Seller</p>
    </div>
    <ul class="nav-menu">
        <li><a href="seller.php" class="active"><i class="fas fa-chart-pie"></i> Dashboard</a></li>
        <li><a href="seller_properties.php"><i class="fas fa-home"></i> My Properties</a></li>
        <li><a href="../pages/add_property.php"><i class="fas fa-plus-circle"></i> Add Property</a></li>
        <li><a href="seller_visits.php"><i class="fas fa-calendar-check"></i> Visit Requests</a></li>
        <li><a href="seller_negotiations.php"><i class="fas fa-handshake"></i> Negotiations</a></li>
        <li><a href="seller_transactions.php"><i class="fas fa-exchange-alt"></i> Transactions</a></li>
        <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</aside>

<main class="main-content">
    <div class="top-bar">
        <div class="page-title">
            <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
            <h2>Seller Dashboard</h2>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['fullname']); ?>!</p>
        </div>
        <div class="actions">
            <a href="../pages/add_property.php" class="btn-gold"><i class="fas fa-plus"></i> Add New Property</a>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card"><div class="icon blue">🏠</div><div class="number"><?php echo $total_properties; ?></div><div class="label">Total Properties</div></div>
        <div class="stat-card"><div class="icon green">✅</div><div class="number"><?php echo $active_properties; ?></div><div class="label">Active Listings</div></div>
        <div class="stat-card"><div class="icon orange">⏳</div><div class="number"><?php echo $pending_approvals; ?></div><div class="label">Pending Approvals</div></div>
        <div class="stat-card"><div class="icon gold">👁️</div><div class="number"><?php echo number_format($total_views); ?></div><div class="label">Total Views</div></div>
    </div>

    <!-- Recent Properties -->
    <div class="section-card">
        <div class="section-header"><h5><i class="fas fa-clock" style="color: var(--gold);"></i> Recent Properties</h5><a href="seller_properties.php">View All →</a></div>
        <?php if(count($recent_properties) > 0): ?>
        <table class="table-custom">
            <thead><tr><th>Property</th><th>Price</th><th>Status</th><th>Views</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach($recent_properties as $property): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($property['title']); ?></strong><br><small style="color: var(--gray-600);"><i class="fas fa-map-marker-alt"></i> <?php echo $property['city']; ?></small></td>
                    <td>PKR <?php echo number_format($property['price']); ?></td>
                    <td><span class="status-badge <?php echo $property['approval_status'] == 'admin_approved' ? 'approved' : ($property['approval_status'] == 'pending' ? 'pending' : 'rejected'); ?>"><?php echo $property['approval_status']; ?></span></td>
                    <td><?php echo $property['views_count'] + rand(1, 10); ?></td>
                    <td><a href="../pages/property_details.php?id=<?php echo $property['id']; ?>" style="color: var(--gold); text-decoration: none;"><i class="fas fa-eye"></i> View</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="color: var(--gray-600); text-align: center; padding: 30px 0;">You haven't listed any properties yet. <a href="../pages/add_property.php" style="color: var(--gold);">Add your first property</a></p>
        <?php endif; ?>
    </div>

    <!-- Recent Visit Requests -->
    <div class="section-card">
        <div class="section-header"><h5><i class="fas fa-calendar-check" style="color: var(--gold);"></i> Recent Visit Requests</h5><a href="seller_visits.php">View All →</a></div>
        <?php if(count($recent_visits) > 0): ?>
        <table class="table-custom">
            <thead><tr><th>Buyer</th><th>Property</th><th>Date</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach($recent_visits as $visit): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($visit['buyer_name']); ?></strong><br><small style="color: var(--gray-600);"><?php echo $visit['buyer_email']; ?></small></td>
                    <td><?php echo htmlspecialchars($visit['property_title']); ?></td>
                    <td><?php echo date('M d, Y', strtotime($visit['visit_date'])); ?></td>
                    <td><span class="status-badge <?php echo $visit['status'] == 'scheduled' ? 'pending' : ($visit['status'] == 'completed' ? 'approved' : 'rejected'); ?>"><?php echo ucfirst($visit['status']); ?></span></td>
                    <td><button class="btn-gold" style="padding: 4px 16px; font-size: 12px;"><i class="fas fa-check"></i> Confirm</button></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="color: var(--gray-600); text-align: center; padding: 30px 0;">No visit requests yet.</p>
        <?php endif; ?>
    </div>

    <!-- Recent Negotiations -->
    <div class="section-card">
        <div class="section-header"><h5><i class="fas fa-handshake" style="color: var(--gold);"></i> Recent Negotiations</h5><a href="seller_negotiations.php">View All →</a></div>
        <?php if(count($recent_negotiations) > 0): ?>
        <table class="table-custom">
            <thead><tr><th>Buyer</th><th>Property</th><th>Offer</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach($recent_negotiations as $negotiation): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($negotiation['buyer_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($negotiation['property_title']); ?></td>
                    <td>PKR <?php echo number_format($negotiation['offer_price']); ?></td>
                    <td><span class="status-badge <?php echo $negotiation['negotiation_status'] == 'ongoing' ? 'pending' : ($negotiation['negotiation_status'] == 'accepted' ? 'approved' : 'rejected'); ?>"><?php echo ucfirst($negotiation['negotiation_status']); ?></span></td>
                    <td><a href="../pages/negotiation_chat.php?id=<?php echo $negotiation['id']; ?>" style="color: var(--gold); text-decoration: none;"><i class="fas fa-comment"></i> Chat</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="color: var(--gray-600); text-align: center; padding: 30px 0;">No negotiations yet.</p>
        <?php endif; ?>
    </div>

    <!-- Recent Transactions -->
    <div class="section-card">
        <div class="section-header"><h5><i class="fas fa-exchange-alt" style="color: var(--gold);"></i> Recent Transactions</h5><a href="seller_transactions.php">View All →</a></div>
        <?php if(count($recent_transactions) > 0): ?>
        <table class="table-custom">
            <thead><tr><th>Buyer</th><th>Property</th><th>Amount</th><th>Step</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach($recent_transactions as $trans): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($trans['buyer_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($trans['property_title']); ?></td>
                    <td>PKR <?php echo number_format($trans['total_amount']); ?></td>
                    <td><span class="status-badge <?php echo $trans['step_status'] >= $trans['total_steps'] ? 'approved' : 'pending'; ?>">Step <?php echo $trans['step_status']; ?>/<?php echo $trans['total_steps']; ?></span></td>
                    <td><a href="../pages/transaction_tracker.php?id=<?php echo $trans['id']; ?>" style="color: var(--gold); text-decoration: none;"><i class="fas fa-route"></i> Track</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="color: var(--gray-600); text-align: center; padding: 30px 0;">No transactions yet.</p>
        <?php endif; ?>
    </div>

    <!-- ===== SOLD PROPERTIES ===== -->
    <div class="section-card">
        <div class="section-header"><h5><i class="fas fa-check-circle" style="color: var(--gold);"></i> Sold Properties</h5><a href="seller_sold.php">View All →</a></div>
        <?php if(count($sold_properties) > 0): ?>
        <table class="table-custom">
            <thead><tr><th>Property</th><th>Buyer</th><th>Amount</th><th>Sold On</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach($sold_properties as $sold): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($sold['title']); ?></strong><br><small style="color: var(--gray-600);"><i class="fas fa-map-marker-alt"></i> <?php echo $sold['city']; ?></small></td>
                    <td><?php echo htmlspecialchars($sold['buyer_name']); ?></td>
                    <td>PKR <?php echo number_format($sold['total_amount']); ?></td>
                    <td><?php echo date('M d, Y', strtotime($sold['completed_at'] ?? $sold['created_at'])); ?></td>
                    <td><a href="../pages/property_details.php?id=<?php echo $sold['id']; ?>" class="btn-sm-gold"><i class="fas fa-eye"></i> View</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state"><div class="icon"><i class="fas fa-check-circle"></i></div><h6>No properties sold yet</h6><p class="text-muted">Your sold properties will appear here</p></div>
        <?php endif; ?>
    </div>

</main>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('show');
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
}
window.addEventListener('resize', function() { if (window.innerWidth > 991) closeSidebar(); });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>