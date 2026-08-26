<?php
require_once 'config.php';

// Check if user is logged in and is a salon owner
if (!is_logged_in()) {
    display_message('error', 'You must be logged in to register a salon.');
    redirect('signin.php');
    exit();
}

if (!is_salon_owner()) {
    display_message('error', 'Access denied. Salon owner access required.');
    redirect('signin.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if user already has a registered salon
$check_salon = "SELECT id FROM salons WHERE owner_id = ?";
$stmt = $conn->prepare($check_salon);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$existing_salon = $stmt->get_result()->fetch_assoc();

if ($existing_salon) {
    display_message('info', 'You already have a registered salon.');
    redirect('owner-dashboard.php');
}

$errors = [];
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        // Handle salon logo upload first
        $logo_path = '';
        if (isset($_FILES['salon_logo']) && $_FILES['salon_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['salon_logo']['error'] === UPLOAD_ERR_OK) {
                $file_extension = strtolower(pathinfo($_FILES['salon_logo']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                $max_file_size = 2 * 1024 * 1024; // 2MB
                
                if (!in_array($file_extension, $allowed_extensions)) {
                    $errors[] = 'Invalid file type. Only JPG, JPEG, PNG, and GIF files are allowed.';
                } elseif ($_FILES['salon_logo']['size'] > $max_file_size) {
                    $errors[] = 'File size must be less than 2MB.';
                } else {
                    $upload_dir = 'uploads/salon_logos/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_name = time() . '_' . basename($_FILES['salon_logo']['name']);
                    $upload_path = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['salon_logo']['tmp_name'], $upload_path)) {
                        $logo_path = $upload_path;
                    } else {
                        $errors[] = 'Failed to upload logo. Please try again.';
                    }
                }
            } else {
                $errors[] = 'Error uploading logo. Please try again.';
            }
        }
        
        $salon_name = sanitize_input($_POST['salon_name'] ?? '');
        $address = sanitize_input($_POST['address'] ?? '');
        $phone = sanitize_input($_POST['phone'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');
        $description = sanitize_input($_POST['description'] ?? '');

        // Validation
        if (empty($salon_name)) {
            $errors[] = 'Salon name is required.';
        } elseif (strlen($salon_name) < 3) {
            $errors[] = 'Salon name must be at least 3 characters long.';
        }
        
        if (empty($address)) {
            $errors[] = 'Address is required.';
        } elseif (strlen($address) < 10) {
            $errors[] = 'Please provide a complete address.';
        }
        
        if (empty($phone)) {
            $errors[] = 'Phone number is required.';
        } elseif (!preg_match('/^[\d\s\-\+\(\)]+$/', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 10) {
            $errors[] = 'Please enter a valid phone number with at least 10 digits.';
        }
        
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format.';
        }

        // If no errors, register salon
        if (empty($errors)) {
            $conn->begin_transaction();
            
            try {
                // Insert salon into database
                $stmt = $conn->prepare("INSERT INTO salons (owner_id, salon_name, address, phone, email, description, logo) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issssss", $_SESSION['user_id'], $salon_name, $address, $phone, $email, $description, $logo_path);
                $stmt->execute();
                $salon_id = $stmt->insert_id;
                $stmt->close();

                // Insert default working hours (Monday-Friday 9AM-6PM, Saturday 9AM-4PM, Sunday Closed)
                $default_hours = [
                    ['Monday', '09:00:00', '18:00:00', 0],
                    ['Tuesday', '09:00:00', '18:00:00', 0],
                    ['Wednesday', '09:00:00', '18:00:00', 0],
                    ['Thursday', '09:00:00', '18:00:00', 0],
                    ['Friday', '09:00:00', '18:00:00', 0],
                    ['Saturday', '09:00:00', '16:00:00', 0],
                    ['Sunday', '09:00:00', '17:00:00', 1]
                ];

                $insert_hours = "INSERT INTO working_hours (salon_id, day_of_week, opening_time, closing_time, is_closed) 
                                VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($insert_hours);
                
                foreach ($default_hours as $hours) {
                    $stmt->bind_param("isssi", $salon_id, $hours[0], $hours[1], $hours[2], $hours[3]);
                    $stmt->execute();
                }
                $stmt->close();

                $conn->commit();
                $success = 'Salon registered successfully! You can now add services and manage appointments.';
                
                // Redirect to owner dashboard after 2 seconds
                header("refresh:2;url=owner-dashboard.php");
                
            } catch (Exception $e) {
                $conn->rollback();
                $errors[] = 'Failed to register salon. Please try again.';
                error_log("Salon registration error: " . $e->getMessage());
            }
        }
    }
}

$message = get_message();
$csrf_token = generate_csrf_token();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Salon - Nail Glam Hub</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .register-salon-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .register-header h1 {
            color: #8B008B;
            font-size: 42px;
            margin-bottom: 15px;
        }
        
        .register-form {
            background-color: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            font-weight: bold;
            color: #8B008B;
            margin-bottom: 8px;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #FF69B4;
        }
        
        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .btn-register {
            background-color: #FF69B4;
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 18px;
            font-weight: 500;
            transition: background-color 0.3s;
            width: 100%;
        }
        
        .btn-register:hover {
            background-color: #FF1493;
        }
        
        .info-box {
            background-color: #FFE4E1;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 4px solid #FF69B4;
        }
        
        .info-box h3 {
            color: #8B008B;
            margin-bottom: 15px;
        }
        
        .info-box ul {
            color: #666;
            margin-left: 20px;
        }
        
        .info-box li {
            margin-bottom: 8px;
        }
        
        .requirements {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
        }
        
        .requirements h3 {
            color: #8B008B;
            margin-bottom: 15px;
        }
        
        .requirements ul {
            color: #666;
            margin-left: 20px;
        }
        
        .requirements li {
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <?php require_once 'navigation.php'; ?>

    <main class="register-salon-container">
        <?php if ($message): ?>
            <div class="message <?php echo $message['type']; ?>" style="background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : ($message['type'] === 'success' ? '#d4edda' : '#d1ecf1'); ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : ($message['type'] === 'success' ? '#155724' : '#0c5460'); ?>; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <div class="register-header">
            <h1>Register Your Salon</h1>
            <p style="color: #666; font-size: 18px;">List your nail salon on Nail Glam Hub</p>
        </div>

        <div class="info-box">
            <h3>🎉 Welcome to Nail Glam Hub!</h3>
            <p>By registering your salon, you'll be able to:</p>
            <ul>
                <li>Reach thousands of potential customers</li>
                <li>Manage appointments online</li>
                <li>Receive customer reviews and feedback</li>
                <li>Grow your business visibility</li>
                <li>Access our salon management tools</li>
            </ul>
        </div>

        <div class="register-form">
            <?php if (!empty($errors)): ?>
                <div class="error-messages" style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message" style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <p><?php echo htmlspecialchars($success); ?></p>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="form-group">
                    <label for="salon_name">Salon Name *</label>
                    <input type="text" id="salon_name" name="salon_name" required 
                           value="<?php echo htmlspecialchars($_POST['salon_name'] ?? ''); ?>"
                           placeholder="Enter your salon name">
                </div>
                
                <div class="form-group">
                    <label for="address">Full Address *</label>
                    <input type="text" id="address" name="address" required 
                           value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>"
                           placeholder="Enter complete address including city and postal code">
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" required 
                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                           placeholder="Enter contact phone number">
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" required 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           placeholder="Enter salon email address">
                </div>
                
                <div class="form-group">
                    <label for="description">Salon Description</label>
                    <textarea id="description" name="description" 
                              placeholder="Tell customers about your salon, services, and what makes you special..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="salon_logo">Salon Logo</label>
                    <input type="file" id="salon_logo" name="salon_logo" accept="image/*">
                    <small>Optional: Upload your salon logo (JPG, PNG, GIF, max 2MB)</small>
                </div>
                
                <button type="submit" class="btn-register">Register Salon</button>
            </form>
        </div>

        <div class="requirements">
            <h3>📋 Requirements</h3>
            <ul>
                <li>Valid business permit/license</li>
                <li>Professional nail technicians</li>
                <li>Compliance with health and safety standards</li>
                <li>High-quality products and equipment</li>
                <li>Excellent customer service</li>
                <li>Regular business hours</li>
            </ul>
            <p style="color: #666; margin-top: 15px;">
                <strong>Note:</strong> All salons are reviewed by our team before being listed on the platform. 
                This process typically takes 2-3 business days.
            </p>
        </div>
    </main>

    <script>
        // Auto-hide messages
        document.addEventListener('DOMContentLoaded', function() {
            const messages = document.querySelectorAll('.message, .error-messages, .success-message');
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
