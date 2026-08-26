<?php
require_once 'config.php';

// Check if user is logged in and is a salon owner
if (!is_logged_in() || !is_salon_owner()) {
    display_message('error', 'Please sign in as a salon owner to manage services.');
    redirect('signin.php');
}

$user_id = $_SESSION['user_id'];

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
        
        if ($action === 'add_service') {
            $service_name = sanitize_input($_POST['service_name'] ?? '');
            $description = sanitize_input($_POST['description'] ?? '');
            $price = sanitize_input($_POST['price'] ?? '');
            $duration = sanitize_input($_POST['duration'] ?? '');

            // Validation
            if (empty($service_name)) {
                $errors[] = 'Service name is required.';
            }
            
            if (empty($price) || !is_numeric($price) || $price <= 0) {
                $errors[] = 'Valid price is required.';
            }
            
            if (empty($duration) || !is_numeric($duration) || $duration <= 0) {
                $errors[] = 'Valid duration is required.';
            }

            if (empty($errors)) {
                $insert_query = "INSERT INTO services (salon_id, service_name, description, price, duration) 
                                VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($insert_query);
                $stmt->bind_param("issdi", $salon_id, $service_name, $description, $price, $duration);
                
                if ($stmt->execute()) {
                    $success = 'Service added successfully!';
                    $_POST = []; // Clear form
                } else {
                    $errors[] = 'Failed to add service. Please try again.';
                }
                $stmt->close();
            }
            
        } elseif ($action === 'edit_service') {
            $service_id = sanitize_input($_POST['service_id'] ?? '');
            $service_name = sanitize_input($_POST['service_name'] ?? '');
            $description = sanitize_input($_POST['description'] ?? '');
            $price = sanitize_input($_POST['price'] ?? '');
            $duration = sanitize_input($_POST['duration'] ?? '');

            // Validation
            if (empty($service_id) || !is_numeric($service_id)) {
                $errors[] = 'Invalid service ID.';
            }
            
            if (empty($service_name)) {
                $errors[] = 'Service name is required.';
            }
            
            if (empty($price) || !is_numeric($price) || $price <= 0) {
                $errors[] = 'Valid price is required.';
            }
            
            if (empty($duration) || !is_numeric($duration) || $duration <= 0) {
                $errors[] = 'Valid duration is required.';
            }

            if (empty($errors)) {
                $update_query = "UPDATE services SET service_name = ?, description = ?, price = ?, duration = ? 
                                WHERE id = ? AND salon_id = ?";
                $stmt = $conn->prepare($update_query);
                $stmt->bind_param("ssdiii", $service_name, $description, $price, $duration, $service_id, $salon_id);
                
                if ($stmt->execute()) {
                    $success = 'Service updated successfully!';
                } else {
                    $errors[] = 'Failed to update service. Please try again.';
                }
                $stmt->close();
            }
            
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

// Get all services
$services_query = "SELECT * FROM services WHERE salon_id = ? ORDER BY service_name";
$stmt = $conn->prepare($services_query);
$stmt->bind_param("i", $salon_id);
$stmt->execute();
$services = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$message = get_message();
$csrf_token = generate_csrf_token();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services - Nail Glam Hub</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .manage-services-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }
        
        .page-header h1 {
            color: #8B008B;
            font-size: 42px;
        }
        
        .btn-add {
            background-color: #FF69B4;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        
        .btn-add:hover {
            background-color: #FF1493;
        }
        
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .service-card {
            background-color: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .service-card:hover {
            transform: translateY(-5px);
        }
        
        .service-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .service-name {
            font-size: 20px;
            color: #8B008B;
            font-weight: bold;
            flex: 1;
        }
        
        .service-status {
            padding: 5px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .service-description {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .service-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .service-price {
            font-size: 24px;
            color: #FF69B4;
            font-weight: bold;
        }
        
        .service-duration {
            color: #666;
        }
        
        .service-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-edit, .btn-toggle {
            padding: 8px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
        }
        
        .btn-edit {
            background-color: #f8f9fa;
            color: #8B008B;
            border: 1px solid #8B008B;
        }
        
        .btn-edit:hover {
            background-color: #8B008B;
            color: white;
        }
        
        .btn-toggle.active {
            background-color: #dc3545;
            color: white;
        }
        
        .btn-toggle.inactive {
            background-color: #28a745;
            color: white;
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
        }
        
        .modal-content {
            background-color: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 15px;
            max-width: 500px;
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
            color: #8B008B;
            margin-bottom: 8px;
        }
        
        .form-group input,
        .form-group textarea {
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
        
        .btn-submit {
            background-color: #FF69B4;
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
            background-color: #FF1493;
        }
        
        .no-services {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .no-services h3 {
            color: #8B008B;
            font-size: 24px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo-section">
                <div class="logo">
                    <div class="logo-circle">
                        <span class="logo-text">Nail Glam Hub</span>
                        <div class="nail-icon"></div>
                    </div>
                </div>
                <h1 class="site-title">Nail Glam Hub</h1>
            </div>
            <nav>
                <ul>
                     <li><a href="owner-dashboard.php">Dashboard</a></li>
                    <li><a href="manage-services.php">Services</a></li>
                    <li><a href="manage-appointments.php">Appointments</a></li>
                    <li><a href="manage-technicians.php">Technicians</a></li>
                    <li><a href="salon-dashboard.php">Salon Profile</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="manage-services-container">
        <?php if ($message): ?>
            <div class="message <?php echo $message['type']; ?>" style="background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : ($message['type'] === 'success' ? '#d4edda' : '#d1ecf1'); ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : ($message['type'] === 'success' ? '#155724' : '#0c5460'); ?>; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <div class="page-header">
            <h1>Manage Services</h1>
            <button class="btn-add" onclick="showAddModal()">+ Add Service</button>
        </div>

        <?php if (!empty($services)): ?>
            <div class="services-grid">
                <?php foreach ($services as $service): ?>
                    <div class="service-card">
                        <div class="service-header">
                            <div class="service-name"><?php echo htmlspecialchars($service['service_name']); ?></div>
                            <div class="service-status <?php echo $service['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo $service['is_active'] ? 'Active' : 'Inactive'; ?>
                            </div>
                        </div>
                        
                        <div class="service-description">
                            <?php echo htmlspecialchars($service['description'] ?? 'Professional nail care service.'); ?>
                        </div>
                        
                        <div class="service-details">
                            <div class="service-price">₱<?php echo number_format($service['price'], 2); ?></div>
                            <div class="service-duration"><?php echo $service['duration']; ?> min</div>
                        </div>
                        
                        <div class="service-actions">
                            <button class="btn-edit" onclick="showEditModal(<?php echo $service['id']; ?>)">Edit</button>
                            <button class="btn-toggle <?php echo $service['is_active'] ? 'active' : 'inactive'; ?>" 
                                    onclick="toggleService(<?php echo $service['id']; ?>)">
                                <?php echo $service['is_active'] ? 'Deactivate' : 'Activate'; ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-services">
                <h3>No Services Yet</h3>
                <p>Start adding your nail care services to attract customers.</p>
                <button class="btn-add" onclick="showAddModal()" style="margin-top: 20px;">+ Add Your First Service</button>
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
            
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="action" value="add_service">
                
                <div class="form-group">
                    <label for="service_name">Service Name *</label>
                    <input type="text" id="service_name" name="service_name" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" placeholder="Describe your service..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="price">Price (₱) *</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="duration">Duration (minutes) *</label>
                    <input type="number" id="duration" name="duration" min="1" required>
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
