<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// ===== FETCH STATS =====

// Total Users
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$total_users = $stmt->fetch()['total'];

// Total Properties
$stmt = $pdo->query("SELECT COUNT(*) as total FROM properties");
$total_properties = $stmt->fetch()['total'];

// Pending Properties
$stmt = $pdo->query("SELECT COUNT(*) as total FROM properties WHERE approval_status = 'pending'");
$pending_properties = $stmt->fetch()['total'];

// Total Societies
$stmt = $pdo->query("SELECT COUNT(*) as total FROM societies");
$total_societies = $stmt->fetch()['total'];

// ===== TOTAL REVENUE (COMMISSION ONLY) =====
$stmt = $pdo->query("
    SELECT SUM(commission_amount) as total 
    FROM transactions 
    WHERE payment_status = 'completed' AND commission_amount > 0
");
$total_revenue = $stmt->fetch()['total'] ?? 0;

// Total Views
$stmt = $pdo->query("SELECT SUM(views_count) as total FROM properties");
$total_views = $stmt->fetch()['total'] ?? 0;

// Completed Transactions
$stmt = $pdo->query("SELECT COUNT(*) as total FROM transactions WHERE step_status >= total_steps");
$completed_transactions = $stmt->fetch()['total'] ?? 0;

// ===== COMMISSION BREAKDOWN =====
$stmt = $pdo->query("
    SELECT 
        SUM(CASE WHEN transaction_type = 'buy' THEN commission_amount ELSE 0 END) as buy_commission,
        SUM(CASE WHEN transaction_type = 'rent' THEN commission_amount ELSE 0 END) as rent_commission,
        COUNT(*) as total_transactions
    FROM transactions 
    WHERE payment_status = 'completed'
");
$commission_breakdown = $stmt->fetch();

// ===== PROPERTY TYPE COMMISSION =====
$stmt = $pdo->query("
    SELECT 
        p.property_type,
        COUNT(*) as count,
        SUM(t.commission_amount) as total_commission
    FROM transactions t
    JOIN properties p ON t.property_id = p.id
    WHERE t.payment_status = 'completed'
    GROUP BY p.property_type
");
$property_commission = $stmt->fetchAll();

// ===== FETCH PENDING PROPERTIES =====
$stmt = $pdo->prepare("
    SELECT p.*, u.fullname as seller_name, u.email as seller_email
    FROM properties p
    JOIN users u ON p.seller_id = u.id
    WHERE p.approval_status = 'pending'
    ORDER BY p.created_at DESC
    LIMIT 10
");
$stmt->execute();
$pending_props = $stmt->fetchAll();

// ===== FETCH RECENT PROPERTIES =====
$stmt = $pdo->prepare("
    SELECT p.*, u.fullname as seller_name
    FROM properties p
    JOIN users u ON p.seller_id = u.id
    ORDER BY p.created_at DESC
    LIMIT 5
");
$stmt->execute();
$recent_properties = $stmt->fetchAll();

// ===== FETCH RECENT USERS =====
$stmt = $pdo->prepare("
    SELECT * FROM users 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute();
$recent_users = $stmt->fetchAll();

// ===== FETCH RECENT TRANSACTIONS =====
$stmt = $pdo->prepare("
    SELECT t.*, p.title as property_title, 
           buyer.fullname as buyer_name, seller.fullname as seller_name,
           t.commission_amount
    FROM transactions t
    JOIN properties p ON t.property_id = p.id
    JOIN users buyer ON t.buyer_id = buyer.id
    JOIN users seller ON t.seller_id = seller.id
    ORDER BY t.created_at DESC
    LIMIT 5
");
$stmt->execute();
$recent_transactions = $stmt->fetchAll();

// ===== HANDLE APPROVE/REJECT =====
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $property_id = (int)$_GET['id'];
    
    if ($action == 'approve') {
        $stmt = $pdo->prepare("UPDATE properties SET approval_status = 'admin_approved' WHERE id = ?");
        $stmt->execute([$property_id]);
        
        $stmt = $pdo->prepare("
            INSERT INTO admin_logs (admin_id, action, target_table, target_id, created_at)
            VALUES (?, 'approved', 'properties', ?, NOW())
        ");
        $stmt->execute([$_SESSION['user_id'], $property_id]);
        
        $_SESSION['admin_message'] = "✅ Property approved successfully!";
    } elseif ($action == 'reject') {
        $stmt = $pdo->prepare("UPDATE properties SET approval_status = 'rejected' WHERE id = ?");
        $stmt->execute([$property_id]);
        
        $stmt = $pdo->prepare("
            INSERT INTO admin_logs (admin_id, action, target_table, target_id, created_at)
            VALUES (?, 'rejected', 'properties', ?, NOW())
        ");
        $stmt->execute([$_SESSION['user_id'], $property_id]);
        
        $_SESSION['admin_message'] = "❌ Property rejected!";
    }
    
    header("Location: admin.php");
    exit();
}

// ===== HANDLE USER ACTION =====
if (isset($_GET['user_action']) && isset($_GET['user_id'])) {
    $user_action = $_GET['user_action'];
    $user_id = (int)$_GET['user_id'];
    
    if ($user_action == 'activate') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
        $stmt->execute([$user_id]);
        $_SESSION['admin_message'] = "✅ User activated!";
    } elseif ($user_action == 'suspend') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
        $stmt->execute([$user_id]);
        $_SESSION['admin_message'] = "⚠️ User suspended!";
    }
    
    header("Location: admin.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Manzil.pk</title>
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
            --shadow-sm: 0 2px 12px rgba(26, 42, 108, 0.08);
            --shadow-md: 0 8px 32px rgba(26, 42, 108, 0.12);
            --shadow-lg: 0 20px 60px rgba(26, 42, 108, 0.15);
            --transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            --radius: 16px;
            --radius-lg: 24px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--light-bg);
            color: var(--gray-800);
        }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--light-bg); }
        ::-webkit-scrollbar-thumb { background: var(--gradient-2); border-radius: 10px; }

        .navbar-custom {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 12px 0;
            box-shadow: 0 2px 30px rgba(26, 42, 108, 0.08);
            border-bottom: 1px solid rgba(212, 168, 67, 0.1);
        }
        .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1.8rem;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .navbar-brand i {
            background: var(--gradient-2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .nav-link {
            color: var(--gray-600) !important;
            font-weight: 500;
            padding: 8px 20px !important;
            transition: var(--transition);
            position: relative;
        }
        .nav-link:hover { color: var(--primary) !important; }
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 3px;
            background: var(--gradient-2);
            transition: var(--transition);
            transform: translateX(-50%);
            border-radius: 10px;
        }
        .nav-link:hover::after { width: 60%; }

        .btn-outline-primary-custom {
            background: transparent;
            color: var(--primary);
            padding: 10px 30px;
            border-radius: 50px;
            font-weight: 600;
            border: 2px solid var(--primary);
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
        }
        .btn-outline-primary-custom:hover {
            background: var(--gradient-1);
            color: white;
        }
        .btn-gold {
            background: var(--gradient-3);
            color: var(--primary-dark);
            padding: 10px 30px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
        }
        .btn-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(212, 168, 67, 0.3);
            color: var(--primary-dark);
        }
        .text-gold { color: var(--gold); }

        .dashboard-section { padding: 100px 0 60px 0; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 18px 16px;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid rgba(26, 42, 108, 0.04);
            text-align: center;
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); }
        .stat-card .number { font-size: 1.6rem; font-weight: 700; color: var(--primary); }
        .stat-card .label { color: var(--gray-600); font-size: 0.7rem; margin: 0; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-card .icon { font-size: 1.3rem; color: var(--gold); display: block; margin-bottom: 3px; }

        .section-card {
            background: white;
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 30px;
            border: 1px solid rgba(26, 42, 108, 0.04);
        }
        .section-card .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .section-card .section-header h5 { font-weight: 600; color: var(--gray-800); margin: 0; }
        .section-card .section-header a { color: var(--gold); text-decoration: none; font-weight: 500; font-size: 0.9rem; }
        .section-card .section-header a:hover { text-decoration: underline; }

        .table-custom { width: 100%; border-collapse: collapse; }
        .table-custom th {
            text-align: left;
            padding: 12px 16px;
            color: var(--gray-600);
            font-weight: 600;
            font-size: 0.85rem;
            border-bottom: 2px solid var(--gray-100);
        }
        .table-custom td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--gray-100);
            font-size: 0.9rem;
            vertical-align: middle;
        }
        .table-custom tr:hover td { background: var(--gray-100); }

        .status-badge {
            padding: 4px 14px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        .status-badge.approved { background: #10B981; color: white; }
        .status-badge.pending { background: #F59E0B; color: white; }
        .status-badge.rejected { background: #EF4444; color: white; }
        .status-badge.active { background: #10B981; color: white; }
        .status-badge.suspended { background: #EF4444; color: white; }
        .status-badge.inactive { background: #6B7280; color: white; }
        .status-badge.completed { background: #10B981; color: white; }
        .status-badge.in-progress { background: #F59E0B; color: white; }

        .btn-sm-gold {
            background: var(--gradient-3);
            color: var(--primary-dark);
            padding: 4px 16px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            border: none;
            text-decoration: none;
            display: inline-block;
            transition: var(--transition);
        }
        .btn-sm-gold:hover { transform: translateY(-1px); color: var(--primary-dark); }
        .btn-sm-success {
            background: #10B981;
            color: white;
            padding: 4px 16px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            border: none;
            text-decoration: none;
            display: inline-block;
            transition: var(--transition);
        }
        .btn-sm-success:hover { background: #059669; color: white; }
        .btn-sm-danger {
            background: #EF4444;
            color: white;
            padding: 4px 16px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            border: none;
            text-decoration: none;
            display: inline-block;
            transition: var(--transition);
        }
        .btn-sm-danger:hover { background: #DC2626; color: white; }
        .btn-sm-warning {
            background: #F59E0B;
            color: white;
            padding: 4px 16px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            border: none;
            text-decoration: none;
            display: inline-block;
            transition: var(--transition);
        }
        .btn-sm-warning:hover { background: #D97706; color: white; }

        .empty-state { text-align: center; padding: 30px 20px; color: var(--gray-600); }
        .empty-state .icon { font-size: 2.5rem; color: var(--gray-200); margin-bottom: 10px; }
        .alert-custom {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        .alert-custom.success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #10B981;
        }
        .alert-custom.error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #EF4444;
        }

        .commission-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-top: 15px;
        }
        .commission-card {
            background: var(--light-bg);
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            border-left: 4px solid var(--gold);
        }
        .commission-card .number { font-size: 1.3rem; font-weight: 700; color: var(--primary); }
        .commission-card .label { font-size: 0.75rem; color: var(--gray-600); }

        @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(4, 1fr); } }
        @media (max-width: 768px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } .commission-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 576px) { .stats-grid { grid-template-columns: 1fr; } .commission-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom fixed-top">
    <div class="container">
        <a class="navbar-brand" href="../index.php">
            <i class="fas fa-building"></i> Manzil<span>.pk</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="../index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="../pages/property_listing.php">Properties</a></li>
                <li class="nav-item"><a class="nav-link active" href="admin.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="admin_reports.php"><i class="fas fa-chart-line"></i> Reports</a></li>
                <li class="nav-item"><a class="btn btn-outline-primary-custom" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<section class="dashboard-section">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 style="font-family: 'Playfair Display', serif; font-weight: 700; color: var(--primary-dark);">
                    <i class="fas fa-tachometer-alt text-gold"></i> Admin Dashboard
                </h4>
                <p class="text-muted">Welcome back, <?php echo htmlspecialchars($_SESSION['fullname']); ?>!</p>
            </div>
            <a href="admin_reports.php" class="btn-gold"><i class="fas fa-chart-line"></i> View Reports</a>
        </div>

        <?php if(isset($_SESSION['admin_message'])): ?>
            <div class="alert-custom success"><?php echo $_SESSION['admin_message']; unset($_SESSION['admin_message']); ?></div>
        <?php endif; ?>

        <!-- STATS -->
        <div class="stats-grid">
            <div class="stat-card"><span class="icon"><i class="fas fa-users"></i></span><div class="number"><?php echo $total_users; ?></div><div class="label">Total Users</div></div>
            <div class="stat-card"><span class="icon"><i class="fas fa-home"></i></span><div class="number"><?php echo $total_properties; ?></div><div class="label">Properties</div></div>
            <div class="stat-card"><span class="icon"><i class="fas fa-clock"></i></span><div class="number"><?php echo $pending_properties; ?></div><div class="label">Pending</div></div>
            <div class="stat-card"><span class="icon"><i class="fas fa-city"></i></span><div class="number"><?php echo $total_societies; ?></div><div class="label">Societies</div></div>
            <div class="stat-card"><span class="icon"><i class="fas fa-exchange-alt"></i></span><div class="number"><?php echo $completed_transactions; ?></div><div class="label">Completed</div></div>
            <div class="stat-card"><span class="icon"><i class="fas fa-eye"></i></span><div class="number"><?php echo number_format($total_views); ?></div><div class="label">Total Views</div></div>
            <div class="stat-card"><span class="icon"><i class="fas fa-coins"></i></span><div class="number">PKR <?php echo number_format($total_revenue); ?></div><div class="label">Commission</div></div>
        </div>

        <!-- COMMISSION BREAKDOWN -->
        <div class="section-card">
            <div class="section-header">
                <h5><i class="fas fa-coins text-gold"></i> Commission Breakdown</h5>
            </div>
            <div class="commission-grid">
                <div class="commission-card" style="border-left-color: #10B981;">
                    <div class="number">PKR <?php echo number_format($commission_breakdown['buy_commission'] ?? 0); ?></div>
                    <div class="label">Buy Commission</div>
                </div>
                <div class="commission-card" style="border-left-color: #3B82F6;">
                    <div class="number">PKR <?php echo number_format($commission_breakdown['rent_commission'] ?? 0); ?></div>
                    <div class="label">Rent Commission</div>
                </div>
                <div class="commission-card" style="border-left-color: #F59E0B;">
                    <div class="number"><?php echo $commission_breakdown['total_transactions'] ?? 0; ?></div>
                    <div class="label">Total Transactions</div>
                </div>
                <div class="commission-card" style="border-left-color: var(--gold);">
                    <div class="number">PKR <?php echo number_format($total_revenue); ?></div>
                    <div class="label">Total Commission</div>
                </div>
            </div>
            
            <?php if(count($property_commission) > 0): ?>
            <div class="table-responsive mt-3">
                <table class="table-custom">
                    <thead><tr><th>Property Type</th><th>Transactions</th><th>Total Commission</th></tr></thead>
                    <tbody>
                        <?php foreach($property_commission as $pc): ?>
                        <tr>
                            <td><strong><?php echo ucfirst($pc['property_type']); ?></strong></td>
                            <td><?php echo $pc['count']; ?></td>
                            <td>PKR <?php echo number_format($pc['total_commission']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- PENDING PROPERTIES -->
        <div class="section-card">
            <div class="section-header">
                <h5><i class="fas fa-clock text-gold"></i> Pending Properties (<?php echo count($pending_props); ?>)</h5>
                <a href="admin_properties.php?status=pending">View All →</a>
            </div>
            <?php if(count($pending_props) > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead><tr><th>Property</th><th>Seller</th><th>Price</th><th>Date</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach($pending_props as $prop): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($prop['title']); ?></strong><br><small class="text-muted"><i class="fas fa-map-marker-alt text-gold"></i> <?php echo $prop['city']; ?></small></td>
                                <td><?php echo htmlspecialchars($prop['seller_name']); ?><br><small class="text-muted"><?php echo $prop['seller_email']; ?></small></td>
                                <td>PKR <?php echo number_format($prop['price']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($prop['created_at'])); ?></td>
                                <td>
                                    <a href="admin.php?action=approve&id=<?php echo $prop['id']; ?>" class="btn-sm-success" onclick="return confirm('Approve this property?')"><i class="fas fa-check"></i> Approve</a>
                                    <a href="admin.php?action=reject&id=<?php echo $prop['id']; ?>" class="btn-sm-danger" onclick="return confirm('Reject this property?')"><i class="fas fa-times"></i> Reject</a>
                                    <a href="../pages/property_details.php?id=<?php echo $prop['id']; ?>" class="btn-sm-gold"><i class="fas fa-eye"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state"><div class="icon"><i class="fas fa-check-circle" style="color: #10B981;"></i></div><h6>All caught up!</h6><p class="text-muted">No pending properties to review.</p></div>
            <?php endif; ?>
        </div>

        <!-- RECENT PROPERTIES -->
        <div class="section-card">
            <div class="section-header"><h5><i class="fas fa-list text-gold"></i> Recent Properties</h5><a href="admin_properties.php">View All →</a></div>
            <?php if(count($recent_properties) > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead><tr><th>Property</th><th>Seller</th><th>Price</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php foreach($recent_properties as $prop): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($prop['title']); ?></strong><br><small class="text-muted"><i class="fas fa-map-marker-alt text-gold"></i> <?php echo $prop['city']; ?></small></td>
                                <td><?php echo htmlspecialchars($prop['seller_name']); ?></td>
                                <td>PKR <?php echo number_format($prop['price']); ?></td>
                                <td><span class="status-badge <?php echo $prop['approval_status'] == 'admin_approved' ? 'approved' : ($prop['approval_status'] == 'pending' ? 'pending' : 'rejected'); ?>"><?php echo ucfirst($prop['approval_status']); ?></span></td>
                                <td><a href="../pages/property_details.php?id=<?php echo $prop['id']; ?>" class="btn-sm-gold"><i class="fas fa-eye"></i> View</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state"><div class="icon"><i class="fas fa-home"></i></div><h6>No properties yet</h6></div>
            <?php endif; ?>
        </div>

        <!-- RECENT TRANSACTIONS -->
        <div class="section-card">
            <div class="section-header"><h5><i class="fas fa-exchange-alt text-gold"></i> Recent Transactions</h5><a href="admin_reports.php">View All →</a></div>
            <?php if(count($recent_transactions) > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead><tr><th>Property</th><th>Buyer</th><th>Seller</th><th>Amount</th><th>Commission</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach($recent_transactions as $trans): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($trans['property_title']); ?></td>
                                <td><?php echo htmlspecialchars($trans['buyer_name']); ?></td>
                                <td><?php echo htmlspecialchars($trans['seller_name']); ?></td>
                                <td>PKR <?php echo number_format($trans['total_amount']); ?></td>
                                <td>PKR <?php echo number_format($trans['commission_amount'] ?? 0); ?></td>
                                <td><span class="status-badge <?php echo $trans['step_status'] >= $trans['total_steps'] ? 'completed' : 'in-progress'; ?>"><?php echo $trans['step_status'] >= $trans['total_steps'] ? 'Completed' : 'In Progress'; ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state"><div class="icon"><i class="fas fa-exchange-alt"></i></div><h6>No transactions yet</h6></div>
            <?php endif; ?>
        </div>

        <!-- RECENT USERS -->
        <div class="section-card">
            <div class="section-header"><h5><i class="fas fa-users text-gold"></i> Recent Users</h5><a href="admin_users.php">View All →</a></div>
            <?php if(count($recent_users) > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach($recent_users as $user): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($user['fullname']); ?></strong></td>
                                <td><?php echo $user['email']; ?></td>
                                <td><span class="status-badge <?php echo $user['role'] == 'admin' ? 'approved' : ($user['role'] == 'seller' ? 'pending' : 'active'); ?>"><?php echo ucfirst($user['role']); ?></span></td>
                                <td><span class="status-badge <?php echo $user['status']; ?>"><?php echo ucfirst($user['status']); ?></span></td>
                                <td>
                                    <?php if($user['role'] != 'admin'): ?>
                                        <?php if($user['status'] == 'active'): ?>
                                            <a href="admin.php?user_action=suspend&user_id=<?php echo $user['id']; ?>" class="btn-sm-danger" onclick="return confirm('Suspend this user?')"><i class="fas fa-ban"></i> Suspend</a>
                                        <?php else: ?>
                                            <a href="admin.php?user_action=activate&user_id=<?php echo $user['id']; ?>" class="btn-sm-success" onclick="return confirm('Activate this user?')"><i class="fas fa-check"></i> Activate</a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Admin</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state"><div class="icon"><i class="fas fa-users"></i></div><h6>No users yet</h6></div>
            <?php endif; ?>
        </div>

    </div>
</section>

<footer style="background: var(--primary-dark); padding: 30px 0;">
    <div class="container">
        <p style="color: rgba(255,255,255,0.2); font-size: 0.85rem; text-align: center; margin: 0;">
            &copy; 2025 Manzil.pk — All Rights Reserved. Developed by Haider Ali (23-SE-076)
        </p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>