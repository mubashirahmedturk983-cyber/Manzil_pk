<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// ===== FETCH STATS =====

// Total Users
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$total_users = $stmt->fetch()['total'];

// Users by Role
$stmt = $pdo->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$users_by_role = $stmt->fetchAll();

// Total Properties
$stmt = $pdo->query("SELECT COUNT(*) as total FROM properties");
$total_properties = $stmt->fetch()['total'];

// Properties by Status
$stmt = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM properties 
    GROUP BY status
");
$properties_by_status = $stmt->fetchAll();

// Properties by Approval Status
$stmt = $pdo->query("
    SELECT approval_status, COUNT(*) as count 
    FROM properties 
    GROUP BY approval_status
");
$properties_by_approval = $stmt->fetchAll();

// Properties by City
$stmt = $pdo->query("
    SELECT city, COUNT(*) as count 
    FROM properties 
    WHERE approval_status = 'admin_approved'
    GROUP BY city 
    ORDER BY count DESC 
    LIMIT 5
");
$properties_by_city = $stmt->fetchAll();

// Total Revenue (completed transactions)
$stmt = $pdo->query("
    SELECT SUM(total_amount) as total 
    FROM transactions 
    WHERE step_status >= total_steps
");
$total_revenue = $stmt->fetch()['total'] ?? 0;

// Monthly Transactions (last 6 months)
$stmt = $pdo->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as count,
        SUM(total_amount) as revenue
    FROM transactions 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
");
$monthly_transactions = $stmt->fetchAll();

// Recent Transactions
$stmt = $pdo->prepare("
    SELECT t.*, p.title as property_title, 
           buyer.fullname as buyer_name, seller.fullname as seller_name
    FROM transactions t
    JOIN properties p ON t.property_id = p.id
    JOIN users buyer ON t.buyer_id = buyer.id
    JOIN users seller ON t.seller_id = seller.id
    ORDER BY t.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recent_transactions = $stmt->fetchAll();

// Recent Properties
$stmt = $pdo->prepare("
    SELECT p.*, u.fullname as seller_name
    FROM properties p
    JOIN users u ON p.seller_id = u.id
    ORDER BY p.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recent_properties = $stmt->fetchAll();

// Total Views
$stmt = $pdo->query("SELECT SUM(views_count) as total FROM properties");
$total_views = $stmt->fetch()['total'] ?? 0;

// Average Price
$stmt = $pdo->query("SELECT AVG(price) as avg FROM properties WHERE approval_status = 'admin_approved'");
$avg_price = $stmt->fetch()['avg'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Admin</title>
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
            text-decoration: none;
            display: inline-block;
        }
        .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(212,168,67,0.3); color: white; }
        .text-gold { color: var(--gold); }
        .dashboard-section { padding: 100px 0 60px 0; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 18px 20px;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid rgba(26,42,108,0.04);
            text-align: center;
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); }
        .stat-card .number { font-size: 1.8rem; font-weight: 700; color: var(--primary); }
        .stat-card .label { color: #6B7A8F; font-size: 0.75rem; margin: 0; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-card .icon { font-size: 1.3rem; color: var(--gold); display: block; margin-bottom: 5px; }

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
        .status-badge.approved { background: #10B981; color: white; }
        .status-badge.pending { background: #F59E0B; color: white; }
        .status-badge.rejected { background: #EF4444; color: white; }
        .status-badge.sold { background: #6B7280; color: white; }

        .chart-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .chart-box {
            background: var(--light-bg);
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }
        .chart-box .chart-title { font-weight: 600; margin-bottom: 15px; color: var(--gray-800); }
        .chart-box .bar-chart { display: flex; align-items: flex-end; justify-content: center; height: 150px; gap: 15px; }
        .chart-box .bar-chart .bar {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
        }
        .chart-box .bar-chart .bar .bar-fill {
            width: 40px;
            border-radius: 6px 6px 0 0;
            transition: height 0.6s ease;
            min-height: 10px;
        }
        .chart-box .bar-chart .bar .bar-label {
            font-size: 0.7rem;
            color: #6B7A8F;
        }
        .chart-box .bar-chart .bar .bar-value {
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--primary);
        }

        .pie-chart {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            justify-content: center;
        }
        .pie-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            color: #1F2A3E;
        }
        .pie-item .color-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(3, 1fr); } }
        @media (max-width: 991px) { .chart-container { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 576px) { .stats-grid { grid-template-columns: 1fr; } }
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
                <li class="nav-item"><a class="nav-link" href="admin.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="admin_reports.php">Reports</a></li>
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
                    <i class="fas fa-chart-line text-gold"></i> Reports & Analytics
                </h4>
                <p class="text-muted">Overview of platform statistics and insights</p>
            </div>
            <a href="admin.php" class="btn-outline-primary-custom">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="icon"><i class="fas fa-users"></i></span>
                <div class="number"><?php echo number_format($total_users); ?></div>
                <div class="label">Total Users</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-home"></i></span>
                <div class="number"><?php echo number_format($total_properties); ?></div>
                <div class="label">Total Properties</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-check-circle"></i></span>
                <div class="number"><?php echo number_format($total_properties); ?></div>
                <div class="label">Active Listings</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-eye"></i></span>
                <div class="number"><?php echo number_format($total_views); ?></div>
                <div class="label">Total Views</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-money-bill-wave"></i></span>
                <div class="number">PKR <?php echo number_format($total_revenue); ?></div>
                <div class="label">Total Revenue</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-tag"></i></span>
                <div class="number">PKR <?php echo number_format($avg_price); ?></div>
                <div class="label">Avg Price</div>
            </div>
        </div>

        <!-- Charts -->
        <div class="chart-container">
            <!-- City-wise Properties -->
            <div class="chart-box">
                <div class="chart-title">🏙️ Properties by City</div>
                <div class="bar-chart">
                    <?php 
                    $max_city_count = !empty($properties_by_city) ? max(array_column($properties_by_city, 'count')) : 1;
                    foreach($properties_by_city as $city): 
                        $height = round(($city['count'] / $max_city_count) * 120);
                        if ($height < 20) $height = 20;
                        $colors = ['#D4A843', '#1A2A6C', '#10B981', '#3B82F6', '#EF4444'];
                        $color = $colors[array_search($city, $properties_by_city) % count($colors)];
                    ?>
                    <div class="bar">
                        <div class="bar-value"><?php echo $city['count']; ?></div>
                        <div class="bar-fill" style="height: <?php echo $height; ?>px; background: <?php echo $color; ?>;"></div>
                        <div class="bar-label"><?php echo substr($city['city'], 0, 8); ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php if(empty($properties_by_city)): ?>
                        <p style="color: #6B7A8F;">No data available</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Monthly Transactions -->
            <div class="chart-box">
                <div class="chart-title">📈 Monthly Transactions</div>
                <div class="bar-chart">
                    <?php 
                    $max_month_count = !empty($monthly_transactions) ? max(array_column($monthly_transactions, 'count')) : 1;
                    foreach($monthly_transactions as $month): 
                        $height = round(($month['count'] / $max_month_count) * 120);
                        if ($height < 20) $height = 20;
                    ?>
                    <div class="bar">
                        <div class="bar-value"><?php echo $month['count']; ?></div>
                        <div class="bar-fill" style="height: <?php echo $height; ?>px; background: #D4A843;"></div>
                        <div class="bar-label"><?php echo date('M', strtotime($month['month'])); ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php if(empty($monthly_transactions)): ?>
                        <p style="color: #6B7A8F;">No data available</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Users by Role -->
        <div class="section-card">
            <div class="section-header">
                <h5><i class="fas fa-users text-gold"></i> Users by Role</h5>
            </div>
            <div class="pie-chart">
                <?php 
                $role_colors = ['admin' => '#EF4444', 'seller' => '#F59E0B', 'buyer' => '#3B82F6', 'society_manager' => '#10B981'];
                foreach($users_by_role as $role): 
                ?>
                <div class="pie-item">
                    <span class="color-dot" style="background: <?php echo $role_colors[$role['role']] ?? '#6B7A8F'; ?>;"></span>
                    <span><strong><?php echo ucfirst(str_replace('_', ' ', $role['role'])); ?></strong>: <?php echo $role['count']; ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="section-card">
            <div class="section-header">
                <h5><i class="fas fa-exchange-alt text-gold"></i> Recent Transactions</h5>
            </div>
            <?php if(count($recent_transactions) > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Buyer</th>
                                <th>Seller</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_transactions as $trans): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($trans['property_title']); ?></td>
                                <td><?php echo htmlspecialchars($trans['buyer_name']); ?></td>
                                <td><?php echo htmlspecialchars($trans['seller_name']); ?></td>
                                <td>PKR <?php echo number_format($trans['total_amount']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $trans['step_status'] >= $trans['total_steps'] ? 'approved' : 'pending'; ?>">
                                        <?php echo $trans['step_status'] >= $trans['total_steps'] ? 'Completed' : 'In Progress'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($trans['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state"><p class="text-muted">No transactions yet</p></div>
            <?php endif; ?>
        </div>

        <!-- Recent Properties -->
        <div class="section-card">
            <div class="section-header">
                <h5><i class="fas fa-home text-gold"></i> Recent Properties</h5>
            </div>
            <?php if(count($recent_properties) > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Seller</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_properties as $prop): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($prop['title']); ?></td>
                                <td><?php echo htmlspecialchars($prop['seller_name']); ?></td>
                                <td>PKR <?php echo number_format($prop['price']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $prop['approval_status'] == 'admin_approved' ? 'approved' : ($prop['approval_status'] == 'pending' ? 'pending' : 'rejected'); ?>">
                                        <?php echo ucfirst($prop['approval_status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($prop['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state"><p class="text-muted">No properties yet</p></div>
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