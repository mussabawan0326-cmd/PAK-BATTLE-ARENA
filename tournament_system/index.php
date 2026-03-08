<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="description" content="PAK BATTLES ARENA - Mobile Gaming Tournament Platform - Play Free Fire & Win Real Cash">
    <meta name="theme-color" content="#00f2ff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    
    <title>PAK BATTLES ARENA - Best Free Fire Tournament Platform</title>
    
    <!-- PWA -->
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="assets/uploads/banners/1772847477_logo.png">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        :root {
            --primary-neon: #00f2ff;
            --secondary-neon: #7000ff;
            --bg-dark: #020617;
            --glass-bg: rgba(255, 255, 255, 0.03);
            --glass-border: rgba(255, 255, 255, 0.05);
        }
        
        * { box-sizing: border-box; }
        
        body {
            background-color: var(--bg-dark);
            color: #ffffff;
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            background-image: 
                linear-gradient(rgba(0, 242, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0, 242, 255, 0.03) 1px, transparent 1px);
            background-size: 40px 40px;
        }

        .hero-section {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(112, 0, 255, 0.3) 0%, transparent 70%);
            z-index: 0;
        }

        .logo-container {
            position: relative;
            z-index: 1;
            margin-bottom: 30px;
        }

        .logo-img {
            width: 120px;
            height: 120px;
            border-radius: 30px;
            border: 3px solid var(--primary-neon);
            box-shadow: 0 0 30px rgba(0, 242, 255, 0.4);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 30px rgba(0, 242, 255, 0.4); }
            50% { box-shadow: 0 0 50px rgba(0, 242, 255, 0.6); }
        }

        .brand-title {
            font-family: 'Orbitron', sans-serif;
            font-weight: 900;
            font-size: 2.5rem;
            color: #fff;
            text-shadow: 0 0 20px var(--primary-neon);
            position: relative;
            z-index: 1;
            margin-bottom: 10px;
        }

        .brand-subtitle {
            font-family: 'Rajdhani', sans-serif;
            color: var(--primary-neon);
            font-size: 1.2rem;
            letter-spacing: 4px;
            font-weight: 600;
            position: relative;
            z-index: 1;
            margin-bottom: 40px;
        }

        .btn-cta {
            position: relative;
            z-index: 1;
            padding: 18px 50px;
            font-family: 'Orbitron', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            border-radius: 50px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
            min-width: 200px;
        }

        .btn-login {
            background: transparent;
            border: 2px solid var(--primary-neon);
            color: var(--primary-neon);
        }

        .btn-login:hover {
            background: var(--primary-neon);
            color: #000;
            box-shadow: 0 0 30px rgba(0, 242, 255, 0.5);
            transform: translateY(-3px);
        }

        .btn-signup {
            background: linear-gradient(45deg, var(--secondary-neon), var(--primary-neon));
            border: none;
            color: #fff;
        }

        .btn-signup:hover {
            transform: translateY(-3px);
            box-shadow: 0 0 30px rgba(112, 0, 255, 0.5);
            color: #fff;
        }

        .features {
            position: relative;
            z-index: 1;
            margin-top: 60px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 20px;
        }

        .feature-box {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 25px;
            width: 150px;
            text-align: center;
            backdrop-filter: blur(10px);
            transition: 0.3s;
        }

        .feature-box:hover {
            transform: translateY(-5px);
            border-color: var(--primary-neon);
        }

        .feature-icon {
            font-size: 2rem;
            color: var(--primary-neon);
            margin-bottom: 10px;
        }

        .feature-text {
            font-size: 0.8rem;
            color: #aaa;
        }

        .install-prompt {
            display: none;
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(45deg, var(--secondary-neon), var(--primary-neon));
            padding: 15px 30px;
            border-radius: 50px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            z-index: 1000;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
        }

        @media (max-width: 576px) {
            .brand-title { font-size: 1.8rem; }
            .brand-subtitle { font-size: 1rem; letter-spacing: 2px; }
            .btn-cta { min-width: 150px; padding: 15px 30px; font-size: 0.9rem; }
            .feature-box { width: 130px; padding: 20px; }
        }
    </style>
</head>
<body>

    <div class="hero-section">
        <div class="logo-container">
            <!-- Using your existing logo -->
            <img src="assets/uploads/banners/1772847477_logo.png" alt="PAK BATTLES" class="logo-img">
        </div>
        
        <h1 class="brand-title">PAK BATTLES ARENA</h1>
        <p class="brand-subtitle">RISE TO GLORY</p>
        
        <div>
            <a href="auth/login.php" class="btn-cta btn-login">
                <i class="fas fa-sign-in-alt me-2"></i> Login
            </a>
            <a href="auth/signup.php" class="btn-cta btn-signup">
                <i class="fas fa-user-plus me-2"></i> Register
            </a>
        </div>
        
        <div class="features">
            <div class="feature-box">
                <i class="fas fa-trophy feature-icon"></i>
                <div class="feature-text">Win Cash<br>Prizes</div>
            </div>
            <div class="feature-box">
                <i class="fas fa-gamepad feature-icon"></i>
                <div class="feature-text">Free Fire<br>Tournaments</div>
            </div>
            <div class="feature-box">
                <i class="fas fa-wallet feature-icon"></i>
                <div class="feature-text">Instant<br>Withdrawals</div>
            </div>
            <div class="feature-box">
                <i class="fas fa-users feature-icon"></i>
                <div class="feature-text">Refer &<br>Earn</div>
            </div>
        </div>
    </div>

    <!-- PWA Install Prompt -->
    <div class="install-prompt" id="installPrompt">
        <i class="fas fa-download me-2"></i> Install App
    </div>

    <script>
        // Register Service Worker for PWA
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('sw.js')
                    .then(function(registration) {
                        console.log('ServiceWorker registration successful:', registration.scope);
                    }, function(err) {
                        console.log('ServiceWorker registration failed:', err);
                    });
            });
        }

        // PWA Install Prompt
        let deferredPrompt;
        const installPrompt = document.getElementById('installPrompt');

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            installPrompt.style.display = 'block';
        });

        installPrompt.addEventListener('click', async () => {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                console.log('User response to the install prompt:', outcome);
                deferredPrompt = null;
                installPrompt.style.display = 'none';
            }
        });
    </script>

</body>
</html>

