<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in and is a seller
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] !== 'seller') {
    header("Location: ../index.php");
    exit();
}

$seller_id = $_SESSION['user_id'];

// ===== FETCH SOCIETIES FOR DROPDOWN =====
$society_stmt = $pdo->query("
    SELECT id, name, city FROM societies 
    WHERE approval_status = 'approved' 
    ORDER BY name
");
$societies = $society_stmt->fetchAll();

// ===== FETCH SELLER'S EXISTING PROPERTIES COUNT =====
$count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM properties WHERE seller_id = ?");
$count_stmt->execute([$seller_id]);
$property_count = $count_stmt->fetch()['total'];

// Get current property data from session if coming back from error
$form_data = $_SESSION['property_form_data'] ?? [];
unset($_SESSION['property_form_data']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Property - Manzil.pk</title>
    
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

        /* ===== ADD PROPERTY ===== */
        .add-property-section {
            padding: 100px 0 60px 0;
        }

        .form-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 40px;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(26, 42, 108, 0.04);
        }

        .form-card .form-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .form-card .form-header .icon-wrapper {
            width: 70px;
            height: 70px;
            background: var(--gradient-3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px auto;
            font-size: 2rem;
            color: var(--primary-dark);
            box-shadow: 0 8px 30px rgba(212, 168, 67, 0.3);
        }

        .form-card .form-header h2 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: var(--primary-dark);
        }

        .form-card .form-header h2 .gold-text {
            color: var(--gold);
        }

        .form-card .form-header p {
            color: var(--gray-600);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            font-weight: 600;
            color: var(--gray-800);
            font-size: 0.9rem;
            margin-bottom: 6px;
            display: block;
        }

        .form-group label .required {
            color: #EF4444;
            margin-left: 2px;
        }

        .form-group .form-control,
        .form-group .form-select {
            padding: 12px 16px;
            border: 2px solid var(--gray-100);
            border-radius: 12px;
            font-size: 0.95rem;
            transition: var(--transition);
            background: var(--white);
            color: var(--gray-800);
        }

        .form-group .form-control:focus,
        .form-group .form-select:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 4px rgba(212, 168, 67, 0.1);
        }

        .form-group .form-control::placeholder {
            color: var(--gray-200);
        }

        .form-group textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .form-group .form-text {
            color: var(--gray-600);
            font-size: 0.8rem;
            margin-top: 4px;
        }

        /* ===== AI PRICE WIDGET (Simple - No Scam Protection) ===== */
        .ai-price-widget {
            background: var(--light-bg);
            border-radius: var(--radius);
            padding: 25px;
            border: 2px dashed var(--gold);
            position: relative;
            margin-top: 20px;
        }

        .ai-price-widget .ai-badge {
            position: absolute;
            top: -12px;
            right: 20px;
            background: var(--gradient-3);
            color: var(--primary-dark);
            padding: 4px 20px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 700;
        }

        .ai-price-widget .price-display {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }

        .ai-price-widget .price-display .estimated {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
        }

        .ai-price-widget .price-display .range {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .ai-price-widget .price-display .confidence {
            background: #10B981;
            color: white;
            padding: 4px 16px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }

        .ai-price-widget .factors {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--gray-200);
        }

        .ai-price-widget .factors .factor {
            font-size: 0.85rem;
            color: var(--gray-600);
        }

        .ai-price-widget .factors .factor i {
            color: var(--gold);
            margin-right: 5px;
        }

        /* ===== IMAGE UPLOAD ===== */
        .image-upload-area {
            border: 2px dashed var(--gray-200);
            border-radius: var(--radius);
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background: var(--light-bg);
        }

        .image-upload-area:hover {
            border-color: var(--gold);
            background: rgba(212, 168, 67, 0.05);
        }

        .image-upload-area .icon {
            font-size: 3rem;
            color: var(--gray-200);
            margin-bottom: 10px;
        }

        .image-upload-area .text {
            color: var(--gray-600);
        }

        .image-upload-area .text strong {
            color: var(--gold);
        }

        .image-preview {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .image-preview .preview-item {
            width: 100px;
            height: 100px;
            border-radius: 12px;
            background: var(--gray-200);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            position: relative;
            border: 2px solid var(--gray-200);
            overflow: hidden;
        }

        .image-preview .preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .image-preview .preview-item .remove {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #EF4444;
            color: white;
            border: none;
            font-size: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ===== SUBMIT ===== */
        .btn-submit {
            width: 100%;
            padding: 16px;
            background: var(--gradient-3);
            color: var(--primary-dark);
            border: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1.1rem;
            transition: var(--transition);
            cursor: pointer;
        }

        .btn-submit:hover {
            transform: translateY(-3px) scale(1.01);
            box-shadow: 0 15px 40px rgba(212, 168, 67, 0.3);
        }

        .btn-submit i {
            margin-right: 8px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .form-card {
                padding: 25px 20px;
            }
            .ai-price-widget .price-display .estimated {
                font-size: 1.5rem;
            }
            .image-preview .preview-item {
                width: 80px;
                height: 80px;
            }
        }

        .alert-custom {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }

        .alert-custom.error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #EF4444;
        }

        .alert-custom.success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #10B981;
        }

        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }

        .step-indicator::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--gray-200);
            transform: translateY(-50%);
            z-index: 0;
        }

        .step-indicator .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            z-index: 1;
        }

        .step-indicator .step .number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gray-200);
            color: var(--gray-600);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .step-indicator .step.active .number {
            background: var(--gradient-3);
            color: var(--primary-dark);
        }

        .step-indicator .step .label {
            font-size: 0.75rem;
            color: var(--gray-600);
            margin-top: 5px;
        }

        .step-indicator .step.active .label {
            color: var(--gold);
            font-weight: 600;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 576px) {
            .form-row {
                grid-template-columns: 1fr;
            }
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
                <li class="nav-item"><a class="nav-link" href="property_listing.php">Properties</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="../dashboard/seller.php">
                        <i class="fas fa-user-circle"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="btn btn-outline-primary-custom" href="../logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== ADD PROPERTY ===== -->
<section class="add-property-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="form-card">
                    <div class="form-header">
                        <div class="icon-wrapper">
                            <i class="fas fa-home"></i>
                        </div>
                        <h2>List Your <span class="gold-text">Property</span></h2>
                        <p>Fill in the details below to list your property on Manzil.pk</p>
                        <span style="background: var(--gray-100); padding: 4px 16px; border-radius: 50px; font-size: 0.85rem; color: var(--gray-600);">
                            <i class="fas fa-building"></i> You have listed <?php echo $property_count; ?> properties
                        </span>
                    </div>

                    <!-- Step Indicator -->
                    <div class="step-indicator">
                        <div class="step active">
                            <div class="number">1</div>
                            <div class="label">Details</div>
                        </div>
                        <div class="step">
                            <div class="number">2</div>
                            <div class="label">Photos</div>
                        </div>
                        <div class="step">
                            <div class="number">3</div>
                            <div class="label">Pricing</div>
                        </div>
                        <div class="step">
                            <div class="number">4</div>
                            <div class="label">Submit</div>
                        </div>
                    </div>

                    <!-- Alert Messages -->
                    <?php if (isset($_SESSION['property_error'])): ?>
                        <div class="alert-custom error">
                            <?php echo htmlspecialchars($_SESSION['property_error']); ?>
                        </div>
                        <?php unset($_SESSION['property_error']); ?>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['property_success'])): ?>
                        <div class="alert-custom success">
                            <?php echo htmlspecialchars($_SESSION['property_success']); ?>
                        </div>
                        <?php unset($_SESSION['property_success']); ?>
                    <?php endif; ?>

                    <form id="propertyForm" action="../php/add_property_action.php" method="POST" enctype="multipart/form-data">
                        
                        <!-- ===== SECTION 1: BASIC DETAILS ===== -->
                        <h5 style="font-weight: 600; color: var(--primary); margin: 20px 0 15px 0;">
                            <i class="fas fa-info-circle" style="color: var(--gold);"></i> Basic Information
                        </h5>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Property Title <span class="required">*</span></label>
                                <input type="text" class="form-control" name="title" 
                                       placeholder="e.g., Luxury 10 Marla House in Bahria Town" 
                                       value="<?php echo htmlspecialchars($form_data['title'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Property Type <span class="required">*</span></label>
                                <select class="form-select" name="property_type" id="propertyType" required>
                                    <option value="">Select Type</option>
                                    <option value="house" <?php echo ($form_data['property_type'] ?? '') == 'house' ? 'selected' : ''; ?>>House</option>
                                    <option value="flat" <?php echo ($form_data['property_type'] ?? '') == 'flat' ? 'selected' : ''; ?>>Flat / Apartment</option>
                                    <option value="commercial" <?php echo ($form_data['property_type'] ?? '') == 'commercial' ? 'selected' : ''; ?>>Commercial Shop</option>
                                    <option value="agricultural" <?php echo ($form_data['property_type'] ?? '') == 'agricultural' ? 'selected' : ''; ?>>Agricultural Land</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Transaction Type <span class="required">*</span></label>
                                <select class="form-select" name="transaction_type" id="transactionType" required>
                                    <option value="">Select Transaction</option>
                                    <option value="sell" <?php echo ($form_data['transaction_type'] ?? '') == 'sell' ? 'selected' : ''; ?>>For Sale</option>
                                    <option value="rent" <?php echo ($form_data['transaction_type'] ?? '') == 'rent' ? 'selected' : ''; ?>>For Rent</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Property Status <span class="required">*</span></label>
                                <select class="form-select" name="status" required>
                                    <option value="">Select Status</option>
                                    <option value="new" <?php echo ($form_data['status'] ?? '') == 'new' ? 'selected' : ''; ?>>New (Never Occupied)</option>
                                    <option value="under_construction" <?php echo ($form_data['status'] ?? '') == 'under_construction' ? 'selected' : ''; ?>>Under Construction</option>
                                    <option value="used" <?php echo ($form_data['status'] ?? '') == 'used' ? 'selected' : ''; ?>>Used (Previously Occupied)</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Description <span class="required">*</span></label>
                            <textarea class="form-control" name="description" rows="4" 
                                      placeholder="Describe your property in detail..."><?php echo htmlspecialchars($form_data['description'] ?? ''); ?></textarea>
                            <div class="form-text">Include features, amenities, nearby facilities, and any unique selling points.</div>
                        </div>

                        <!-- ===== SECTION 2: LOCATION ===== -->
                        <h5 style="font-weight: 600; color: var(--primary); margin: 30px 0 15px 0;">
                            <i class="fas fa-map-marker-alt" style="color: var(--gold);"></i> Location Details
                        </h5>

                        <div class="form-row">
                            <div class="form-group">
                                <label>City <span class="required">*</span></label>
                                <input type="text" class="form-control" name="city" id="cityInput"
                                       placeholder="e.g., Islamabad, Lahore, Karachi"
                                       value="<?php echo htmlspecialchars($form_data['city'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Area / Sector <span class="required">*</span></label>
                                <input type="text" class="form-control" name="sector" id="sectorInput"
                                       placeholder="e.g., G-11, DHA Phase 5"
                                       value="<?php echo htmlspecialchars($form_data['sector'] ?? ''); ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Full Location / Address <span class="required">*</span></label>
                                <input type="text" class="form-control" name="location" 
                                       placeholder="e.g., Street 1, House 2, Bahria Town"
                                       value="<?php echo htmlspecialchars($form_data['location'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Society (Optional)</label>
                                <select class="form-select" name="society_id">
                                    <option value="">No Society</option>
                                    <?php foreach($societies as $society): ?>
                                    <option value="<?php echo $society['id']; ?>" 
                                            <?php echo ($form_data['society_id'] ?? '') == $society['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($society['name']); ?> (<?php echo $society['city']; ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Select a society if your property is inside a registered housing society.</div>
                            </div>
                        </div>

                        <!-- ===== SECTION 3: PROPERTY SPECS ===== -->
                        <h5 style="font-weight: 600; color: var(--primary); margin: 30px 0 15px 0;">
                            <i class="fas fa-ruler-combined" style="color: var(--gold);"></i> Property Specifications
                        </h5>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Size (Marla) <span class="required">*</span></label>
                                <input type="number" class="form-control" name="size_marla" id="sizeInput"
                                       placeholder="e.g., 10" step="0.5" min="1"
                                       value="<?php echo htmlspecialchars($form_data['size_marla'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Demand Price (PKR) <span class="required">*</span></label>
                                <input type="number" class="form-control" name="price" id="demandPrice"
                                       placeholder="e.g., 45000000"
                                       value="<?php echo htmlspecialchars($form_data['price'] ?? ''); ?>" required>
                                <div class="form-text">Enter the price you want to sell/rent for.</div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Bedrooms</label>
                                <input type="number" class="form-control" name="bedrooms" id="bedroomsInput"
                                       placeholder="e.g., 3" min="0"
                                       value="<?php echo htmlspecialchars($form_data['bedrooms'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Bathrooms</label>
                                <input type="number" class="form-control" name="bathrooms" id="bathroomsInput"
                                       placeholder="e.g., 2" min="0"
                                       value="<?php echo htmlspecialchars($form_data['bathrooms'] ?? ''); ?>">
                            </div>
                        </div>

                        <!-- ===== AI PRICE ESTIMATOR (Simple - No Scam Protection) ===== -->
                        <div class="ai-price-widget" id="aiPriceWidget">
                            <span class="ai-badge">🤖 AI Estimate</span>
                            <h6 style="font-weight: 600; color: var(--gray-800); margin-bottom: 10px;">
                                <i class="fas fa-calculator" style="color: var(--gold);"></i> Estimated Market Price
                            </h6>
                            
                            <div class="price-display">
                                <div>
                                    <div class="estimated" id="estimatedPrice">PKR 0</div>
                                    <div class="range" id="priceRange">Range: PKR 0 - 0</div>
                                </div>
                                <div>
                                    <span class="confidence" id="confidenceScore">Confidence: --</span>
                                </div>
                            </div>
                            
                            <div class="factors">
                                <span class="factor"><i class="fas fa-map-marker-alt"></i> Location: <strong id="locationFactor">-</strong></span>
                                <span class="factor"><i class="fas fa-vector-square"></i> Size: <strong id="sizeFactor">-</strong></span>
                                <span class="factor"><i class="fas fa-tag"></i> Type: <strong id="typeFactor">-</strong></span>
                            </div>
                            
                            <div class="form-text" style="margin-top: 10px;">
                                <i class="fas fa-info-circle"></i> This is an AI-generated estimate based on market data. Your actual price may vary.
                            </div>
                        </div>

                        <!-- ===== SECTION 4: IMAGES ===== -->
                        <h5 style="font-weight: 600; color: var(--primary); margin: 30px 0 15px 0;">
                            <i class="fas fa-images" style="color: var(--gold);"></i> Property Images
                        </h5>

                        <div class="image-upload-area" id="imageUploadArea" onclick="document.getElementById('imageInput').click()">
                            <div class="icon"><i class="fas fa-cloud-upload-alt"></i></div>
                            <div class="text">
                                <strong>Click to upload images</strong> or drag and drop<br>
                                <span style="font-size: 0.85rem;">Max 5 images (JPG, PNG, WebP) | Max 5MB each</span>
                            </div>
                            <input type="file" class="form-control" id="imageInput" name="images[]" 
                                   accept="image/*" multiple style="display: none;" onchange="handleImageUpload(this)">
                        </div>

                        <div class="image-preview" id="imagePreview"></div>
                        <div class="form-text">Upload clear images of your property. The first image will be the cover photo.</div>

                        <!-- ===== SUBMIT ===== -->
                        <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid var(--gray-100);">
                            <button type="submit" class="btn-submit" id="submitBtn">
                                <i class="fas fa-check-circle"></i> List Property
                            </button>
                            <p style="text-align: center; color: var(--gray-600); font-size: 0.85rem; margin-top: 10px;">
                                <i class="fas fa-shield-alt" style="color: var(--gold);"></i> 
                                Your property will be reviewed by our team before going live
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== FOOTER ===== -->
<footer style="background: var(--primary-dark); padding: 30px 0;">
    <div class="container">
        <p style="color: rgba(255,255,255,0.2); font-size: 0.85rem; text-align: center; margin: 0;">
            &copy; 2025 Manzil.pk — All Rights Reserved. Developed by Haider Ali (23-SE-076)
        </p>
    </div>
</footer>

<!-- ===== SCRIPTS ===== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// ===== IMAGE UPLOAD HANDLER =====
function handleImageUpload(input) {
    const preview = document.getElementById('imagePreview');
    preview.innerHTML = '';
    
    const files = input.files;
    if (files.length > 5) {
        alert('Maximum 5 images allowed');
        input.value = '';
        return;
    }
    
    for (let i = 0; i < files.length; i++) {
        const file = files[i];
        if (file.size > 5 * 1024 * 1024) {
            alert('Image ' + (i+1) + ' exceeds 5MB limit');
            input.value = '';
            preview.innerHTML = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.className = 'preview-item';
            div.innerHTML = `
                <img src="${e.target.result}">
                <button type="button" class="remove" onclick="removeImage(this, ${i})">×</button>
            `;
            preview.appendChild(div);
        }
        reader.readAsDataURL(file);
    }
}

function removeImage(btn, index) {
    const input = document.getElementById('imageInput');
    const dt = new DataTransfer();
    const files = input.files;
    
    for (let i = 0; i < files.length; i++) {
        if (i !== index) {
            dt.items.add(files[i]);
        }
    }
    input.files = dt.files;
    btn.parentElement.remove();
}

// ===== AI PRICE ESTIMATOR (Simple - No Scam Protection) =====
document.addEventListener('DOMContentLoaded', function() {
    const propertyType = document.getElementById('propertyType');
    const transactionType = document.getElementById('transactionType');
    const demandPrice = document.getElementById('demandPrice');
    const cityInput = document.getElementById('cityInput');
    const sectorInput = document.getElementById('sectorInput');
    const sizeInput = document.getElementById('sizeInput');
    const statusSelect = document.querySelector('select[name="status"]');
    const bedroomsInput = document.getElementById('bedroomsInput');
    const bathroomsInput = document.getElementById('bathroomsInput');
    
    // ===== PRICE DATABASE =====
    const priceRates = {
        'house': {
            'Islamabad': { 'DHA': 5000000, 'Bahria': 4500000, 'F-6': 6000000, 'F-7': 5500000, 'G-11': 4000000, 'default': 4000000 },
            'Lahore': { 'DHA': 4000000, 'Bahria': 3500000, 'Gulberg': 4500000, 'Johar': 2800000, 'default': 3500000 },
            'Karachi': { 'DHA': 3800000, 'Clifton': 4500000, 'Gulshan': 2500000, 'default': 3000000 },
            'default': 2500000
        },
        'flat': {
            'Islamabad': { 'DHA': 3000000, 'Bahria': 2500000, 'F-6': 3500000, 'G-11': 2200000, 'default': 2500000 },
            'Lahore': { 'DHA': 2500000, 'Bahria': 2000000, 'Gulberg': 2800000, 'default': 2000000 },
            'Karachi': { 'DHA': 2200000, 'Clifton': 2800000, 'default': 1800000 },
            'default': 1500000
        },
        'commercial': {
            'Islamabad': { 'DHA': 6000000, 'Bahria': 5500000, 'F-6': 7000000, 'default': 5000000 },
            'Lahore': { 'DHA': 5000000, 'Bahria': 4500000, 'Gulberg': 6000000, 'default': 4500000 },
            'Karachi': { 'DHA': 4800000, 'Clifton': 5500000, 'default': 4000000 },
            'default': 3500000
        },
        'agricultural': {
            'Islamabad': { 'default': 800000 },
            'Lahore': { 'default': 700000 },
            'Karachi': { 'default': 600000 },
            'default': 500000
        }
    };
    
    function getBaseRate(type, city, sector) {
        const cityData = priceRates[type] || priceRates['house'];
        const cityRates = cityData[city] || cityData['default'];
        
        if (typeof cityRates === 'object') {
            for (let key in cityRates) {
                if (key !== 'default' && sector && sector.toLowerCase().includes(key.toLowerCase())) {
                    return cityRates[key];
                }
            }
            return cityRates['default'] || 2500000;
        }
        return cityRates;
    }
    
    function calculateEstimate() {
        const type = propertyType.value;
        const city = cityInput.value || '';
        const sector = sectorInput.value || '';
        const size = parseFloat(sizeInput.value) || 0;
        const status = statusSelect ? statusSelect.value : '';
        const transaction = transactionType.value;
        const bedrooms = parseInt(bedroomsInput.value) || 0;
        const bathrooms = parseInt(bathroomsInput.value) || 0;
        
        if (!type || size <= 0) {
            document.getElementById('estimatedPrice').textContent = 'PKR 0';
            document.getElementById('priceRange').textContent = 'Range: PKR 0 - 0';
            document.getElementById('confidenceScore').textContent = 'Confidence: --';
            document.getElementById('locationFactor').textContent = '-';
            document.getElementById('sizeFactor').textContent = '-';
            document.getElementById('typeFactor').textContent = '-';
            return;
        }
        
        let baseRate = getBaseRate(type, city, sector);
        let estimated = baseRate * size;
        
        // Status adjustments
        if (status === 'new') estimated *= 1.10;
        else if (status === 'under_construction') estimated *= 0.85;
        else if (status === 'used') estimated *= 0.80;
        
        // Bedrooms bonus
        if (type === 'house' || type === 'flat') {
            estimated += bedrooms * 500000;
            estimated += bathrooms * 300000;
        }
        
        // Commercial premium
        if (type === 'commercial') estimated *= 1.15;
        
        // City factor
        let cityFactor = 1.0;
        if (city === 'Islamabad') cityFactor = 1.2;
        else if (city === 'Lahore') cityFactor = 1.0;
        else if (city === 'Karachi') cityFactor = 0.85;
        else cityFactor = 0.75;
        estimated *= cityFactor;
        
        // Round to nearest lakh
        estimated = Math.round(estimated / 100000) * 100000;
        if (estimated < 100000) estimated = 100000;
        
        // Range ±10%
        const low = Math.round(estimated * 0.90 / 100000) * 100000;
        const high = Math.round(estimated * 1.10 / 100000) * 100000;
        
        // Confidence
        let confidence = 65;
        if (city) confidence += 10;
        if (sector) confidence += 5;
        if (status) confidence += 5;
        if (bedrooms > 0) confidence += 5;
        if (bathrooms > 0) confidence += 5;
        confidence = Math.min(confidence, 95);
        
        const priceDisplay = transaction === 'rent' ? 'PKR ' + estimated.toLocaleString() + '/month' : 'PKR ' + estimated.toLocaleString();
        const rangeDisplay = transaction === 'rent' ? 
            'Range: PKR ' + low.toLocaleString() + ' - ' + high.toLocaleString() + '/month' : 
            'Range: PKR ' + low.toLocaleString() + ' - ' + high.toLocaleString();
        
        document.getElementById('estimatedPrice').textContent = priceDisplay;
        document.getElementById('priceRange').textContent = rangeDisplay;
        document.getElementById('confidenceScore').textContent = 'Confidence: ' + confidence + '%';
        
        document.getElementById('locationFactor').textContent = city || 'Not set';
        document.getElementById('sizeFactor').textContent = size + ' Marla';
        document.getElementById('typeFactor').textContent = type.charAt(0).toUpperCase() + type.slice(1);
    }
    
    // Event listeners
    propertyType.addEventListener('change', calculateEstimate);
    transactionType.addEventListener('change', calculateEstimate);
    cityInput.addEventListener('input', calculateEstimate);
    sectorInput.addEventListener('input', calculateEstimate);
    sizeInput.addEventListener('input', calculateEstimate);
    if (statusSelect) statusSelect.addEventListener('change', calculateEstimate);
    bedroomsInput.addEventListener('input', calculateEstimate);
    bathroomsInput.addEventListener('input', calculateEstimate);
    demandPrice.addEventListener('input', calculateEstimate);
    
    setTimeout(calculateEstimate, 500);
});

// ===== FORM VALIDATION =====
document.getElementById('propertyForm').addEventListener('submit', function(e) {
    const images = document.getElementById('imageInput');
    if (images.files.length === 0) {
        e.preventDefault();
        alert('Please upload at least one image of your property.');
        return;
    }
    
    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    btn.disabled = true;
});
</script>
</body>
</html>