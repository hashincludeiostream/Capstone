<?php
require_once 'config.php';

// Check if user is logged in and is a salon owner
if (!is_logged_in() || !is_salon_owner()) {
    display_message('error', 'Please sign in as a salon owner to manage services.');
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

// Handle file uploads
function handleFileUpload($file, $upload_dir = 'uploads/services/') {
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
    
    // Check file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['error' => 'File size must be less than 5MB.'];
    }
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return $target_file;
    } else {
        return ['error' => 'Failed to upload file.'];
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $action = sanitize_input($_POST['action'] ?? '');
        
        if ($action === 'add_service') {
            $service_name = sanitize_input($_POST['service_name'] ?? '');
            $description = sanitize_input($_POST['description'] ?? '');
            $category = sanitize_input($_POST['category'] ?? 'General');
            $difficulty_level = sanitize_input($_POST['difficulty_level'] ?? 'Beginner');
            $requirements = sanitize_input($_POST['requirements'] ?? '');
            $base_price = sanitize_input($_POST['base_price'] ?? '');
            $duration = sanitize_input($_POST['duration'] ?? '');
            
            // Handle multiple price tiers
            $price_tiers = $_POST['price_tiers'] ?? [];
            $tier_names = $_POST['tier_names'] ?? [];
            $tier_prices = $_POST['tier_prices'] ?? [];
            $tier_descriptions = $_POST['tier_descriptions'] ?? [];
            
            // Handle images
            $images = [];
            if (isset($_FILES['service_images'])) {
                foreach ($_FILES['service_images']['name'] as $key => $name) {
                    if ($name !== '') {
                        $file = [
                            'name' => $_FILES['service_images']['name'][$key],
                            'type' => $_FILES['service_images']['type'][$key],
                            'tmp_name' => $_FILES['service_images']['tmp_name'][$key],
                            'error' => $_FILES['service_images']['error'][$key],
                            'size' => $_FILES['service_images']['size'][$key]
                        ];
                        
                        $upload_result = handleFileUpload($file);
                        if (is_array($upload_result) && isset($upload_result['error'])) {
                            $errors[] = $upload_result['error'];
                        } elseif ($upload_result) {
                            $images[] = [
                                'path' => $upload_result,
                                'caption' => $_POST['image_captions'][$key] ?? ''
                            ];
                        }
                    }
                }
            }
            
            // Handle technicians
            $technician_ids = $_POST['technicians'] ?? [];
            
            // Handle locations
            $location_names = $_POST['location_names'] ?? [];
            $location_addresses = $_POST['location_addresses'] ?? [];
            $location_phones = $_POST['location_phones'] ?? [];
            $location_emails = $_POST['location_emails'] ?? [];
            
            // Validation
            if (empty($service_name)) {
                $errors[] = 'Service name is required.';
            }
            
            if (empty($base_price) || !is_numeric($base_price) || $base_price <= 0) {
                $errors[] = 'Valid base price is required.';
            }
            
            if (empty($duration) || !is_numeric($duration) || $duration <= 0) {
                $errors[] = 'Valid duration is required.';
            }
            
            if (empty($errors)) {
                // Insert service
                $insert_query = "INSERT INTO services (salon_id, service_name, description, category, difficulty_level, requirements, price, duration) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($insert_query);
                $stmt->bind_param("isssssdi", $salon_id, $service_name, $description, $category, $difficulty_level, $requirements, $base_price, $duration);
                
                if ($stmt->execute()) {
                    $service_id = $conn->insert_id;
                    
                    // Insert images
                    foreach ($images as $index => $image) {
                        $is_primary = $index === 0;
                        $image_query = "INSERT INTO service_images (service_id, image_path, image_caption, is_primary) 
                                      VALUES (?, ?, ?, ?)";
                        $img_stmt = $conn->prepare($image_query);
                        $img_stmt->bind_param("issi", $service_id, $image['path'], $image['caption'], $is_primary);
                        $img_stmt->execute();
                    }
                    
                    // Insert price tiers
                    foreach ($tier_names as $key => $tier_name) {
                        if (!empty($tier_name) && !empty($tier_prices[$key])) {
                            $tier_query = "INSERT INTO service_price_tiers (service_id, tier_name, price, description) 
                                         VALUES (?, ?, ?, ?)";
                            $tier_stmt = $conn->prepare($tier_query);
                            $tier_stmt->bind_param("isds", $service_id, $tier_name, $tier_prices[$key], $tier_descriptions[$key] ?? '');
                            $tier_stmt->execute();
                        }
                    }
                    
                    // Insert technicians association
                    foreach ($technician_ids as $tech_id) {
                        $tech_query = "INSERT INTO service_technicians (service_id, technician_id) 
                                     VALUES (?, ?)";
                        $tech_stmt = $conn->prepare($tech_query);
                        $tech_stmt->bind_param("ii", $service_id, $tech_id);
                        $tech_stmt->execute();
                    }
                    
                    // Insert locations
                    foreach ($location_names as $key => $loc_name) {
                        if (!empty($loc_name) && !empty($location_addresses[$key])) {
                            $is_primary = $key === 0;
                            $loc_phone = $location_phones[$key] ?? '';
                            $loc_email = $location_emails[$key] ?? '';
                            $loc_query = "INSERT INTO service_locations (service_id, location_name, address, phone, email, is_primary) 
                                        VALUES (?, ?, ?, ?, ?, ?)";
                            $loc_stmt = $conn->prepare($loc_query);
                            $loc_stmt->bind_param("issssi", $service_id, $loc_name, $location_addresses[$key], 
                                                 $loc_phone, $loc_email, $is_primary);
                            $loc_stmt->execute();
                        }
                    }
                    
                    $success = 'Service added successfully!';
                    $_POST = []; // Clear form
                } else {
                    $errors[] = 'Failed to add service. Please try again.';
                }
                $stmt->close();
            }
            
        } elseif ($action === 'edit_service') {
            // Similar logic for editing services
            $service_id = sanitize_input($_POST['service_id'] ?? '');
            // ... (implement edit logic similar to add)
            
        } elseif ($action === 'toggle_service') {
            $service_id = sanitize_input($_POST['service_id'] ?? '');

            if (empty($service_id) || !is_numeric($service_id)) {
                $errors[] = 'Invalid service ID.';
            } else {
                $toggle_query = "UPDATE services SET is_active = NOT is_active WHERE id = ? AND salon_id = ?";
                $stmt = $conn->prepare($toggle_query);
                $stmt->bind_param("ii", $service_id, $salon_id);
                
                if ($stmt->execute()) {
                    $success = 'Service status updated successfully!';
                } else {
                    $errors[] = 'Failed to update service status.';
                }
                $stmt->close();
            }
        }
    }
}

// Get all services with enhanced data
$services_query = "SELECT s.*, 
                          GROUP_CONCAT(DISTINCT si.image_path) as images,
                          GROUP_CONCAT(DISTINCT pt.tier_name) as price_tiers,
                          GROUP_CONCAT(DISTINCT sl.location_name) as locations
                   FROM services s
                   LEFT JOIN service_images si ON s.id = si.service_id
                   LEFT JOIN service_price_tiers pt ON s.id = pt.service_id AND pt.is_active = 1
                   LEFT JOIN service_locations sl ON s.id = sl.service_id
                   WHERE s.salon_id = ? 
                   GROUP BY s.id
                   ORDER BY s.service_name";
$stmt = $conn->prepare($services_query);
$stmt->bind_param("i", $salon_id);
$stmt->execute();
$services = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get technicians for this salon
$technicians_query = "SELECT * FROM technicians WHERE salon_id = ? AND is_active = 1 ORDER BY name";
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Manage Services - uses same layout as customer-dashboard */
        main.main-content {
            padding: 30px;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 1000;
            overflow-y: auto;
        }
        
        .modal-content {
            background-color: white;
            margin: 20px auto;
            padding: 30px;
            border-radius: 15px;
            max-width: 800px;
            position: relative;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-header h2 {
            color: #8B008B;
            margin: 0;
        }
        
        .close-btn {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-weight: bold;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            font-family: inherit;
        }
        
        .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }
        
        .form-section {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .form-section h3 {
            color: #333;
            margin-top: 0;
            margin-bottom: 15px;
        }
        
        .price-tier-item,
        .location-item {
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 10px;
            background-color: #f8f9fa;
        }
        
        .image-upload-area {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin-bottom: 10px;
        }
        
        .btn-remove {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-add-item {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            margin-top: 10px;
        }
        
        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
        }
        
        .checkbox-group label {
            display: flex;
            align-items: center;
            font-weight: normal;
            color: #333;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
            margin-right: 8px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #FF1493 0%, #8B008B 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            width: 100%;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 20, 147, 0.3);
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
        
        <!-- Services Header -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div>
                <h1 style="font-size: 28px; color: #8B008B; margin: 0 0 5px 0;">Manage Services</h1>
            </div>
            <button class="services-btn primary" onclick="showAddModal()" style="padding: 12px 25px; background: linear-gradient(135deg, #FF1493 0%, #8B008B 100%); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600;">+ Add Service</button>
        </div>

        <?php if (!empty($services)): ?>
            <div class="masonry-grid">
                <?php foreach ($services as $service): ?>
                    <div class="pin-card">
                        <?php if ($service['images']): ?>
                            <?php 
                            $images = explode(',', $service['images']);
                            $first_image = $images[0];
                            ?>
                            <img src="<?php echo htmlspecialchars($first_image); ?>" alt="Service Image" class="pin-image">
                        <?php else: ?>
                            <div class="pin-image" style="background: linear-gradient(135deg, #8B008B 0%, #FF1493 100%); display: flex; align-items: center; justify-content: center; font-size: 48px;">✂️</div>
                        <?php endif; ?>
                        
                        <div class="pin-overlay">
                            <button class="pin-save-btn" onclick="showEditModal(<?php echo $service['id']; ?>)" style="margin-right: 10px;">Edit</button>
                            <button class="pin-save-btn" onclick="toggleService(<?php echo $service['id']; ?>)">
                                <?php echo $service['is_active'] ? 'Deactivate' : 'Activate'; ?>
                            </button>
                        </div>
                        
                        <div class="pin-info">
                            <div class="pin-title"><?php echo htmlspecialchars($service['service_name']); ?></div>
                            <div class="pin-meta">
                                <span><?php echo $service['is_active'] ? '✓ Active' : '✗ Inactive'; ?></span>
                                <span>₱<?php echo number_format($service['price'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 60px; color: #666;">
                <p style="font-size: 18px;">No services yet. Click "Add Service" to create your first service!</p>
            </div>
        <?php endif; ?>
    </main>

    <!-- Add Service Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Service</h2>
                <button class="close-btn" onclick="closeModal('addModal')">&times;</button>
            </div>
            
            <?php if (!empty($errors)): ?>
                <div class="error-messages" style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="action" value="add_service">
                
                <!-- Basic Information -->
                <div class="form-section">
                    <h3>Basic Information</h3>
                    
                    <div class="form-group">
                        <label for="service_name">Service Name *</label>
                        <input type="text" id="service_name" name="service_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" placeholder="Describe your service..."></textarea>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="category">Category</label>
                            <select id="category" name="category">
                                <option value="General">General</option>
                                <option value="Manicure">Manicure</option>
                                <option value="Pedicure">Pedicure</option>
                                <option value="Nail Art">Nail Art</option>
                                <option value="Gel Extensions">Gel Extensions</option>
                                <option value="Acrylic">Acrylic</option>
                                <option value="SPA">SPA</option>
                                <option value="Treatment">Treatment</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="difficulty_level">Difficulty Level</label>
                            <select id="difficulty_level" name="difficulty_level">
                                <option value="Beginner">Beginner</option>
                                <option value="Intermediate">Intermediate</option>
                                <option value="Advanced">Advanced</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="duration">Duration (minutes) *</label>
                            <input type="number" id="duration" name="duration" min="1" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="requirements">Requirements</label>
                        <textarea id="requirements" name="requirements" placeholder="Any special requirements or prerequisites..."></textarea>
                    </div>
                </div>
                
                <!-- Pricing -->
                <div class="form-section">
                    <h3>Pricing</h3>
                    
                    <div class="form-group">
                        <label for="base_price">Base Price (₱) *</label>
                        <input type="number" id="base_price" name="base_price" step="0.01" min="0" required>
                    </div>
                    
                    <div id="price_tiers_container">
                        <h4>Price Tiers (Optional)</h4>
                        <div class="price-tier-item">
                            <div style="display: grid; grid-template-columns: 1fr 100px 1fr auto; gap: 10px; align-items: end;">
                                <div>
                                    <label>Tier Name</label>
                                    <input type="text" name="tier_names[]" placeholder="e.g., Premium">
                                </div>
                                <div>
                                    <label>Price</label>
                                    <input type="number" name="tier_prices[]" step="0.01" min="0" placeholder="0.00">
                                </div>
                                <div>
                                    <label>Description</label>
                                    <input type="text" name="tier_descriptions[]" placeholder="Optional description">
                                </div>
                                <button type="button" class="btn-remove" onclick="removeTier(this)">Remove</button>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn-add-item" onclick="addPriceTier()">+ Add Price Tier</button>
                </div>
                
                <!-- Images -->
                <div class="form-section">
                    <h3>Service Images</h3>
                    
                    <div id="images_container">
                        <div class="image-upload-area">
                            <input type="file" name="service_images[]" accept="image/*" onchange="previewImage(this)">
                            <input type="text" name="image_captions[]" placeholder="Image caption (optional)" style="margin-top: 10px;">
                        </div>
                    </div>
                    <button type="button" class="btn-add-item" onclick="addImageUpload()">+ Add Another Image</button>
                </div>
                
                <!-- Technicians -->
                <div class="form-section">
                    <h3>Available Technicians</h3>
                    
                    <?php if (!empty($technicians)): ?>
                        <div class="checkbox-group">
                            <?php foreach ($technicians as $technician): ?>
                                <label>
                                    <input type="checkbox" name="technicians[]" value="<?php echo $technician['id']; ?>">
                                    <?php echo htmlspecialchars($technician['name']); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p>No technicians available. <a href="manage-technicians.php">Add technicians first</a>.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Locations -->
                <div class="form-section">
                    <h3>Service Locations</h3>
                    
                    <div id="locations_container">
                        <div class="location-item">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                <div>
                                    <label>Location Name</label>
                                    <input type="text" name="location_names[]" placeholder="e.g., Main Branch">
                                </div>
                                <div>
                                    <label>Phone</label>
                                    <input type="text" name="location_phones[]" placeholder="Contact number">
                                </div>
                            </div>
                            <div style="margin-top: 10px;">
                                <label>Address *</label>
                                <input type="text" name="location_addresses[]" placeholder="Full address" required>
                            </div>
                            <div style="margin-top: 10px;">
                                <label>Email</label>
                                <input type="email" name="location_emails[]" placeholder="Contact email">
                            </div>
                            <button type="button" class="btn-remove" onclick="removeLocation(this)" style="margin-top: 10px;">Remove Location</button>
                        </div>
                    </div>
                    <button type="button" class="btn-add-item" onclick="addLocation()">+ Add Another Location</button>
                </div>
                
                <button type="submit" class="btn-submit">Add Service</button>
            </form>
        </div>
    </div>

    <script>
        function showAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        function toggleService(serviceId) {
            if (confirm('Are you sure you want to toggle this service status?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="toggle_service">
                    <input type="hidden" name="service_id" value="${serviceId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function addPriceTier() {
            const container = document.getElementById('price_tiers_container');
            const newTier = document.createElement('div');
            newTier.className = 'price-tier-item';
            newTier.innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 100px 1fr auto; gap: 10px; align-items: end;">
                    <div>
                        <label>Tier Name</label>
                        <input type="text" name="tier_names[]" placeholder="e.g., Premium">
                    </div>
                    <div>
                        <label>Price</label>
                        <input type="number" name="tier_prices[]" step="0.01" min="0" placeholder="0.00">
                    </div>
                    <div>
                        <label>Description</label>
                        <input type="text" name="tier_descriptions[]" placeholder="Optional description">
                    </div>
                    <button type="button" class="btn-remove" onclick="removeTier(this)">Remove</button>
                </div>
            `;
            container.appendChild(newTier);
        }
        
        function removeTier(button) {
            button.closest('.price-tier-item').remove();
        }
        
        function addImageUpload() {
            const container = document.getElementById('images_container');
            const newUpload = document.createElement('div');
            newUpload.className = 'image-upload-area';
            newUpload.innerHTML = `
                <input type="file" name="service_images[]" accept="image/*" onchange="previewImage(this)">
                <input type="text" name="image_captions[]" placeholder="Image caption (optional)" style="margin-top: 10px;">
                <button type="button" class="btn-remove" onclick="removeImageUpload(this)" style="margin-top: 10px;">Remove</button>
            `;
            container.appendChild(newUpload);
        }
        
        function removeImageUpload(button) {
            button.closest('.image-upload-area').remove();
        }
        
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Create preview if it doesn't exist
                    let preview = input.parentNode.querySelector('.image-preview');
                    if (!preview) {
                        preview = document.createElement('img');
                        preview.className = 'image-preview';
                        preview.style.maxWidth = '100px';
                        preview.style.maxHeight = '100px';
                        preview.style.marginTop = '10px';
                        preview.style.borderRadius = '4px';
                        input.parentNode.insertBefore(preview, input.nextSibling.nextSibling);
                    }
                    preview.src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        function addLocation() {
            const container = document.getElementById('locations_container');
            const newLocation = document.createElement('div');
            newLocation.className = 'location-item';
            newLocation.innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label>Location Name</label>
                        <input type="text" name="location_names[]" placeholder="e.g., Main Branch">
                    </div>
                    <div>
                        <label>Phone</label>
                        <input type="text" name="location_phones[]" placeholder="Contact number">
                    </div>
                </div>
                <div style="margin-top: 10px;">
                    <label>Address *</label>
                    <input type="text" name="location_addresses[]" placeholder="Full address" required>
                </div>
                <div style="margin-top: 10px;">
                    <label>Email</label>
                    <input type="email" name="location_emails[]" placeholder="Contact email">
                </div>
                <button type="button" class="btn-remove" onclick="removeLocation(this)" style="margin-top: 10px;">Remove Location</button>
            `;
            container.appendChild(newLocation);
        }
        
        function removeLocation(button) {
            button.closest('.location-item').remove();
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('addModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
        
        // Auto-hide messages
        document.addEventListener('DOMContentLoaded', function() {
            const messages = document.querySelectorAll('.message, .error-messages');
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
