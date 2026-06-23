<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    header("Location: ../login.php");
    exit();
}

$buyer_id = $_SESSION['user_id'];

// ===== FETCH TRANSACTIONS =====
$stmt = $pdo->prepare("
    SELECT t.*, p.title as property_title, p.price as property_price,
           u.fullname as seller_name, u.email as seller_email
    FROM transactions t
    JOIN properties p ON t.property_id = p.id
    JOIN users u ON t.seller_id = u.id
    WHERE t.buyer_id = ?
    ORDER BY t.id DESC
");
$stmt->execute([$buyer_id]);
$transactions = $stmt->fetchAll();

// ===== STATS =====
$total = count($transactions);
$completed = 0;
$pending = 0;

foreach ($transactions as $t) {
    if ($t['step_status'] >= $t['total_steps']) {
        $completed++;
    } else {
        $pending++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Transactions - Buyer</title>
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
            grid-template-columns: repeat(3, 1fr);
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
        .status-badge.completed { background: #10B981; color: white; }
        .status-badge.pending { background: #F59E0B; color: white; }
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
                <i class="fas fa-exchange-alt text-gold"></i> My Transactions
            </h4>
        </div>

        <!-- ===== STATS ===== -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="icon"><i class="fas fa-list"></i></span>
                <div class="number"><?php echo $total; ?></div>
                <div class="label">Total Transactions</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-check-circle"></i></span>
                <div class="number"><?php echo $completed; ?></div>
                <div class="label">Completed</div>
            </div>
            <div class="stat-card">
                <span class="icon"><i class="fas fa-clock"></i></span>
                <div class="number"><?php echo $pending; ?></div>
                <div class="label">In Progress</div>
            </div>
        </div>

        <!-- ===== TRANSACTIONS LIST ===== -->
        <div class="section-card">
            <div class="section-header">
                <h5><i class="fas fa-list text-gold"></i> All Transactions</h5>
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
                                <th>Progress</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($transactions as $trans): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($trans['property_title']); ?></strong><br>
                                    <small class="text-muted">PKR <?php echo number_format($trans['property_price']); ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($trans['seller_name']); ?><br>
                                    <small class="text-muted"><?php echo $trans['seller_email']; ?></small>
                                </td>
                                <td>PKR <?php echo number_format($trans['total_amount']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $trans['transaction_type'] == 'buy' ? 'completed' : 'pending'; ?>">
                                        <?php echo ucfirst($trans['transaction_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="progress" style="height: 8px; width: 120px;">
                                        <div class="progress-bar" role="progressbar" 
                                             style="width: <?php echo ($trans['step_status'] / $trans['total_steps']) * 100; ?>%; background: var(--gold);"
                                             aria-valuenow="<?php echo $trans['step_status']; ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="<?php echo $trans['total_steps']; ?>">
                                        </div>
                                    </div>
                                    <small class="text-muted">Step <?php echo $trans['step_status']; ?>/<?php echo $trans['total_steps']; ?></small>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $trans['step_status'] >= $trans['total_steps'] ? 'completed' : 'pending'; ?>">
                                        <?php echo $trans['step_status'] >= $trans['total_steps'] ? 'Completed' : 'In Progress'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="../pages/transaction_tracker.php?id=<?php echo $trans['id']; ?>" class="btn-sm-gold">
                                        <i class="fas fa-eye"></i> Track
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