<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    header("Location: ../login.php");
    exit();
}

$buyer_id = $_SESSION['user_id'];
$property_id = isset($_GET['property_id']) ? (int)$_GET['property_id'] : 0;

if ($property_id <= 0) {
    header("Location: property_listing.php");
    exit();
}

// Fetch property
$stmt = $pdo->prepare("
    SELECT p.*, u.fullname as seller_name, u.id as seller_id
    FROM properties p
    JOIN users u ON p.seller_id = u.id
    WHERE p.id = ? AND p.approval_status = 'admin_approved' AND p.status != 'sold'
");
$stmt->execute([$property_id]);
$property = $stmt->fetch();

if (!$property) {
    $_SESSION['error_message'] = "Property not available for purchase.";
    header("Location: property_listing.php");
    exit();
}

// Check if already has a pending transaction on this property
$stmt = $pdo->prepare("
    SELECT id FROM transactions 
    WHERE property_id = ? AND step_status < total_steps
    LIMIT 1
");
$stmt->execute([$property_id]);
if ($stmt->fetch()) {
    $_SESSION['error_message'] = "This property already has an active transaction.";
    header("Location: property_details.php?id=" . $property_id);
    exit();
}

// ===== COMMISSION RATES =====
$commission_rates = [
    'house' => 2.00,
    'flat' => 2.00,
    'commercial' => 3.00,
    'agricultural' => 1.50
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $transaction_type = $_POST['transaction_type'] ?? 'buy';
    $total_steps = ($transaction_type == 'buy') ? 8 : 6;
    
    $rate = $commission_rates[$property['property_type']] ?? 2.00;
    $commission = ($property['price'] * $rate) / 100;
    
    // ===== CREATE TRANSACTION =====
    $stmt = $pdo->prepare("
        INSERT INTO transactions (
            property_id, buyer_id, seller_id, transaction_type,
            step_status, total_steps, payment_status, total_amount,
            commission_rate, commission_amount, created_at
        ) VALUES (?, ?, ?, ?, 1, ?, 'pending', ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $property_id,
        $buyer_id,
        $property['seller_id'],
        $transaction_type,
        $total_steps,
        $property['price'],
        $rate,
        $commission
    ]);
    
    // ===== MARK PROPERTY AS SOLD (FORCE UPDATE) =====
    $update = $pdo->prepare("UPDATE properties SET status = 'sold', updated_at = NOW() WHERE id = ?");
    $update->execute([$property_id]);
    
    // Verify update
    $check = $pdo->prepare("SELECT status FROM properties WHERE id = ?");
    $check->execute([$property_id]);
    $status = $check->fetchColumn();
    
    if ($status != 'sold') {
        // Force again with direct query
        $pdo->exec("UPDATE properties SET status = 'sold' WHERE id = $property_id");
    }
    
    $_SESSION['success_message'] = "✅ Purchase confirmed! Property has been marked as SOLD.";
    header("Location: ../dashboard/buyer.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Purchase - Manzil.pk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
        .btn-success-custom {
            background: #10B981;
            color: white;
            padding: 14px 35px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }
        .btn-success-custom:hover { background: #059669; color: white; transform: translateY(-2px); }
        .text-gold { color: var(--gold); }
        .confirm-section { padding: 100px 0 60px 0; }
        .confirm-card {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(26,42,108,0.04);
        }
        .property-summary {
            background: var(--light-bg);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .property-summary h5 { font-weight: 600; }
        .property-summary p { color: #6B7A8F; margin: 0; }
        .price-big { font-size: 2.5rem; font-weight: 700; color: var(--primary); }
        .alert-custom {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        .alert-custom.error {
            background: rgba(239,68,68,0.1);
            border: 1px solid rgba(239,68,68,0.2);
            color: #EF4444;
        }
        .alert-custom.success {
            background: rgba(16,185,129,0.1);
            border: 1px solid rgba(16,185,129,0.2);
            color: #10B981;
        }
        .commission-info {
            background: rgba(212,168,67,0.08);
            padding: 12px 16px;
            border-radius: 12px;
            border-left: 3px solid var(--gold);
            margin-top: 15px;
            font-size: 0.9rem;
            color: #6B7A8F;
        }
        .commission-info strong { color: var(--primary); }
        .sold-warning {
            background: rgba(239,68,68,0.08);
            padding: 12px 16px;
            border-radius: 12px;
            border-left: 3px solid #EF4444;
            margin-top: 15px;
            font-size: 0.9rem;
            color: #EF4444;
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
                <li class="nav-item"><a class="nav-link" href="property_listing.php">Properties</a></li>
                <li class="nav-item"><a class="nav-link" href="../dashboard/buyer.php">Dashboard</a></li>
                <li class="nav-item"><a class="btn btn-outline-primary-custom" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<section class="confirm-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="confirm-card">
                    <h4 style="font-family: 'Playfair Display', serif; font-weight: 700; color: var(--primary);" class="text-center mb-4">
                        <i class="fas fa-check-circle text-gold"></i> Confirm Purchase
                    </h4>
                    
                    <?php if(isset($_SESSION['error_message'])): ?>
                        <div class="alert-custom error">
                            <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="property-summary">
                        <h5><?php echo htmlspecialchars($property['title']); ?></h5>
                        <p><i class="fas fa-map-marker-alt text-gold"></i> <?php echo $property['location']; ?>, <?php echo $property['city']; ?></p>
                        <p><i class="fas fa-user text-gold"></i> Seller: <?php echo htmlspecialchars($property['seller_name']); ?></p>
                        <div class="price-big mt-2">PKR <?php echo number_format($property['price']); ?></div>
                    </div>
                    
                    <?php 
                    $rate = $commission_rates[$property['property_type']] ?? 2.00;
                    $commission = ($property['price'] * $rate) / 100;
                    ?>
                    <div class="commission-info">
                        <i class="fas fa-coins text-gold"></i>
                        <strong>Commission:</strong> <?php echo $rate; ?>% (PKR <?php echo number_format($commission); ?>) will be charged to the seller.
                    </div>
                    
                    <div class="sold-warning">
                        <i class="fas fa-info-circle"></i>
                        <strong>Note:</strong> Once confirmed, this property will be marked as <strong>SOLD</strong> immediately.
                    </div>
                    
                    <div class="alert alert-warning mt-3">
                        <i class="fas fa-info-circle"></i> 
                        By confirming, you agree to purchase this property. A transaction will be created with 8 steps.
                    </div>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="transaction_type" value="buy">
                        <div class="d-grid gap-3">
                            <button type="submit" class="btn-success-custom" onclick="return confirm('Are you sure you want to purchase this property? It will be marked as SOLD.')">
                                <i class="fas fa-check"></i> Confirm Purchase
                            </button>
                            <a href="property_details.php?id=<?php echo $property_id; ?>" class="btn-outline-primary-custom text-center">
                                <i class="fas fa-arrow-left"></i> Back to Property
                            </a>
                        </div>
                    </form>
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