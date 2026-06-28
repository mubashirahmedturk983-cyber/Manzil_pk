<?php
session_start();

// If already logged in, redirect to dashboard
if(isset($_SESSION['user_id'])) {
    header("Location: dashboard/" . $_SESSION['role'] . ".php");
    exit();
}

// Get referral from URL if any
$referral = isset($_GET['ref']) ? $_GET['ref'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Manzil.pk</title>
    
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;600;700;900&display=swap" rel="stylesheet">
    
    <style>
        /* ===== ROOT VARIABLES ===== */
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
            min-height: 100vh;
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

        /* ===== REGISTER SECTION ===== */
        .register-section {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 100px 20px 60px 20px;
            background: var(--gradient-hero);
            position: relative;
            overflow: hidden;
        }

        /* Animated Orbs */
        .register-section .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.3;
            animation: floatOrb 8s ease-in-out infinite;
        }

        .register-section .orb-1 {
            width: 400px;
            height: 400px;
            background: var(--secondary);
            top: -100px;
            right: -100px;
            animation-delay: 0s;
        }

        .register-section .orb-2 {
            width: 300px;
            height: 300px;
            background: var(--gold);
            bottom: -50px;
            left: -50px;
            animation-delay: 2s;
        }

        .register-section .orb-3 {
            width: 200px;
            height: 200px;
            background: var(--accent);
            top: 50%;
            right: 20%;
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
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            animation: floatParticle 15s infinite linear;
        }

        @keyframes floatParticle {
            0% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100vh) rotate(720deg); opacity: 0; }
        }

        /* ===== REGISTER CARD - Glass Effect ===== */
        .register-card {
            background: rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(30px);
            border-radius: var(--radius-lg);
            padding: 50px 45px;
            max-width: 520px;
            width: 100%;
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.3);
            position: relative;
            z-index: 10;
            transition: var(--transition);
        }

        .register-card:hover {
            border-color: rgba(212, 168, 67, 0.2);
            box-shadow: 0 40px 100px rgba(0, 0, 0, 0.4);
        }

        .register-card .card-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .register-card .card-header .icon-wrapper {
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
            animation: pulseBadge 2s ease-in-out infinite;
        }

        @keyframes pulseBadge {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .register-card .card-header h2 {
            font-family: 'Playfair Display', serif;
            color: var(--white);
            font-weight: 700;
            font-size: 2.2rem;
            margin: 0;
        }

        .register-card .card-header h2 .gold-text {
            background: var(--gradient-3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .register-card .card-header p {
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.95rem;
            margin: 5px 0 0 0;
        }

        /* ===== FORM STYLES ===== */
        .form-group {
            margin-bottom: 18px;
            position: relative;
        }

        .form-group label {
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
            font-size: 0.9rem;
            margin-bottom: 6px;
            display: block;
        }

        .form-group label .required {
            color: #EF4444;
            margin-left: 2px;
        }

        .form-group .input-wrapper {
            position: relative;
        }

        .form-group .input-wrapper .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.3);
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-group .input-wrapper input,
        .form-group .input-wrapper select {
            width: 100%;
            padding: 14px 16px 14px 48px;
            background: rgba(255, 255, 255, 0.06);
            border: 2px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            color: var(--white);
            font-size: 1rem;
            transition: var(--transition);
            outline: none;
            font-family: 'Poppins', sans-serif;
        }

        .form-group .input-wrapper input::placeholder {
            color: rgba(255, 255, 255, 0.25);
        }

        .form-group .input-wrapper input:focus,
        .form-group .input-wrapper select:focus {
            border-color: var(--gold);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 4px rgba(212, 168, 67, 0.1);
        }

        .form-group .input-wrapper input:focus + .input-icon,
        .form-group .input-wrapper input:focus ~ .input-icon {
            color: var(--gold);
        }

        .form-group .input-wrapper select {
            appearance: none;
            -webkit-appearance: none;
            cursor: pointer;
            color: rgba(255, 255, 255, 0.7);
        }

        .form-group .input-wrapper select option {
            background: var(--primary-dark);
            color: var(--white);
        }

        .form-group .input-wrapper .select-arrow {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.3);
            pointer-events: none;
        }

        /* Password Toggle */
        .form-group .input-wrapper .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.3);
            cursor: pointer;
            transition: var(--transition);
            background: none;
            border: none;
            font-size: 1rem;
        }

        .form-group .input-wrapper .toggle-password:hover {
            color: var(--gold);
        }

        /* Password Strength */
        .password-strength {
            margin-top: 8px;
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .password-strength .strength-bar {
            flex: 1;
            height: 4px;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 10px;
            overflow: hidden;
        }

        .password-strength .strength-bar .fill {
            height: 100%;
            width: 0%;
            border-radius: 10px;
            transition: var(--transition);
        }

        .password-strength .strength-text {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.3);
            min-width: 70px;
            text-align: right;
        }

        /* ===== ROLE SELECT CARDS ===== */
        .role-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 5px;
        }

        .role-option {
            padding: 12px 10px;
            background: rgba(255, 255, 255, 0.04);
            border: 2px solid rgba(255, 255, 255, 0.06);
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            color: rgba(255, 255, 255, 0.4);
        }

        .role-option:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.1);
        }

        .role-option.active {
            background: rgba(212, 168, 67, 0.15);
            border-color: var(--gold);
            color: var(--gold);
        }

        .role-option .role-icon {
            font-size: 1.5rem;
            display: block;
            margin-bottom: 4px;
        }

        .role-option .role-name {
            font-size: 0.8rem;
            font-weight: 600;
        }

        .role-option input[type="radio"] {
            display: none;
        }

        /* ===== SUBMIT BUTTON ===== */
        .btn-register {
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
            position: relative;
            overflow: hidden;
        }

        .btn-register::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: 0.6s;
        }

        .btn-register:hover::before {
            left: 100%;
        }

        .btn-register:hover {
            transform: translateY(-3px) scale(1.01);
            box-shadow: 0 15px 40px rgba(212, 168, 67, 0.3);
        }

        .btn-register:active {
            transform: scale(0.98);
        }

        .btn-register i {
            margin-right: 8px;
        }

        /* ===== DIVIDER ===== */
        .divider {
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 20px 0;
        }

        .divider .line {
            flex: 1;
            height: 1px;
            background: rgba(255, 255, 255, 0.06);
        }

        .divider .text {
            color: rgba(255, 255, 255, 0.2);
            font-size: 0.85rem;
            white-space: nowrap;
        }

        /* ===== LOGIN LINK ===== */
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.95rem;
        }

        .login-link a {
            color: var(--gold);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .login-link a:hover {
            color: var(--gold-light);
            text-decoration: underline;
        }

        /* ===== TERMS ===== */
        .terms {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 15px 0 20px 0;
        }

        .terms input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin-top: 2px;
            accent-color: var(--gold);
            cursor: pointer;
            flex-shrink: 0;
        }

        .terms label {
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.85rem;
            cursor: pointer;
        }

        .terms label a {
            color: var(--gold);
            text-decoration: none;
        }

        .terms label a:hover {
            text-decoration: underline;
        }

        /* ===== ALERT ===== */
        .alert-custom {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 15px;
            display: none;
            font-size: 0.9rem;
        }

        .alert-custom.show {
            display: block;
        }

        .alert-custom.error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #F87171;
        }

        .alert-custom.success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #34D399;
        }

        /* ===== FOOTER ===== */
        .footer {
            background: var(--primary-dark);
            padding: 30px 0;
        }

        .footer p {
            color: rgba(255,255,255,0.2);
            font-size: 0.85rem;
            text-align: center;
            margin: 0;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 576px) {
            .register-card {
                padding: 30px 20px;
            }

            .register-card .card-header h2 {
                font-size: 1.8rem;
            }

            .role-selector {
                grid-template-columns: 1fr 1fr;
            }

            .form-group .input-wrapper input,
            .form-group .input-wrapper select {
                padding: 12px 14px 12px 42px;
                font-size: 0.95rem;
            }
        }

        @media (max-width: 400px) {
            .role-selector {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<!-- ===== PARTICLES ===== -->
<div class="particles">
    <?php for($i = 0; $i < 30; $i++):
        $style = 'left: '.rand(0,100).'%';
        $style .= '; animation-duration: '.rand(10,25).'s';
        $style .= '; animation-delay: '.rand(0,10).'s';
        $style .= '; width: '.rand(2,6).'px';
        $style .= '; height: '.rand(2,6).'px';
    ?>
    <div class="particle" style="<?php echo $style; ?>"></div>
    <?php endfor; ?>
</div>
<a class="navbar-brand" href="index.php" style="display: flex !important; align-items: center !important; text-decoration: none !important; margin: 0 !important; padding: 0 !important;">
    <img src="assets/images/logo.jfif" alt="Manzil.pk Logo" style="height: 42px !important; width: 42px !important; object-fit: cover !important; border-radius: 6px !important; display: block !important;">
    
    <span style="font-family: 'Playfair Display', serif !important; font-size: 24px !important; font-weight: 700 !important; color: #1A2A6C !important; margin-left: 12px !important; display: flex !important; align-items: center !important; -webkit-text-fill-color: #1A2A6C !important; background: none !important; height: 42px !important; line-height: 42px !important;">
        Manzil.pk
    </span>
</a>
</a>
  
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="pages/property_listing.php">Properties</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php#features">Features</a></li>
                <li class="nav-item"><a class="nav-link active" href="register.php">Register</a></li>
                <li class="nav-item">
                    <a class="btn btn-outline-primary-custom" href="login.php">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== REGISTER SECTION ===== -->
<section class="register-section">
    <!-- Animated Orbs -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    
    <div class="register-card">
        <div class="card-header">
            <div class="icon-wrapper">
                <i class="fas fa-user-plus"></i>
            </div>
            <h2>Create <span class="gold-text">Account</span></h2>
            <p>Join Manzil.pk and find your dream property</p>
        </div>
        
        <!-- Alert Messages -->
        <div id="alertMessage" class="alert-custom"></div>
        
        <form id="registerForm" action="php/register_action.php" method="POST">
            <!-- Full Name -->
            <div class="form-group">
                <label>Full Name <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="text" id="fullname" name="fullname" placeholder="Enter your full name" required>
                    <i class="fas fa-user input-icon"></i>
                </div>
            </div>
            
            <!-- Email -->
            <div class="form-group">
                <label>Email Address <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="email" id="email" name="email" placeholder="Enter your email address" required>
                    <i class="fas fa-envelope input-icon"></i>
                </div>
            </div>
            
            <!-- Phone -->
            <div class="form-group">
                <label>Phone Number <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="tel" id="phone" name="phone" placeholder="03XX-XXXXXXX" required>
                    <i class="fas fa-phone input-icon"></i>
                </div>
            </div>
            
            <!-- CNIC -->
            <div class="form-group">
                <label>CNIC Number <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="text" id="cnic" name="cnic" placeholder="XXXXX-XXXXXXX-X" required>
                    <i class="fas fa-id-card input-icon"></i>
                </div>
            </div>
            
            <!-- Role Selection -->
            <div class="form-group">
                <label>I want to register as <span class="required">*</span></label>
                <div class="role-selector">
                    <label class="role-option active" id="role-buyer">
                        <input type="radio" name="role" value="buyer" checked>
                        <span class="role-icon">🏠</span>
                        <span class="role-name">Buyer</span>
                    </label>
                    <label class="role-option" id="role-seller">
                        <input type="radio" name="role" value="seller">
                        <span class="role-icon">📈</span>
                        <span class="role-name">Seller</span>
                    </label>
                </div>
            </div>
            
            <!-- Password -->
            <div class="form-group">
                <label>Password <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" placeholder="Create a strong password" required minlength="6">
                    <i class="fas fa-lock input-icon"></i>
                    <button type="button" class="toggle-password" onclick="togglePassword()">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
                <!-- Password Strength -->
                <div class="password-strength">
                    <div class="strength-bar">
                        <div class="fill" id="strengthFill"></div>
                    </div>
                    <span class="strength-text" id="strengthText">Weak</span>
                </div>
            </div>
            
            <!-- Confirm Password -->
            <div class="form-group">
                <label>Confirm Password <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                    <i class="fas fa-check-circle input-icon"></i>
                </div>
            </div>
            
            <!-- Terms -->
            <div class="terms">
                <input type="checkbox" id="terms" name="terms" required>
                <label for="terms">
                    I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                </label>
            </div>
            
            <!-- Submit -->
            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
            
            <div class="divider">
                <span class="line"></span>
                <span class="text">Already have an account?</span>
                <span class="line"></span>
            </div>
            
            <div class="login-link">
                <a href="login.php">Login to your account <i class="fas fa-arrow-right"></i></a>
            </div>
        </form>
    </div>
</section>

<!-- ===== FOOTER ===== -->
<footer class="footer">
    <div class="container">
        <p>&copy; 2025 Manzil.pk — All Rights Reserved. Developed by Haider Ali (23-SE-076)</p>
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

// ===== Role Selection =====
document.querySelectorAll('.role-option').forEach(option => {
    option.addEventListener('click', function() {
        document.querySelectorAll('.role-option').forEach(opt => opt.classList.remove('active'));
        this.classList.add('active');
        this.querySelector('input[type="radio"]').checked = true;
    });
});

// ===== Toggle Password =====
function togglePassword() {
    const passwordInput = document.getElementById('password');
    const icon = document.getElementById('toggleIcon');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// ===== Password Strength =====
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthFill = document.getElementById('strengthFill');
    const strengthText = document.getElementById('strengthText');
    
    let strength = 0;
    let color = '#EF4444';
    let text = 'Weak';
    
    if (password.length >= 6) strength += 1;
    if (password.length >= 10) strength += 1;
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 1;
    if (/\d/.test(password)) strength += 1;
    if (/[^a-zA-Z0-9]/.test(password)) strength += 1;
    
    const percentage = (strength / 5) * 100;
    
    if (strength <= 1) {
        color = '#EF4444';
        text = 'Weak';
    } else if (strength <= 2) {
        color = '#F59E0B';
        text = 'Fair';
    } else if (strength <= 3) {
        color = '#3B82F6';
        text = 'Good';
    } else if (strength <= 4) {
        color = '#10B981';
        text = 'Strong';
    } else {
        color = '#10B981';
        text = 'Very Strong';
    }
    
    strengthFill.style.width = percentage + '%';
    strengthFill.style.background = color;
    strengthText.textContent = text;
    strengthText.style.color = color;
});

// ===== Form Validation =====
document.getElementById('registerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const fullname = document.getElementById('fullname').value.trim();
    const email = document.getElementById('email').value.trim();
    const phone = document.getElementById('phone').value.trim();
    const cnic = document.getElementById('cnic').value.trim();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const terms = document.getElementById('terms').checked;
    
    const alertDiv = document.getElementById('alertMessage');
    
    // Reset alert
    alertDiv.className = 'alert-custom';
    alertDiv.textContent = '';
    
    // Validation
    if (fullname.length < 3) {
        showAlert('Please enter your full name (minimum 3 characters)', 'error');
        return;
    }
    
    if (!isValidEmail(email)) {
        showAlert('Please enter a valid email address', 'error');
        return;
    }
    
    if (!isValidPhone(phone)) {
        showAlert('Please enter a valid phone number (e.g., 03XX-XXXXXXX)', 'error');
        return;
    }
    
    if (!isValidCNIC(cnic)) {
        showAlert('Please enter a valid CNIC number (e.g., 12345-1234567-1)', 'error');
        return;
    }
    
    if (password.length < 6) {
        showAlert('Password must be at least 6 characters long', 'error');
        return;
    }
    
    if (password !== confirmPassword) {
        showAlert('Passwords do not match', 'error');
        return;
    }
    
    if (!terms) {
        showAlert('Please agree to the Terms of Service and Privacy Policy', 'error');
        return;
    }
    
    // If all valid, submit form
    this.submit();
});

// ===== Helper Functions =====
function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function isValidPhone(phone) {
    return /^03[0-9]{2}-[0-9]{7}$/.test(phone);
}

function isValidCNIC(cnic) {
    return /^[0-9]{5}-[0-9]{7}-[0-9]$/.test(cnic);
}

function showAlert(message, type) {
    const alertDiv = document.getElementById('alertMessage');
    alertDiv.textContent = message;
    alertDiv.className = 'alert-custom show ' + type;
    
    // Auto hide after 5 seconds
    setTimeout(() => {
        alertDiv.className = 'alert-custom';
    }, 5000);
}

// ===== Format Phone Input =====
document.getElementById('phone').addEventListener('input', function(e) {
    let value = this.value.replace(/\D/g, '');
    if (value.length > 0) {
        if (value.length <= 4) {
            this.value = value;
        } else if (value.length <= 11) {
            this.value = value.slice(0, 4) + '-' + value.slice(4);
        } else {
            this.value = value.slice(0, 4) + '-' + value.slice(4, 11);
        }
    }
});

// ===== Format CNIC Input =====
document.getElementById('cnic').addEventListener('input', function(e) {
    let value = this.value.replace(/\D/g, '');
    if (value.length > 0) {
        if (value.length <= 5) {
            this.value = value;
        } else if (value.length <= 12) {
            this.value = value.slice(0, 5) + '-' + value.slice(5);
        } else if (value.length <= 13) {
            this.value = value.slice(0, 5) + '-' + value.slice(5, 12) + '-' + value.slice(12);
        } else {
            this.value = value.slice(0, 5) + '-' + value.slice(5, 12) + '-' + value.slice(12, 13);
        }
    }
});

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