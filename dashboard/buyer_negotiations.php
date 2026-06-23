<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    header("Location: ../login.php");
    exit();
}

$buyer_id = $_SESSION['user_id'];

// ===== FETCH ALL NEGOTIATIONS =====
$stmt = $pdo->prepare("
    SELECT n.*, 
           p.title as property_title, p.price as property_price,
           u.fullname as seller_name, u.email as seller_email
    FROM negotiations n
    JOIN properties p ON n.property_id = p.id
    JOIN users u ON n.seller_id = u.id
    WHERE n.buyer_id = ?
    ORDER BY n.id DESC
");
$stmt->execute([$buyer_id]);
$negotiations = $stmt->fetchAll();

// ===== STATS =====
$total = count($negotiations);
$ongoing = 0;
$accepted = 0;
$rejected = 0;

foreach ($negotiations as $n) {
    if ($n['negotiation_status'] == 'ongoing') $ongoing++;
    elseif ($n['negotiation_status'] == 'accepted') $accepted++;
    elseif ($n['negotiation_status'] == 'rejected') $rejected++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Negotiations - Buyer</title>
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
            padding: 20px 24px;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid rgba(26,42,108,0.04);
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }
        .stat-card .number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
        }
        .stat-card .label {
            color: #6B7A8F;
            font-size: 0.9rem;
            margin: 0;
        }
        .stat-card .icon {
            font-size: 1.5rem;
            color: var(--gold);
            float: right;
        }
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
        .status-badge.ongoing { background: #F59E0B; color: white; }
        .status-badge.accepted { background: #10B981; color: white; }
        .status-badge.rejected { background: #EF4444; color: white; }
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
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6B7A8F;
        }
        .empty-state .icon { font-size: 3rem; color: #D5DCE6; margin-bottom: 15px; }
        @media (max-width: 991px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 576px) {
            .stats-grid { grid-template-columns: 1fr; }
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
                <li class="nav-item"><a class="nav-link active" href="buyer.php">Dashboard</a></li>
                <li class="nav-item"><a class="btn btn-outline-primary-custom" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<section class="dashboard-section">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 style="font-family: 'Playfair Display', serif; font-weight: 700; color: var(--primary);">
                <i class="fas fa-handshake text-gold"></i> My Negotiations
            </h4>
        </div>

        <!-- ===== STATS ===== -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="icon"><i class="fas fa-comments"></i></span>
                <div class="number"><?php echo $total; ?></div>
                <div class="label">Total Negotiations</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-clock"></i></span>
                <div class="number"><?php echo $ongoing; ?></div>
                <div class="label">Ongoing</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-check-circle"></i></span>
                <div class="number"><?php echo $accepted; ?></div>
                <div class="label">Accepted</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-times-circle"></i></span>
                <div class="number"><?php echo $rejected; ?></div>
                <div class="label">Rejected</div>
            </div>
        </div>

        <!-- ===== NEGOTIATIONS LIST ===== -->
        <div class="section-card">
            <div class="section-header">
                <h5><i class="fas fa-list text-gold"></i> All Negotiations</h5>
            </div>
            <?php if(count($negotiations) > 0): ?>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Seller</th>
                                <th>My Offer</th>
                                <th>Status</th>
                                <th>Date</th>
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
                                <td>
                                    <?php echo htmlspecialchars($nego['seller_name']); ?><br>
                                    <small class="text-muted"><?php echo $nego['seller_email']; ?></small>
                                </td>
                                <td>
                                    <?php if($nego['offer_price'] > 0): ?>
                                        <strong class="text-gold">PKR <?php echo number_format($nego['offer_price']); ?></strong>
                                    <?php else: ?>
                                        <span class="text-muted">No offer yet</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $nego['negotiation_status']; ?>">
                                        <?php echo ucfirst($nego['negotiation_status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($nego['created_at'] ?? date('Y-m-d'))); ?></td>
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
                    <h6>No negotiations yet</h6>
                    <p class="text-muted">Start negotiating with sellers on properties you like</p>
                    <a href="../pages/property_listing.php" class="btn-gold" style="display: inline-block; margin-top: 10px;">
                        <i class="fas fa-search"></i> Browse Properties
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <a href="buyer.php" class="btn-outline-primary-custom">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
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