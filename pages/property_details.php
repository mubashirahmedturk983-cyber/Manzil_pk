<?php
session_start();
require_once '../includes/db.php';

// Get property ID
$property_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($property_id <= 0) {
    header("Location: property_listing.php");
    exit();
}

// ===== FETCH PROPERTY DETAILS =====
$stmt = $pdo->prepare("
    SELECT p.*, u.fullname as seller_name, u.email as seller_email, u.phone as seller_phone,
           pi.image_path, pe.estimated_price, pe.comparison_low, pe.comparison_high,
           s.name as society_name,
           (SELECT COUNT(*) FROM property_visits pv WHERE pv.property_id = p.id) as visit_count,
           (SELECT AVG(rating) FROM reviews WHERE property_id = p.id) as avg_rating,
           (SELECT COUNT(*) FROM reviews WHERE property_id = p.id) as review_count
    FROM properties p
    LEFT JOIN users u ON p.seller_id = u.id
    LEFT JOIN property_images pi ON p.id = pi.property_id AND pi.is_primary = 1
    LEFT JOIN price_estimates pe ON p.id = pe.property_id
    LEFT JOIN societies s ON p.society_id = s.id
    WHERE p.id = ? AND p.approval_status = 'admin_approved'
");
$stmt->execute([$property_id]);
$property = $stmt->fetch();

if (!$property) {
    header("Location: property_listing.php");
    exit();
}

// Update view count
$update_stmt = $pdo->prepare("UPDATE properties SET views_count = views_count + 1 WHERE id = ?");
$update_stmt->execute([$property_id]);

// ===== FETCH PROPERTY IMAGES =====
$img_stmt = $pdo->prepare("SELECT image_path, is_primary FROM property_images WHERE property_id = ?");
$img_stmt->execute([$property_id]);
$images = $img_stmt->fetchAll();

// ===== FETCH AREA SCORES =====
$score_stmt = $pdo->prepare("
    SELECT * FROM area_scores 
    WHERE city = ? AND zone_name = ?
    LIMIT 1
");
$score_stmt->execute([$property['city'], $property['sector'] ?? '']);
$area_scores = $score_stmt->fetch();

// ===== FETCH SIMILAR PROPERTIES =====
$similar_stmt = $pdo->prepare("
    SELECT p.*, pi.image_path
    FROM properties p
    LEFT JOIN property_images pi ON p.id = pi.property_id AND pi.is_primary = 1
    WHERE p.city = ? 
    AND p.id != ? 
    AND p.approval_status = 'admin_approved'
    AND p.status != 'sold'
    LIMIT 3
");
$similar_stmt->execute([$property['city'], $property_id]);
$similar_properties = $similar_stmt->fetchAll();

// ===== FETCH REVIEWS =====
$review_stmt = $pdo->prepare("
    SELECT r.*, u.fullname as user_name
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.property_id = ?
    ORDER BY r.created_at DESC
    LIMIT 5
");
$review_stmt->execute([$property_id]);
$reviews = $review_stmt->fetchAll();

// ===== CHECK IF NEGOTIATION EXISTS =====
$buyer_id = $_SESSION['user_id'] ?? 0;
$nego_stmt = $pdo->prepare("
    SELECT id FROM negotiations 
    WHERE property_id = ? AND buyer_id = ? AND negotiation_status NOT IN ('rejected', 'accepted')
    LIMIT 1
");
$nego_stmt->execute([$property_id, $buyer_id]);
$existing_nego = $nego_stmt->fetch();

// ===== COUNT NEGOTIATIONS =====
$nego_count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM negotiations WHERE property_id = ?");
$nego_count_stmt->execute([$property_id]);
$nego_count = $nego_count_stmt->fetch()['total'];

// ===== CHECK IF ALREADY PURCHASED =====
$purchased_stmt = $pdo->prepare("
    SELECT id FROM transactions 
    WHERE property_id = ? AND buyer_id = ? AND step_status >= total_steps
");
$purchased_stmt->execute([$property_id, $buyer_id]);
$already_purchased = $purchased_stmt->fetch();

// ===== CHECK IF PENDING TRANSACTION =====
$pending_stmt = $pdo->prepare("
    SELECT id FROM transactions 
    WHERE property_id = ? AND buyer_id = ? AND step_status < total_steps
");
$pending_stmt->execute([$property_id, $buyer_id]);
$pending_transaction = $pending_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($property['title']); ?> - Manzil.pk</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;600;700;900&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #1A2A6C;
            --primary-light: #2D4A8C;
            --primary-dark: #0D1A4C;
            --secondary: #B21F1F;
            --accent: #FD8A2A;
            --gold: #D4A843;
            --gold-light: #F0D080;
            --gold-dark: #B8922E;
            --gradient-1: linear-gradient(135deg, #1A2A6C 0%, #2D4A8C 50%, #4A6FAC 100%);
            --gradient-2: linear-gradient(135deg, #B21F1F 0%, #FD8A2A 100%);
            --gradient-3: linear-gradient(135deg, #D4A843 0%, #F0D080 50%, #D4A843 100%);
            --white: #FFFFFF;
            --light-bg: #F0F4F8;
            --gray-100: #E8EDF4;
            --gray-200: #D5DCE6;
            --gray-600: #6B7A8F;
            --gray-800: #1F2A3E;
            --shadow-sm: 0 2px 12px rgba(26, 42, 108, 0.08);
            --shadow-md: 0 8px 32px rgba(26, 42, 108, 0.12);
            --shadow-lg: 0 20px 60px rgba(26, 42, 108, 0.15);
            --transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            --radius: 16px;
            --radius-lg: 24px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--light-bg);
            color: var(--gray-800);
        }

        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--light-bg); }
        ::-webkit-scrollbar-thumb { background: var(--gradient-2); border-radius: 10px; }

        /* ===== NAVBAR ===== */
        .navbar-custom {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 12px 0;
            box-shadow: 0 2px 30px rgba(26, 42, 108, 0.08);
            border-bottom: 1px solid rgba(212, 168, 67, 0.1);
        }

        .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1.8rem;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .navbar-brand i {
            background: var(--gradient-2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .nav-link {
            color: var(--gray-600) !important;
            font-weight: 500;
            padding: 8px 20px !important;
            transition: var(--transition);
            position: relative;
        }

        .nav-link:hover {
            color: var(--primary) !important;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 3px;
            background: var(--gradient-2);
            transition: var(--transition);
            transform: translateX(-50%);
            border-radius: 10px;
        }

        .nav-link:hover::after {
            width: 60%;
        }

        .btn-primary-custom {
            background: var(--gradient-1);
            color: white;
            padding: 10px 30px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: var(--transition);
        }

        .btn-primary-custom:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(26, 42, 108, 0.3);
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
        }

        .btn-outline-primary-custom:hover {
            background: var(--gradient-1);
            color: white;
            transform: translateY(-3px);
        }

        .btn-gold {
            background: var(--gradient-3);
            color: var(--primary-dark);
            padding: 12px 35px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
        }

        .btn-gold:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 10px 35px rgba(212, 168, 67, 0.4);
            color: var(--primary-dark);
        }

        .btn-buy-now {
            background: #10B981;
            color: white;
            padding: 14px;
            border-radius: 12px;
            font-weight: 700;
            border: none;
            transition: var(--transition);
            text-decoration: none;
            text-align: center;
            display: block;
            font-size: 1.1rem;
        }
        .btn-buy-now:hover {
            background: #059669;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
        }
        .btn-buy-now:disabled {
            background: #6B7A8F;
            cursor: not-allowed;
            transform: none;
        }

        .btn-track-transaction {
            background: #3B82F6;
            color: white;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            border: none;
            transition: var(--transition);
            text-decoration: none;
            text-align: center;
            display: block;
        }
        .btn-track-transaction:hover {
            background: #2563EB;
            color: white;
            transform: translateY(-2px);
        }

        .btn-nego-active {
            background: #10B981;
            color: white;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            border: none;
            transition: var(--transition);
            text-decoration: none;
            text-align: center;
            display: block;
        }
        .btn-nego-active:hover {
            background: #059669;
            color: white;
            transform: translateY(-2px);
        }

        .btn-visit-active {
            background: #3B82F6;
            color: white;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            border: none;
            transition: var(--transition);
            text-decoration: none;
            text-align: center;
            display: block;
        }
        .btn-visit-active:hover {
            background: #2563EB;
            color: white;
            transform: translateY(-2px);
        }

        /* ===== PROPERTY DETAILS ===== */
        .property-detail {
            padding: 100px 0 60px 0;
        }

        .property-gallery {
            border-radius: var(--radius-lg);
            overflow: hidden;
            background: var(--white);
            box-shadow: var(--shadow-sm);
        }

        .property-gallery .main-image {
            height: 450px;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 5rem;
            color: rgba(255,255,255,0.2);
            position: relative;
            overflow: hidden;
        }

        .property-gallery .main-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .property-gallery .main-image .badge-top {
            position: absolute;
            top: 20px;
            left: 20px;
            padding: 6px 20px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            z-index: 2;
        }

        .property-gallery .main-image .badge-top.sale { background: #10B981; color: white; }
        .property-gallery .main-image .badge-top.rent { background: #3B82F6; color: white; }
        .property-gallery .main-image .badge-top.sold { background: #6B7280; color: white; }

        .property-gallery .thumbnails {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            padding: 12px;
            background: var(--light-bg);
        }

        .property-gallery .thumbnails .thumb {
            height: 80px;
            border-radius: 12px;
            background: var(--gray-200);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: rgba(0,0,0,0.2);
            cursor: pointer;
            transition: var(--transition);
            border: 2px solid transparent;
            overflow: hidden;
        }

        .property-gallery .thumbnails .thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .property-gallery .thumbnails .thumb:hover {
            border-color: var(--gold);
        }

        /* ===== PRICE CARD ===== */
        .price-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 100px;
        }

        .price-card .price {
            font-size: 2.5rem;
            font-weight: 700;
            background: var(--gradient-2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .price-card .price-label {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .price-card .estimated-price {
            padding: 15px;
            background: var(--light-bg);
            border-radius: 12px;
            margin: 15px 0;
        }

        .price-card .estimated-price .label {
            color: var(--gray-600);
            font-size: 0.85rem;
        }

        .price-card .estimated-price .value {
            font-weight: 600;
            color: var(--gray-800);
        }

        .price-card .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 20px;
        }

        .price-card .action-buttons .btn {
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            border: none;
            transition: var(--transition);
            text-decoration: none;
            text-align: center;
        }

        .price-card .action-buttons .btn-primary {
            background: var(--gradient-1);
            color: white;
        }

        .price-card .action-buttons .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(26, 42, 108, 0.25);
        }

        .price-card .action-buttons .btn-gold {
            background: var(--gradient-3);
            color: var(--primary-dark);
        }

        .price-card .action-buttons .btn-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(212, 168, 67, 0.3);
        }

        .price-card .action-buttons .btn-outline {
            background: transparent;
            color: var(--gray-600);
            border: 2px solid var(--gray-200);
        }

        .price-card .action-buttons .btn-outline:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        /* ===== DETAIL SECTIONS ===== */
        .detail-section {
            background: var(--white);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 25px;
        }

        .detail-section .section-title {
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-100);
        }

        .detail-section .section-title i {
            color: var(--gold);
            margin-right: 10px;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .detail-grid .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid var(--gray-100);
        }

        .detail-grid .detail-item .label {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .detail-grid .detail-item .value {
            font-weight: 500;
            color: var(--gray-800);
        }

        /* ===== AREA SCORES ===== */
        .score-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .score-item {
            text-align: center;
            padding: 15px;
            background: var(--light-bg);
            border-radius: 12px;
        }

        .score-item .score-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 8px auto;
            font-size: 1.2rem;
            font-weight: 700;
            color: white;
        }

        .score-item .score-circle.high { background: #10B981; }
        .score-item .score-circle.medium { background: #F59E0B; }
        .score-item .score-circle.low { background: #EF4444; }

        .score-item .score-label {
            color: var(--gray-600);
            font-size: 0.8rem;
        }

        /* ===== SELLER INFO ===== */
        .seller-card {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px;
            background: var(--light-bg);
            border-radius: 12px;
        }

        .seller-card .avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--gradient-3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--primary-dark);
            flex-shrink: 0;
        }

        .seller-card .info h6 {
            margin: 0;
            font-weight: 600;
            color: var(--gray-800);
        }

        .seller-card .info p {
            margin: 0;
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        /* ===== SIMILAR PROPERTIES ===== */
        .similar-card {
            background: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid rgba(26, 42, 108, 0.04);
            height: 100%;
        }

        .similar-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
        }

        .similar-card .img {
            height: 160px;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: rgba(255,255,255,0.2);
        }

        .similar-card .body {
            padding: 18px;
        }

        .similar-card .body .price {
            color: var(--gold);
            font-weight: 700;
            font-size: 1.1rem;
        }

        .similar-card .body .title {
            font-weight: 600;
            color: var(--gray-800);
            font-size: 0.95rem;
            margin: 4px 0;
        }

        .similar-card .body .location {
            color: var(--gray-600);
            font-size: 0.85rem;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 991px) {
            .property-gallery .main-image { height: 300px; }
            .price-card { position: relative; top: 0; margin-top: 20px; }
            .score-grid { grid-template-columns: repeat(2, 1fr); }
            .detail-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 576px) {
            .property-gallery .main-image { height: 200px; }
            .property-gallery .thumbnails { grid-template-columns: repeat(2, 1fr); }
            .price-card .price { font-size: 1.8rem; }
            .seller-card { flex-direction: column; text-align: center; }
            .score-grid { grid-template-columns: 1fr; }
        }

        .text-gold { color: var(--gold); }
        .bg-gold-light { background: rgba(212, 168, 67, 0.1); }

        .price-card .estimated-price {
            padding: 18px;
            background: var(--light-bg);
            border-radius: 12px;
            margin: 15px 0;
        }

        .price-card .estimated-price .label {
            color: var(--gray-600);
            font-size: 0.85rem;
            font-weight: 500;
        }

        .price-card .estimated-price .value {
            font-weight: 700;
            color: var(--gray-800);
        }
    </style>
</head>
<body>

<!-- ===== NAVBAR ===== -->
<nav class="navbar navbar-expand-lg navbar-custom fixed-top">
    <div class="container">
        <a class="navbar-brand" href="../index.php">
            <i class="fas fa-building"></i> Manzil<span>.pk</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="../index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link active" href="property_listing.php">Properties</a></li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="../dashboard/<?php echo $_SESSION['role']; ?>.php">
                            <i class="fas fa-user-circle"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-primary-custom" href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="../login.php">Login</a></li>
                    <li class="nav-item">
                        <a class="btn btn-primary-custom" href="../register.php">
                            <i class="fas fa-user-plus"></i> Register
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== PROPERTY DETAIL ===== -->
<section class="property-detail">
    <div class="container">
        <div class="row g-4">
            <!-- Left Column -->
            <div class="col-lg-8">
                <!-- ====== GALLERY – UPDATED WITH FILE CHECK ====== -->
                <div class="property-gallery">
                    <div class="main-image">
                        <?php 
                        // Get primary image
                        $primary_image = array_filter($images, function($img) {
                            return $img['is_primary'] == 1;
                        });
                        $primary = !empty($primary_image) ? array_shift($primary_image) : null;
                        
                        if ($primary && file_exists('../' . $primary['image_path'])) {
                            $img_src = '../' . $primary['image_path'];
                        } else {
                            $icons = [
                                'house' => '🏠',
                                'flat' => '🏢',
                                'commercial' => '🏪',
                                'agricultural' => '🌾'
                            ];
                            $icon = $icons[$property['property_type']] ?? '🏠';
                            $img_src = 'data:image/svg+xml,' . urlencode('<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"><text y="100" font-size="80">' . $icon . '</text></svg>');
                        }
                        ?>
                        <img src="<?php echo $img_src; ?>" 
                             alt="<?php echo htmlspecialchars($property['title']); ?>"
                             style="width: 100%; height: 100%; object-fit: cover;"
                             onerror="this.style.display='none'; this.parentElement.innerHTML='<span style=\'font-size:5rem;color:rgba(255,255,255,0.2);\'>🏠</span>'">
                        
                        <span class="badge-top <?php echo strtolower($property['status']) == 'sold' ? 'sold' : $property['transaction_type']; ?>">
                            <?php echo strtolower($property['status']) == 'sold' ? 'SOLD' : strtoupper($property['transaction_type']); ?>
                        </span>
                    </div>
                    
                    <!-- Thumbnails -->
                    <div class="thumbnails">
                        <?php if(count($images) > 0): ?>
                            <?php foreach($images as $img): ?>
                            <div class="thumb">
                                <?php 
                                $thumb_path = '../' . $img['image_path'];
                                if (file_exists($thumb_path)) {
                                    echo '<img src="' . $thumb_path . '" alt="Property image" style="width:100%;height:100%;object-fit:cover;" onerror="this.style.display=\'none\'; this.parentElement.innerHTML=\'📷\'">';
                                } else {
                                    echo '📷';
                                }
                                ?>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="thumb" style="background: var(--gray-200);">📷</div>
                            <div class="thumb" style="background: var(--gray-200);">📷</div>
                            <div class="thumb" style="background: var(--gray-200);">📷</div>
                            <div class="thumb" style="background: var(--gray-200);">📷</div>
                        <?php endif; ?>
                    </div>
                </div>
                <!-- ====== END GALLERY ====== -->
                
                <!-- Title & Description -->
                <div class="detail-section">
                    <h3 class="section-title"><i class="fas fa-info-circle"></i> Property Details</h3>
                    <h4 style="font-weight: 700; color: var(--gray-800);">
                        <?php echo htmlspecialchars($property['title']); ?>
                    </h4>
                    <p style="color: var(--gray-600);">
                        <i class="fas fa-map-marker-alt text-gold"></i>
                        <?php echo $property['location']; ?>, <?php echo $property['city']; ?>
                        <?php if($property['society_name']): ?>
                            <span class="badge bg-gold-light text-gold" style="font-weight: 500;">
                                <i class="fas fa-building"></i> <?php echo $property['society_name']; ?>
                            </span>
                        <?php endif; ?>
                    </p>
                    <p style="color: var(--gray-600); line-height: 1.8; margin-top: 15px;">
                        <?php echo nl2br(htmlspecialchars($property['description'] ?? 'No description available.')); ?>
                    </p>
                </div>
                
                <!-- Specifications -->
                <div class="detail-section">
                    <h5 class="section-title"><i class="fas fa-list-ul"></i> Specifications</h5>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="label">Property Type</span>
                            <span class="value"><?php echo ucfirst($property['property_type']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Transaction Type</span>
                            <span class="value"><?php echo ucfirst($property['transaction_type']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Size</span>
                            <span class="value"><?php echo $property['size_marla']; ?> Marla</span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Status</span>
                            <span class="value"><?php echo ucfirst($property['status']); ?></span>
                        </div>
                        <?php if($property['bedrooms'] > 0): ?>
                        <div class="detail-item">
                            <span class="label">Bedrooms</span>
                            <span class="value"><?php echo $property['bedrooms']; ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if($property['bathrooms'] > 0): ?>
                        <div class="detail-item">
                            <span class="label">Bathrooms</span>
                            <span class="value"><?php echo $property['bathrooms']; ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="detail-item">
                            <span class="label">City</span>
                            <span class="value"><?php echo $property['city']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Views</span>
                            <span class="value"><?php echo $property['views_count'] + 1; ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Area Scores -->
                <?php if($area_scores): ?>
                <div class="detail-section">
                    <h5 class="section-title"><i class="fas fa-chart-bar"></i> Area Scores</h5>
                    <div class="score-grid">
                        <div class="score-item">
                            <div class="score-circle <?php echo $area_scores['safety_score'] >= 4 ? 'high' : ($area_scores['safety_score'] >= 3 ? 'medium' : 'low'); ?>">
                                <?php echo number_format($area_scores['safety_score'], 1); ?>
                            </div>
                            <div class="score-label">Safety</div>
                        </div>
                        <div class="score-item">
                            <div class="score-circle <?php echo $area_scores['facilities_score'] >= 4 ? 'high' : ($area_scores['facilities_score'] >= 3 ? 'medium' : 'low'); ?>">
                                <?php echo number_format($area_scores['facilities_score'], 1); ?>
                            </div>
                            <div class="score-label">Facilities</div>
                        </div>
                        <div class="score-item">
                            <div class="score-circle <?php echo $area_scores['investment_score'] >= 4 ? 'high' : ($area_scores['investment_score'] >= 3 ? 'medium' : 'low'); ?>">
                                <?php echo number_format($area_scores['investment_score'], 1); ?>
                            </div>
                            <div class="score-label">Investment</div>
                        </div>
                        <div class="score-item">
                            <div class="score-circle <?php echo $area_scores['infrastructure_score'] >= 4 ? 'high' : ($area_scores['infrastructure_score'] >= 3 ? 'medium' : 'low'); ?>">
                                <?php echo number_format($area_scores['infrastructure_score'], 1); ?>
                            </div>
                            <div class="score-label">Infrastructure</div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Seller Info -->
                <div class="detail-section">
                    <h5 class="section-title"><i class="fas fa-user"></i> Seller Information</h5>
                    <div class="seller-card">
                        <div class="avatar">👤</div>
                        <div class="info">
                            <h6><?php echo htmlspecialchars($property['seller_name'] ?? 'Unknown Seller'); ?></h6>
                            <p><i class="fas fa-envelope"></i> <?php echo $property['seller_email'] ?? 'Not provided'; ?></p>
                            <p><i class="fas fa-phone"></i> <?php echo $property['seller_phone'] ?? 'Not provided'; ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Reviews -->
                <div class="detail-section">
                    <h5 class="section-title"><i class="fas fa-star"></i> Reviews</h5>
                    <?php if(count($reviews) > 0): ?>
                        <?php foreach($reviews as $review): ?>
                        <div style="padding: 15px 0; border-bottom: 1px solid var(--gray-100);">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <strong><?php echo htmlspecialchars($review['user_name']); ?></strong>
                                <span style="color: var(--gold);">
                                    <?php echo str_repeat('⭐', $review['rating']); ?>
                                </span>
                            </div>
                            <p style="color: var(--gray-600); font-size: 0.9rem; margin: 5px 0 0 0;">
                                <?php echo htmlspecialchars($review['comment']); ?>
                            </p>
                            <small style="color: var(--gray-300);">
                                <?php echo date('M d, Y', strtotime($review['created_at'])); ?>
                            </small>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: var(--gray-600); text-align: center; padding: 20px 0;">
                            No reviews yet for this property.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Right Column - Price Card -->
            <div class="col-lg-4">
                <div class="price-card">
                    <div class="price">PKR <?php echo number_format($property['price']); ?></div>
                    <div class="price-label"><?php echo $property['transaction_type'] == 'rent' ? 'Monthly Rent' : 'Demand Price'; ?></div>
                    
                    <?php if($property['estimated_price'] && $property['estimated_price'] > 0): ?>
                    <div class="estimated-price">
                        <div class="label">🤖 AI Estimated Price</div>
                        <div class="value">PKR <?php echo number_format($property['estimated_price']); ?></div>
                        <?php if($property['comparison_low'] && $property['comparison_high']): ?>
                        <small style="color: var(--gray-600); font-size: 0.8rem;">
                            Range: PKR <?php echo number_format($property['comparison_low']); ?> - 
                            PKR <?php echo number_format($property['comparison_high']); ?>
                        </small>
                        <?php endif; ?>
                        
                        <?php 
                        $demand = $property['price'];
                        $estimated = $property['estimated_price'];
                        $diff = round((($demand - $estimated) / $estimated) * 100);
                        
                        if($diff > 15):
                        ?>
                        <div style="margin-top: 10px; padding: 8px 12px; background: rgba(239, 68, 68, 0.1); border-radius: 8px; color: #EF4444; font-size: 0.85rem;">
                            ⚠️ Overpriced by <?php echo $diff; ?>% compared to market
                        </div>
                        <?php elseif($diff < -15): ?>
                        <div style="margin-top: 10px; padding: 8px 12px; background: rgba(16, 185, 129, 0.1); border-radius: 8px; color: #10B981; font-size: 0.85rem;">
                            🎉 Great Deal! <?php echo abs($diff); ?>% below market
                        </div>
                        <?php else: ?>
                        <div style="margin-top: 10px; padding: 8px 12px; background: rgba(59, 130, 246, 0.1); border-radius: 8px; color: #3B82F6; font-size: 0.85rem;">
                            ✅ Fair price (±<?php echo abs($diff); ?>%)
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- ===== ACTION BUTTONS - SOLD CHECK PEHLE (CASE INSENSITIVE) ===== -->
                    <div class="action-buttons">
                        <?php 
                        // Convert status to lowercase for case-insensitive check
                        $status_lower = strtolower($property['status'] ?? '');
                        
                        // ===== FIRST CHECK: IS PROPERTY SOLD? =====
                        if($status_lower == 'sold'): 
                        ?>
                            <!-- SOLD Property - No buttons, just message -->
                            <div style="padding: 14px; background: #E8EDF4; border-radius: 12px; text-align: center; color: #6B7A8F; font-weight: 600; border: 2px solid #6B7A8F;">
                                <i class="fas fa-check-circle" style="color: #10B981;"></i> This property has been sold
                            </div>
                            
                        <?php 
                        // ===== SECOND CHECK: USER LOGGED IN? =====
                        elseif(isset($_SESSION['user_id']) && $_SESSION['role'] == 'buyer'): 
                        ?>
                            
                            <?php if($pending_transaction): ?>
                                <a href="transaction_tracker.php?id=<?php echo $pending_transaction['id']; ?>" class="btn-track-transaction">
                                    <i class="fas fa-route"></i> Track Transaction
                                </a>
                            <?php elseif($already_purchased): ?>
                                <div style="padding:14px;background:#E8EDF4;border-radius:12px;text-align:center;color:#6B7A8F;font-weight:600;">
                                    <i class="fas fa-check-circle" style="color:#10B981;"></i> You already purchased this property
                                </div>
                            <?php else: ?>
                                <a href="confirm_purchase.php?property_id=<?php echo $property['id']; ?>" class="btn-buy-now">
                                    <i class="fas fa-shopping-cart"></i> Buy Now
                                </a>
                            <?php endif; ?>
                            
                            <!-- Negotiation (only if not sold) -->
                            <?php if($existing_nego): ?>
                                <a href="negotiation_chat.php?id=<?php echo $existing_nego['id']; ?>" class="btn-nego-active">
                                    <i class="fas fa-comment"></i> Continue Negotiation
                                </a>
                            <?php else: ?>
                                <a href="negotiation_chat.php?property_id=<?php echo $property['id']; ?>" class="btn-gold">
                                    <i class="fas fa-handshake"></i> Negotiate Now
                                </a>
                            <?php endif; ?>
                            
                            <!-- Schedule Visit (only if not sold) -->
                            <a href="schedule_visit.php?property_id=<?php echo $property['id']; ?>" class="btn-visit-active">
                                <i class="fas fa-calendar-check"></i> Schedule Visit
                            </a>
                            
                        <?php 
                        // ===== THIRD CHECK: USER IS SELLER? =====
                        elseif(isset($_SESSION['user_id']) && $_SESSION['role'] == 'seller'): 
                        ?>
                            <a href="#" class="btn btn-outline" disabled>
                                <i class="fas fa-lock"></i> You are the Seller
                            </a>
                            
                        <?php 
                        // ===== FOURTH: USER NOT LOGGED IN =====
                        else: 
                        ?>
                            <!-- Agar property sold hai to "Login to Buy" nahi dikhana -->
                            <?php if($status_lower == 'sold'): ?>
                                <div style="padding: 14px; background: #E8EDF4; border-radius: 12px; text-align: center; color: #6B7A8F; font-weight: 600; border: 2px solid #6B7A8F;">
                                    <i class="fas fa-check-circle" style="color: #10B981;"></i> This property has been sold
                                </div>
                            <?php else: ?>
                                <a href="../login.php" class="btn btn-primary">
                                    <i class="fas fa-sign-in-alt"></i> Login to Buy
                                </a>
                                <a href="../register.php" class="btn-gold">
                                    <i class="fas fa-user-plus"></i> Register as Buyer
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <!-- Wishlist Button - Always visible -->
                        <button class="btn btn-outline" onclick="toggleWishlist(<?php echo $property['id']; ?>, this)">
                            <i class="far fa-heart"></i> Add to Wishlist
                        </button>
                    </div>
                    
                    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid var(--gray-100);">
                        <div style="display: flex; justify-content: space-between; color: var(--gray-600); font-size: 0.85rem;">
                            <span><i class="fas fa-eye"></i> <?php echo $property['views_count'] + 1; ?> views</span>
                            <span><i class="fas fa-star text-gold"></i> <?php echo number_format($property['avg_rating'] ?? 0, 1); ?> (<?php echo $property['review_count']; ?>)</span>
                            <span><i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($property['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Similar Properties -->
        <?php if(count($similar_properties) > 0): ?>
        <div style="margin-top: 60px;">
            <h3 class="section-title" style="font-family: 'Playfair Display', serif; font-weight: 700; margin-bottom: 30px;">
                <i class="fas fa-home text-gold"></i> Similar Properties
            </h3>
            <div class="row g-4">
                <?php foreach($similar_properties as $similar): ?>
                <div class="col-md-4">
                    <div class="similar-card">
                        <div class="img">🏠</div>
                        <div class="body">
                            <div class="price">PKR <?php echo number_format($similar['price']); ?></div>
                            <div class="title"><?php echo htmlspecialchars($similar['title']); ?></div>
                            <div class="location">
                                <i class="fas fa-map-marker-alt text-gold"></i>
                                <?php echo $similar['city']; ?>
                            </div>
                            <a href="property_details.php?id=<?php echo $similar['id']; ?>" 
                               style="color: var(--gold); text-decoration: none; font-weight: 500; display: inline-block; margin-top: 10px;">
                                View Details →
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ===== FOOTER ===== -->
<footer style="background: var(--primary-dark); padding: 30px 0; margin-top: 60px;">
    <div class="container">
        <p style="color: rgba(255,255,255,0.2); font-size: 0.85rem; text-align: center; margin: 0;">
            &copy; 2025 Manzil.pk — All Rights Reserved. Developed by Haider Ali (23-SE-076)
        </p>
    </div>
</footer>

<!-- ===== SCRIPTS ===== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ===== Wishlist Toggle =====
function toggleWishlist(propertyId, button) {
    const icon = button.querySelector('i');
    
    <?php if(!isset($_SESSION['user_id'])): ?>
        window.location.href = '../login.php';
        return;
    <?php endif; ?>
    
    if (icon.classList.contains('far')) {
        icon.classList.remove('far');
        icon.classList.add('fas');
        icon.style.color = '#D4A843';
        showToast('Added to wishlist! ❤️', 'success');
    } else {
        icon.classList.remove('fas');
        icon.classList.add('far');
        icon.style.color = '';
        showToast('Removed from wishlist', 'info');
    }
}

// ===== Toast Notification =====
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    const bgColor = type === 'success' ? '#10B981' : type === 'info' ? '#3B82F6' : '#EF4444';
    toast.style.cssText = `
        position: fixed;
        bottom: 30px;
        right: 30px;
        background: ${bgColor};
        color: white;
        padding: 16px 30px;
        border-radius: 12px;
        font-weight: 500;
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        z-index: 9999;
        animation: slideIn 0.4s ease;
        max-width: 400px;
    `;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.4s ease';
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}

// Add animation styles
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(style);
</script>
</body>
</html>