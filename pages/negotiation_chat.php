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

// Get property ID or negotiation ID
$property_id = isset($_GET['property_id']) ? (int)$_GET['property_id'] : 0;
$negotiation_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($property_id <= 0 && $negotiation_id <= 0) {
    header("Location: property_listing.php");
    exit();
}

// If negotiation_id is provided, get property_id from it
if ($negotiation_id > 0) {
    $stmt = $pdo->prepare("SELECT property_id FROM negotiations WHERE id = ?");
    $stmt->execute([$negotiation_id]);
    $result = $stmt->fetch();
    if ($result) {
        $property_id = $result['property_id'];
    }
}

// ===== FETCH PROPERTY DETAILS =====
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

// Check if user is seller or buyer
$is_seller = ($user_id == $property['seller_id']);
$is_buyer = !$is_seller && $user_role == 'buyer';

if (!$is_seller && !$is_buyer) {
    header("Location: property_listing.php");
    exit();
}

// ===== GET OR CREATE NEGOTIATION =====
if ($negotiation_id > 0) {
    $stmt = $pdo->prepare("
        SELECT n.*, u.fullname as buyer_name, u2.fullname as seller_name
        FROM negotiations n
        JOIN users u ON n.buyer_id = u.id
        JOIN users u2 ON n.seller_id = u2.id
        WHERE n.id = ? AND n.property_id = ?
    ");
    $stmt->execute([$negotiation_id, $property_id]);
    $negotiation = $stmt->fetch();
    
    if (!$negotiation) {
        header("Location: property_listing.php");
        exit();
    }
} else {
    // Check if negotiation already exists
    $stmt = $pdo->prepare("
        SELECT * FROM negotiations 
        WHERE property_id = ? AND buyer_id = ? AND negotiation_status != 'rejected'
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute([$property_id, $user_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $negotiation_id = $existing['id'];
        $negotiation = $existing;
    } else {
        // Create new negotiation
        $stmt = $pdo->prepare("
            INSERT INTO negotiations (property_id, buyer_id, seller_id, sender_role, negotiation_status, created_at)
            VALUES (?, ?, ?, 'buyer', 'ongoing', NOW())
        ");
        $stmt->execute([$property_id, $user_id, $property['seller_id']]);
        $negotiation_id = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare("
            SELECT n.*, u.fullname as buyer_name, u2.fullname as seller_name
            FROM negotiations n
            JOIN users u ON n.buyer_id = u.id
            JOIN users u2 ON n.seller_id = u2.id
            WHERE n.id = ?
        ");
        $stmt->execute([$negotiation_id]);
        $negotiation = $stmt->fetch();
    }
}

// ===== FETCH MESSAGES =====
$stmt = $pdo->prepare("SELECT * FROM negotiations WHERE id = ? ORDER BY created_at ASC");
$stmt->execute([$negotiation_id]);
$messages = $stmt->fetchAll();

// ===== DEBUG: Check if messages exist =====
// Uncomment below lines to debug
// echo "<pre>";
// print_r($messages);
// echo "</pre>";
// exit();

// ===== HANDLE NEW MESSAGE =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    $offer_price = !empty($_POST['offer_price']) ? (float)$_POST['offer_price'] : null;
    $sender_role = $_POST['sender_role'] ?? ($is_seller ? 'seller' : 'buyer');
    
    if (!empty($message) || $offer_price > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO negotiations (property_id, buyer_id, seller_id, message, offer_price, sender_role, negotiation_status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 'ongoing', NOW())
        ");
        $stmt->execute([
            $property_id,
            $negotiation['buyer_id'],
            $negotiation['seller_id'],
            $message,
            $offer_price,
            $sender_role
        ]);
        
        // Create notification for other party
        $other_user_id = ($is_seller) ? $negotiation['buyer_id'] : $negotiation['seller_id'];
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, message, type, created_at)
            VALUES (?, ?, 'info', NOW())
        ");
        $stmt->execute([$other_user_id, "New message in negotiation for " . $property['title']]);
    }
    
    header("Location: negotiation_chat.php?id=" . $negotiation_id);
    exit();
}

// ===== HANDLE ACCEPT/REJECT =====
if (isset($_GET['action']) && $is_seller) {
    $action = $_GET['action'];
    
    if ($action == 'accept') {
        $stmt = $pdo->prepare("
            UPDATE negotiations SET negotiation_status = 'accepted' 
            WHERE id = ? AND seller_id = ?
        ");
        $stmt->execute([$negotiation_id, $user_id]);
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, message, type, created_at)
            VALUES (?, ?, 'success', NOW())
        ");
        $stmt->execute([$negotiation['buyer_id'], "Offer accepted for " . $property['title'] . "!"]);
        
    } elseif ($action == 'reject') {
        $stmt = $pdo->prepare("
            UPDATE negotiations SET negotiation_status = 'rejected' 
            WHERE id = ? AND seller_id = ?
        ");
        $stmt->execute([$negotiation_id, $user_id]);
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, message, type, created_at)
            VALUES (?, ?, 'danger', NOW())
        ");
        $stmt->execute([$negotiation['buyer_id'], "Offer rejected for " . $property['title']]);
    }
    
    header("Location: negotiation_chat.php?id=" . $negotiation_id);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Negotiation - <?php echo htmlspecialchars($property['title'] ?? 'Property'); ?></title>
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
        .btn-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(212,168,67,0.3);
            color: white;
        }
        .text-gold { color: var(--gold); }
        .chat-container { padding: 100px 0 60px 0; }
        .chat-card {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            border: none;
        }
        .chat-header {
            padding: 20px 25px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .chat-header .property-info h5 { font-weight: 600; margin: 0; }
        .chat-header .property-info p { color: #6B7A8F; font-size: 0.9rem; margin: 0; }
        .chat-header .status-badge {
            padding: 6px 18px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-badge.ongoing { background: #F59E0B; color: white; }
        .status-badge.accepted { background: #10B981; color: white; }
        .status-badge.rejected { background: #EF4444; color: white; }
        .chat-messages {
            padding: 20px 25px;
            height: 400px;
            overflow-y: auto;
            background: #FAFBFC;
        }
        .chat-messages .message { margin-bottom: 15px; display: flex; flex-direction: column; }
        .chat-messages .message.sent { align-items: flex-end; }
        .chat-messages .message.received { align-items: flex-start; }
        .chat-messages .message .bubble {
            max-width: 70%;
            padding: 12px 18px;
            border-radius: 18px;
            position: relative;
        }
        .chat-messages .message.sent .bubble {
            background: var(--primary);
            color: white;
            border-bottom-right-radius: 4px;
        }
        .chat-messages .message.received .bubble {
            background: white;
            color: #1F2A3E;
            border: 1px solid #E8EDF4;
            border-bottom-left-radius: 4px;
        }
        .chat-messages .message .bubble .time {
            font-size: 0.7rem;
            opacity: 0.6;
            margin-top: 5px;
            display: block;
        }
        .chat-messages .message .bubble .sender-label {
            font-size: 0.7rem;
            font-weight: 600;
            opacity: 0.6;
            margin-bottom: 3px;
            display: block;
        }
        .chat-input {
            padding: 20px 25px;
            border-top: 1px solid #eee;
            background: white;
        }
        .chat-input form { display: flex; gap: 10px; flex-wrap: wrap; }
        .chat-input form .input-group {
            flex: 1;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .chat-input form .input-group input[type="text"] {
            flex: 1;
            padding: 12px 18px;
            border: 2px solid #E8EDF4;
            border-radius: 50px;
            font-size: 0.95rem;
            outline: none;
            min-width: 150px;
        }
        .chat-input form .input-group input[type="text"]:focus { border-color: var(--gold); }
        .chat-input form .input-group input[type="number"] {
            width: 150px;
            padding: 12px 18px;
            border: 2px solid #E8EDF4;
            border-radius: 50px;
            font-size: 0.95rem;
            outline: none;
        }
        .chat-input form .input-group input[type="number"]:focus { border-color: var(--gold); }
        .chat-input form button {
            padding: 12px 30px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            white-space: nowrap;
        }
        .chat-input form button.btn-gold:hover { transform: translateY(-2px); }
        .chat-input form .offer-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
        }
        .chat-input form .offer-toggle label { font-size: 0.9rem; color: #6B7A8F; cursor: pointer; }
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        .action-buttons .btn-sm {
            padding: 6px 20px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            border: none;
        }
        .action-buttons .btn-sm.accept { background: #10B981; color: white; }
        .action-buttons .btn-sm.accept:hover { background: #059669; }
        .action-buttons .btn-sm.reject { background: #EF4444; color: white; }
        .action-buttons .btn-sm.reject:hover { background: #DC2626; }
        
        /* Offer Box Style */
        .offer-box {
            margin-top: 8px;
            padding: 10px 14px;
            border-radius: 10px;
            border-left: 4px solid #D4A843;
        }
        .offer-box.sent {
            background: rgba(255,255,255,0.15);
        }
        .offer-box.received {
            background: rgba(212, 168, 67, 0.12);
        }
        .offer-box .offer-label {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.7);
        }
        .offer-box.received .offer-label {
            color: #6B7A8F;
        }
        .offer-box .offer-amount {
            font-size: 1.3rem;
            font-weight: 700;
            color: #D4A843;
        }

        @media (max-width: 576px) {
            .chat-messages { height: 300px; }
            .chat-input form .input-group input[type="number"] { width: 100%; }
            .chat-header { flex-direction: column; align-items: flex-start; }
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

<div class="chat-container">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="chat-card">
                    <!-- Header -->
                    <div class="chat-header">
                        <div class="property-info">
                            <h5><i class="fas fa-home text-gold"></i> <?php echo htmlspecialchars($property['title'] ?? 'Property'); ?></h5>
                            <p><i class="fas fa-map-marker-alt text-gold"></i> PKR <?php echo number_format($property['price'] ?? 0); ?></p>
                            <p class="text-muted" style="font-size: 0.8rem;">
                                <?php if($is_seller): ?>
                                    Buyer: <strong><?php echo htmlspecialchars($negotiation['buyer_name'] ?? 'Buyer'); ?></strong>
                                <?php else: ?>
                                    Seller: <strong><?php echo htmlspecialchars($negotiation['seller_name'] ?? 'Seller'); ?></strong>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div>
                            <span class="status-badge <?php echo $negotiation['negotiation_status'] ?? 'ongoing'; ?>">
                                <?php echo strtoupper($negotiation['negotiation_status'] ?? 'ONGOING'); ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Messages -->
                    <div class="chat-messages" id="chatMessages">
                        <?php if(count($messages) > 0): ?>
                            <?php foreach($messages as $msg): ?>
                                <?php if(empty($msg['message']) && (empty($msg['offer_price']) || $msg['offer_price'] == 0)) continue; ?>
                                <?php 
                                $is_sent = ($msg['sender_role'] == 'buyer' && $is_buyer) || ($msg['sender_role'] == 'seller' && $is_seller);
                                $sender_name = $msg['sender_role'] == 'buyer' ? ($negotiation['buyer_name'] ?? 'Buyer') : ($negotiation['seller_name'] ?? 'Seller');
                                $has_offer = !empty($msg['offer_price']) && $msg['offer_price'] > 0;
                                ?>
                                <div class="message <?php echo $is_sent ? 'sent' : 'received'; ?>">
                                    <div class="bubble">
                                        <span class="sender-label"><?php echo htmlspecialchars($sender_name); ?> (<?php echo ucfirst($msg['sender_role'] ?? 'user'); ?>)</span>
                                        
                                        <?php if(!empty($msg['message'])): ?>
                                            <div><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                                        <?php endif; ?>
                                        
                                        <?php if($has_offer): ?>
                                            <div class="offer-box <?php echo $is_sent ? 'sent' : 'received'; ?>">
                                                <span class="offer-label">💰 Offer Price</span>
                                                <div class="offer-amount">PKR <?php echo number_format($msg['offer_price']); ?></div>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <span class="time"><?php echo date('M d, h:i A', strtotime($msg['created_at'] ?? date('Y-m-d H:i:s'))); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align: center; padding: 40px 0; color: #6B7A8F;">
                                <p>No messages yet. Start negotiating!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Input -->
                    <div class="chat-input">
                        <?php if(isset($negotiation['negotiation_status']) && $negotiation['negotiation_status'] == 'ongoing'): ?>
                        <form method="POST" action="">
                            <div class="input-group">
                                <input type="text" name="message" placeholder="Type your message..." required>
                                <input type="number" name="offer_price" placeholder="Offer (PKR)" step="1000" min="0">
                                <?php if($is_seller): ?>
                                    <input type="hidden" name="sender_role" value="seller">
                                <?php else: ?>
                                    <input type="hidden" name="sender_role" value="buyer">
                                <?php endif; ?>
                                <button type="submit" class="btn-gold">
                                    <i class="fas fa-paper-plane"></i> Send
                                </button>
                            </div>
                            <div class="offer-toggle">
                                <label>
                                    <i class="fas fa-info-circle text-gold"></i> 
                                    Enter amount in the offer field to make a price offer
                                </label>
                            </div>
                        </form>
                        <?php if($is_seller): ?>
                            <div class="action-buttons">
                                <button class="btn-sm accept" onclick="acceptOffer(<?php echo $negotiation_id; ?>)">
                                    <i class="fas fa-check"></i> Accept Offer
                                </button>
                                <button class="btn-sm reject" onclick="rejectOffer(<?php echo $negotiation_id; ?>)">
                                    <i class="fas fa-times"></i> Reject Offer
                                </button>
                            </div>
                        <?php endif; ?>
                        <?php else: ?>
                        <div style="text-align: center; padding: 10px; background: #E8EDF4; border-radius: 12px; color: #6B7A8F;">
                            <i class="fas fa-lock"></i> This negotiation has been <strong><?php echo $negotiation['negotiation_status'] ?? 'closed'; ?></strong>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="mt-3">
                    <?php if($is_seller): ?>
                        <a href="../dashboard/seller_negotiations.php" class="btn-outline-primary-custom">
                            <i class="fas fa-arrow-left"></i> Back to Negotiations
                        </a>
                    <?php else: ?>
                        <a href="property_details.php?id=<?php echo $property_id; ?>" class="btn-outline-primary-custom">
                            <i class="fas fa-arrow-left"></i> Back to Property
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<footer style="background: #0D1A4C; padding: 20px 0; margin-top: 60px;">
    <div class="container">
        <p style="color: rgba(255,255,255,0.2); font-size: 0.85rem; text-align: center; margin: 0;">
            &copy; 2025 Manzil.pk — All Rights Reserved.
        </p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const chatMessages = document.getElementById('chatMessages');
    chatMessages.scrollTop = chatMessages.scrollHeight;
});

function acceptOffer(negotiationId) {
    if (confirm('Are you sure you want to accept this offer?')) {
        window.location.href = 'negotiation_chat.php?id=' + negotiationId + '&action=accept';
    }
}

function rejectOffer(negotiationId) {
    if (confirm('Are you sure you want to reject this offer?')) {
        window.location.href = 'negotiation_chat.php?id=' + negotiationId + '&action=reject';
    }
}

setTimeout(function() { location.reload(); }, 30000);
</script>
</body>
</html>