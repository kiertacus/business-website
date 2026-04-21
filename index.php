<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit;
}
if (isset($_SESSION['client_id'])) {
    header("Location: client_dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Dealer - Premium Vehicles</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Helvetica Neue', sans-serif;
            line-height: 1.6;
            color: #1a1a1a;
            background: #efefef;
            letter-spacing: 0px;
        }

        header, .navbar {
            background: #ffffff;
            color: #000000;
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .navbar {
            padding: 1rem 2rem;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 400;
            letter-spacing: 2px;
            cursor: pointer;
            text-transform: uppercase;
            color: #000000;
        }

        .nav-links {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn-link {
            padding: 10px 20px;
            border: none;
            border-radius: 0;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            font-weight: 400;
            letter-spacing: 0.5px;
            background: #ffffff;
            color: #000000;
            border: 1px solid #000000;
            text-decoration: none;
            display: inline-block;
            white-space: nowrap;
        }

        .btn-link:hover {
            background: #000000;
            color: #ffffff;
        }

        .hero-section {
            background: #2a2a2a;
            color: white;
            padding: 4rem 2rem;
            text-align: center;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
            border-radius: 8px;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 50%, rgba(255,255,255,0.03) 0%, transparent 50%);
            pointer-events: none;
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        .hero-section h1 {
            font-size: clamp(2rem, 5vw, 3.5rem);
            margin-bottom: 1rem;
            font-weight: 300;
            letter-spacing: 1px;
        }

        .hero-section p {
            font-size: clamp(1rem, 3vw, 1.3rem);
            margin-bottom: 2rem;
            font-weight: 300;
            letter-spacing: 0.5px;
        }

        .cta-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 0;
            cursor: pointer;
            font-size: clamp(0.85rem, 2vw, 0.95rem);
            transition: all 0.3s ease;
            font-weight: 400;
            letter-spacing: 0.5px;
            text-decoration: none;
            display: inline-block;
            min-width: 140px;
            text-align: center;
        }

        .btn-primary {
            background: #ffffff;
            color: #000000;
            border: 1px solid #ffffff;
        }

        .btn-primary:hover {
            background: #efefef;
            border-color: #000000;
        }

        .btn-secondary {
            background: #1a1a1a;
            color: white;
            border: 1px solid #1a1a1a;
        }

        .btn-secondary:hover {
            background: #000000;
        }

        .features {
            margin: 4rem 0;
        }

        .features h2 {
            font-size: clamp(1.8rem, 4vw, 2.5rem);
            font-weight: 300;
            letter-spacing: 1px;
            text-align: center;
            margin-bottom: 3rem;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .feature-card {
            background: #ffffff;
            padding: 2rem;
            border-radius: 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            text-align: center;
            transition: all 0.3s ease;
        }

        .feature-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.12);
        }

        .feature-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            display: inline-block;
        }

        .feature-card h3 {
            font-size: 1.1rem;
            font-weight: 500;
            margin-bottom: 0.75rem;
            letter-spacing: 0.3px;
        }

        .feature-card p {
            color: #666;
            font-size: 0.9rem;
            line-height: 1.6;
        }

        .footer {
            background: #ffffff;
            color: #666;
            text-align: center;
            padding: 2rem;
            margin-top: 3rem;
            border-top: 1px solid #e0e0e0;
            font-size: 0.9rem;
        }

        .footer p {
            letter-spacing: 0.3px;
        }

        @media (max-width: 768px) {
            .hero-section {
                padding: 2rem 1rem;
            }

            .container {
                padding: 1rem;
            }

            .navbar .container {
                flex-direction: column;
                gap: 1rem;
                padding: 0 1rem;
            }

            .nav-links {
                width: 100%;
                justify-content: center;
                gap: 0.5rem;
            }

            .btn-link {
                padding: 8px 16px;
                font-size: 0.85rem;
                flex: 1 1 auto;
                min-width: 100px;
            }

            .cta-buttons {
                flex-direction: column;
                gap: 0.75rem;
            }

            .cta-buttons a {
                width: 100%;
                padding: 12px 16px;
            }

            .features-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
        }

        @media (max-width: 480px) {
            .logo {
                font-size: 1.2rem;
            }

            .btn {
                padding: 10px 16px;
                font-size: 0.8rem;
            }

            .feature-card {
                padding: 1.5rem;
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(30px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes bounceIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        .animate-fade-in {
            animation: fadeIn 0.6s ease-in;
        }

        .animate-slide-in {
            animation: slideIn 0.6s ease-in;
        }

        .animate-bounce-in {
            animation: bounceIn 0.6s ease-in;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="logo">🏎️ CarDealMax</div>
            <div class="nav-links">
                <a href="admin_login.php" class="btn-link">Admin Login</a>
                <a href="client_login.php" class="btn-link">Client Login</a>
            </div>
        </div>
    </nav>

    <div class="hero-section">
        <div class="hero-content animate-fade-in">
            <h1>Welcome to CarDealMax</h1>
            <p>Your Premium Destination for Quality Vehicles</p>
            <div class="cta-buttons">
                <a href="client_register.php" class="btn btn-primary">Get Started as Client</a>
                <a href="admin_login.php" class="btn btn-secondary">Admin Portal</a>
            </div>
        </div>
        <div class="hero-car animate-slide-in"></div>
    </div>

    <section class="features">
        <div class="container">
            <h2>Why Choose Us?</h2>
            <div class="features-grid">
                <div class="feature-card animate-bounce-in">
                    <div class="feature-icon">🚗</div>
                    <h3>Wide Selection</h3>
                    <p>Browse hundreds of quality vehicles</p>
                </div>
                <div class="feature-card animate-bounce-in">
                    <div class="feature-icon">✅</div>
                    <h3>Verified Quality</h3>
                    <p>All cars thoroughly inspected</p>
                </div>
                <div class="feature-card animate-bounce-in">
                    <div class="feature-icon">💳</div>
                    <h3>Easy Transactions</h3>
                    <p>Secure and quick purchase process</p>
                </div>
                <div class="feature-card animate-bounce-in">
                    <div class="feature-icon">🛡️</div>
                    <h3>Full Support</h3>
                    <p>24/7 customer support available</p>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <p>&copy; 2026 CarDealMax. All rights reserved.</p>
    </footer>
</body>
</html>
