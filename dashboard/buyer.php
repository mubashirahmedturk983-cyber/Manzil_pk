<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] !== 'buyer') {
    header("Location: ../index.php");
    exit();
}

$buyer_id = $_SESSION['user_id'];

// ===== STATS =====
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM wishlist WHERE user_id = ?");
$stmt->execute([$buyer_id]);
$wishlist_count = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM property_visits WHERE buyer_id = ?");
$stmt->execute([$buyer_id]);
$visit_count = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM negotiations WHERE buyer_id = ? AND negotiation_status = 'ongoing'");
$stmt->execute([$buyer_id]);
$negotiation_count = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM transactions WHERE buyer_id = ?");
$stmt->execute([$buyer_id]);
$transaction_count = $stmt->fetch()['total'];

// ===== WISHLIST =====
$stmt = $pdo->prepare("
    SELECT w.*, p.title, p.price, p.city, p.location, p.property_type, p.transaction_type,
           pi.image_path
    FROM wishlist w
    JOIN properties p ON w.property_id = p.id
    LEFT JOIN property_images pi ON p.id = pi.property_id AND pi.is_primary = 1
    WHERE w.user_id = ?
    ORDER BY w.added_at DESC
    LIMIT 5
");
$stmt->execute([$buyer_id]);
$wishlist = $stmt->fetchAll();

// ===== VISITS =====
$stmt = $pdo->prepare("
    SELECT pv.*, p.title as property_title, p.price as property_price,
           p.city as property_city, u.fullname as seller_name
    FROM property_visits pv
    JOIN properties p ON pv.property_id = p.id
    JOIN users u ON p.seller_id = u.id
    WHERE pv.buyer_id = ?
    ORDER BY pv.created_at DESC
    LIMIT 5
");
$stmt->execute([$buyer_id]);
$visits = $stmt->fetchAll();

// ===== NEGOTIATIONS =====
$stmt = $pdo->prepare("
    SELECT n.*, p.title as property_title, p.price as property_price,
           p.city as property_city, u.fullname as seller_name
    FROM negotiations n
    JOIN properties p ON n.property_id = p.id
    JOIN users u ON n.seller_id = u.id
    WHERE n.buyer_id = ?
    ORDER BY n.created_at DESC
    LIMIT 5
");
$stmt->execute([$buyer_id]);
$negotiations = $stmt->fetchAll();

// ===== TRANSACTIONS =====
$stmt = $pdo->prepare("
    SELECT t.*, p.title as property_title, p.price as property_price,
           u.fullname as seller_name
    FROM transactions t
    JOIN properties p ON t.property_id = p.id
    JOIN users u ON t.seller_id = u.id
    WHERE t.buyer_id = ?
    ORDER BY t.id DESC
    LIMIT 5
");
$stmt->execute([$buyer_id]);
$transactions = $stmt->fetchAll();

// ===== PURCHASED PROPERTIES =====
$stmt = $pdo->prepare("
    SELECT DISTINCT p.*, t.completed_at, t.total_amount,
           u.fullname as seller_name
    FROM transactions t
    JOIN properties p ON t.property_id = p.id
    JOIN users u ON p.seller_id = u.id
    WHERE t.buyer_id = ? AND t.step_status >= t.total_steps
    ORDER BY t.completed_at DESC
    LIMIT 5
");
$stmt->execute([$buyer_id]);
$purchases = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buyer Dashboard - Manzil.pk</title>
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
            transition: var(--transition);
        }
        .nav-link:hover { color: var(--primary) !important; }
        .btn-primary-custom {
            background: var(--primary);
            color: white;
            padding: 10px 30px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: var(--transition);
        }
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(26,42,108,0.3);
            color: white;
        }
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
            background: var(--primary);
            color: white;
        }
        .btn-gold {
            background: var(--gold);
            color: white;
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
            box-shadow: 0 8px 25px rgba(212,168,67,0.3);
            color: white;
        }
        .btn-sm-gold {
            background: var(--gold);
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
        .btn-sm-gold:hover { color: white; transform: translateY(-1px); }
        .text-gold { color: var(--gold); }
        .dashboard-section { padding: 100px 0 60px 0; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 22px 24px;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid rgba(26,42,108,0.04);
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }
        .stat-card .number { font-size: 2rem; font-weight: 700; color: var(--primary); }
        .stat-card .label { color: #6B7A8F; font-size: 0.9rem; margin: 0; }
        .stat-card .icon { font-size: 1.5rem; color: var(--gold); float: right; }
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
        .section-card .section-header h5 { font-weight: 600; color: #1F2A3E; margin: 0; }
        .section-card .section-header a { color: var(--gold); text-decoration: none; font-weight: 500; font-size: 0.9rem; }
        .section-card .section-header a:hover { text-decoration: underline; }
        .table-custom { width: 100%; border-collapse: collapse; }
        .table-custom th {
            text-align: left;
            padding: 12px 16px;
            color: #6B7A8F;
            font-weight: 600;
            font-size: 0.85rem;
            border-bottom: 2px solid #E8EDF4;
        }
        .table-custom td {
            padding: 12px 16px;
            border-bottom: 1px solid #E8EDF4;
            font-size: 0.9rem;
            vertical-align: middle;
        }
        .table-custom tr:hover td { background: #F0F4F8; }
        .status-badge {
            padding: 4px 14px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        .status-badge.active { background: #10B981; color: white; }
        .status-badge.scheduled { background: #3B82F6; color: white; }
        .status-badge.completed { background: #10B981; color: white; }
        .status-badge.cancelled { background: #EF4444; color: white; }
        .status-badge.ongoing { background: #F59E0B; color: white; }
        .status-badge.accepted { background: #10B981; color: white; }
        .status-badge.rejected { background: #EF4444; color: white; }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6B7A8F;
        }
        .empty-state .icon { font-size: 3rem; color: #D5DCE6; margin-bottom: 15px; }
        .wishlist-card {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #E8EDF4;
        }
        .wishlist-card:last-child { border-bottom: none; }
        .wishlist-card .img {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            background: linear-gradient(135deg, #1A2A6C, #2D4A8C);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: rgba(255,255,255,0.2);
            flex-shrink: 0;
        }
        .wishlist-card .info { flex: 1; }
        .wishlist-card .info h6 { margin: 0; font-weight: 600; font-size: 0.95rem; }
        .wishlist-card .info p { margin: 0; font-size: 0.8rem; color: #6B7A8F; }
        @media (max-width: 991px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 576px) { .stats-grid { grid-template-columns: 1fr; } .wishlist-card { flex-wrap: wrap; } }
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
                <li class="nav-item"><a class="nav-link active" href="buyer.php">Dashboard</a></li>
                <li class="nav-item"><a class="btn btn-outline-primary-custom" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<section class="dashboard-section">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 style="font-family: 'Playfair Display', serif; font-weight: 700; color: #0D1A4C;">
                    <i class="fas fa-tachometer-alt text-gold"></i> Buyer Dashboard
                </h4>
                <p class="text-muted">Welcome back, <?php echo htmlspecialchars($_SESSION['fullname']); ?>!</p>
            </div>
            <a href="../pages/property_listing.php" class="btn-gold">
                <i class="fas fa-search"></i> Find Properties
            </a>
        </div>

        <!-- STATS -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="icon"><i class="fas fa-heart"></i></span>
                <div class="number"><?php echo $wishlist_count; ?></div>
                <div class="label">Wishlist</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-calendar-check"></i></span>
                <div class="number"><?php echo $visit_count; ?></div>
                <div class="label">Visits</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-handshake"></i></span>
                <div class="number"><?php echo $negotiation_count; ?></div>
                <div class="label">Active Negotiations</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-exchange-alt"></i></span>
                <div class="number"><?php echo $transaction_count; ?></div>
                <div class="label">Transactions</div>
            </div>
        </div>

        <!-- WISHLIST -->
        <div class="section-card">
            <div class="section-header">
                <h5><i class="fas fa-heart text-gold"></i> Wishlist</h5>
                <a href="buyer_wishlist.php">View All →</a>
            </div>
            <?php if(count($wishlist) > 0): ?>
                <?php foreach($wishlist as $item): ?>
                <div class="wishlist-card">
                    <div class="img">🏠</div>
                    <div class="info">
                        <h6><?php echo htmlspecialchars($item['title']); ?></h6>
                        <p><i class="fas fa-map-marker-alt text-gold"></i> <?php echo $item['city']; ?> • PKR <?php echo number_format($item['price']); ?></p>
                    </div>
                    <div>
                        <span class="status-badge active"><?php echo ucfirst($item['transaction_type']); ?></span>
                    </div>
                    <div>
                        <a href="../pages/property_details.php?id=<?php echo $item['property_id']; ?>" class="btn-sm-gold">
                            <i class="fas fa-eye"></i> View
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon"><i class="fas fa-heart"></i></div>
                    <h6>No properties in wishlist</h6>
                    <p class="text-muted">Start exploring properties and save your favorites</p>
                    <a href="../pages/property_listing.php" class="btn-gold" style="display: inline-block; margin-top: 10px;">
                        <i class="fas fa-search"></i> Browse Properties
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- VISITS -->
        <div class="section-card">
            <div class="section-header">
                <h5><i class="fas fa-calendar-check text-gold"></i> Recent Visits</h5>
                <a href="buyer_visits.php">View All →</a>
            </div>
            <?php if(count($visits) > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Seller</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($visits as $visit): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($visit['property_title']); ?></strong><br>
                                    <small class="text-muted">PKR <?php echo number_format($visit['property_price']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($visit['seller_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($visit['visit_date'])); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $visit['status']; ?>">
                                        <?php echo ucfirst($visit['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="../pages/property_details.php?id=<?php echo $visit['property_id']; ?>" class="btn-sm-gold">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon"><i class="fas fa-calendar"></i></div>
                    <h6>No visits scheduled</h6>
                    <p class="text-muted">Schedule a visit to your favorite properties</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- NEGOTIATIONS -->
        <div class="section-card">
            <div class="section-header">
                <h5><i class="fas fa-handshake text-gold"></i> Active Negotiations</h5>
                <a href="buyer_negotiations.php">View All →</a>
            </div>
            <?php if(count($negotiations) > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Seller</th>
                                <th>Offer</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($negotiations as $nego): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($nego['property_title']); ?></strong><br>
                                    <small class="text-muted">PKR <?php echo number_format($nego['property_price']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($nego['seller_name']); ?></td>
                                <td>
                                    <?php if($nego['offer_price'] > 0): ?>
                                        <strong class="text-gold">PKR <?php echo number_format($nego['offer_price']); ?></strong>
                                    <?php else: ?>
                                        <span class="text-muted">No offer</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $nego['negotiation_status']; ?>">
                                        <?php echo ucfirst($nego['negotiation_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="../pages/negotiation_chat.php?id=<?php echo $nego['id']; ?>" class="btn-sm-gold">
                                        <i class="fas fa-comment"></i> Chat
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon"><i class="fas fa-handshake"></i></div>
                    <h6>No active negotiations</h6>
                    <p class="text-muted">Start negotiating with sellers on properties you like</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- TRANSACTIONS -->
        <div class="section-card">
            <div class="section-header">
                <h5><i class="fas fa-exchange-alt text-gold"></i> Recent Transactions</h5>
                <a href="buyer_transactions.php">View All →</a>
            </div>
            <?php if(count($transactions) > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Seller</th>
                                <th>Amount</th>
                                <th>Type</th>
                                <th>Step</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($transactions as $trans): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($trans['property_title']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($trans['seller_name']); ?></td>
                                <td>PKR <?php echo number_format($trans['total_amount']); ?></td>
                                <td><?php echo ucfirst($trans['transaction_type']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $trans['step_status'] >= $trans['total_steps'] ? 'completed' : 'scheduled'; ?>">
                                        Step <?php echo $trans['step_status']; ?>/<?php echo $trans['total_steps']; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="../pages/transaction_tracker.php?id=<?php echo $trans['id']; ?>" class="btn-sm-gold">
                                        <i class="fas fa-route"></i> Track
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon"><i class="fas fa-exchange-alt"></i></div>
                    <h6>No transactions yet</h6>
                    <p class="text-muted">Your purchases and rentals will appear here</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- ===== PURCHASED PROPERTIES ===== -->
        <div class="section-card">
            <div class="section-header">
                <h5><i class="fas fa-home text-gold"></i> My Purchased Properties</h5>
                <a href="buyer_purchases.php">View All →</a>
            </div>
            <?php if(count($purchases) > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Seller</th>
                                <th>Amount</th>
                                <th>Purchased On</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($purchases as $purchase): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($purchase['title']); ?></strong><br>
                                    <small class="text-muted"><i class="fas fa-map-marker-alt text-gold"></i> <?php echo $purchase['city']; ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($purchase['seller_name']); ?></td>
                                <td>PKR <?php echo number_format($purchase['total_amount']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($purchase['completed_at'] ?? $purchase['created_at'])); ?></td>
                                <td>
                                    <a href="../pages/property_details.php?id=<?php echo $purchase['id']; ?>" class="btn-sm-gold">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon"><i class="fas fa-home"></i></div>
                    <h6>No properties purchased yet</h6>
                    <p class="text-muted">Your purchased properties will appear here</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</section>

<footer style="background: #0D1A4C; padding: 30px 0;">
    <div class="container">
        <p style="color: rgba(255,255,255,0.2); font-size: 0.85rem; text-align: center; margin: 0;">
            &copy; 2025 Manzil.pk — All Rights Reserved. Developed by Haider Ali (23-SE-076)
        </p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>