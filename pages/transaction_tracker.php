<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/notification_functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

$transaction_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($transaction_id <= 0) {
    header("Location: ../dashboard/" . $user_role . ".php");
    exit();
}

// ===== FETCH TRANSACTION DETAILS =====
$stmt = $pdo->prepare("
    SELECT t.*, 
           p.title as property_title, p.price as property_price,
           p.location, p.city, p.id as property_id, p.status as property_status,
           buyer.fullname as buyer_name, buyer.email as buyer_email,
           seller.fullname as seller_name, seller.email as seller_email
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

if ($user_id != $transaction['buyer_id'] && $user_id != $transaction['seller_id'] && $user_role != 'admin') {
    header("Location: ../dashboard/" . $user_role . ".php");
    exit();
}

$is_buyer = ($user_id == $transaction['buyer_id']);
$is_seller = ($user_id == $transaction['seller_id']);

// ===== TRANSACTION STEPS =====
if ($transaction['transaction_type'] == 'buy') {
    $steps = [
        1 => ['name' => 'Visit Property', 'icon' => 'fa-eye', 'description' => 'Schedule and complete property visit'],
        2 => ['name' => 'Negotiation', 'icon' => 'fa-handshake', 'description' => 'Negotiate price and terms'],
        3 => ['name' => 'Token Payment', 'icon' => 'fa-money-bill-wave', 'description' => 'Pay token amount to secure property'],
        4 => ['name' => 'Verification', 'icon' => 'fa-shield-alt', 'description' => 'Document and property verification'],
        5 => ['name' => 'Agreement', 'icon' => 'fa-file-signature', 'description' => 'Sign sale agreement'],
        6 => ['name' => 'Down Payment', 'icon' => 'fa-hand-holding-usd', 'description' => 'Pay down payment'],
        7 => ['name' => 'Registry', 'icon' => 'fa-file-contract', 'description' => 'Legal property registration'],
        8 => ['name' => 'Possession', 'icon' => 'fa-key', 'description' => 'Transfer possession to buyer']
    ];
    $total_steps = 8;
} else {
    $steps = [
        1 => ['name' => 'Visit Property', 'icon' => 'fa-eye', 'description' => 'Schedule and complete property visit'],
        2 => ['name' => 'Negotiation', 'icon' => 'fa-handshake', 'description' => 'Negotiate rent and terms'],
        3 => ['name' => 'Security Deposit', 'icon' => 'fa-shield-alt', 'description' => 'Pay security deposit'],
        4 => ['name' => 'Rent Agreement', 'icon' => 'fa-file-signature', 'description' => 'Sign rent agreement'],
        5 => ['name' => 'Monthly Payment', 'icon' => 'fa-hand-holding-usd', 'description' => 'First month rent payment'],
        6 => ['name' => 'Possession', 'icon' => 'fa-key', 'description' => 'Transfer possession to tenant']
    ];
    $total_steps = 6;
}

$current_step = $transaction['current_step'] ?? 1;
$step_status = $transaction['step_status'] ?? 0;

// ===== HANDLE MANUAL OVERRIDE (FORCES STEP TO ADVANCE) =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['force_advance_step'])) {
    if ($current_step <= $total_steps) {
        $new_step = $current_step + 1;
        
        // If it's the absolute final step, clean up the deal status
        if ($current_step == $total_steps) {
            $update = $pdo->prepare("UPDATE properties SET status = 'sold', updated_at = NOW() WHERE id = ?");
            $update->execute([$transaction['property_id']]);

            $stmt = $pdo->prepare("
                UPDATE transactions SET 
                    current_step = ?,
                    step_status = ?,
                    buyer_confirmed = 0,
                    seller_confirmed = 0,
                    payment_status = 'completed',
                    agreement_signed = 1,
                    possession_transferred = 1,
                    completed_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$new_step, $current_step, $transaction_id]);
            $_SESSION['success_message'] = "🎉 Transaction Fully Finished via Admin Manual Override!";
        } else {
            // Normal step jump
            $stmt = $pdo->prepare("
                UPDATE transactions SET 
                    current_step = ?,
                    step_status = ?,
                    buyer_confirmed = 0,
                    seller_confirmed = 0
                WHERE id = ?
            ");
            $stmt->execute([$new_step, $current_step, $transaction_id]);
            $_SESSION['success_message'] = "⚡ Manual Override Successful! Advanced to Step " . $new_step;
        }
        
        header("Location: transaction_tracker.php?id=" . $transaction_id);
        exit();
    }
}

// ===== AUTO-COMPLETE CHECK ON PAGE LOAD =====
if ($current_step <= $total_steps) {
    $stmt = $pdo->prepare("SELECT buyer_confirmed, seller_confirmed FROM transactions WHERE id = ?");
    $stmt->execute([$transaction_id]);
    $conf = $stmt->fetch();
    
    if ($conf['buyer_confirmed'] == 1 && $conf['seller_confirmed'] == 1) {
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
        
        if ($current_step == $total_steps) {
            $update = $pdo->prepare("UPDATE properties SET status = 'sold', updated_at = NOW() WHERE id = ?");
            $update->execute([$transaction['property_id']]);
            
            $stmt = $pdo->prepare("
                UPDATE transactions SET 
                    payment_status = 'completed',
                    agreement_signed = 1,
                    possession_transferred = 1,
                    completed_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$transaction_id]);
            
            $property_link = "../pages/property_details.php?id=" . $transaction['property_id'];
            createNotification($pdo, $transaction['buyer_id'], "🎉 Transaction complete! You now own " . $transaction['property_title'] . "!", 'success', $property_link);
            createNotification($pdo, $transaction['seller_id'], "🎉 Transaction complete! You sold " . $transaction['property_title'] . "!", 'success', $property_link);
            
            $_SESSION['success_message'] = "🎉 Transaction Complete! Property has been marked as SOLD.";
        } else {
            $_SESSION['success_message'] = "✅ Step " . $current_step . " completed by both parties! Moving to Step " . $new_step;
        }
        
        header("Location: transaction_tracker.php?id=" . $transaction_id);
        exit();
    }
}

// ===== HANDLE STEP CONFIRMATION =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_step'])) {
    $step = (int)$_POST['step'];
    if ($step == $current_step && $current_step <= $total_steps) {
        $already_confirmed = false;
        if ($is_buyer && $transaction['buyer_confirmed'] == 1) {
            $already_confirmed = true;
        } elseif ($is_seller && $transaction['seller_confirmed'] == 1) {
            $already_confirmed = true;
        }
        if (!$already_confirmed) {
            if ($is_buyer) {
                $stmt = $pdo->prepare("UPDATE transactions SET buyer_confirmed = 1 WHERE id = ?");
                $stmt->execute([$transaction_id]);
                $_SESSION['info_message'] = "✅ You confirmed Step " . $step . "! Waiting for seller.";
            } elseif ($is_seller) {
                $stmt = $pdo->prepare("UPDATE transactions SET seller_confirmed = 1 WHERE id = ?");
                $stmt->execute([$transaction_id]);
                $_SESSION['info_message'] = "✅ You confirmed Step " . $step . "! Waiting for buyer.";
            }
        } else {
            $_SESSION['info_message'] = "⏳ You already confirmed this step! Waiting for the other party.";
        }
        header("Location: transaction_tracker.php?id=" . $transaction_id);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Tracker - Manzil.pk</title>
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
        }
        .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(212,168,67,0.3); color: white; }
        .btn-success-custom {
            background: #10B981;
            color: white;
            padding: 10px 24px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }
        .btn-success-custom:hover { background: #059669; color: white; transform: translateY(-2px); }
        .text-gold { color: var(--gold); }
        .tracker-section { padding: 100px 0 60px 0; }
        .tracker-card {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(26,42,108,0.04);
        }
        .tracker-header {
            padding-bottom: 20px;
            border-bottom: 1px solid #E8EDF4;
            margin-bottom: 25px;
        }
        .tracker-header h4 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: var(--primary);
        }
        .tracker-header .status-badge {
            padding: 6px 20px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
        }
        .status-badge.in-progress { background: #F59E0B; color: white; }
        .status-badge.completed { background: #10B981; color: white; }
        
        .property-info {
            background: var(--light-bg);
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
        }
        .property-info h5 { font-weight: 600; margin: 0; }
        .property-info p { color: #6B7A8F; margin: 0; font-size: 0.9rem; }
        
        .progress-container {
            margin: 30px 0;
        }
        .progress-bar-custom {
            height: 8px;
            background: #E8EDF4;
            border-radius: 10px;
            overflow: hidden;
            position: relative;
        }
        .progress-bar-custom .fill {
            height: 100%;
            background: var(--gold);
            border-radius: 10px;
            transition: width 0.6s ease;
        }
        .progress-text {
            display: flex;
            justify-content: space-between;
            margin-top: 8px;
            font-size: 0.85rem;
            color: #6B7A8F;
        }
        .progress-text .percentage {
            font-weight: 700;
            color: var(--primary);
        }
        
        .steps-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 25px;
        }
        .step-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 14px 18px;
            border-radius: 12px;
            background: #FAFBFC;
            border: 2px solid #E8EDF4;
            transition: var(--transition);
        }
        .step-item:hover { border-color: #D5DCE6; }
        .step-item.completed {
            background: rgba(16, 185, 129, 0.06);
            border-color: #10B981;
        }
        .step-item.active {
            background: rgba(212, 168, 67, 0.06);
            border-color: var(--gold);
            box-shadow: 0 4px 20px rgba(212, 168, 67, 0.1);
        }
        .step-item.locked { opacity: 0.5; }
        .step-item .step-number {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            flex-shrink: 0;
            background: #E8EDF4;
            color: #6B7A8F;
        }
        .step-item.completed .step-number { background: #10B981; color: white; }
        .step-item.active .step-number { background: var(--gold); color: white; }
        .step-item .step-icon {
            font-size: 1.2rem;
            color: #6B7A8F;
            width: 30px;
            text-align: center;
        }
        .step-item.completed .step-icon { color: #10B981; }
        .step-item.active .step-icon { color: var(--gold); }
        .step-item .step-info { flex: 1; }
        .step-item .step-info .step-name { font-weight: 600; font-size: 0.95rem; }
        .step-item .step-info .step-desc { font-size: 0.8rem; color: #6B7A8F; margin: 0; }
        .step-item .step-status {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 50px;
        }
        .step-status.done { background: #10B981; color: white; }
        .step-status.active-status { background: var(--gold); color: white; }
        .step-status.pending-status { background: #E8EDF4; color: #6B7A8F; }
        
        .confirmation-box {
            margin-top: 20px;
            padding: 20px;
            background: var(--light-bg);
            border-radius: 12px;
            border: 2px solid #E8EDF4;
        }
        .confirmation-box .status-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 0;
        }
        .confirmation-box .status-item .icon { font-size: 1.2rem; }
        .confirmation-box .status-item .icon.confirmed { color: #10B981; }
        .confirmation-box .status-item .icon.pending { color: #F59E0B; }
        
        .action-area {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #E8EDF4;
        }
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
        .alert-custom.info {
            background: rgba(59,130,246,0.1);
            border: 1px solid rgba(59,130,246,0.2);
            color: #3B82F6;
        }
        .alert-custom.error {
            background: rgba(239,68,68,0.1);
            border: 1px solid rgba(239,68,68,0.2);
            color: #EF4444;
        }
        @media (max-width: 576px) {
            .step-item { flex-wrap: wrap; }
            .step-item .step-status { margin-left: auto; }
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

<section class="tracker-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="tracker-card">
                    
                    <div class="tracker-header d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <h4><i class="fas fa-route text-gold"></i> Transaction Tracker</h4>
                            <p class="text-muted mb-0">#<?php echo $transaction_id; ?> - <?php echo ucfirst($transaction['transaction_type']); ?></p>
                        </div>
                        <div>
                            <span class="status-badge <?php echo $current_step > $total_steps ? 'completed' : 'in-progress'; ?>">
                                <?php echo $current_step > $total_steps ? '✅ Completed' : '⏳ In Progress'; ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if(isset($_SESSION['success_message'])): ?>
                        <div class="alert-custom success">
                            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                        </div>
                    <?php endif; ?>
                    <?php if(isset($_SESSION['info_message'])): ?>
                        <div class="alert-custom info">
                            <?php echo $_SESSION['info_message']; unset($_SESSION['info_message']); ?>
                        </div>
                    <?php endif; ?>
                    <?php if(isset($_SESSION['error_message'])): ?>
                        <div class="alert-custom error">
                            <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="property-info d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <h5><?php echo htmlspecialchars($transaction['property_title']); ?></h5>
                            <p><i class="fas fa-map-marker-alt text-gold"></i> <?php echo $transaction['city']; ?></p>
                            <p class="text-muted" style="font-size: 0.8rem;">
                                Status: <strong><?php echo $transaction['property_status'] == 'sold' ? '✅ SOLD' : 'Active'; ?></strong>
                            </p>
                        </div>
                        <div class="text-end">
                            <strong>PKR <?php echo number_format($transaction['total_amount']); ?></strong>
                            <p class="text-muted" style="font-size: 0.8rem;">
                                <?php echo ucfirst($transaction['transaction_type']); ?> • 
                                Buyer: <?php echo htmlspecialchars($transaction['buyer_name']); ?>
                            </p>
                        </div>
                    </div>

                    <?php if($current_step <= $total_steps): ?>
                    <div class="card border border-warning mb-4 bg-light shadow-sm">
                        <div class="card-body d-flex justify-content-between align-items-center flex-wrap" style="gap:10px;">
                            <div>
                                <h6 class="text-dark fw-bold mb-0"><i class="fas fa-tools text-warning"></i> Manual Process Controller</h6>
                                <small class="text-muted">Force progress forward instantly without waiting for both accounts.</small>
                            </div>
                            <form method="POST" action="">
                                <button type="submit" name="force_advance_step" class="btn btn-warning fw-bold btn-sm rounded-pill px-3 text-dark" onclick="return confirm('Force complete Step <?php echo $current_step; ?> now?')">
                                    <i class="fas fa-forward me-1"></i> Force Complete Step <?php echo $current_step; ?>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="progress-container">
                        <?php 
                        $completed_steps = $current_step - 1;
                        if ($completed_steps < 0) $completed_steps = 0;
                        if ($completed_steps > $total_steps) $completed_steps = $total_steps;
                        $progress = round(($completed_steps / $total_steps) * 100);
                        if ($progress > 100) $progress = 100;
                        ?>
                        <div class="progress-bar-custom">
                            <div class="fill" style="width: <?php echo $progress; ?>%;"></div>
                        </div>
                        <div class="progress-text">
                            <span>Step <?php echo $completed_steps; ?> of <?php echo $total_steps; ?></span>
                            <span class="percentage"><?php echo $progress; ?>% Complete</span>
                        </div>
                    </div>
                    
                    <div class="steps-list">
                        <?php foreach($steps as $num => $step): 
                            $is_completed = $num < $current_step;
                            $is_active = $num == $current_step;
                            $is_locked = $num > $current_step;
                        ?>
                        <div class="step-item <?php echo $is_completed ? 'completed' : ($is_active ? 'active' : 'locked'); ?>">
                            <div class="step-number">
                                <?php if($is_completed): ?>
                                    <i class="fas fa-check"></i>
                                <?php else: ?>
                                    <?php echo $num; ?>
                                <?php endif; ?>
                            </div>
                            <div class="step-icon">
                                <i class="fas <?php echo $step['icon']; ?>"></i>
                            </div>
                            <div class="step-info">
                                <div class="step-name">
                                    <?php echo $step['name']; ?>
                                    <?php if($is_completed): ?>
                                        <span style="color: #10B981; font-size: 0.8rem; margin-left: 5px;">
                                            <i class="fas fa-check-circle"></i> Done
                                        </span>
                                    <?php elseif($is_active): ?>
                                        <span style="color: var(--gold); font-size: 0.8rem; margin-left: 5px;">
                                            <i class="fas fa-spinner fa-spin"></i> In Progress
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="step-desc"><?php echo $step['description']; ?></p>
                            </div>
                            <div class="step-status">
                                <?php if($is_completed): ?>
                                    <span class="step-status done">Completed</span>
                                <?php elseif($is_active): ?>
                                    <span class="step-status active-status">Pending</span>
                                <?php else: ?>
                                    <span class="step-status pending-status">Locked</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if($current_step <= $total_steps): ?>
                    <div class="confirmation-box">
                        <h6 style="font-weight: 600; margin-bottom: 12px;">
                            <i class="fas fa-users text-gold"></i> Confirmation Status - Step <?php echo $current_step; ?>
                        </h6>
                        <div class="status-item">
                            <span class="icon <?php echo $transaction['buyer_confirmed'] ? 'confirmed' : 'pending'; ?>">
                                <i class="fas fa-<?php echo $transaction['buyer_confirmed'] ? 'check-circle' : 'clock'; ?>"></i>
                            </span>
                            <span>
                                <strong>Buyer:</strong> <?php echo $transaction['buyer_confirmed'] ? '✅ Confirmed' : '⏳ Waiting for confirmation'; ?>
                            </span>
                        </div>
                        <div class="status-item">
                            <span class="icon <?php echo $transaction['seller_confirmed'] ? 'confirmed' : 'pending'; ?>">
                                <i class="fas fa-<?php echo $transaction['seller_confirmed'] ? 'check-circle' : 'clock'; ?>"></i>
                            </span>
                            <span>
                                <strong>Seller:</strong> <?php echo $transaction['seller_confirmed'] ? '✅ Confirmed' : '⏳ Waiting for confirmation'; ?>
                            </span>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="action-area d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                        <div>
                            <?php if($current_step <= $total_steps): ?>
                                <?php 
                                $already_confirmed = false;
                                if ($is_buyer && $transaction['buyer_confirmed'] == 1) {
                                    $already_confirmed = true;
                                } elseif ($is_seller && $transaction['seller_confirmed'] == 1) {
                                    $already_confirmed = true;
                                }
                                ?>
                                <?php if(!$already_confirmed): ?>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="confirm_step" value="1">
                                        <input type="hidden" name="step" value="<?php echo $current_step; ?>">
                                        <button type="submit" class="btn-success-custom" 
                                                onclick="return confirm('Confirm Step <?php echo $current_step; ?>?')">
                                            <i class="fas fa-check"></i> Confirm Step <?php echo $current_step; ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <div style="padding: 10px 20px; background: #E8EDF4; border-radius: 50px; color: #6B7A8F; font-weight: 600; display: inline-block;">
                                        <i class="fas fa-check-circle" style="color: #10B981;"></i> You already confirmed this step
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div style="padding: 10px 20px; background: #10B981; border-radius: 50px; color: white; font-weight: 600; display: inline-block;">
                                    <i class="fas fa-check-circle"></i> 🎉 Transaction Complete!
                                </div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <a href="../dashboard/<?php echo $user_role; ?>.php" class="btn-outline-primary-custom" style="padding: 8px 24px; font-size: 0.9rem;">
                                <i class="fas fa-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </div>
                    
                    <div class="mt-3 pt-3 border-top">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-user-circle text-gold" style="font-size: 1.5rem;"></i>
                                    <div>
                                        <small class="text-muted">Buyer</small>
                                        <div><strong><?php echo htmlspecialchars($transaction['buyer_name']); ?></strong></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-user-circle text-gold" style="font-size: 1.5rem;"></i>
                                    <div>
                                        <small class="text-muted">Seller</small>
                                        <div><strong><?php echo htmlspecialchars($transaction['seller_name']); ?></strong></div>
                                    </div>
                                </div>
                            </div>
                        </div>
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