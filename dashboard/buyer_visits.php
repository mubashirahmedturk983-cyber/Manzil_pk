<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    header("Location: ../login.php");
    exit();
}

$buyer_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT pv.*, p.title as property_title, p.price as property_price,
           p.city as property_city, u.fullname as seller_name
    FROM property_visits pv
    JOIN properties p ON pv.property_id = p.id
    JOIN users u ON p.seller_id = u.id
    WHERE pv.buyer_id = ?
    ORDER BY pv.created_at DESC
");
$stmt->execute([$buyer_id]);
$visits = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Visits - Buyer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #1A2A6C; --gold: #D4A843; --light-bg: #F0F4F8; --shadow-sm: 0 2px 12px rgba(26,42,108,0.08); --radius: 16px; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--light-bg); color: #1F2A3E; }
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
        .status-badge.scheduled { background: #3B82F6; color: white; }
        .status-badge.completed { background: #10B981; color: white; }
        .status-badge.cancelled { background: #EF4444; color: white; }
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
        }
        .btn-sm-gold:hover { color: white; }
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
        }
        .btn-sm-danger:hover { color: white; }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6B7A8F;
        }
        .empty-state .icon { font-size: 3rem; color: #D5DCE6; margin-bottom: 15px; }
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
                <i class="fas fa-calendar-check text-gold"></i> My Visits
            </h4>
        </div>

        <div class="section-card">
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
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if($visit['status'] == 'scheduled'): ?>
                                    <a href="#" class="btn-sm-danger" onclick="alert('Visit cancelled!')">
                                        <i class="fas fa-times"></i>
                                    </a>
                                    <?php endif; ?>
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