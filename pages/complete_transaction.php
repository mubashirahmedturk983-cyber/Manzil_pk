<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Get transaction ID
$transaction_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($transaction_id <= 0) {
    header("Location: ../dashboard/" . $user_role . ".php");
    exit();
}

// ===== FETCH TRANSACTION =====
$stmt = $pdo->prepare("
    SELECT t.*, 
           p.title as property_title,
           buyer.fullname as buyer_name,
           seller.fullname as seller_name
    FROM transactions t
    JOIN properties p ON t.property_id = p.id
    JOIN users buyer ON t.buyer_id = buyer.id
    JOIN users seller ON t.seller_id = seller.id
    WHERE t.id = ?
");
$stmt->execute([$transaction_id]);
$transaction = $stmt->fetch();

if (!$transaction) {
    header("Location: ../dashboard/" . $user_role . ".php");
    exit();
}

$total_steps = $transaction['total_steps'];
$current_step = $transaction['current_step'] ?? 1;
$step_status = $transaction['step_status'] ?? 0;

// ===== HANDLE ACTION =====
$action = $_GET['action'] ?? '';

if ($action == 'complete_all') {
    // Complete all steps
    $stmt = $pdo->prepare("
        UPDATE transactions SET 
            current_step = ?,
            step_status = ?,
            buyer_confirmed = 1,
            seller_confirmed = 1,
            completed_at = NOW(),
            token_amount = total_amount * 0.10,
            down_payment = total_amount * 0.30,
            remaining_amount = 0,
            agreement_signed = 1,
            possession_transferred = 1,
            payment_status = 'completed'
        WHERE id = ?
    ");
    $stmt->execute([$total_steps + 1, $total_steps, $transaction_id]);
    
    // Mark property as sold
    $stmt = $pdo->prepare("UPDATE properties SET status = 'sold' WHERE id = ?");
    $stmt->execute([$transaction['property_id']]);
    
    $_SESSION['success_message'] = "🎉 All steps completed! Transaction is now complete. Property marked as sold.";
    header("Location: transaction_tracker.php?id=" . $transaction_id);
    exit();
}

if ($action == 'next_step') {
    // Complete current step and move to next
    $new_step = $current_step + 1;
    $stmt = $pdo->prepare("
        UPDATE transactions SET 
            current_step = ?,
            step_status = ?,
            buyer_confirmed = 0,
            seller_confirmed = 0
        WHERE id = ?
    ");
    $stmt->execute([$new_step, $current_step, $transaction_id]);
    
    // If all steps are now complete, mark property as sold
    if ($new_step > $total_steps) {
        $stmt = $pdo->prepare("
            UPDATE transactions SET 
                completed_at = NOW(),
                payment_status = 'completed',
                agreement_signed = 1,
                possession_transferred = 1
            WHERE id = ?
        ");
        $stmt->execute([$transaction_id]);
        
        $stmt = $pdo->prepare("UPDATE properties SET status = 'sold' WHERE id = ?");
        $stmt->execute([$transaction['property_id']]);
        
        $_SESSION['success_message'] = "🎉 All steps completed! Property marked as sold.";
    } else {
        $_SESSION['success_message'] = "✅ Step " . $current_step . " completed! Now on Step " . $new_step;
    }
    header("Location: complete_transaction.php?id=" . $transaction_id);
    exit();
}

if ($action == 'reset') {
    // Reset to step 1
    $stmt = $pdo->prepare("
        UPDATE transactions SET 
            current_step = 1,
            step_status = 0,
            buyer_confirmed = 0,
            seller_confirmed = 0,
            token_amount = NULL,
            down_payment = NULL,
            remaining_amount = NULL,
            agreement_signed = 0,
            possession_transferred = 0,
            payment_status = 'pending'
        WHERE id = ?
    ");
    $stmt->execute([$transaction_id]);
    
    $_SESSION['success_message'] = "🔄 Transaction reset to Step 1";
    header("Location: complete_transaction.php?id=" . $transaction_id);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Transaction - Manzil.pk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;600;700;900&display=swap" rel="stylesheet">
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
        .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(212,168,67,0.3); color: white; }
        .btn-success-custom {
            background: #10B981;
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }
        .btn-success-custom:hover { background: #059669; color: white; transform: translateY(-2px); }
        .btn-warning-custom {
            background: #F59E0B;
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }
        .btn-warning-custom:hover { background: #D97706; color: white; transform: translateY(-2px); }
        .btn-danger-custom {
            background: #EF4444;
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }
        .btn-danger-custom:hover { background: #DC2626; color: white; transform: translateY(-2px); }
        .text-gold { color: var(--gold); }
        .complete-section { padding: 100px 0 60px 0; }
        .complete-card {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(26,42,108,0.04);
        }
        .progress-info {
            padding: 20px;
            background: var(--light-bg);
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .progress-info .number { font-size: 2.5rem; font-weight: 700; color: var(--primary); }
        .btn-group-custom {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 20px;
        }
        .btn-group-custom .btn { flex: 1; min-width: 150px; text-align: center; }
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
                <li class="nav-item"><a class="nav-link" href="../dashboard/<?php echo $_SESSION['role']; ?>.php">Dashboard</a></li>
                <li class="nav-item"><a class="btn btn-outline-primary-custom" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<section class="complete-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="complete-card">
                    
                    <h4 style="font-family: 'Playfair Display', serif; font-weight: 700; color: var(--primary);" class="text-center mb-4">
                        <i class="fas fa-route text-gold"></i> Transaction Control Panel
                    </h4>
                    
                    <?php if(isset($_SESSION['success_message'])): ?>
                        <div class="alert-custom success">
                            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Transaction Info -->
                    <div class="progress-info">
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">Transaction #<?php echo $transaction_id; ?></small>
                                <div><strong><?php echo htmlspecialchars($transaction['property_title']); ?></strong></div>
                                <small class="text-muted">Buyer: <?php echo htmlspecialchars($transaction['buyer_name']); ?></small><br>
                                <small class="text-muted">Seller: <?php echo htmlspecialchars($transaction['seller_name']); ?></small>
                            </div>
                            <div class="col-6 text-end">
                                <div class="number"><?php echo $current_step <= $total_steps ? $current_step : $total_steps + 1; ?>/<?php echo $total_steps; ?></div>
                                <small class="text-muted">Step Status: <?php echo $step_status; ?></small>
                                <div>
                                    <?php if($current_step > $total_steps): ?>
                                        <span class="badge bg-success">✅ Complete</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">⏳ In Progress</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Current Status -->
                    <div class="alert <?php echo $current_step > $total_steps ? 'alert-success' : 'alert-info'; ?>">
                        <strong>Current Step:</strong> 
                        <?php if($current_step > $total_steps): ?>
                            🎉 All Steps Complete!
                        <?php else: ?>
                            Step <?php echo $current_step; ?> is active. Both parties need to confirm.
                        <?php endif; ?>
                    </div>
                    
                    <!-- Actions -->
                    <div class="btn-group-custom">
                        <?php if($current_step <= $total_steps): ?>
                            <a href="complete_transaction.php?id=<?php echo $transaction_id; ?>&action=next_step" 
                               class="btn btn-success-custom"
                               onclick="return confirm('Complete current step and move to next?')">
                                <i class="fas fa-arrow-right"></i> Complete Step <?php echo $current_step; ?>
                            </a>
                        <?php endif; ?>
                        
                        <a href="complete_transaction.php?id=<?php echo $transaction_id; ?>&action=complete_all" 
                           class="btn btn-warning-custom"
                           onclick="return confirm('Complete ALL steps at once? This will finish the transaction.')">
                            <i class="fas fa-check-double"></i> Complete All Steps
                        </a>
                        
                        <a href="complete_transaction.php?id=<?php echo $transaction_id; ?>&action=reset" 
                           class="btn btn-danger-custom"
                           onclick="return confirm('Reset transaction to Step 1?')">
                            <i class="fas fa-undo"></i> Reset to Step 1
                        </a>
                    </div>
                    
                    <div class="mt-3 text-center">
                        <a href="transaction_tracker.php?id=<?php echo $transaction_id; ?>" class="btn-outline-primary-custom">
                            <i class="fas fa-eye"></i> View Transaction Tracker
                        </a>
                    </div>
                    
                    <div class="mt-3 pt-3 border-top">
                        <a href="../dashboard/<?php echo $user_role; ?>.php" class="btn-outline-primary-custom" style="display: block; text-align: center;">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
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