<?php
session_start();

// If already logged in, redirect to dashboard
if(isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? 'buyer';
    header("Location: dashboard/" . $role . ".php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Manzil.pk</title>
    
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
            --gray-600: #6B7A8F;
            --gray-800: #1F2A3E;
            --shadow-lg: 0 20px 60px rgba(26, 42, 108, 0.15);
            --shadow-xl: 0 30px 80px rgba(26, 42, 108, 0.2);
            --transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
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

        /* ===== NAVBAR ===== */
        .navbar-custom {
            background: rgba(255, 255, 255, 0.92);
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

        /* ===== LOGIN SECTION ===== */
        .login-section {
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
        .login-section .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.3;
            animation: floatOrb 8s ease-in-out infinite;
        }

        .login-section .orb-1 {
            width: 400px;
            height: 400px;
            background: var(--secondary);
            top: -100px;
            right: -100px;
            animation-delay: 0s;
        }

        .login-section .orb-2 {
            width: 300px;
            height: 300px;
            background: var(--gold);
            bottom: -50px;
            left: -50px;
            animation-delay: 2s;
        }

        .login-section .orb-3 {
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

        /* ===== LOGIN CARD ===== */
        .login-card {
            background: rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(30px);
            border-radius: var(--radius-lg);
            padding: 50px 45px;
            max-width: 460px;
            width: 100%;
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.3);
            position: relative;
            z-index: 10;
            transition: var(--transition);
        }

        .login-card:hover {
            border-color: rgba(212, 168, 67, 0.2);
            box-shadow: 0 40px 100px rgba(0, 0, 0, 0.4);
        }

        .login-card .card-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-card .card-header .icon-wrapper {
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

        .login-card .card-header h2 {
            font-family: 'Playfair Display', serif;
            color: var(--white);
            font-weight: 700;
            font-size: 2.2rem;
            margin: 0;
        }

        .login-card .card-header h2 .gold-text {
            background: var(--gradient-3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .login-card .card-header p {
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.95rem;
            margin: 5px 0 0 0;
        }

        /* ===== FORM STYLES ===== */
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group label {
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
            font-size: 0.9rem;
            margin-bottom: 6px;
            display: block;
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

        .form-group .input-wrapper input {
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

        .form-group .input-wrapper input:focus {
            border-color: var(--gold);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 4px rgba(212, 168, 67, 0.1);
        }

        .form-group .input-wrapper input:focus + .input-icon {
            color: var(--gold);
        }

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

        /* ===== REMEMBER & FORGOT ===== */
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .form-options .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.9rem;
            cursor: pointer;
        }

        .form-options .remember input[type="checkbox"] {
            accent-color: var(--gold);
            width: 16px;
            height: 16px;
            cursor: pointer;
        }

        .form-options .forgot-link {
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.9rem;
            text-decoration: none;
            transition: var(--transition);
        }

        .form-options .forgot-link:hover {
            color: var(--gold);
        }

        /* ===== SUBMIT BUTTON ===== */
        .btn-login {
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

        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: 0.6s;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .btn-login:hover {
            transform: translateY(-3px) scale(1.01);
            box-shadow: 0 15px 40px rgba(212, 168, 67, 0.3);
        }

        .btn-login:active {
            transform: scale(0.98);
        }

        .btn-login i {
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

        /* ===== REGISTER LINK ===== */
        .register-link {
            text-align: center;
            margin-top: 20px;
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.95rem;
        }

        .register-link a {
            color: var(--gold);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .register-link a:hover {
            color: var(--gold-light);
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

        /* ===== DEMO CREDENTIALS ===== */
        .demo-credentials {
            margin-top: 15px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.04);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.04);
        }

        .demo-credentials p {
            color: rgba(255, 255, 255, 0.3);
            font-size: 0.8rem;
            margin: 0 0 5px 0;
            text-align: center;
        }

        .demo-credentials .demo-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
        }

        .demo-credentials .demo-item {
            background: rgba(255, 255, 255, 0.03);
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.3);
            text-align: center;
            font-family: monospace;
        }

        .demo-credentials .demo-item .label {
            color: rgba(255, 255, 255, 0.15);
        }

        .demo-credentials .demo-item .value {
            color: var(--gold);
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
            .login-card {
                padding: 30px 20px;
            }

            .login-card .card-header h2 {
                font-size: 1.8rem;
            }

            .form-group .input-wrapper input {
                padding: 12px 14px 12px 42px;
                font-size: 0.95rem;
            }

            .form-options {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }

            .demo-credentials .demo-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<!-- ===== PARTICLES ===== -->
<div class="particles">
    <?php for($i = 0; $i < 30; $i++): ?>
    <div class="particle" style="
        left: <?php echo rand(0, 100); ?>%;
        animation-duration: <?php echo rand(10, 25); ?>s;
        animation-delay: <?php echo rand(0, 10); ?>s;
        width: <?php echo rand(2, 6); ?>px;
        height: <?php echo rand(2, 6); ?>px;
    "></div>
    <?php endfor; ?>
</div>

<!-- ===== NAVBAR ===== -->
<nav class="navbar navbar-expand-lg navbar-custom fixed-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-building"></i>
            Manzil<span>.pk</span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="pages/property_listing.php">Properties</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php#features">Features</a></li>
                <li class="nav-item"><a class="nav-link active" href="login.php">Login</a></li>
                <li class="nav-item">
                    <a class="btn btn-primary-custom" href="register.php">
                        <i class="fas fa-user-plus"></i> Register
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== LOGIN SECTION ===== -->
<section class="login-section">
    <!-- Animated Orbs -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    
    <div class="login-card">
        <div class="card-header">
            <div class="icon-wrapper">
                <i class="fas fa-sign-in-alt"></i>
            </div>
            <h2>Welcome <span class="gold-text">Back</span></h2>
            <p>Login to your Manzil.pk account</p>
        </div>
        
        <!-- Alert Messages -->
        <div id="alertMessage" class="alert-custom">
            <?php
            // Show errors if any
            if (isset($_SESSION['login_error'])) {
                echo htmlspecialchars($_SESSION['login_error']);
                unset($_SESSION['login_error']);
                echo '<script>document.getElementById("alertMessage").className = "alert-custom show error";</script>';
            }
            if (isset($_SESSION['success_message'])) {
                echo '✅ ' . htmlspecialchars($_SESSION['success_message']);
                unset($_SESSION['success_message']);
                echo '<script>document.getElementById("alertMessage").className = "alert-custom show success";</script>';
            }
            ?>
        </div>
        
        <form id="loginForm" action="php/login_action.php" method="POST">
            <!-- Email -->
            <div class="form-group">
                <label>Email Address</label>
                <div class="input-wrapper">
                    <input type="email" id="email" name="email" placeholder="Enter your email address" required>
                    <i class="fas fa-envelope input-icon"></i>
                </div>
            </div>
            
            <!-- Password -->
            <div class="form-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    <i class="fas fa-lock input-icon"></i>
                    <button type="button" class="toggle-password" onclick="togglePassword()">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
            </div>
            
            <!-- Remember & Forgot -->
            <div class="form-options">
                <label class="remember">
                    <input type="checkbox" name="remember"> Remember Me
                </label>
                <a href="#" class="forgot-link">Forgot Password?</a>
            </div>
            
            <!-- Submit -->
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
            
            <div class="divider">
                <span class="line"></span>
                <span class="text">Don't have an account?</span>
                <span class="line"></span>
            </div>
            
            <div class="register-link">
                <a href="register.php">Create New Account <i class="fas fa-arrow-right"></i></a>
            </div>
            
            <!-- Demo Credentials -->
            <div class="demo-credentials">
                <p>📋 Demo Credentials (for testing)</p>
                <div class="demo-grid">
                    <div class="demo-item">
                        <span class="label">Admin</span><br>
                        <span class="value">admin@manzil.pk</span>
                    </div>
                    <div class="demo-item">
                        <span class="label">Password</span><br>
                        <span class="value">admin123</span>
                    </div>
                    <div class="demo-item">
                        <span class="label">Buyer</span><br>
                        <span class="value">buyer@manzil.pk</span>
                    </div>
                    <div class="demo-item">
                        <span class="label">Password</span><br>
                        <span class="value">buyer123</span>
                    </div>
                    <div class="demo-item">
                        <span class="label">Seller</span><br>
                        <span class="value">seller@manzil.pk</span>
                    </div>
                    <div class="demo-item">
                        <span class="label">Password</span><br>
                        <span class="value">seller123</span>
                    </div>
                </div>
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

// ===== Form Validation =====
document.getElementById('loginForm').addEventListener('submit', function(e) {
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const alertDiv = document.getElementById('alertMessage');
    
    // Reset alert
    alertDiv.className = 'alert-custom';
    alertDiv.textContent = '';
    
    // Validation
    if (!email) {
        alertDiv.textContent = 'Please enter your email address';
        alertDiv.className = 'alert-custom show error';
        e.preventDefault();
        return;
    }
    
    if (!isValidEmail(email)) {
        alertDiv.textContent = 'Please enter a valid email address';
        alertDiv.className = 'alert-custom show error';
        e.preventDefault();
        return;
    }
    
    if (!password || password.length < 6) {
        alertDiv.textContent = 'Password must be at least 6 characters';
        alertDiv.className = 'alert-custom show error';
        e.preventDefault();
        return;
    }
});

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

// ===== Auto-hide alert after 5 seconds =====
setTimeout(function() {
    const alertDiv = document.getElementById('alertMessage');
    if (alertDiv.classList.contains('show')) {
        alertDiv.className = 'alert-custom';
    }
}, 5000);
</script>

</body>
</html>