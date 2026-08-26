<?php
require_once 'config.php';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    
    // Validate input
    if (empty($email) || empty($password)) {
        display_message('error', 'Please fill in all fields.');
    } else {
        // Check user in database
        $sql = "SELECT id, fullname, email, password, user_type FROM users WHERE email = ? AND is_active = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (verify_password($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_type'] = $user['user_type'];
                
                // Redirect based on user type
                switch ($user['user_type']) {
                    case 'admin':
                        redirect('dashboard.php');
                        break;
                    case 'salon_owner':
                        redirect('salon-dashboard.php');
                        break;
                    case 'customer':
                        redirect('customer-dashboard.php');
                        break;
                    default:
                        redirect('index.php');
                }
            } else {
                display_message('error', 'Invalid email or password.');
            }
        } else {
            display_message('error', 'Invalid email or password.');
        }
        $stmt->close();
    }
}

// Get any messages to display
$message = get_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/signin.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Dancing+Script:wght@600;700&family=Lato:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --pink-light: #fce8ef;
            --pink-mid: #f7c5d5;
            --pink-accent: #f2829a;
            --pink-btn: #f4a0b5;
            --pink-panel: #fad8e4;
            --text-dark: #2d2d2d;
            --text-mid: #555;
            --text-light: #888;
            --border: #f0c0d0;
            --white: #fff;
        }

        body {
            min-height: 100vh;
            background: url('background.jpg');
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Lato', sans-serif;
            color: var(--text-dark);
        }

        .signin-container {
            display: flex;
            width: 900px;
            min-height: 560px;
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 8px 48px rgba(242,130,154,0.13);
            border: 2px solid #F0E68C;
            overflow: hidden;
        }

        /* ── LEFT PANEL ── */
        .form-section {
            flex: 1;
            padding: 52px 52px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-title {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 6px;
        }

        .form-subtitle {
            font-size: 14px;
            color: var(--text-mid);
            margin-bottom: 28px;
        }

        .alert {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 18px;
        }
        .alert-error { background: #f8d7da; color: #721c24; }
        .alert-success { background: #d4edda; color: #155724; }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 7px;
        }

        .form-group input[type="email"],
        .form-group input[type="password"],
        .form-group input[type="text"] {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid var(--border);
            border-radius: 30px;
            font-size: 14px;
            font-family: 'Lato', sans-serif;
            color: var(--text-dark);
            background: #fff;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-group input:focus {
            border-color: var(--pink-accent);
        }

        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 13.5px;
            color: var(--text-mid);
        }

        .remember-me input[type="checkbox"] {
            accent-color: var(--pink-accent);
            width: 15px;
            height: 15px;
        }

        .forgot-link {
            font-size: 13.5px;
            color: var(--pink-accent);
            text-decoration: none;
            transition: opacity 0.2s;
        }
        .forgot-link:hover { opacity: 0.75; }

        .signin-btn {
            width: 100%;
            padding: 13px;
            background: var(--pink-btn);
            color: #fff;
            border: none;
            border-radius: 30px;
            font-size: 15px;
            font-weight: 600;
            font-family: 'Lato', sans-serif;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
            letter-spacing: 0.3px;
        }
        .signin-btn:hover { background: var(--pink-accent); transform: translateY(-1px); }
        .signin-btn:active { transform: translateY(0); }

        .create-link {
            text-align: center;
            font-size: 13.5px;
            color: var(--text-mid);
            margin-top: 18px;
        }
        .create-link a {
            color: var(--pink-accent);
            text-decoration: none;
            font-weight: 500;
        }
        .create-link a:hover { text-decoration: underline; }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 22px 0 16px;
            color: var(--text-light);
            font-size: 12px;
            letter-spacing: 1.5px;
            font-weight: 500;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e8d0d8;
        }

        .quick-btns {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .quick-btn {
            flex: 1;
            padding: 9px 0;
            background: #fff;
            border: 1.5px solid var(--border);
            border-radius: 30px;
            font-size: 13px;
            font-family: 'Lato', sans-serif;
            font-weight: 600;
            color: var(--text-dark);
            cursor: pointer;
            transition: border-color 0.2s, color 0.2s, background 0.2s;
        }
        .quick-btn:hover {
            border-color: var(--pink-accent);
            color: var(--pink-accent);
            background: var(--pink-light);
        }

        /* ── RIGHT PANEL ── */
        .brand-section {
            width: 340px;
            background: url('login_img.jpg');
            background-size: auto;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 48px 36px;
        }

        /* Large decorative circle */
        .brand-section::before {
            content: '';
            position: absolute;
            bottom: -80px;
            left: -60px;
            width: 380px;
            height: 380px;
            background: var(--pink-mid);
            border-radius: 50%;
            z-index: 0;
        }

        .brand-inner {
            position: absolute;
            top: 43%;
            left: -3%;
            transform: translate(-50%, -50%);
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            width: 100%;
            padding: 0 20px;
        }

        .logo-wrap {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            background: linear-gradient(145deg, #e8b4c8, #c98fa8);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            box-shadow: 0 6px 24px rgba(200,100,140,0.2);
            overflow: hidden;
        }

        .logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        .logo-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
        }

        .logo-placeholder svg {
            width: 52px;
            height: 52px;
            margin-bottom: 8px;
        }

        .logo-placeholder .brand-desc {
            font-size: 10px;
            color: #6b4458;
            line-height: 1.3;
            text-align: center;
            padding: 0 8px;
            max-width: 90%;
        }

        .brand-name {
            font-size: 14px;
            font-weight: 700;
            color: #7a3b5a;
            margin-bottom: 16px;
        }

        .brand-desc {
            font-size: 13.5px;
            color: #6b4458;
            line-height: 1.7;
            font-weight: 400;
            text-align: center;
        }

        /* Animations */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .form-section > * {
            animation: fadeUp 0.5s ease both;
        }
        .form-title       { animation-delay: 0.05s; }
        .form-subtitle    { animation-delay: 0.10s; }
        .form-group:nth-child(3) { animation-delay: 0.15s; }
        .form-group:nth-child(4) { animation-delay: 0.20s; }
        .form-options     { animation-delay: 0.25s; }
        .signin-btn       { animation-delay: 0.30s; }
        .create-link      { animation-delay: 0.35s; }
        .divider          { animation-delay: 0.40s; }
        .quick-btns       { animation-delay: 0.45s; }

        .brand-inner {
            animation: fadeUp 0.6s 0.2s ease both;
        }

        .back-arrow {
            position: absolute;
            top: 20px;
            left: 20px;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid #F0E68C;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: var(--text-dark);
            transition: all 0.3s ease;
            z-index: 10;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .back-arrow:hover {
            background: #F0E68C;
            transform: translateX(-2px);
            box-shadow: 0 4px 12px rgba(240, 230, 140, 0.3);
        }

        @media (max-width: 700px) {
            .signin-container { flex-direction: column; width: 95vw; }
            .brand-section { width: 100%; min-height: 200px; padding: 32px 24px; }
            .brand-section::before { bottom: -120px; left: 50%; transform: translateX(-50%); }
            .form-section { padding: 36px 28px; }
        }
    </style>
</head>
<body>
    <div class="signin-container">
        <!-- Back Arrow -->
        <a href="index.php" class="back-arrow">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M15 18L9 12L15 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>

        <!-- LEFT: Form -->
        <div class="form-section">
            <h2 class="form-title">Welcome Back</h2>
            <p class="form-subtitle">Sign in to your account to continue</p>

            <!-- Error / success alerts go here (PHP-rendered in real app) -->
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message['type']; ?>">
                    <p><?php echo htmlspecialchars($message['text']); ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="" autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="" autocomplete="current-password">
                </div>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" id="remember" name="remember">
                        Remember me
                    </label>
                    <a href="#" class="forgot-link" onclick="handleForgotPassword(event)">Forgot password?</a>
                </div>

                <button type="submit" class="signin-btn">Sign in</button>
            </form>

            <p class="create-link">Don't have an account? <a href="register.php">Create Account</a></p>

            <div class="divider">QUICK ACCESS</div>

            <div class="quick-btns">
                <button class="quick-btn" onclick="quickAccess('customer')">Customer</button>
                <button class="quick-btn" onclick="quickAccess('salon_owner')">Salon Owner</button>
                <button class="quick-btn" onclick="quickAccess('admin')">Admin</button>
            </div>
        </div>

        <!-- RIGHT: Brand -->
        <div class="brand-section">
            <div class="brand-inner">
                <div class="logo-wrap">
                    <img src="logo_nail.png" alt="Nail Glam Hub Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="logo-placeholder" style="display: none;">
                        <svg viewBox="0 0 52 52" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="26" cy="26" r="26" fill="#d48aaa"/>
                            <!-- Nail polish bottle -->
                            <rect x="21" y="18" width="10" height="16" rx="3" fill="#fff" opacity="0.9"/>
                            <rect x="23" y="13" width="6" height="6" rx="2" fill="#f7c5d5"/>
                            <rect x="24" y="10" width="4" height="4" rx="1" fill="#fff" opacity="0.7"/>
                            <!-- Shine -->
                            <ellipse cx="23.5" cy="22" rx="1.5" ry="3" fill="#fff" opacity="0.4"/>
                            <foreignObject x="5" y="35" width="42" height="15">
                                <p xmlns="http://www.w3.org/1999/xhtml" style="font-size: 6px; color: #6b4458; text-align: center; margin: 0;">
                                    The Nail Glam Hub sign-in lets users securely access their accounts using an email/username and password. After verification, users can manage appointments, update details, and receive booking notifications easily.
                                </p>
                            </foreignObject>
                        </svg>
                    </div>
                </div>

                <div class="brand-name">Nail Glam Hub</div>
                <p class="brand-desc">The Nail Glam Hub sign-in lets users securely access their accounts using an email/username and password. After verification, users can manage appointments, update details, and receive booking notifications easily.</p>

            </div>
            </div>
        </div>

    </div>

    <script>
        function quickAccess(type) {
            const map = {
                customer:    { email: 'customer@nailglamhub.com',   pass: 'password' },
                salon_owner: { email: 'salon@nailglamhub.com',      pass: 'password' },
                admin:       { email: 'admin@nailglamhub.com',       pass: 'password' },
            };
            document.getElementById('email').value    = map[type].email;
            document.getElementById('password').value = map[type].pass;
        }

        function handleForgotPassword(e) {
            e.preventDefault();
            const email = prompt('Enter your email address for password reset:');
            if (email) alert('Password reset link would be sent to: ' + email);
        }
    </script>
</body>
</html>