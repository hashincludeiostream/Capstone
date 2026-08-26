<?php
require_once 'config.php';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = sanitize_input($_POST['fullname']);
    $email = sanitize_input($_POST['email']);
    $phone = sanitize_input($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm-password'];
    $account_type = sanitize_input($_POST['account_type']);
    
    // Salon-specific fields
    $salon_name = isset($_POST['salon_name']) ? sanitize_input($_POST['salon_name']) : '';
    $salon_address = isset($_POST['salon_address']) ? sanitize_input($_POST['salon_address']) : '';
    
    // Validate input
    if (empty($fullname) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
        display_message('error', 'Please fill in all required fields.');
    } elseif ($password !== $confirm_password) {
        display_message('error', 'Passwords do not match.');
    } elseif (strlen($password) < 6) {
        display_message('error', 'Password must be at least 6 characters long.');
    } elseif ($account_type === 'salon_owner' && (empty($salon_name) || empty($salon_address))) {
        display_message('error', 'Salon name and address are required for salon owners.');
    } else {
        // Check if email already exists
        $check_sql = "SELECT id FROM users WHERE email = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            display_message('error', 'Email address already exists.');
        } else {
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Insert new user
                $hashed_password = hash_password($password);
                $insert_sql = "INSERT INTO users (fullname, email, phone, password, user_type, is_active) 
                              VALUES (?, ?, ?, ?, ?, 1)";
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("sssss", $fullname, $email, $phone, $hashed_password, $account_type);
                $insert_stmt->execute();
                $user_id = $conn->insert_id;
                $insert_stmt->close();
                
                // If salon owner, create salon record
                if ($account_type === 'salon_owner') {
                    $salon_sql = "INSERT INTO salons (owner_id, salon_name, address, phone, email) 
                                 VALUES (?, ?, ?, ?, ?)";
                    $salon_stmt = $conn->prepare($salon_sql);
                    $salon_stmt->bind_param("issss", $user_id, $salon_name, $salon_address, $phone, $email);
                    $salon_stmt->execute();
                    $salon_stmt->close();
                }
                
                $conn->commit();
                display_message('success', 'Account created successfully! Please sign in.');
                redirect('signin.php');
                
            } catch (Exception $e) {
                $conn->rollback();
                display_message('error', 'Registration failed. Please try again.');
            }
        }
        $check_stmt->close();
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
    <title>Create Account - Nail Glam Hub</title>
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
            padding: 32px 32px 24px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-title {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 4px;
        }

        .form-subtitle {
            font-size: 13px;
            color: var(--text-mid);
            margin-bottom: 18px;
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
            margin-bottom: 13px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .form-group input[type="email"],
        .form-group input[type="password"],
        .form-group input[type="text"],
        .form-group input[type="tel"] {
            width: 100%;
            padding: 9px 13px;
            border: 1.5px solid var(--border);
            border-radius: 30px;
            font-size: 13px;
            font-family: 'Lato', sans-serif;
            color: var(--text-dark);
            background: #fff;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-group input:focus {
            border-color: var(--pink-accent);
        }

        .account-type-options {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        .account-type-options input[type="radio"] {
            display: none;
        }

        .account-type-label {
            flex: 1;
            padding: 9px;
            border: 1.5px solid var(--border);
            border-radius: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-dark);
        }

        .account-type-options input[type="radio"]:checked + .account-type-label {
            background: var(--pink-light);
            border-color: var(--pink-accent);
            color: var(--pink-accent);
        }

        .salon-fields-group {
            margin-bottom: 18px;
            display: none;
        }

        .salon-fields-group.show {
            display: block;
        }

        .register-btn {
            width: 100%;
            padding: 10px;
            background: var(--pink-btn);
            color: #fff;
            border: none;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 600;
            font-family: 'Lato', sans-serif;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
            letter-spacing: 0.3px;
        }
        .register-btn:hover { background: var(--pink-accent); transform: translateY(-1px); }
        .register-btn:active { transform: translateY(0); }

        .signin-link {
            text-align: center;
            font-size: 12.5px;
            color: var(--text-mid);
            margin-top: 13px;
        }
        .signin-link a {
            color: var(--pink-accent);
            text-decoration: none;
            font-weight: 500;
        }
        .signin-link a:hover { text-decoration: underline; }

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
        .account-type-options { animation-delay: 0.15s; }
        .register-btn      { animation-delay: 0.40s; }
        .signin-link       { animation-delay: 0.45s; }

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

        /* Register page specific: flip layout - brand left, form right */
        body .signin-container {
            flex-direction: row-reverse;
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
            <h2 class="form-title">Create Account</h2>
            <p class="form-subtitle">Join Nail Glam Hub to start your journey</p>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message['type']; ?>">
                    <?php echo htmlspecialchars($message['text']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="account-type-options">
                    <input type="radio" id="customer" name="account_type" value="customer" checked>
                    <label for="customer" class="account-type-label">Individual</label>

                    <input type="radio" id="salon_owner" name="account_type" value="salon_owner">
                    <label for="salon_owner" class="account-type-label">Salon Owner</label>
                </div>

                <div class="form-group">
                    <label for="fullname">Full Name</label>
                    <input type="text" id="fullname" name="fullname" placeholder="" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" placeholder="" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm-password" placeholder="" required>
                </div>

                <div class="salon-fields-group" id="salonFields">
                    <div class="form-group">
                        <label for="salon_name">Salon Name</label>
                        <input type="text" id="salon_name" name="salon_name" placeholder="">
                    </div>

                    <div class="form-group">
                        <label for="salon_address">Salon Address</label>
                        <input type="text" id="salon_address" name="salon_address" placeholder="">
                    </div>
                </div>

                <button type="submit" class="register-btn">Create Account</button>
            </form>

            <p class="signin-link">Already have an account? <a href="signin.php">Sign In</a></p>
        </div>

        <!-- RIGHT: Brand -->
        <div class="brand-section">
            <div class="brand-inner">
                <div class="logo-wrap">
                    <img src="logo_nail.png" alt="Nail Glam Hub Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="logo-placeholder" style="display: none;">
                        <svg viewBox="0 0 52 52" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="26" cy="26" r="26" fill="#d48aaa"/>
                            <rect x="21" y="18" width="10" height="16" rx="3" fill="#fff" opacity="0.9"/>
                            <rect x="23" y="13" width="6" height="6" rx="2" fill="#f7c5d5"/>
                            <rect x="24" y="10" width="4" height="4" rx="1" fill="#fff" opacity="0.7"/>
                            <ellipse cx="23.5" cy="22" rx="1.5" ry="3" fill="#fff" opacity="0.4"/>
                            <foreignObject x="5" y="35" width="42" height="15">
                                <p xmlns="http://www.w3.org/1999/xhtml" style="font-size: 6px; color: #6b4458; text-align: center; margin: 0;">
                                    Create your account to book appointments, discover salons, and manage your beauty services.
                                </p>
                            </foreignObject>
                        </svg>
                    </div>
                </div>

                <div class="brand-name">Nail Glam Hub</div>
                <p class="brand-desc">Join our community of beauty enthusiasts and salon professionals to book appointments, discover new services, and connect with talented technicians.</p>
            </div>
        </div>
    </div>

    <script>
        // Toggle salon fields based on account type
        const customerRadio = document.getElementById('customer');
        const salonOwnerRadio = document.getElementById('salon_owner');
        const salonFields = document.getElementById('salonFields');

        function toggleSalonFields() {
            if (salonOwnerRadio.checked) {
                salonFields.classList.add('show');
            } else {
                salonFields.classList.remove('show');
            }
        }

        customerRadio.addEventListener('change', toggleSalonFields);
        salonOwnerRadio.addEventListener('change', toggleSalonFields);

        // Initialize on page load
        toggleSalonFields();
    </script>
</body>
</html>
<!--
        /* ── RIGHT PANEL (form) ── */
        .right-section {
            flex: 1;
            padding: 40px 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            overflow-y: auto;
        }

        .form-title {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 2px;
        }

        .form-subtitle {
            font-size: 14px;
            color: var(--text-mid);
            margin-bottom: 20px;
        }

        .alert {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .alert-error   { background: #f8d7da; color: #721c24; }
        .alert-success { background: #d4edda; color: #155724; }

        /* Account type toggle */
        .account-type-toggle {
            display: flex;
            gap: 10px;
            margin-bottom: 18px;
        }

        .account-option {
            flex: 1;
            padding: 12px 14px;
            border: 1.5px solid var(--border);
            border-radius: 12px;
            cursor: pointer;
            transition: border-color 0.2s, background 0.2s;
            text-align: center;
        }

        .account-option h4 {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 2px;
            transition: color 0.2s;
        }

        .account-option p {
            font-size: 12px;
            color: var(--text-light);
            transition: color 0.2s;
        }

        .account-option.active {
            border-color: var(--pink-accent);
            background: var(--pink-light);
        }

        .account-option.active h4 { color: var(--pink-accent); }
        .account-option.active p  { color: #c06080; }

        .account-option:hover:not(.active) {
            border-color: var(--pink-mid);
        }

        /* Form fields */
        .form-row {
            display: flex;
            gap: 12px;
            margin-bottom: 14px;
        }

        .form-group {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 13.5px;
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 6px;
        }

        .form-group input {
            width: 100%;
            padding: 11px 15px;
            border: 1.5px solid var(--border);
            border-radius: 30px;
            font-size: 13.5px;
            font-family: 'Lato', sans-serif;
            color: var(--text-dark);
            background: #fff;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-group input:focus {
            border-color: var(--pink-accent);
        }

        #salon-fields {
            display: none;
        }

        .create-btn {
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
            margin-top: 4px;
            letter-spacing: 0.3px;
        }
        .create-btn:hover { background: var(--pink-accent); transform: translateY(-1px); }
        .create-btn:active { transform: translateY(0); }

        .signin-link {
            text-align: center;
            font-size: 13.5px;
            color: var(--text-mid);
            margin-top: 14px;
        }
        .signin-link a {
            color: var(--pink-accent);
            text-decoration: none;
            font-weight: 500;
        }
        .signin-link a:hover { text-decoration: underline; }

        /* Animations */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .right-section > * { animation: fadeUp 0.45s ease both; }
        .form-title          { animation-delay: 0.05s; }
        .form-subtitle       { animation-delay: 0.10s; }
        .account-type-toggle { animation-delay: 0.15s; }
        .form-row:nth-child(3){ animation-delay: 0.20s; }
        .form-row:nth-child(4){ animation-delay: 0.25s; }
        .form-row:nth-child(5){ animation-delay: 0.30s; }
        .create-btn          { animation-delay: 0.35s; }
        .signin-link         { animation-delay: 0.40s; }

        .brand-info { animation: fadeUp 0.6s 0.2s ease both; }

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

        @media (max-width: 720px) {
            .register-container { flex-direction: column; width: 95vw; }
            .left-section { width: 100%; min-height: 180px; }
            .right-section { padding: 32px 24px; }
        }
    </style>
</head>
<body>

<div class="register-container">
        /* Back Arrow */
        <a href="index.php" class="back-arrow">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M15 18L9 12L15 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>

    /* LEFT: Brand */
    <div class="left-section">
        <div class="brand-info">
            <div class="logo-wrap">
                <img src="logo_nail.png" alt="Nail Glam Hub Logo">
            </div>
            <div class="brand-name">Nail Glam Hub</div>
            <p class="brand-desc">Your premier destination for finding and <br> booking the best nail salon services in <br> Davao City. Experience luxury, <br> convenience, and style all in one place.</p>
            <button class="learn-more-btn" onclick="alert('Redirecting to home page…')">Learn More →</button>
        </div>
    </div>

    <!-- RIGHT: Form 
    <div class="right-section">
        <h2 class="form-title">Create your Account</h2>
        <p class="form-subtitle">Join Nail Glam Hub</p>

        <!-- Error / success alerts 
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message['type']; ?>">
                <p><?php echo htmlspecialchars($message['text']); ?></p>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <!-- Account type toggle 
            <div class="account-type-toggle">
                <div class="account-option active" data-type="customer" onclick="selectType(this)">
                    <div class="option-content">
                        <h4>Customer</h4>
                        <p>Book appointment</p>
                    </div>
                </div>
                <div class="account-option" data-type="salon_owner" onclick="selectType(this)">
                    <div class="option-content">
                        <h4>Salon Owner</h4>
                        <p>List your salon</p>
                    </div>
                </div>
            </div>

            <input type="hidden" id="account_type" name="account_type" value="customer">

            <div class="form-row">
                <div class="form-group">
                    <label for="fullname">Full Name</label>
                    <input type="text" id="fullname" name="fullname" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" required>
                </div>
            </div>

            <!-- Salon-only fields 
            <div id="salon-fields">
                <div class="form-row">
                    <div class="form-group">
                        <label for="salon_name">Salon Name</label>
                        <input type="text" id="salon_name" name="salon_name">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="salon_address">Salon Address</label>
                        <input type="text" id="salon_address" name="salon_address">
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="confirm-password">Confirm</label>
                    <input type="password" id="confirm-password" name="confirm-password" required>
                </div>
            </div>

            <button type="submit" class="create-btn">Create Account</button>
        </form>

        <p class="signin-link">Already have an account? <a href="signin.php">Sign in</a></p>
    </div>

</div>

<script>
    function selectType(el) {
        document.querySelectorAll('.account-option').forEach(o => o.classList.remove('active'));
        el.classList.add('active');
        const type = el.dataset.type;
        document.getElementById('account_type').value = type;
        document.getElementById('salon-fields').style.display = (type === 'salon_owner') ? 'block' : 'none';
    }
</script>

</body>
</html>