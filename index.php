<?php
session_start();
require_once 'includes/db.php';

// ===== 1. FETCH TRENDING PROPERTIES =====
// Only fetch properties where status is explicitly 'new', 'under_construction', or 'used'
$trending_stmt = $pdo->prepare("
    SELECT p.*, pi.image_path 
    FROM properties p
    LEFT JOIN property_images pi ON p.id = pi.property_id AND pi.is_primary = 1
    WHERE p.approval_status = 'admin_approved' 
      AND (p.status = 'new' OR p.status = 'under_construction' OR p.status = 'used')
    GROUP BY p.id
    ORDER BY p.views_count DESC 
    LIMIT 5
");
$trending_stmt->execute();
$trending_properties = $trending_stmt->fetchAll();

// ===== 2. FETCH ALL PROPERTIES (For listing) =====
// Only fetch properties where status is explicitly 'new', 'under_construction', or 'used'
$all_properties_stmt = $pdo->prepare("
    SELECT p.*, u.fullname as seller_name, 
           pi.image_path, pe.estimated_price,
           s.name as society_name
    FROM properties p
    LEFT JOIN users u ON p.seller_id = u.id
    LEFT JOIN property_images pi ON p.id = pi.property_id AND pi.is_primary = 1
    LEFT JOIN price_estimates pe ON p.id = pe.property_id
    LEFT JOIN societies s ON p.society_id = s.id
    WHERE p.approval_status = 'admin_approved' 
      AND (p.status = 'new' OR p.status = 'under_construction' OR p.status = 'used')
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT 6
");
$all_properties_stmt->execute();
$all_properties = $all_properties_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manzil.pk - Har Manzil Ki Talash Ek Jagha</title>
    
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;600;700;900&display=swap" rel="stylesheet">
    
    <style>
        /* ===== ROOT VARIABLES - Interactive Colors ===== */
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--light-bg);
            color: var(--gray-800);
        }

        /* ===== SCROLLBAR ===== */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: var(--light-bg);
        }
        ::-webkit-scrollbar-thumb {
            background: var(--gradient-2);
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: var(--secondary);
        }

        /* ===== NAVBAR - Glass Effect ===== */
        .navbar-custom {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(20px);
            padding: 12px 0;
            box-shadow: 0 2px 30px rgba(26, 42, 108, 0.08);
            transition: var(--transition);
            border-bottom: 1px solid rgba(212, 168, 67, 0.1);
        }

        .navbar-custom.scrolled {
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 4px 40px rgba(26, 42, 108, 0.12);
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

        /* ===== HERO SECTION - Animated Gradient ===== */
        .hero-section {
            background: var(--gradient-hero);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding-top: 80px;
            position: relative;
            overflow: hidden;
        }

        /* Animated Orbs */
        .hero-section .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.3;
            animation: floatOrb 8s ease-in-out infinite;
        }

        .hero-section .orb-1 {
            width: 400px;
            height: 400px;
            background: var(--secondary);
            top: -100px;
            right: -100px;
            animation-delay: 0s;
        }

        .hero-section .orb-2 {
            width: 300px;
            height: 300px;
            background: var(--gold);
            bottom: -50px;
            left: -50px;
            animation-delay: 2s;
        }

        .hero-section .orb-3 {
            width: 200px;
            height: 200px;
            background: var(--accent);
            top: 50%;
            right: 30%;
            animation-delay: 4s;
        }

        @keyframes floatOrb {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -30px) scale(1.1); }
            66% { transform: translate(-20px, 20px) scale(0.9); }
        }

        /* Floating Particles */
        .particles {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            overflow: hidden;
        }

        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: rgba(255,255,255,0.15);
            border-radius: 50%;
            animation: floatParticle 15s infinite linear;
        }

        @keyframes floatParticle {
            0% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100vh) rotate(720deg); opacity: 0; }
        }

        .gold-badge {
            background: var(--gradient-3);
            color: var(--primary-dark);
            padding: 8px 24px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 700;
            display: inline-block;
            margin-bottom: 20px;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 25px rgba(212, 168, 67, 0.3);
            animation: pulseBadge 2s ease-in-out infinite;
        }

        @keyframes pulseBadge {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .hero-title {
            font-family: 'Playfair Display', serif;
            font-size: 4.2rem;
            font-weight: 900;
            line-height: 1.1;
            color: var(--white);
            text-shadow: 0 4px 30px rgba(0,0,0,0.2);
        }

        .hero-title .gold-text {
            background: var(--gradient-3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
        }

        .hero-title .gold-text::after {
            content: '';
            position: absolute;
            bottom: 5px;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--gradient-3);
            border-radius: 10px;
            -webkit-text-fill-color: transparent;
        }

        /* Search Box - Glass Effect */
        .search-box {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(20px);
            border-radius: 60px;
            padding: 6px;
            display: flex;
            align-items: center;
            max-width: 550px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            position: relative;
            z-index: 10;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .search-box input {
            flex: 1;
            border: none;
            padding: 14px 24px;
            border-radius: 60px;
            outline: none;
            font-size: 1rem;
            background: transparent;
            color: var(--white);
        }

        .search-box input::placeholder {
            color: rgba(255,255,255,0.5);
        }

        .search-box button {
            background: var(--gradient-2);
            border: none;
            color: white;
            padding: 14px 35px;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            white-space: nowrap;
        }

        .search-box button:hover {
            transform: scale(1.03);
            box-shadow: 0 8px 30px rgba(178, 31, 31, 0.4);
        }

        /* ===== TRENDING SECTION - Glass Effect ===== */
        .trending-section {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(20px);
            border-radius: var(--radius-lg);
            padding: 25px;
            border: 1px solid rgba(255,255,255,0.08);
            transition: var(--transition);
        }

        .trending-section:hover {
            border-color: rgba(212, 168, 67, 0.2);
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }

        .trending-section .trending-header h5 {
            color: var(--white);
            font-weight: 700;
            margin: 0;
        }

        .trending-section .trending-header .fire-icon {
            color: #FF6B35;
            animation: pulseFire 1.5s ease-in-out infinite;
        }

        @keyframes pulseFire {
            0%, 100% { transform: scale(1) rotate(0deg); }
            50% { transform: scale(1.2) rotate(-5deg); }
        }

        .trending-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            transition: var(--transition);
            cursor: pointer;
            border-radius: 12px;
            padding: 12px 15px;
        }

        .trending-item:last-child {
            border-bottom: none;
        }

        .trending-item:hover {
            background: rgba(255,255,255,0.05);
            padding-left: 20px;
        }

        .trending-item .trending-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: rgba(255,255,255,0.15);
            min-width: 30px;
            font-family: 'Playfair Display', serif;
        }

        .trending-item .trending-info h6 {
            color: var(--white);
            font-weight: 600;
            font-size: 0.95rem;
            margin: 0;
        }

        .trending-item .trending-info p {
            color: rgba(255,255,255,0.5);
            font-size: 0.8rem;
            margin: 0;
        }

        .trending-item .trending-info p i {
            color: var(--gold);
        }

        .trending-item .trending-price {
            margin-left: auto;
            color: var(--gold);
            font-weight: 700;
            font-size: 0.95rem;
        }

        .trending-item .trending-views {
            color: rgba(255,255,255,0.3);
            font-size: 0.75rem;
            margin-left: 10px;
        }

        /* ===== FEATURES SECTION ===== */
        .features-section {
            padding: 80px 0;
            background: var(--light-bg);
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.8rem;
            font-weight: 700;
            color: var(--primary-dark);
        }

        .section-title .gold-text {
            background: var(--gradient-2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .section-subtitle {
            color: var(--gray-600);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto 50px auto;
        }

        .feature-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 35px 25px;
            text-align: center;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid rgba(26, 42, 108, 0.04);
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--gradient-2);
            transform: scaleX(0);
            transition: var(--transition);
        }

        .feature-card:hover::before {
            transform: scaleX(1);
        }

        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: rgba(212, 168, 67, 0.2);
        }

        .feature-card .icon-wrapper {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px auto;
            font-size: 2rem;
            transition: var(--transition);
            background: var(--gradient-1);
            color: white;
        }

        .feature-card:hover .icon-wrapper {
            transform: rotateY(180deg) scale(1.05);
            background: var(--gradient-2);
        }

        .feature-card h5 {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 8px;
        }

        .feature-card p {
            color: var(--gray-600);
            font-size: 0.9rem;
            margin: 0;
        }

        /* ===== PROPERTIES SECTION ===== */
        .properties-section {
            padding: 80px 0;
            background: var(--white);
        }

        .property-card {
            background: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid rgba(26, 42, 108, 0.04);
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
        }

        .property-card .card-img .placeholder-icon {
            font-size: 3.5rem;
            opacity: 0.2;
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
            line-clamp: 1;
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

        .btn-view {
            width: 100%;
            padding: 11px;
            background: var(--gradient-1);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            transition: var(--transition);
        }

        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(26, 42, 108, 0.25);
        }

        /* ===== CTA SECTION ===== */
        .cta-section {
            padding: 80px 0;
            background: var(--gradient-1);
            position: relative;
            overflow: hidden;
        }

        .cta-section::before {
            content: '';
            position: absolute;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(212, 168, 67, 0.15) 0%, transparent 70%);
            top: -150px;
            right: -150px;
            border-radius: 50%;
        }

        .cta-section::after {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(178, 31, 31, 0.1) 0%, transparent 70%);
            bottom: -100px;
            left: -100px;
            border-radius: 50%;
        }

        .cta-section h2 {
            font-family: 'Playfair Display', serif;
            color: var(--white);
            font-size: 2.8rem;
            font-weight: 700;
            position: relative;
            z-index: 1;
        }

        .cta-section h2 .gold-text {
            background: var(--gradient-3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .cta-section p {
            color: rgba(255,255,255,0.8);
            font-size: 1.1rem;
            max-width: 500px;
            margin: 15px auto;
            position: relative;
            z-index: 1;
        }

        .btn-cta-gold {
            background: var(--gradient-3);
            color: var(--primary-dark);
            padding: 16px 50px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            border: none;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            position: relative;
            z-index: 1;
        }

        .btn-cta-gold:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 15px 40px rgba(212, 168, 67, 0.4);
            color: var(--primary-dark);
        }

        .btn-cta-light {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            color: white;
            padding: 16px 50px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            border: 2px solid rgba(255,255,255,0.2);
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            position: relative;
            z-index: 1;
        }

        .btn-cta-light:hover {
            background: rgba(255,255,255,0.25);
            transform: translateY(-3px);
            color: white;
            border-color: var(--gold);
        }

        /* ===== FOOTER ===== */
        .footer {
            background: var(--primary-dark);
            padding: 60px 0 30px 0;
        }

        .footer h5 {
            color: var(--gold);
            font-weight: 600;
            margin-bottom: 20px;
            font-size: 1.1rem;
        }

        .footer p, .footer a {
            color: rgba(255,255,255,0.4);
            font-size: 0.9rem;
            text-decoration: none;
            transition: var(--transition);
        }

        .footer a:hover {
            color: var(--gold);
        }

        .footer .social-links a {
            display: inline-block;
            width: 38px;
            height: 38px;
            background: rgba(255,255,255,0.05);
            border-radius: 50%;
            text-align: center;
            line-height: 38px;
            margin-right: 8px;
            transition: var(--transition);
            color: rgba(255,255,255,0.4);
        }

        .footer .social-links a:hover {
            background: var(--gradient-2);
            color: white;
            transform: translateY(-3px);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.05);
            padding-top: 20px;
            margin-top: 40px;
            text-align: center;
            color: rgba(255,255,255,0.2);
            font-size: 0.85rem;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 991px) {
            .hero-title {
                font-size: 3rem;
            }
            
            .trending-section {
                margin-top: 40px;
            }
            
            .section-title {
                font-size: 2.2rem;
            }
            
            .cta-section h2 {
                font-size: 2rem;
            }
        }

        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.2rem;
            }
            
            .search-box {
                flex-direction: column;
                border-radius: 16px;
                padding: 12px;
                background: rgba(255,255,255,0.15);
            }
            
            .search-box input {
                width: 100%;
                border: 1px solid rgba(255,255,255,0.1);
                border-radius: 12px;
                margin-bottom: 10px;
                color: var(--white);
            }
            
            .search-box input::placeholder {
                color: rgba(255,255,255,0.4);
            }
            
            .search-box button {
                width: 100%;
                border-radius: 12px;
            }
            
            .feature-card {
                padding: 25px 20px;
            }
        }
    </style>
</head>
<body>

<!-- ===== PARTICLES ===== -->
<div class="particles">
    <?php for($i = 0; $i < 30; $i++):
        $left = rand(0, 100);
        $duration = rand(10, 25);
        $delay = rand(0, 10);
        $size = rand(2, 6);
        echo "<div class=\"particle\" style=\"left: {$left}%; animation-duration: {$duration}s; animation-delay: {$delay}s; width: {$size}px; height: {$size}px;\"></div>";
    endfor; ?>
</div>

<!-- ===== NAVBAR ===== -->
<nav class="navbar navbar-expand-lg navbar-custom fixed-top">
    <div class="container">
       <?php
// This automatically figures out the root path of your project folder
$root_path = (file_exists('assets/images/logo.jfif')) ? '' : '../';
?>

<a class="navbar-brand" href="<?php echo $root_path; ?>index.php" style="display: flex; align-items: center; text-decoration: none !important;">
    <img src="<?php echo $root_path; ?>assets/images/logo.jfif" alt="Manzil.pk Logo" style="height: 45px; width: auto; object-fit: contain; border-radius: 6px;">
    <span style="font-size: 24px; font-weight: 600; color: #1e293b; margin-left: 10px;">Manzil.pk</span>
</a>
            
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="pages/property_listing.php">Properties</a></li>
                <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
                
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard/<?php echo $_SESSION['role']; ?>.php">
                            <i class="fas fa-user-circle"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-primary-custom" href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary-custom" href="register.php">
                            <i class="fas fa-user-plus"></i> Get Started
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== HERO SECTION ===== -->
<section class="hero-section">
    <!-- Animated Orbs -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    
    <div class="container" style="position: relative; z-index: 10;">
        <div class="row align-items-start">
            <!-- LEFT SIDE - Trending Properties -->
            <div class="col-lg-5">
                <div class="trending-section">
                    <div class="trending-header d-flex justify-content-between align-items-center">
                        <h5>
                            <span class="fire-icon">🔥</span> Trending Properties
                        </h5>
                        <span style="font-size: 12px; color: rgba(255,255,255,0.3);">
                            Most Viewed
                        </span>
                    </div>
                    
                    <?php if(count($trending_properties) > 0): ?>
                      <?php $rank = 1; foreach($trending_properties as $trending): ?>
    <div class="trending-item" onclick="window.location.href='pages/property_details.php?id=<?php echo $trending['id']; ?>'
    " style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px; cursor: pointer;">
        
        <span class="trending-number">#<?php echo $rank++; ?></span>
        
        <div class="trending-thumb" style="width: 60px; height: 60px;
         border-radius: 4px; overflow: hidden; background: #e9ecef; flex-shrink: 0;">
            <?php 
            // Check if this trending property has an image path
            if (!empty($trending['image_path'])) {
                $image_src = $trending['image_path'];
            } else {
                // Safe background fallback image
                $image_src = 'assets/images/placeholder.jpg'; 
            }
            ?>
            <img src="<?php echo $image_src; ?>" alt="Thumb" style="width: 100%; height: 100%; object-fit: cover;">
        </div>

        <div class="trending-info" style="flex-grow: 1;">
            <h6 style="margin: 0; font-size: 14px;"><?php echo substr($trending['title'], 0, 30)
             . (strlen($trending['title']) > 30 ? '...' : ''); ?></h6>
            <p style="margin: 0; font-size: 12px; color: #6c757d;"><i class="fas fa-map-marker-alt">

            </i> <?php echo $trending['city']; ?></p>
        </div>
        
        <div class="trending-meta" style="text-align: right; min-width: 70px;">
            <div class="trending-price" style="font-weight: bold; font-size: 13px; color: #28a745;">
                PKR <?php echo number_format($trending['price'] / 1000000, 1); ?>M
            </div>
            <div class="trending-views" style="font-size: 11px; color: #6c757d;">
                <i class="fas fa-eye"></i> <?php echo $trending['views_count'] + rand(10, 50); ?>
            </div>
        </div>

    </div>
<?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <p style="color: rgba(255,255,255,0.4);">No trending properties yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- RIGHT SIDE - Hero Content -->
            <div class="col-lg-7">
                <span class="gold-badge">
                    <i class="fas fa-crown"></i> Pakistan's #1 Real Estate Platform
                </span>
                
                <h1 class="hero-title">
                    <span class="gold-text">Har Manzil</span><br>
                    Ki Talash<br>
                    <span class="gold-text">Ek Jagha</span>
                </h1>
                
                <!-- Search Box -->
                <form action="pages/property_listing.php" method="GET" class="search-box">
                    <input type="text" name="search" placeholder="🔍 Search properties, cities, societies..." required>
                    <button type="submit">Search Now</button>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- ===== FEATURES SECTION ===== -->
<section class="features-section" id="features">
    <div class="container">
        <div class="text-center">
            <span class="gold-badge" style="background: rgba(212, 168, 67, 0.15); color: var(--gold); font-weight: 700;">
                <i class="fas fa-star"></i> Why Choose Us
            </span>
            <h2 class="section-title">
                Smart Features for <span class="gold-text">Smart Decisions</span>
            </h2>
            <p class="section-subtitle">
                Powered by AI to make your property journey secure, transparent, and hassle-free
            </p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-3">
                <div class="feature-card">
                    <div class="icon-wrapper">
                        <i class="fas fa-robot"></i>
                    </div>
                    <h5>AI Price Estimator</h5>
                    <p>Fair market value in seconds with AI-powered estimation</p>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="feature-card">
                    <div class="icon-wrapper">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h5>Scam Protection</h5>
                    <p>AI-powered scam detection on every property listing</p>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="feature-card">
                    <div class="icon-wrapper">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h5>Smart Negotiation</h5>
                    <p>In-app offer & counter-offer with full history</p>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="feature-card">
                    <div class="icon-wrapper">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h5>Investment Predictor</h5>
                    <p>3 & 5 year return estimates with rental income</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== PROPERTIES SECTION - REAL DATABASE ===== -->
 <!-- ===== PLOT CONVERTER SECTION ===== -->
<section style="padding: 80px 0; background: var(--light-bg);">
    <div class="container">
        <div class="text-center mb-5">
            <span class="gold-badge" style="background: rgba(212, 168, 67, 0.15); color: var(--gold); font-weight: 700;">
                <i class="fas fa-ruler-combined"></i> Plot Size Converter
            </span>
            <h2 class="section-title">
                Convert Plot <span class="gold-text">Sizes Instantly</span>
            </h2>
            <p class="section-subtitle">
                Marla, Kanal, Sq Feet, Sq Yards, Sq Meters — all in one place
            </p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div style="background: var(--white); border-radius: var(--radius-lg); padding: 35px; box-shadow: var(--shadow-md); border: 1px solid rgba(26,42,108,0.06);">

                    <!-- Input Row -->
                    <div class="mb-4">
                        <label style="font-weight: 600; color: var(--primary); font-size: 0.9rem; margin-bottom: 10px; display: block;">
                            <i class="fas fa-ruler" style="color: var(--gold);"></i> Enter Value &amp; Unit
                        </label>
                        <div class="d-flex gap-3">
                            <input type="number" id="pc-val" placeholder="e.g. 10" min="0" step="any"
                                style="flex:1; border: 2px solid var(--gray-200); border-radius: 12px; padding: 13px 18px; font-family: 'Poppins',sans-serif; font-size: 1rem; font-weight: 600; color: var(--gray-800); outline: none; transition: border-color 0.3s;"
                                onfocus="this.style.borderColor='var(--gold)'" 
                                onblur="this.style.borderColor='var(--gray-200)'"
                                onkeydown="if(event.key==='Enter') pcConvert()">
                            <select id="pc-unit"
                                style="border: 2px solid var(--gray-200); border-radius: 12px; padding: 13px 18px; font-family: 'Poppins',sans-serif; font-size: 0.95rem; font-weight: 600; color: var(--gray-800); outline: none; cursor: pointer; background: white; transition: border-color 0.3s;"
                                onfocus="this.style.borderColor='var(--gold)'"
                                onblur="this.style.borderColor='var(--gray-200)'">
                                <option value="marla">Marla</option>
                                <option value="kanal">Kanal</option>
                                <option value="sqft">Sq Feet</option>
                                <option value="sqyard">Sq Yards</option>
                                <option value="sqmeter">Sq Meters</option>
                                <option value="acre">Acre</option>
                            </select>
                        </div>
                    </div>

                    <!-- Convert Button -->
                    <button onclick="pcConvert()"
                        style="width:100%; padding: 14px; background: var(--gradient-1); color: white; border: none; border-radius: 12px; font-family: 'Poppins',sans-serif; font-size: 1rem; font-weight: 700; cursor: pointer; transition: all 0.3s; margin-bottom: 25px;"
                        onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 8px 25px rgba(26,42,108,0.3)'"
                        onmouseout="this.style.transform=''; this.style.boxShadow=''">
                        <i class="fas fa-sync-alt"></i> Convert Now
                    </button>

                    <!-- Results Grid -->
                    <div id="pc-results" style="display:none;">
                        <div style="border-top: 2px solid var(--gray-100); padding-top: 22px; margin-bottom: 22px;">
                            <p style="font-weight: 600; color: var(--primary); font-size: 0.9rem; margin-bottom: 14px;">
                                <i class="fas fa-check-circle" style="color: var(--gold);"></i> Conversion Results
                            </p>
                            <div class="row g-3" id="pc-grid"></div>
                        </div>
                    </div>

                    <!-- Quick Chips -->
                    <div>
                        <p style="font-weight: 600; color: var(--gray-600); font-size: 0.85rem; margin-bottom: 12px;">
                            <i class="fas fa-bolt" style="color: var(--gold);"></i> Common Plot Sizes
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <?php
                            $chips = [
                                ['3 Marla','3','marla'],['5 Marla','5','marla'],
                                ['7 Marla','7','marla'],['10 Marla','10','marla'],
                                ['1 Kanal','1','kanal'],['2 Kanal','2','kanal']
                            ];
                            foreach($chips as $c): ?>
                            <button onclick="pcQuick('<?= $c[1] ?>','<?= $c[2] ?>')"
                                style="padding: 8px 18px; border: 2px solid var(--gray-200); border-radius: 50px; background: white; font-family: 'Poppins',sans-serif; font-size: 0.82rem; font-weight: 600; color: var(--primary); cursor: pointer; transition: all 0.3s;"
                                onmouseover="this.style.borderColor='var(--gold)'; this.style.color='var(--gold)'; this.style.background='rgba(212,168,67,0.06)'"
                                onmouseout="this.style.borderColor='var(--gray-200)'; this.style.color='var(--primary)'; this.style.background='white'">
                                <?= $c[0] ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</section>

<script>
const PC_RATES = { marla:272.25, kanal:4356, sqft:1, sqyard:9, sqmeter:10.7639, acre:43560 };
const PC_LABELS = { marla:'Marla', kanal:'Kanal', sqft:'Sq Feet', sqyard:'Sq Yards', sqmeter:'Sq Meters', acre:'Acre' };
const PC_ICONS = { marla:'fa-border-all', kanal:'fa-expand', sqft:'fa-ruler-combined', sqyard:'fa-vector-square', sqmeter:'fa-globe', acre:'fa-mountain' };

function pcConvert() {
    const val = parseFloat(document.getElementById('pc-val').value);
    const unit = document.getElementById('pc-unit').value;
    if (isNaN(val) || val <= 0) return;
    const sqft = val * PC_RATES[unit];
    let html = '';
    Object.keys(PC_RATES).forEach(u => {
        const result = sqft / PC_RATES[u];
        const isActive = u === unit;
        const display = result >= 1000 ? result.toLocaleString('en-PK',{maximumFractionDigits:1}) : parseFloat(result.toFixed(3)).toString();
        html += `
        <div class="col-6 col-md-4">
            <div style="background:${isActive ? 'rgba(212,168,67,0.08)' : 'var(--light-bg)'}; border: 2px solid ${isActive ? 'var(--gold)' : 'var(--gray-100)'}; border-radius: 12px; padding: 14px; text-align:center;">
                <i class="fas ${PC_ICONS[u]}" style="color:${isActive ? 'var(--gold)' : 'var(--gray-300)'}; font-size:1.1rem; margin-bottom:6px; display:block;"></i>
                <div style="font-size:0.75rem; color:var(--gray-600); font-weight:600; margin-bottom:4px;">${PC_LABELS[u]}</div>
                <div style="font-size:1rem; font-weight:700; color:${isActive ? 'var(--gold)' : 'var(--primary)'};">${display}</div>
            </div>
        </div>`;
    });
    document.getElementById('pc-grid').innerHTML = html;
    document.getElementById('pc-results').style.display = 'block';
}

function pcQuick(val, unit) {
    document.getElementById('pc-val').value = val;
    document.getElementById('pc-unit').value = unit;
    pcConvert();
}
</script>
<section class="properties-section" id="properties">
    <div class="container">
        <div class="text-center">
            <span class="gold-badge" style="background: rgba(212, 168, 67, 0.15); color: var(--gold); font-weight: 700;">
                <i class="fas fa-home"></i> Latest Listings
            </span>
            <h2 class="section-title">
                Featured <span class="gold-text">Properties</span>
            </h2>
            <p class="section-subtitle">
                Real properties from our database. Each one verified and ready for you.
            </p>
        </div>
        
        <div class="row g-4">
            <?php if(count($all_properties) > 0): ?>
                <?php foreach($all_properties as $property): ?>
                <div class="col-md-4">
                    <div class="property-card">
                        <div class="card-img" style="height: 220px; overflow: hidden; background: #e9ecef; position: relative;">
    <?php 
    // Check if the property query successfully fetched an image
    if (!empty($property['image_path'])) {
        $image_src = $property['image_path'];
    } else {
        // Fallback placeholder image if no image asset is assigned
        $image_src = 'assets/images/placeholder.jpg'; 
    }
    ?>
    <img src="<?php echo $image_src; ?>" 
    alt="<?php echo htmlspecialchars($property['title']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            
                            <span class="img-badge <?php echo $property['status'] == 'sold' ? 'sold' : $property['transaction_type']; ?>">
                                <?php echo $property['status'] == 'sold' ? 'SOLD' : strtoupper($property['transaction_type']); ?>
                            </span>
                            
                            <span class="views-badge">
                                <i class="fas fa-eye"></i> <?php echo $property['views_count'] + rand(5, 30); ?> views
                            </span>
                            
                            <?php if($property['status'] == 'sold'): ?>
                            <div class="sold-overlay">
                                <span>SOLD</span>
                            </div>
                            <?php endif; ?>
                            
                            <button class="wishlist-btn" onclick="toggleWishlist(<?php echo $property['id']; ?>, this)">
                                <i class="far fa-heart"></i>
                            </button>
                        </div>
                        
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="price">PKR <?php echo number_format($property['price']); ?></span>
                                </div>
                                <?php if($property['society_name']): ?>
                                <span style="
                                    background: rgba(212, 168, 67, 0.12);
                                    color: var(--gold);
                                    padding: 2px 12px;
                                    border-radius: 50px;
                                    font-size: 10px;
                                    font-weight: 600;
                                ">
                                    <?php echo $property['society_name']; ?>
                                </span>
                                <?php endif; ?>
                            </div>
                            
                            <h5 class="title"><?php echo $property['title']; ?></h5>
                            <p class="location">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo $property['location']; ?>, <?php echo $property['city']; ?>
                            </p>
                            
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
                            
                            <a href="pages/property_details.php?id=<?php echo $property['id']; ?>" class="btn-view">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <h4 style="color: var(--gray-600);">No properties available yet</h4>
                    <p style="color: var(--gray-600);">Be the first to list your property on Manzil.pk</p>
                    <a href="register.php" class="btn-gold" style="display: inline-block; padding: 12px 40px; border-radius: 50px; text-decoration: none;">
                        <i class="fas fa-plus"></i> List Your Property
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="text-center mt-5">
            <a href="pages/property_listing.php" class="btn-outline-primary-custom" style="display: inline-block; padding: 14px 50px; border-radius: 50px; text-decoration: none;">
                <i class="fas fa-arrow-right"></i> View All Properties
            </a>
        </div>
    </div>
</section>

<!-- ===== CTA SECTION ===== -->
<section class="cta-section">
    <div class="container text-center">
        <h2>Ready to Find Your <span class="gold-text">Dream Home</span>?</h2>
        <p>Join thousands of happy customers who found their perfect property on Manzil.pk</p>
        
        <?php if(!isset($_SESSION['user_id'])): ?>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="register.php" class="btn-cta-gold">
                <i class="fas fa-user-plus"></i> Get Started Free
            </a>
            <a href="pages/property_listing.php" class="btn-cta-light">
                <i class="fas fa-search"></i> Browse Properties
            </a>
        </div>
        <?php else: ?>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="dashboard/<?php echo $_SESSION['role']; ?>.php" class="btn-cta-gold">
                <i class="fas fa-tachometer-alt"></i> Go to Dashboard
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ===== FOOTER ===== -->
<footer class="footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <h5><i class="fas fa-building" style="color: var(--gold);"></i> Manzil.pk</h5>
                <p>Har Manzil Ki Talash Ek Jagha. Pakistan's most trusted real estate platform with AI-powered features.</p>
                <div class="social-links mt-3">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            
            <div class="col-md-2">
                <h5>Quick Links</h5>
                <p><a href="index.php">Home</a></p>
                <p><a href="pages/property_listing.php">Properties</a></p>
                <p><a href="#features">Features</a></p>
            </div>
            
            <div class="col-md-3">
                <h5>For Users</h5>
                <p><a href="login.php">Login</a></p>
                <p><a href="register.php">Register</a></p>
                <p><a href="dashboard/buyer.php">Buyer Dashboard</a></p>
                <p><a href="dashboard/seller.php">Seller Dashboard</a></p>
            </div>
            
            <div class="col-md-3">
                <h5>Contact</h5>
                <p><i class="fas fa-envelope" style="color: var(--gold);"></i> info@manzil.pk</p>
                <p><i class="fas fa-phone" style="color: var(--gold);"></i> +92 300 1234567</p>
                <p><i class="fas fa-map-marker-alt" style="color: var(--gold);"></i> HITEC University, Taxila</p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2025 Manzil.pk — All Rights Reserved. Developed by Haider Ali (23-SE-076)</p>
        </div>
    </div>
</footer>

<!-- ===== SCRIPTS ===== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// ===== Navbar Scroll Effect =====
window.addEventListener('scroll', function() {
    const navbar = document.querySelector('.navbar-custom');
    if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
});

// ===== Wishlist Toggle =====
function toggleWishlist(propertyId, button) {
    const icon = button.querySelector('i');
    
    <?php if(!isset($_SESSION['user_id'])): ?>
        window.location.href = 'login.php';
        return;
    <?php endif; ?>
    
    if (icon.classList.contains('far')) {
        icon.classList.remove('far');
        icon.classList.add('fas');
        icon.style.color = '#D4A843';
        
        fetch('php/wishlist_action.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=add&property_id=' + propertyId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Added to wishlist! ❤️', 'success');
            }
        })
        .catch(error => console.error('Error:', error));
        
    } else {
        icon.classList.remove('fas');
        icon.classList.add('far');
        icon.style.color = '';
        
        fetch('php/wishlist_action.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=remove&property_id=' + propertyId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Removed from wishlist', 'info');
            }
        })
        .catch(error => console.error('Error:', error));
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

// ===== Smooth Scroll =====
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});
</script>

</body>
</html>