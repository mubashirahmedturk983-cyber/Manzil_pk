<?php
session_start();
require_once '../includes/db.php';

// ===== FETCH PROPERTIES WITH FILTERS =====
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$type = isset($_GET['type']) ? $_GET['type'] : '';
$city = isset($_GET['city']) ? $_GET['city'] : '';
$transaction = isset($_GET['transaction']) ? $_GET['transaction'] : '';
$min_price = isset($_GET['min_price']) ? (int)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (int)$_GET['max_price'] : 0;

// Build WHERE clause - HIDE SOLD PROPERTIES
$where = "WHERE p.approval_status = 'admin_approved' AND p.status != 'sold'";
$params = [];

if (!empty($search)) {
    $where .= " AND (p.title LIKE ? OR p.location LIKE ? OR p.city LIKE ? OR p.description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

if (!empty($type)) {
    $where .= " AND p.property_type = ?";
    $params[] = $type;
}

if (!empty($city)) {
    $where .= " AND p.city = ?";
    $params[] = $city;
}

if (!empty($transaction)) {
    $where .= " AND p.transaction_type = ?";
    $params[] = $transaction;
}

if ($min_price > 0) {
    $where .= " AND p.price >= ?";
    $params[] = $min_price;
}

if ($max_price > 0) {
    $where .= " AND p.price <= ?";
    $params[] = $max_price;
}

// Fetch properties
$stmt = $pdo->prepare("
    SELECT p.*, u.fullname as seller_name, 
           pi.image_path, pe.estimated_price,
           s.name as society_name,
           (SELECT COUNT(*) FROM property_visits pv WHERE pv.property_id = p.id) as visit_count
    FROM properties p
    LEFT JOIN users u ON p.seller_id = u.id
    LEFT JOIN property_images pi ON p.id = pi.property_id AND pi.is_primary = 1
    LEFT JOIN price_estimates pe ON p.id = pe.property_id
    LEFT JOIN societies s ON p.society_id = s.id
    $where
    GROUP BY p.id
    ORDER BY p.created_at DESC
");

if (!empty($params)) {
    $stmt->execute($params);
} else {
    $stmt->execute();
}
$properties = $stmt->fetchAll();

// Fetch cities for filter dropdown
$city_stmt = $pdo->query("
    SELECT DISTINCT city FROM properties WHERE approval_status = 'admin_approved' AND status != 'sold' ORDER BY city
");
$cities = $city_stmt->fetchAll();

// Fetch stats - EXCLUDING SOLD
$stats_stmt = $pdo->query("
    SELECT 
        COUNT(*) as total,
        COUNT(DISTINCT city) as cities,
        AVG(price) as avg_price
    FROM properties 
    WHERE approval_status = 'admin_approved' AND status != 'sold'
");
$stats = $stats_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Properties - Manzil.pk</title>
    
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <!-- Google Fonts -->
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
            --gradient-hero: linear-gradient(135deg, #0A1628 0%, #1A2A6C 40%, #2D4A8C 70%, #4A6FAC 100%);
            --white: #FFFFFF;
            --light-bg: #F0F4F8;
            --gray-100: #E8EDF4;
            --gray-200: #D5DCE6;
            --gray-300: #B0BCCD;
            --gray-600: #6B7A8F;
            --gray-800: #1F2A3E;
            --shadow-sm: 0 2px 12px rgba(26, 42, 108, 0.08);
            --shadow-md: 0 8px 32px rgba(26, 42, 108, 0.12);
            --shadow-lg: 0 20px 60px rgba(26, 42, 108, 0.15);
            --shadow-xl: 0 30px 80px rgba(26, 42, 108, 0.2);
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

        .navbar-custom {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 12px 0;
            box-shadow: 0 2px 30px rgba(26, 42, 108, 0.08);
            transition: var(--transition);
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

        .nav-link.active {
            color: var(--primary) !important;
        }
        .nav-link.active::after {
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
            position: relative;
            overflow: hidden;
        }

        .btn-primary-custom::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.6s;
        }

        .btn-primary-custom:hover::before {
            left: 100%;
        }

        .btn-primary-custom:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(26, 42, 108, 0.3);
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
            box-shadow: 0 10px 30px rgba(26, 42, 108, 0.2);
            border-color: transparent;
        }

        .btn-gold {
            background: var(--gradient-3);
            color: var(--primary-dark);
            padding: 10px 30px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: var(--transition);
        }

        .btn-gold:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 10px 35px rgba(212, 168, 67, 0.4);
        }

        /* ===== PAGE HEADER ===== */
        .page-header {
            padding: 120px 0 60px 0;
            background: var(--gradient-hero);
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(212, 168, 67, 0.1) 0%, transparent 70%);
            top: -100px;
            right: -100px;
            border-radius: 50%;
        }

        .page-header h1 {
            font-family: 'Playfair Display', serif;
            color: var(--white);
            font-weight: 700;
            font-size: 3rem;
        }

        .page-header h1 .gold-text {
            background: var(--gradient-3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-header p {
            color: rgba(255,255,255,0.6);
            font-size: 1.1rem;
        }

        .page-header .stats {
            display: flex;
            gap: 40px;
            margin-top: 20px;
        }

        .page-header .stats .stat-item {
            color: rgba(255,255,255,0.5);
        }

        .page-header .stats .stat-item .number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--white);
            display: block;
        }

        /* ===== FILTERS ===== */
        .filters-section {
            background: var(--white);
            padding: 25px 0;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 72px;
            z-index: 50;
            border-bottom: 1px solid var(--gray-100);
        }

        .filters-section .filter-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filters-section .filter-form .filter-group {
            flex: 1;
            min-width: 150px;
        }

        .filters-section .filter-form .filter-group input,
        .filters-section .filter-form .filter-group select {
            width: 100%;
            padding: 10px 16px;
            border: 2px solid var(--gray-100);
            border-radius: 12px;
            font-size: 0.9rem;
            transition: var(--transition);
            outline: none;
            background: var(--white);
            color: var(--gray-800);
        }

        .filters-section .filter-form .filter-group input:focus,
        .filters-section .filter-form .filter-group select:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 4px rgba(212, 168, 67, 0.1);
        }

        .filters-section .filter-form .filter-group input::placeholder {
            color: var(--gray-300);
        }

        .filters-section .filter-form .filter-btn {
            padding: 10px 30px;
            background: var(--gradient-2);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            transition: var(--transition);
            cursor: pointer;
            white-space: nowrap;
        }

        .filters-section .filter-form .filter-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(178, 31, 31, 0.3);
        }

        .filters-section .filter-form .reset-btn {
            padding: 10px 20px;
            background: transparent;
            color: var(--gray-600);
            border: 2px solid var(--gray-200);
            border-radius: 12px;
            font-weight: 500;
            transition: var(--transition);
            cursor: pointer;
            white-space: nowrap;
        }

        .filters-section .filter-form .reset-btn:hover {
            border-color: var(--gray-600);
            color: var(--gray-800);
        }

        .filters-section .filter-form .result-count {
            color: var(--gray-600);
            font-size: 0.9rem;
            white-space: nowrap;
        }

        /* ===== PROPERTIES GRID ===== */
        .properties-grid {
            padding: 40px 0 80px 0;
        }

        .property-card {
            background: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid rgba(26, 42, 108, 0.04);
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .property-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-xl);
            border-color: rgba(212, 168, 67, 0.2);
        }

        .property-card .card-img {
            height: 220px;
            background: var(--gradient-1);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }

        .property-card .card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .property-card .card-img .img-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 5px 16px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            z-index: 2;
        }

        .property-card .card-img .img-badge.sale {
            background: #10B981;
            color: white;
        }

        .property-card .card-img .img-badge.rent {
            background: #3B82F6;
            color: white;
        }

        .property-card .card-img .img-badge.sold {
            background: #6B7280;
            color: white;
        }

        .property-card .card-img .views-badge {
            position: absolute;
            bottom: 15px;
            left: 15px;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(10px);
            color: white;
            padding: 4px 14px;
            border-radius: 50px;
            font-size: 11px;
            z-index: 2;
        }

        .property-card .card-img .wishlist-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255,255,255,0.9);
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            cursor: pointer;
            z-index: 2;
        }

        .property-card .card-img .wishlist-btn:hover {
            background: var(--gradient-2);
            color: white;
            transform: scale(1.1);
        }

        .property-card .card-body {
            padding: 22px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .property-card .card-body .price {
            background: var(--gradient-2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 1.3rem;
            font-weight: 700;
        }

        .property-card .card-body .title {
            color: var(--gray-800);
            font-weight: 600;
            font-size: 1rem;
            margin: 6px 0;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .property-card .card-body .location {
            color: var(--gray-600);
            font-size: 0.85rem;
        }

        .property-card .card-body .location i {
            color: var(--gold);
        }

        .property-card .card-body .details {
            display: flex;
            gap: 15px;
            margin: 12px 0;
            padding: 12px 0;
            border-top: 1px solid var(--gray-100);
            border-bottom: 1px solid var(--gray-100);
        }

        .property-card .card-body .details span {
            color: var(--gray-600);
            font-size: 0.8rem;
        }

        .property-card .card-body .details span i {
            color: var(--gold);
            margin-right: 4px;
        }

        .property-card .card-body .seller-info {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0 15px 0;
            font-size: 0.85rem;
            color: var(--gray-600);
        }

        .property-card .card-body .seller-info i {
            color: var(--gold);
        }

        .property-card .card-body .btn-view {
            width: 100%;
            padding: 11px;
            background: var(--gradient-1);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            transition: var(--transition);
            text-align: center;
            text-decoration: none;
            margin-top: auto;
        }

        .property-card .card-body .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(26, 42, 108, 0.25);
            color: white;
        }

        /* ===== NO RESULTS ===== */
        .no-results {
            text-align: center;
            padding: 60px 20px;
        }

        .no-results .icon {
            font-size: 4rem;
            opacity: 0.2;
            margin-bottom: 20px;
        }

        .no-results h3 {
            color: var(--gray-800);
            font-weight: 600;
        }

        .no-results p {
            color: var(--gray-600);
        }

        /* ===== FOOTER ===== */
        .footer {
            background: var(--primary-dark);
            padding: 40px 0 30px 0;
        }

        .footer p {
            color: rgba(255,255,255,0.2);
            font-size: 0.85rem;
            text-align: center;
            margin: 0;
        }

        @media (max-width: 991px) {
            .page-header h1 { font-size: 2.5rem; }
            .filters-section .filter-form .filter-group { min-width: 120px; }
        }

        @media (max-width: 768px) {
            .page-header { padding: 100px 0 40px 0; }
            .page-header h1 { font-size: 2rem; }
            .page-header .stats { gap: 20px; flex-wrap: wrap; }
            .filters-section .filter-form { flex-direction: column; align-items: stretch; }
            .filters-section .filter-form .filter-group { min-width: 100%; }
            .filters-section .filter-form .result-count { text-align: center; }
            .property-card .card-img { height: 180px; }
        }
    </style>
</head>
<body>

<!-- ===== NAVBAR ===== -->
<nav class="navbar navbar-expand-lg navbar-custom fixed-top">
    <div class="container">
        <a class="navbar-brand" href="../index.php">
            <!-- Custom logo image aligned exactly like the old icon -->
            <img src="../assets/images/logo.jfif" alt="Manzil.pk Logo" style="height: 24px; width: auto; vertical-align: -3px; margin-right: 6px; border-radius: 3px;">
            Manzil<span>.pk</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="../index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link active" href="property_listing.php">Properties</a></li>
                <li class="nav-item"><a class="nav-link" href="../index.php#features">Features</a></li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item"><a class="nav-link" href="../dashboard/<?php echo $_SESSION['role']; ?>.php"><i class="fas fa-user-circle"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="btn btn-outline-primary-custom" href="../logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="../login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-primary-custom" href="../register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== PAGE HEADER ===== -->
<section class="page-header">
    <div class="container">
        <h1>Explore <span class="gold-text">Properties</span></h1>
        <p>Find your dream property from our verified listings across Pakistan</p>
        <div class="stats">
            <div class="stat-item"><span class="number"><?php echo number_format($stats['total'] ?? 0); ?></span>Properties Available</div>
            <div class="stat-item"><span class="number"><?php echo number_format($stats['cities'] ?? 0); ?></span>Cities</div>
            <div class="stat-item"><span class="number">PKR <?php echo number_format($stats['avg_price'] ?? 0); ?></span>Avg Price</div>
        </div>
    </div>
</section>

<!-- ===== FILTERS ===== -->
<section class="filters-section">
    <div class="container">
        <form class="filter-form" method="GET" action="">
            <div class="filter-group" style="flex: 2;">
                <input type="text" name="search" placeholder="🔍 Search properties..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="filter-group">
                <select name="type">
                    <option value="">All Types</option>
                    <option value="house" <?php echo $type == 'house' ? 'selected' : ''; ?>>House</option>
                    <option value="flat" <?php echo $type == 'flat' ? 'selected' : ''; ?>>Flat</option>
                    <option value="commercial" <?php echo $type == 'commercial' ? 'selected' : ''; ?>>Commercial</option>
                    <option value="agricultural" <?php echo $type == 'agricultural' ? 'selected' : ''; ?>>Agricultural</option>
                </select>
            </div>
            <div class="filter-group">
                <select name="city">
                    <option value="">All Cities</option>
                    <?php foreach($cities as $city_option): ?>
                    <option value="<?php echo $city_option['city']; ?>" <?php echo $city == $city_option['city'] ? 'selected' : ''; ?>><?php echo $city_option['city']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <select name="transaction">
                    <option value="">All Types</option>
                    <option value="sell" <?php echo $transaction == 'sell' ? 'selected' : ''; ?>>For Sale</option>
                    <option value="rent" <?php echo $transaction == 'rent' ? 'selected' : ''; ?>>For Rent</option>
                </select>
            </div>
            <button type="submit" class="filter-btn"><i class="fas fa-filter"></i> Filter</button>
            <a href="property_listing.php" class="reset-btn"><i class="fas fa-times"></i> Reset</a>
            <span class="result-count"><?php echo count($properties); ?> properties found</span>
        </form>
    </div>
</section>

<!-- ===== PROPERTIES GRID ===== -->
<section class="properties-grid">
    <div class="container">
        <?php if(count($properties) > 0): ?>
        <div class="row g-4">
            <?php foreach($properties as $property): ?>
            <div class="col-md-4 col-sm-6">
                <div class="property-card">
                    <!-- ====== CARD IMAGE – UPDATED WITH FILE CHECK ====== -->
                    <div class="card-img">
                        <?php 
                        // Check if image exists
                        $image_path = $property['image_path'] ?? null;
                        if ($image_path && file_exists('../' . $image_path)) {
                            $img_src = '../' . $image_path;
                        } else {
                            // Default placeholder based on property type
                            $icons = [
                                'house' => '🏠',
                                'flat' => '🏢',
                                'commercial' => '🏪',
                                'agricultural' => '🌾'
                            ];
                            $icon = $icons[$property['property_type']] ?? '🏠';
                            $img_src = 'data:image/svg+xml,' . urlencode('<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><text y="50" font-size="50">' . $icon . '</text></svg>');
                        }
                        ?>
                        <img src="<?php echo $img_src; ?>" 
                             alt="<?php echo htmlspecialchars($property['title']); ?>"
                             style="width: 100%; height: 100%; object-fit: cover;"
                             onerror="this.style.display='none'; this.parentElement.innerHTML='<span style=\'font-size:4rem;opacity:0.3;\'>🏠</span>'">
                        
                        <!-- Badge -->
                        <span class="img-badge <?php echo $property['status'] == 'sold' ? 'sold' : $property['transaction_type']; ?>">
                            <?php echo $property['status'] == 'sold' ? 'SOLD' : strtoupper($property['transaction_type']); ?>
                        </span>
                        
                        <!-- Views Badge -->
                        <span class="views-badge">
                            <i class="fas fa-eye"></i> <?php echo $property['views_count'] + rand(5, 30); ?> views
                        </span>
                        
                        <!-- Wishlist Button -->
                        <button class="wishlist-btn" onclick="toggleWishlist(<?php echo $property['id']; ?>, this)">
                            <i class="far fa-heart"></i>
                        </button>
                    </div>
                    <!-- ====== END CARD IMAGE ====== -->
                    
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div><span class="price">PKR <?php echo number_format($property['price']); ?></span></div>
                            <?php if($property['society_name']): ?>
                            <span style="background:rgba(212,168,67,0.12);color:var(--gold);padding:2px 12px;border-radius:50px;font-size:10px;font-weight:600;"><?php echo $property['society_name']; ?></span>
                            <?php endif; ?>
                        </div>
                        <h5 class="title"><?php echo $property['title']; ?></h5>
                        <p class="location"><i class="fas fa-map-marker-alt"></i> <?php echo $property['location']; ?>, <?php echo $property['city']; ?></p>
                        <div class="details">
                            <span><i class="fas fa-vector-square"></i> <?php echo $property['size_marla']; ?> Marla</span>
                            <?php if($property['bedrooms'] > 0): ?>
                            <span><i class="fas fa-bed"></i> <?php echo $property['bedrooms']; ?></span>
                            <?php endif; ?>
                            <?php if($property['bathrooms'] > 0): ?>
                            <span><i class="fas fa-bath"></i> <?php echo $property['bathrooms']; ?></span>
                            <?php endif; ?>
                            <span><i class="fas fa-tag"></i> <?php echo ucfirst($property['property_type']); ?></span>
                        </div>
                        <div class="seller-info"><i class="fas fa-user"></i> <?php echo $property['seller_name'] ?? 'Unknown Seller'; ?></div>
                        <a href="property_details.php?id=<?php echo $property['id']; ?>" class="btn-view"><i class="fas fa-eye"></i> View Details</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="no-results">
            <div class="icon">🔍</div>
            <h3>No properties found</h3>
            <p>We couldn't find any properties matching your criteria. Try adjusting your filters.</p>
            <a href="property_listing.php" class="btn-gold" style="display:inline-block;text-decoration:none;margin-top:15px;"><i class="fas fa-undo"></i> Reset Filters</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ===== FOOTER ===== -->
<footer class="footer">
    <div class="container">
        <p>&copy; 2025 Manzil.pk — All Rights Reserved. Developed by Haider Ali (23-SE-076)</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.addEventListener('scroll', function() {
    const navbar = document.querySelector('.navbar-custom');
    if (window.scrollY > 50) navbar.classList.add('scrolled');
    else navbar.classList.remove('scrolled');
});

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
        fetch('../php/wishlist_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=add&property_id=' + propertyId
        })
        .then(response => response.json())
        .then(data => { if (data.success) showToast('Added to wishlist! ❤️', 'success'); })
        .catch(error => console.error('Error:', error));
    } else {
        icon.classList.remove('fas');
        icon.classList.add('far');
        icon.style.color = '';
        fetch('../php/wishlist_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=remove&property_id=' + propertyId
        })
        .then(response => response.json())
        .then(data => { if (data.success) showToast('Removed from wishlist', 'info'); })
        .catch(error => console.error('Error:', error));
    }
}

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    const bgColor = type === 'success' ? '#10B981' : type === 'info' ? '#3B82F6' : '#EF4444';
    toast.style.cssText = `position:fixed;bottom:30px;right:30px;background:${bgColor};color:white;padding:16px 30px;border-radius:12px;font-weight:500;box-shadow:0 10px 40px rgba(0,0,0,0.15);z-index:9999;animation:slideIn 0.4s ease;max-width:400px;`;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.4s ease';
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}

const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    @keyframes slideOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
`;
document.head.appendChild(style);
</script>

</body>
</html>