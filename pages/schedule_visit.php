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

// Fetch property details
$stmt = $pdo->prepare("
    SELECT p.*, u.fullname as seller_name, u.id as seller_id
    FROM properties p
    JOIN users u ON p.seller_id = u.id
    WHERE p.id = ? AND p.approval_status = 'admin_approved'
");
$stmt->execute([$property_id]);
$property = $stmt->fetch();

if (!$property) {
    header("Location: property_listing.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $visit_date = $_POST['visit_date'] ?? '';
    $visit_time = $_POST['visit_time'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    
    if (!empty($visit_date) && !empty($visit_time)) {
        $stmt = $pdo->prepare("
            INSERT INTO property_visits (property_id, buyer_id, visit_date, visit_time, notes, status, created_at)
            VALUES (?, ?, ?, ?, ?, 'scheduled', NOW())
        ");
        $stmt->execute([$property_id, $buyer_id, $visit_date, $visit_time, $notes]);
        
        $_SESSION['success_message'] = "✅ Visit scheduled successfully!";
        header("Location: ../dashboard/buyer.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Visit - Manzil.pk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1A2A6C;
            --gold: #D4A843;
            --light-bg: #F0F4F8;
            --shadow-sm: 0 2px 12px rgba(26,42,108,0.08);
            --radius: 16px;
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
        .btn-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(212,168,67,0.3);
            color: white;
        }
        .text-gold { color: var(--gold); }
        .dashboard-section { padding: 100px 0 60px 0; }
        .card-custom {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow-sm);
            border: none;
        }
        .form-control {
            padding: 12px 16px;
            border: 2px solid #E8EDF4;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 4px rgba(212,168,67,0.1);
        }
        .form-label {
            font-weight: 600;
            color: #1F2A3E;
        }
        .property-info {
            padding: 20px;
            background: var(--light-bg);
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .property-info h5 { font-weight: 600; color: #1F2A3E; }
        .property-info p { color: #6B7A8F; margin: 0; }
        .alert-custom {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        .alert-custom.success {
            background: rgba(16,185,129,0.1);
            border: 1px solid rgba(16,185,129,0.2);
            color: #10B981;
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

<section class="dashboard-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card-custom">
                    <h4 style="font-family: 'Playfair Display', serif; font-weight: 700; color: var(--primary);" class="text-center mb-4">
                        <i class="fas fa-calendar-check text-gold"></i> Schedule Visit
                    </h4>
                    
                    <div class="property-info">
                        <h5><?php echo htmlspecialchars($property['title']); ?></h5>
                        <p><i class="fas fa-map-marker-alt text-gold"></i> <?php echo $property['city']; ?></p>
                        <p><i class="fas fa-user text-gold"></i> Seller: <?php echo htmlspecialchars($property['seller_name']); ?></p>
                        <p><strong>Price:</strong> PKR <?php echo number_format($property['price']); ?></p>
                    </div>
                    
                    <?php if(isset($_SESSION['success_message'])): ?>
                        <div class="alert-custom success">
                            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Visit Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="visit_date" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Visit Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" name="visit_time" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Additional Notes</label>
                            <textarea class="form-control" name="notes" rows="3" placeholder="Any special requirements or questions for the seller..."></textarea>
                        </div>
                        
                        <button type="submit" class="btn-gold w-100">
                            <i class="fas fa-check"></i> Confirm Visit
                        </button>
                    </form>
                    
                    <div class="mt-3 text-center">
                        <a href="property_details.php?id=<?php echo $property_id; ?>" class="btn-outline-primary-custom">
                            <i class="fas fa-arrow-left"></i> Back to Property
                        </a>
                    </div>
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