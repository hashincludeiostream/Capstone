<?php
require_once 'config.php';

// Check if user is logged in
if (!is_logged_in()) {
    display_message('error', 'Please sign in to access your profile.');
    redirect('signin.php');
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];
$user_type = $_SESSION['user_type'];

$errors = [];
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $fullname = sanitize_input($_POST['fullname'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');
        $phone = sanitize_input($_POST['phone'] ?? '');
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Validation
        if (empty($fullname)) {
            $errors[] = 'Full name is required.';
        }
        
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format.';
        }
        
        if (empty($phone)) {
            $errors[] = 'Phone number is required.';
        }

        // Check if email is being changed and if it already exists
        if (empty($errors) && $email !== $_SESSION['user_email']) {
            $check_email = "SELECT id FROM users WHERE email = ? AND id != ?";
            $stmt = $conn->prepare($check_email);
            $stmt->bind_param("si", $email, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $errors[] = 'Email already exists. Please use a different email.';
            }
            $stmt->close();
        }

        // Password change validation
        if (!empty($new_password)) {
            if (empty($current_password)) {
                $errors[] = 'Current password is required to change password.';
            } else {
                // Verify current password
                $get_password = "SELECT password FROM users WHERE id = ?";
                $stmt = $conn->prepare($get_password);
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $stmt->close();
                
                if (!verify_password($current_password, $user['password'])) {
                    $errors[] = 'Current password is incorrect.';
                } elseif (strlen($new_password) < 6) {
                    $errors[] = 'New password must be at least 6 characters long.';
                } elseif ($new_password !== $confirm_password) {
                    $errors[] = 'New passwords do not match.';
                }
            }
        }

        // If no errors, update profile
        if (empty($errors)) {
            $conn->begin_transaction();
            
            try {
                // Update basic info
                $update_query = "UPDATE users SET fullname = ?, email = ?, phone = ? WHERE id = ?";
                $stmt = $conn->prepare($update_query);
                $stmt->bind_param("sssi", $fullname, $email, $phone, $user_id);
                $stmt->execute();
                $stmt->close();

                // Update password if provided
                if (!empty($new_password)) {
                    $hashed_password = hash_password($new_password);
                    $update_password = "UPDATE users SET password = ? WHERE id = ?";
                    $stmt = $conn->prepare($update_password);
                    $stmt->bind_param("si", $hashed_password, $user_id);
                    $stmt->execute();
                    $stmt->close();
                }

                $conn->commit();
                
                // Update session
                $_SESSION['user_name'] = $fullname;
                $_SESSION['user_email'] = $email;
                
                $success = 'Profile updated successfully!';
                
            } catch (Exception $e) {
                $conn->rollback();
                $errors[] = 'Failed to update profile. Please try again.';
                error_log("Profile update error: " . $e->getMessage());
            }
        }
    }
}

// Get current user data
$get_user = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($get_user);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get additional data based on user type
$additional_data = [];
if ($user_type === 'salon_owner') {
    $get_salon = "SELECT * FROM salons WHERE owner_id = ?";
    $stmt = $conn->prepare($get_salon);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $additional_data['salon'] = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$message = get_message();
$csrf_token = generate_csrf_token();

// Calculate pending count for badge (only for salon owners)
$pending_count = 0;
if ($user_type === 'salon_owner' && !empty($additional_data['salon'])) {
    $salon_id = $additional_data['salon']['id'];
    $count_query = "SELECT COUNT(*) as pending FROM appointments WHERE salon_id = ? AND status = 'pending'";
    $stmt = $conn->prepare($count_query);
    $stmt->bind_param("i", $salon_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $pending_count = $result['pending'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Profile Pinterest-style Additions */
        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .profile-header h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #8B008B;
        }
        
        .profile-header p {
            color: #666;
            font-size: 14px;
        }
        
        .profile-container {
            max-width: 1200px;
        }
        
        .profile-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .profile-card-header {
            padding: 15px 20px;
            background: linear-gradient(135deg, #8B008B 0%, #FF1493 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        .profile-card-header h2 {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
        }
        
        .profile-card-body {
            padding: 25px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            color: #8B008B;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #8B008B;
            box-shadow: 0 0 0 3px rgba(139, 0, 139, 0.1);
        }
        
        .form-group input:disabled {
            background-color: #f8f9fa;
            color: #666;
        }
        
        .password-section {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px solid #f0f0f0;
        }
        
        .password-section h3 {
            color: #8B008B;
            font-size: 16px;
            margin-bottom: 20px;
        }
        
        .btn-update {
            background: linear-gradient(135deg, #FF1493 0%, #8B008B 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-update:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 20, 147, 0.3);
        }
        
        .info-section {
            padding: 20px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .info-section:last-child {
            border-bottom: none;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .info-row:last-child {
            margin-bottom: 0;
        }
        
        .info-label {
            font-weight: 600;
            color: #8B008B;
            font-size: 14px;
        }
        
        .info-value {
            color: #666;
            font-size: 14px;
        }
        
        .status-active {
            color: #28a745;
            font-weight: 600;
        }
        
        .status-inactive {
            color: #dc3545;
            font-weight: 600;
        }
        
        .quick-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 20px;
        }
        
        .btn-action {
            background: white;
            color: #8B008B;
            border: 2px solid #FFC0CB;
            padding: 10px 20px;
            border-radius: 20px;
            text-decoration: none;
            font-weight: 500;
            font-size: 13px;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .btn-action:hover {
            background: #FFE4E1;
            border-color: #8B008B;
        }
        
        .error-messages,
        .success-message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 3px solid;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .error-messages {
            background-color: #f8d7da;
            color: #721c24;
            border-left-color: #dc3545;
        }
        
        .success-message {
            background-color: #d4edda;
            color: #155724;
            border-left-color: #28a745;
        }
        
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        @media (max-width: 900px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php
    if ($user_type === 'admin') {
        require_once 'admin-pinterest-sidebar.php';
    } elseif ($user_type === 'salon_owner') {
        require_once 'owner-pinterest-sidebar.php';
    } else {
        require_once 'pinterest-sidebar.php';
    }
    ?>

    <!-- Main Content -->
    <main class="main-content">
        <?php if ($message): ?>
            <div style="background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : '#d4edda'; ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : '#155724'; ?>; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>
        
        <!-- Profile Header -->
        <div class="profile-header">
            <div>
                <h1><?php echo htmlspecialchars($user_data['fullname']); ?></h1>
                <p><?php echo ucfirst($user_type); ?> Account</p>
            </div>
        </div>
        
        <div class="profile-container">
            <div class="profile-grid">
                <!-- Profile Information Card -->
                <div class="profile-card">
                    <div class="profile-card-header">
                        <h2>Profile Information</h2>
                    </div>
                    <div class="profile-card-body">
                        <?php if (!empty($errors)): ?>
                            <div class="error-messages">
                                ⚠️
                                <div>
                                    <?php foreach ($errors as $error): ?>
                                        <p style="margin: 5px 0;"><?php echo htmlspecialchars($error); ?></p>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="success-message">
                                ✅ <?php echo htmlspecialchars($success); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="form-group">
                                <label for="fullname">Full Name</label>
                                <input type="text" id="fullname" name="fullname" required value="<?php echo htmlspecialchars($user_data['fullname']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($user_data['email']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" required value="<?php echo htmlspecialchars($user_data['phone']); ?>">
                            </div>
                            
                            <div class="password-section">
                                <h3>Change Password</h3>
                                
                                <div class="form-group">
                                    <label for="current_password">Current Password</label>
                                    <input type="password" id="current_password" name="current_password">
                                </div>
                                
                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <input type="password" id="new_password" name="new_password">
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <input type="password" id="confirm_password" name="confirm_password">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn-update">Update Profile</button>
                        </form>
                    </div>
                </div>
                
                <!-- Account Details Card -->
                <div class="profile-card">
                    <div class="profile-card-header">
                        <h2>Account Details</h2>
                    </div>
                    <div class="profile-card-body">
                        <div class="info-section">
                            <div class="info-row">
                                <span class="info-label">Account Type</span>
                                <span class="info-value"><?php echo ucfirst(str_replace('_', ' ', $user_data['user_type'])); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Member Since</span>
                                <span class="info-value"><?php echo date('F j, Y', strtotime($user_data['created_at'])); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Account Status</span>
                                <span class="info-value <?php echo $user_data['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo $user_data['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <?php if ($user_type === 'salon_owner' && !empty($additional_data['salon'])): ?>
                            <div class="info-section">
                                <h3 style="color: #8B008B; margin-bottom: 15px; font-size: 15px;">Salon Information</h3>
                                
                                <div class="info-row">
                                    <span class="info-label">Salon Name</span>
                                    <span class="info-value"><?php echo htmlspecialchars($additional_data['salon']['salon_name']); ?></span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">Address</span>
                                    <span class="info-value"><?php echo htmlspecialchars($additional_data['salon']['address']); ?></span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">Phone</span>
                                    <span class="info-value"><?php echo htmlspecialchars($additional_data['salon']['phone']); ?></span>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="quick-actions">
                            <?php if ($user_type === 'customer'): ?>
                                <a href="dashboard.php" class="btn-action">📅 My Appointments</a>
                                <a href="reviews.php" class="btn-action">⭐ My Reviews</a>
                            <?php elseif ($user_type === 'salon_owner'): ?>
                                <a href="owner-dashboard.php" class="btn-action">🏠 Dashboard</a>
                                <a href="manage-services.php" class="btn-action">✂️ Services</a>
                                <?php if (empty($additional_data['salon'])): ?>
                                    <a href="register-salon.php" class="btn-action">🏪 Register Salon</a>
                                <?php endif; ?>
                            <?php elseif ($user_type === 'admin'): ?>
                                <a href="dashboard.php" class="btn-action">⚙️ Admin Panel</a>
                                <a href="manage-users.php" class="btn-action">👥 Manage Users</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Auto-hide messages
        document.addEventListener('DOMContentLoaded', function() {
            const messages = document.querySelectorAll('.error-messages, .success-message');
            messages.forEach(message => {
                setTimeout(() => {
                    message.style.opacity = '0';
                    setTimeout(() => message.remove(), 300);
                }, 5000);
            });
        });
    </script>
</body>
</html>
