<?php
require_once 'config.php';

// Check if user is logged in and is a salon owner
if (!is_logged_in() || !is_salon_owner()) {
    display_message('error', 'Please sign in as a salon owner to manage technicians.');
    redirect('signin.php');
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];

// Get salon information
$salon_query = "SELECT * FROM salons WHERE owner_id = ?";
$stmt = $conn->prepare($salon_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$salon = $stmt->get_result()->fetch_assoc();

if (!$salon) {
    display_message('error', 'Please register your salon first.');
    redirect('register-salon.php');
}

$salon_id = $salon['id'];

$errors = [];
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $action = sanitize_input($_POST['action'] ?? '');
        
        if ($action === 'add_technician') {
            $name = sanitize_input($_POST['name'] ?? '');
            $email = sanitize_input($_POST['email'] ?? '');
            $phone = sanitize_input($_POST['phone'] ?? '');
            $specialties = sanitize_input($_POST['specialties'] ?? '');
            $bio = sanitize_input($_POST['bio'] ?? '');
            
            // Handle profile image upload
            $profile_image = null;
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['name'] !== '') {
                $upload_result = handleFileUpload($_FILES['profile_image'], 'uploads/technicians/');
                if (is_array($upload_result) && isset($upload_result['error'])) {
                    $errors[] = $upload_result['error'];
                } else {
                    $profile_image = $upload_result;
                }
            }
            
            // Validation
            if (empty($name)) {
                $errors[] = 'Technician name is required.';
            }
            
            if (empty($errors)) {
                $insert_query = "INSERT INTO technicians (salon_id, name, email, phone, specialties, bio, profile_image) 
                                VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($insert_query);
                $stmt->bind_param("issssss", $salon_id, $name, $email, $phone, $specialties, $bio, $profile_image);
                
                if ($stmt->execute()) {
                    display_message('success', 'Technician added successfully!');
                    redirect('manage-technicians.php');
                } else {
                    $errors[] = 'Failed to add technician. Please try again.';
                }
                $stmt->close();
            }
            
        } elseif ($action === 'toggle_technician') {
            $technician_id = sanitize_input($_POST['technician_id'] ?? '');

            if (empty($technician_id) || !is_numeric($technician_id)) {
                $errors[] = 'Invalid technician ID.';
            } else {
                $toggle_query = "UPDATE technicians SET is_active = NOT is_active WHERE id = ? AND salon_id = ?";
                $stmt = $conn->prepare($toggle_query);
                $stmt->bind_param("ii", $technician_id, $salon_id);
                
                if ($stmt->execute()) {
                    display_message('success', 'Technician status updated successfully!');
                    redirect('manage-technicians.php');
                } else {
                    $errors[] = 'Failed to update technician status.';
                }
                $stmt->close();
            }
        }
    }
}

// Get all technicians
$technicians_query = "SELECT * FROM technicians WHERE salon_id = ? ORDER BY name";
$stmt = $conn->prepare($technicians_query);
$stmt->bind_param("i", $salon_id);
$stmt->execute();
$technicians = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$message = get_message();
$csrf_token = generate_csrf_token();

// Calculate pending count for badge (only for salon owners)
$pending_count = 0;
$count_query = "SELECT COUNT(*) as pending FROM appointments WHERE salon_id = ? AND status = 'pending'";
$stmt = $conn->prepare($count_query);
$stmt->bind_param("i", $salon_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$pending_count = $result['pending'] ?? 0;

// File upload helper function
function handleFileUpload($file, $upload_dir = 'uploads/technicians/') {
    if (!isset($file['name']) || $file['name'] === '') {
        return null;
    }
    
    // Create upload directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $filename = time() . '_' . basename($file['name']);
    $target_file = $upload_dir . $filename;
    
    // Check file type
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (!in_array($file_ext, $allowed_types)) {
        return ['error' => 'Only JPG, JPEG, PNG & GIF files are allowed.'];
    }
    
    // Check file size (2MB max for profile images)
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['error' => 'File size must be less than 2MB.'];
    }
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return $target_file;
    } else {
        return ['error' => 'Failed to upload file.'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Technicians - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Technicians Pinterest-style Additions */
        .technicians-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .technicians-header h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #8B008B;
        }
        
        .technicians-header p {
            color: #666;
            font-size: 14px;
        }
        
        .technicians-actions {
            display: flex;
            gap: 12px;
        }
        
        .technicians-btn {
            padding: 10px 20px;
            border-radius: 25px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid #FFC0CB;
            background: white;
            color: #333;
        }
        
        .technicians-btn:hover {
            border-color: #8B008B;
            background-color: #FFE4E1;
        }
        
        .technicians-btn.primary {
            background: linear-gradient(135deg, #FF1493 0%, #8B008B 100%);
            color: white;
            border-color: #8B008B;
        }
        
        .technicians-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 20, 147, 0.3);
        }
        
        /* Pinterest-style technician cards */
        .technicians-masonry {
            column-count: 3;
            column-gap: 16px;
        }
        
        @media (max-width: 1200px) {
            .technicians-masonry { column-count: 2; }
        }
        
        @media (max-width: 700px) {
            .technicians-masonry { column-count: 1; }
        }
        
        .technician-pin-card {
            break-inside: avoid;
            margin-bottom: 16px;
            border-radius: 15px;
            overflow: hidden;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .technician-pin-card:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 25px rgba(139, 0, 139, 0.2);
        }
        
        .technician-pin-header {
            padding: 15px 20px;
            background: linear-gradient(135deg, #8B008B 0%, #FF1493 100%);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .technician-pin-header h3 {
            font-size: 16px;
            font-weight: 600;
            margin: 0;
        }
        
        .pin-technician-status {
            padding: 5px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }
        
        .pin-status-active {
            background: rgba(46, 204, 113, 0.3);
            color: white;
        }
        
        .pin-status-inactive {
            background: rgba(231, 76, 60, 0.3);
            color: white;
        }
        
        .technician-pin-body {
            padding: 20px;
        }
        
        .technician-detail-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
            font-size: 13px;
            color: #666;
        }
        
        .technician-detail-row strong {
            color: #8B008B;
            font-weight: 500;
        }
        
        .technician-pin-actions {
            padding: 15px 20px;
            background: #FAFAF8;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .pin-action-btn {
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
        }
        
        .pin-action-btn.edit {
            background: #3498db;
            color: white;
        }
        
        .pin-action-btn.toggle {
            background: #f39c12;
            color: white;
        }
        
        .pin-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .no-technicians {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .no-technicians h3 {
            font-size: 24px;
            color: #8B008B;
            margin-bottom: 15px;
        }
        
        .no-technicians .no-technicians-icon {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <?php require_once 'owner-pinterest-sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <?php if ($message): ?>
            <div style="background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : '#d4edda'; ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : '#155724'; ?>; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- Technicians Header -->
        <div class="technicians-header">
            <div>
                <h1>Manage Technicians</h1>
                <p>Manage your salon's team members</p>
            </div>
            <div class="technicians-actions">
                <button class="technicians-btn primary" onclick="showAddModal()">+ Add Technician</button>
            </div>
        </div>

        <?php if (!empty($technicians)): ?>
            <div class="technicians-masonry">
                <?php foreach ($technicians as $technician): ?>
                    <div class="technician-pin-card">
                        <div class="technician-pin-header">
                            <h3><?php echo htmlspecialchars($technician['name']); ?></h3>
                            <span class="pin-technician-status <?php echo $technician['is_active'] ? 'pin-status-active' : 'pin-status-inactive'; ?>">
                                <?php echo $technician['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </div>
                        <div class="technician-pin-body">
                            <?php if ($technician['specialties']): ?>
                                <div class="technician-detail-row">
                                    <strong>Specialties:</strong> <?php echo htmlspecialchars($technician['specialties']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($technician['email']): ?>
                                <div class="technician-detail-row">
                                    <strong>Email:</strong> <?php echo htmlspecialchars($technician['email']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($technician['phone']): ?>
                                <div class="technician-detail-row">
                                    <strong>Phone:</strong> <?php echo htmlspecialchars($technician['phone']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($technician['bio']): ?>
                                <div class="technician-detail-row">
                                    <strong>Bio:</strong> <?php echo htmlspecialchars(substr($technician['bio'], 0, 80)) . '...'; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="technician-pin-actions">
                            <button class="pin-action-btn toggle <?php echo $technician['is_active'] ? 'active' : 'inactive'; ?>" 
                                    onclick="toggleTechnician(<?php echo $technician['id']; ?>)">
                                <?php echo $technician['is_active'] ? 'Deactivate' : 'Activate'; ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-technicians">
                <div class="no-technicians-icon">👥</div>
                <h3>No Technicians Yet</h3>
                <p>Add your first technician to start managing your team</p>
            </div>
        <?php endif; ?>
    </main>

<script>
    function toggleTechnician(technicianId) {
        if (confirm('Are you sure you want to toggle this technician status?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="action" value="toggle_technician">
                <input type="hidden" name="technician_id" value="${technicianId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    function showAddModal() {
        // Simplified for now - redirect to a dedicated add page or implement modal
        alert('Add technician modal would open here');
    }
</script>
</body>
</html>
