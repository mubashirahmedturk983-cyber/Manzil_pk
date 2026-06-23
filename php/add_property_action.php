<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in and is a seller
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'seller') {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/add_property.php");
    exit();
}

$seller_id = $_SESSION['user_id'];

// ===== GET FORM DATA =====
$title = trim($_POST['title'] ?? '');
$property_type = $_POST['property_type'] ?? '';
$transaction_type = $_POST['transaction_type'] ?? '';
$status = $_POST['status'] ?? '';
$description = trim($_POST['description'] ?? '');
$city = trim($_POST['city'] ?? '');
$sector = trim($_POST['sector'] ?? '');
$location = trim($_POST['location'] ?? '');
$society_id = !empty($_POST['society_id']) ? (int)$_POST['society_id'] : null;
$size_marla = (float)($_POST['size_marla'] ?? 0);
$bedrooms = (int)($_POST['bedrooms'] ?? 0);
$bathrooms = (int)($_POST['bathrooms'] ?? 0);
$price = (float)($_POST['price'] ?? 0);

// ===== VALIDATION =====
$errors = [];

if (strlen($title) < 5) {
    $errors[] = "Title must be at least 5 characters";
}

if (!in_array($property_type, ['house', 'flat', 'commercial', 'agricultural'])) {
    $errors[] = "Invalid property type";
}

if (!in_array($transaction_type, ['sell', 'rent'])) {
    $errors[] = "Invalid transaction type";
}

if (!in_array($status, ['new', 'under_construction', 'used'])) {
    $errors[] = "Invalid status";
}

if (empty($city)) {
    $errors[] = "City is required";
}

if (empty($sector)) {
    $errors[] = "Sector is required";
}

if (empty($location)) {
    $errors[] = "Full location is required";
}

if ($size_marla <= 0) {
    $errors[] = "Valid size is required";
}

if ($price <= 0) {
    $errors[] = "Valid price is required";
}

if ($society_id && $society_id > 0) {
    $stmt = $pdo->prepare("SELECT id FROM societies WHERE id = ? AND approval_status = 'approved'");
    $stmt->execute([$society_id]);
    if (!$stmt->fetch()) {
        $society_id = null;
    }
}

// ===== IF ERRORS =====
if (!empty($errors)) {
    $_SESSION['property_error'] = implode("\\n", $errors);
    $_SESSION['property_form_data'] = $_POST;
    header("Location: ../pages/add_property.php");
    exit();
}

// ===== HANDLE IMAGE UPLOAD =====
// *** UPDATED: Upload directly to 'properties/' folder at root ***
$upload_dir = '../properties/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$uploaded_images = [];
$max_files = 5;
$allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
$max_size = 5 * 1024 * 1024;

if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
    $files = $_FILES['images'];
    $file_count = count($files['name']);
    
    if ($file_count > $max_files) {
        $_SESSION['property_error'] = "Maximum $max_files images allowed";
        $_SESSION['property_form_data'] = $_POST;
        header("Location: ../pages/add_property.php");
        exit();
    }
    
    for ($i = 0; $i < $file_count; $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }
        
        $file_type = $files['type'][$i];
        $file_size = $files['size'][$i];
        $file_tmp = $files['tmp_name'][$i];
        $file_name = $files['name'][$i];
        
        if (!in_array($file_type, $allowed_types)) {
            continue;
        }
        
        if ($file_size > $max_size) {
            continue;
        }
        
        $extension = pathinfo($file_name, PATHINFO_EXTENSION);
        $new_name = time() . '_' . uniqid() . '.' . $extension;
        $target_path = $upload_dir . $new_name;
        
        if (move_uploaded_file($file_tmp, $target_path)) {
            // Store relative path: 'properties/filename.jpg'
            $uploaded_images[] = 'properties/' . $new_name;
        }
    }
}

if (empty($uploaded_images)) {
    $_SESSION['property_error'] = "Please upload at least one valid image";
    $_SESSION['property_form_data'] = $_POST;
    header("Location: ../pages/add_property.php");
    exit();
}

// ===== CALCULATE AI ESTIMATED PRICE =====
function getBaseRate($type, $city, $sector) {
    $priceRates = [
        'house' => [
            'Islamabad' => ['DHA' => 5000000, 'Bahria' => 4500000, 'F-6' => 6000000, 'default' => 4000000],
            'Lahore' => ['DHA' => 4000000, 'Bahria' => 3500000, 'Gulberg' => 4500000, 'default' => 3500000],
            'Karachi' => ['DHA' => 3800000, 'Clifton' => 4500000, 'default' => 3000000],
            'default' => 2500000
        ],
        'flat' => [
            'Islamabad' => ['DHA' => 3000000, 'Bahria' => 2500000, 'F-6' => 3500000, 'default' => 2500000],
            'Lahore' => ['DHA' => 2500000, 'Bahria' => 2000000, 'Gulberg' => 2800000, 'default' => 2000000],
            'Karachi' => ['DHA' => 2200000, 'Clifton' => 2800000, 'default' => 1800000],
            'default' => 1500000
        ],
        'commercial' => [
            'Islamabad' => ['DHA' => 6000000, 'Bahria' => 5500000, 'F-6' => 7000000, 'default' => 5000000],
            'Lahore' => ['DHA' => 5000000, 'Bahria' => 4500000, 'Gulberg' => 6000000, 'default' => 4500000],
            'Karachi' => ['DHA' => 4800000, 'Clifton' => 5500000, 'default' => 4000000],
            'default' => 3500000
        ],
        'agricultural' => [
            'Islamabad' => ['default' => 800000],
            'Lahore' => ['default' => 700000],
            'Karachi' => ['default' => 600000],
            'default' => 500000
        ]
    ];
    
    $cityData = $priceRates[$type] ?? $priceRates['house'];
    $cityRates = $cityData[$city] ?? $cityData['default'];
    
    if (is_array($cityRates)) {
        foreach ($cityRates as $key => $rate) {
            if ($key !== 'default' && $sector && stripos($sector, $key) !== false) {
                return $rate;
            }
        }
        return $cityRates['default'] ?? 2500000;
    }
    return $cityRates;
}

$baseRate = getBaseRate($property_type, $city, $sector);
$estimated_price = $baseRate * $size_marla;

if ($status === 'new') $estimated_price *= 1.10;
elseif ($status === 'under_construction') $estimated_price *= 0.85;
elseif ($status === 'used') $estimated_price *= 0.80;

if (in_array($property_type, ['house', 'flat'])) {
    $estimated_price += $bedrooms * 500000;
    $estimated_price += $bathrooms * 300000;
}

if ($property_type === 'commercial') $estimated_price *= 1.15;

$cityFactor = 1.0;
if ($city === 'Islamabad') $cityFactor = 1.2;
elseif ($city === 'Lahore') $cityFactor = 1.0;
elseif ($city === 'Karachi') $cityFactor = 0.85;
else $cityFactor = 0.75;
$estimated_price *= $cityFactor;

$estimated_price = round($estimated_price / 100000) * 100000;
if ($estimated_price < 100000) $estimated_price = 100000;

$comparison_low = round($estimated_price * 0.90 / 100000) * 100000;
$comparison_high = round($estimated_price * 1.10 / 100000) * 100000;

// ===== SAVE TO DATABASE =====
try {
    $pdo->beginTransaction();
    
    // Insert property
    $stmt = $pdo->prepare("
        INSERT INTO properties (
            seller_id, society_id, title, description, property_type, 
            transaction_type, status, location, city, sector, 
            size_marla, bedrooms, bathrooms, price, estimated_price,
            approval_status, views_count, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0, NOW())
    ");
    
    $stmt->execute([
        $seller_id, $society_id, $title, $description, $property_type,
        $transaction_type, $status, $location, $city, $sector,
        $size_marla, $bedrooms, $bathrooms, $price, $estimated_price
    ]);
    
    $property_id = $pdo->lastInsertId();
    
    // Insert price estimate
    $stmt = $pdo->prepare("
        INSERT INTO price_estimates (
            property_id, estimated_price, comparison_low, comparison_high, confidence_score
        ) VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$property_id, $estimated_price, $comparison_low, $comparison_high, 85]);
    
    // Insert images (path now stored as 'properties/filename.jpg')
    $stmt = $pdo->prepare("
        INSERT INTO property_images (property_id, image_path, is_primary)
        VALUES (?, ?, ?)
    ");
    
    foreach ($uploaded_images as $index => $image_path) {
        $is_primary = ($index === 0) ? 1 : 0;
        $stmt->execute([$property_id, $image_path, $is_primary]);
    }
    
    $pdo->commit();
    
    $_SESSION['property_success'] = "✅ Property listed successfully!";
    header("Location: ../dashboard/seller.php");
    exit();
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Property Add Error: " . $e->getMessage());
    
    $_SESSION['property_error'] = "Something went wrong. Please try again.";
    $_SESSION['property_form_data'] = $_POST;
    header("Location: ../pages/add_property.php");
    exit();
}
?>