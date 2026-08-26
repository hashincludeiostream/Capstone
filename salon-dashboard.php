<?php
require_once 'config.php';

// Check if user is logged in and is salon owner
if (!is_logged_in() || $_SESSION['user_type'] !== 'salon_owner') {
    display_message('error', 'Access denied. Salon owner access required.');
    redirect('signin.php');
}

// Get user information for sidebar
$user_name = $_SESSION['user_name'];

// Get salon information first (needed for form processing)
$stmt = $conn->prepare("SELECT * FROM salons WHERE owner_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$salon = $stmt->get_result()->fetch_assoc();

// Ensure latitude and longitude exist to avoid undefined index errors
if ($salon) {
    $salon['latitude'] = $salon['latitude'] ?? null;
    $salon['longitude'] = $salon['longitude'] ?? null;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_salon':
                // Update salon information
                $salon_name = $_POST['salon_name'] ?? '';
                $address = $_POST['address'] ?? '';
                $phone = $_POST['phone'] ?? '';
                $email = $_POST['email'] ?? '';
                $description = $_POST['description'] ?? '';
                
                // Preserve existing coordinates if not provided
                $latitude = $salon['latitude']; // Keep existing value
                $longitude = $salon['longitude']; // Keep existing value
                
                // Only update coordinates if they are actually provided in the form
                if (isset($_POST['latitude']) && $_POST['latitude'] !== '') {
                    $latitude = !empty($_POST['latitude']) ? floatval($_POST['latitude']) : null;
                }
                if (isset($_POST['longitude']) && $_POST['longitude'] !== '') {
                    $longitude = !empty($_POST['longitude']) ? floatval($_POST['longitude']) : null;
                }
                
                // Check if this is a map form submission (only updating address and coordinates)
                $isMapFormSubmission = (isset($_POST['latitude']) || isset($_POST['longitude']) || 
                                      (isset($_POST['address']) && !isset($_POST['salon_name'])));
                
                if ($isMapFormSubmission) {
                    // For map form, only require address
                    if ($address) {
                        global $conn;
                        
                        // Update only address and coordinates in database
                        $stmt = $conn->prepare("UPDATE salons SET address = ?, latitude = ?, longitude = ? WHERE id = ? AND owner_id = ?");
                        $stmt->bind_param("sddii", $address, $latitude, $longitude, $salon['id'], $_SESSION['user_id']);
                        $stmt->execute();
                        
                        // Refresh salon data to get updated values
                        $stmt = $conn->prepare("SELECT * FROM salons WHERE owner_id = ?");
                        $stmt->bind_param("i", $_SESSION['user_id']);
                        $stmt->execute();
                        $salon = $stmt->get_result()->fetch_assoc();
                        
                        // Ensure latitude and longitude exist
                        if ($salon) {
                            $salon['latitude'] = $salon['latitude'] ?? null;
                            $salon['longitude'] = $salon['longitude'] ?? null;
                        }
                        
                        display_message('success', 'Map location updated successfully!');
                    }
                } elseif ($salon_name && $address && $phone && $email) {
                    // For full salon form, require all fields
                    global $conn;
                    
                    // Handle logo upload
                    $logo_path = $salon['logo'] ?? ''; // Keep existing logo if no new one uploaded
                    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                        $file_extension = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                        
                        if (in_array($file_extension, $allowed_extensions)) {
                            $file_name = uniqid() . '.' . $file_extension;
                            $upload_path = 'uploads/salon_logos/' . $file_name;
                            
                            if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)) {
                                $logo_path = $upload_path;
                            }
                        }
                    }
                    
                    // Update salon in database
                    $stmt = $conn->prepare("UPDATE salons SET salon_name = ?, address = ?, phone = ?, email = ?, description = ?, logo = ?, latitude = ?, longitude = ? WHERE id = ? AND owner_id = ?");
                    $stmt->bind_param("ssssssddii", $salon_name, $address, $phone, $email, $description, $logo_path, $latitude, $longitude, $salon['id'], $_SESSION['user_id']);
                    $stmt->execute();
                    
                    display_message('success', 'Salon information updated successfully!');
                }
                break;
                
            case 'add_service':
                // Add new service
                $service_name = $_POST['service_name'] ?? '';
                $service_price = $_POST['service_price'] ?? '';
                $service_description = $_POST['service_description'] ?? '';
                $service_image = $_FILES['service_image'] ?? null;
                
                if ($service_name && $service_price) {
                    global $conn;
                    
                    // Get salon ID
                    $stmt = $conn->prepare("SELECT id FROM salons WHERE owner_id = ?");
                    $stmt->bind_param("i", $_SESSION['user_id']);
                    $stmt->execute();
                    $salon_result = $stmt->get_result();
                    $salon_data = $salon_result->fetch_assoc();
                    $salon_id = $salon_data['id'];
                    
                    // Handle image upload
                    $image_path = '';
                    if ($service_image && $service_image['error'] === UPLOAD_ERR_OK) {
                        $upload_dir = 'uploads/services/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        $file_extension = strtolower(pathinfo($service_image['name'], PATHINFO_EXTENSION));
                        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                        
                        if (in_array($file_extension, $allowed_extensions)) {
                            $file_name = uniqid() . '.' . $file_extension;
                            $upload_path = $upload_dir . $file_name;
                            
                            if (move_uploaded_file($service_image['tmp_name'], $upload_path)) {
                                $image_path = $upload_path;
                            }
                        }
                    }
                    
                    // Insert service into database
                    $stmt = $conn->prepare("INSERT INTO services (salon_id, service_name, price, description) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("issd", $salon_id, $service_name, $service_price, $service_description);
                    $stmt->execute();
                    
                    $service_id = $conn->insert_id;
                    
                    // Insert service image if uploaded
                    if ($image_path) {
                        $image_stmt = $conn->prepare("INSERT INTO service_images (service_id, image_path, is_primary) VALUES (?, ?, 1)");
                        $image_stmt->bind_param("is", $service_id, $image_path);
                        $image_stmt->execute();
                    }
                    
                    display_message('success', 'Service added successfully!');
                }
                break;
                
            case 'delete_service':
                // Delete service
                $service_id = $_POST['service_id'] ?? 0;
                
                if ($service_id) {
                    global $conn;
                    
                    // Get salon ID
                    $stmt = $conn->prepare("SELECT id FROM salons WHERE owner_id = ?");
                    $stmt->bind_param("i", $_SESSION['user_id']);
                    $stmt->execute();
                    $salon_result = $stmt->get_result();
                    $salon_data = $salon_result->fetch_assoc();
                    $salon_id = $salon_data['id'];
                    
                    // Check if service belongs to this salon
                    $stmt = $conn->prepare("SELECT id FROM services WHERE id = ? AND salon_id = ?");
                    $stmt->bind_param("ii", $service_id, $salon_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        // Get image paths to delete files
                        $stmt = $conn->prepare("SELECT image_path FROM service_images WHERE service_id = ?");
                        $stmt->bind_param("i", $service_id);
                        $stmt->execute();
                        $image_result = $stmt->get_result();
                        
                        // Delete image files
                        while ($image_row = $image_result->fetch_assoc()) {
                            if (file_exists($image_row['image_path'])) {
                                unlink($image_row['image_path']);
                            }
                        }
                        
                        // Delete from service_images table
                        $stmt = $conn->prepare("DELETE FROM service_images WHERE service_id = ?");
                        $stmt->bind_param("i", $service_id);
                        $stmt->execute();
                        
                        // Delete from services table
                        $stmt = $conn->prepare("DELETE FROM services WHERE id = ?");
                        $stmt->bind_param("i", $service_id);
                        $stmt->execute();
                        
                        display_message('success', 'Service deleted successfully!');
                    }
                }
                break;
                
            case 'update_service':
                // Update service
                $service_id = $_POST['service_id'] ?? 0;
                $service_name = $_POST['service_name'] ?? '';
                $service_price = $_POST['service_price'] ?? '';
                $service_description = $_POST['service_description'] ?? '';
                
                if ($service_id && $service_name && $service_price) {
                    global $conn;
                    
                    // Get salon ID
                    $stmt = $conn->prepare("SELECT id FROM salons WHERE owner_id = ?");
                    $stmt->bind_param("i", $_SESSION['user_id']);
                    $stmt->execute();
                    $salon_result = $stmt->get_result();
                    $salon_data = $salon_result->fetch_assoc();
                    $salon_id = $salon_data['id'];
                    
                    $stmt = $conn->prepare("UPDATE services SET service_name = ?, price = ?, description = ? WHERE id = ? AND salon_id = ?");
                    $stmt->bind_param("sdsii", $service_name, $service_price, $service_description, $service_id, $salon_id);
                    $stmt->execute();
                    
                    display_message('success', 'Service updated successfully!');
                }
                break;
                
            case 'toggle_service_status':
                // Toggle service active status (archive/unarchive)
                $service_id = $_POST['service_id'] ?? 0;
                
                if ($service_id) {
                    global $conn;
                    
                    // Get salon ID
                    $stmt = $conn->prepare("SELECT id FROM salons WHERE owner_id = ?");
                    $stmt->bind_param("i", $_SESSION['user_id']);
                    $stmt->execute();
                    $salon_result = $stmt->get_result();
                    $salon_data = $salon_result->fetch_assoc();
                    $salon_id = $salon_data['id'];
                    
                    // Get current status
                    $stmt = $conn->prepare("SELECT is_active FROM services WHERE id = ? AND salon_id = ?");
                    $stmt->bind_param("ii", $service_id, $salon_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $service = $result->fetch_assoc();
                        $new_status = $service['is_active'] ? 0 : 1;
                        
                        // Update status
                        $stmt = $conn->prepare("UPDATE services SET is_active = ? WHERE id = ? AND salon_id = ?");
                        $stmt->bind_param("iii", $new_status, $service_id, $salon_id);
                        $stmt->execute();
                        
                        $status_text = $new_status ? 'unarchived' : 'archived';
                        display_message('success', "Service $status_text successfully!");
                    }
                }
                break;
                
            case 'update_working_hours':
                // Update working hours
                global $conn;
                
                // Get salon ID
                $stmt = $conn->prepare("SELECT id FROM salons WHERE owner_id = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $salon_result = $stmt->get_result();
                $salon_data = $salon_result->fetch_assoc();
                $salon_id = $salon_data['id'];
                
                $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                
                foreach ($days as $day) {
                    $is_closed = isset($_POST[$day . '_closed']) ? 1 : 0;
                    $opening_time = $_POST[$day . '_open'] ?? '09:00';
                    $closing_time = $_POST[$day . '_close'] ?? '17:00';
                    
                    // Update or insert working hours
                    $stmt = $conn->prepare("INSERT INTO working_hours (salon_id, day_of_week, opening_time, closing_time, is_closed) 
                                           VALUES (?, ?, ?, ?, ?) 
                                           ON DUPLICATE KEY UPDATE opening_time = ?, closing_time = ?, is_closed = ?");
                    $stmt->bind_param("issssisi", $salon_id, $day, $opening_time, $closing_time, $is_closed, 
                                     $opening_time, $closing_time, $is_closed);
                    $stmt->execute();
                }
                
                display_message('success', 'Working hours updated successfully!');
                break;
        }
    }
}

// Get working hours if salon exists
$working_hours = [];
if ($salon) {
    $hours_query = "SELECT * FROM working_hours WHERE salon_id = ? ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')";
    $stmt = $conn->prepare($hours_query);
    $stmt->bind_param("i", $salon['id']);
    $stmt->execute();
    $hours_result = $stmt->get_result();
    
    while ($hour = $hours_result->fetch_assoc()) {
        $working_hours[$hour['day_of_week']] = $hour;
    }
}

// Get salon services if salon exists
$services = null;
$services_array = [];
if ($salon) {
    $services_query = "SELECT s.*, si.image_path as image_url 
                      FROM services s 
                      LEFT JOIN service_images si ON s.id = si.service_id AND si.is_primary = 1 
                      WHERE s.salon_id = ? 
                      ORDER BY s.service_name";
    $stmt = $conn->prepare($services_query);
    $stmt->bind_param("i", $salon['id']);
    $stmt->execute();
    $services = $stmt->get_result();
    
    // Store services data in array for JavaScript use
    if ($services && $services->num_rows > 0) {
        while ($service = $services->fetch_assoc()) {
            $services_array[] = $service;
        }
        // Reset result pointer for display loop
        $services->data_seek(0);
    }
}

$message = get_message();

// Calculate pending count for badge (only for salon owners)
$pending_count = 0;
if ($salon) {
    $salon_id = $salon['id'];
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
    <title>Salon Dashboard - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        /* Salon Dashboard Pinterest-style Additions */
        .salon-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .salon-header h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #8B008B;
        }
        
        .salon-header p {
            color: #666;
            font-size: 14px;
        }
        
        .salon-actions {
            display: flex;
            gap: 12px;
        }
        
        .salon-btn {
            padding: 10px 20px;
            border-radius: 25px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid #FFC0CB;
            background: white;
            color: #333;
        }
        
        .salon-btn:hover {
            border-color: #8B008B;
            background-color: #FFE4E1;
        }
        
        .salon-btn.primary {
            background: linear-gradient(135deg, #FF1493 0%, #8B008B 100%);
            color: white;
            border-color: #8B008B;
        }
        
        .salon-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 20, 147, 0.3);
        }
        
        /* Pinterest-style content cards */
        .content-masonry {
            column-count: 2;
            column-gap: 16px;
        }
        
        @media (max-width: 900px) {
            .content-masonry { column-count: 1; }
        }
        
        .content-pin-card {
            break-inside: avoid;
            margin-bottom: 16px;
            border-radius: 15px;
            overflow: hidden;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .content-pin-card:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 25px rgba(139, 0, 139, 0.2);
        }
        
        .pin-card-header {
            padding: 15px 20px;
            background: linear-gradient(135deg, #8B008B 0%, #FF1493 100%);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .pin-card-header h3 {
            font-size: 16px;
            font-weight: 600;
            margin: 0;
        }
        
        .pin-card-body {
            padding: 20px;
        }
        
        /* Map container styling */
        #map {
            height: 300px;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        
        /* Form styling */
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #8B008B;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #FFC0CB;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #8B008B;
        }
        
        /* Working hours styling */
        .working-hours-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            padding: 10px;
            background: #FAFAF8;
            border-radius: 8px;
        }
        
        .working-hours-row label {
            width: 100px;
            font-weight: 500;
            color: #8B008B;
        }
        
        .working-hours-row input[type="time"] {
            padding: 5px 10px;
            border: 2px solid #FFC0CB;
            border-radius: 8px;
        }
        
        .working-hours-row input[type="checkbox"] {
            width: auto;
        }
        
        /* Service cards in masonry */
        .service-item {
            background: #FAFAF8;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .service-item-info h4 {
            color: #8B008B;
            margin-bottom: 5px;
        }
        
        .service-item-price {
            color: #C9A96E;
            font-weight: bold;
        }
        
        .service-item-actions {
            display: flex;
            gap: 5px;
        }
        
        .service-action-btn {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 11px;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
        }
        
        .service-action-btn.edit {
            background: #3498db;
            color: white;
        }
        
        .service-action-btn.delete {
            background: #e74c3c;
            color: white;
        }
        
        .service-action-btn.toggle {
            background: #f39c12;
            color: white;
        }
        
        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }
        
        .empty-state h3 {
            color: #8B008B;
            margin-bottom: 10px;
        }
        
        .empty-icon {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
           <!-- font-family: 'Cormorant Garamond', serif;
            font-size: 20px;
            color: var(--dark);
            letter-spacing: 1px;
            line-height: 1.2;
        }
        .sidebar-logo .brand span { color: var(--dark); }
        .sidebar-logo .sub {
            font-size: 9px;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: rgb(0, 0, 0);
            margin-top: 4px;
        }

        .sidebar-nav { flex: 1; padding: 10px 0; overflow-y: auto; }

        .nav-section-label {
            display: block;
            font-size: 9px;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: rgba(0, 0, 0, 1);
            padding: 6px 28px 4px;
            margin-top: 4px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 28px;
            font-size: 13px;
            color: rgba(0, 0, 0, 1);
            text-decoration: none;
            border-left: 3px solid transparent;
            transition: all 0.2s;
            cursor: pointer;
            position: relative;
        }
        .nav-item:hover {
            color: var(--gold);
            background: rgba(255,255,255,0.04);
        }
        .nav-item.active {
            color: var(--dark);
            background: rgba(0, 0, 0, 0.09);
            border-left-color: var(--dark);
        }
        .nav-item .nav-icon { font-size: 15px; width: 20px; text-align: center; flex-shrink: 0; }

        .nav-badge {
            margin-left: auto;
            background: var(--gold);
            color: var(--dark);
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 10px;
            line-height: 1.4;
        }

        .sidebar-user {
            padding: 20px 24px;
            border-top: 1px solid rgba(255,255,255,0.07);
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: auto;
        }
        .user-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--gold), var(--blush));
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; flex-shrink: 0;
        }
        .user-info .u-name { font-size: 13px; color: var(--secondary-color); font-weight: 500; }
        .user-info .u-role { font-size: 10px; color: rgba(0, 0, 0, 0.50 ); letter-spacing: 1px; text-transform: uppercase; } 

        /* ══════════════════════
           MAIN AREA
        ══════════════════════ */
        .main { 
            flex: 1; 
            display: flex; 
            flex-direction: column; 
            min-width: 0;
            margin-left: var(--sidebar-w);
            min-height: 100vh;
        }

        /* TOP BAR */
        .topbar {
            background: var(--white);
            padding: 18px 36px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--cream-2);
            position: sticky;
            top: 0;
            z-index: 50;
            border-bottom: 1px solid var(--gold);
        }
        .topbar-left .view-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 24px;
            font-weight: 400;
            line-height: 1;
        }
        .topbar-left .view-date {
            font-size: 12px;
            color: var(--warm-gray);
            margin-top: 3px;
        }
        .topbar-right { display: flex; align-items: center; gap: 12px; }

        .topbar-btn {
            padding: 10px 20px;
            border-radius: 2px;
            font-family: 'DM Sans', sans-serif;
            font-size: 11px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
            border: none;
        }
        .btn-dark { background: var(--white); color: var(--dark); border: 2px solid var(--primary-color); border-radius: 20px; }
        .btn-dark:hover { background: var(--primary-color); }
        .btn-outline { background: transparent; color: var(--secondary-color); border: 1px solid var(--cream-2); }
        .btn-outline:hover { border-color: var(--gold); color: var(--gold); }

        /* CONTENT */
        .content { flex: 1; padding: 36px; overflow-y: auto; }

        /* FLASH MESSAGE */
        .flash {
            padding: 14px 20px;
            border-radius: 2px;
            margin-bottom: 24px;
            font-size: 13px;
            border-left: 3px solid;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .flash.error   { background: #FEE8E8; color: #721c24; border-color: var(--red); }
        .flash.success { background: #EAF7EE; color: #155724; border-color: var(--green); }
        .flash.info    { background: #EAF0FE; color: #0c5460; border-color: var(--blue); }

        /* ── RESPONSIVE ── */
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .content { padding: 20px; }
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .salon-info-section {
            margin-bottom: 40px;
        }
        
        .salon-info-section h2 {
            color: var(--dark);
            font-size: 28px;
            margin-bottom: 20px;
        }
        
        .salon-info-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: 1px solid var(--cream-2);
            display: flex;
            gap: 30px;
            align-items: flex-start;
        }
        
        .salon-logo {
            flex-shrink: 0;
        }
        
        .salon-logo-img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 15px;
            border: 3px solid var(--gold);
        }
        
        .salon-details {
            flex: 1;
        }
        
        .salon-details h3 {
            color: var(--dark);
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .salon-details p {
            color: #666;
            margin-bottom: 10px;
            line-height: 1.6;
        }
        
        .salon-details strong {
            color: var(--dark);
        }
        
        .btn-edit-salon {
            background-color: var(--gold);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            transition: background-color 0.3s;
        }
        
        .btn-edit-salon:hover {
            background-color: #b8935a;
        }
        
        .service-form {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: 1px solid var(--cream-2);
            margin-bottom: 30px;
        }
        
        .service-form h3 {
            color: var(--dark);
            font-size: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-weight: bold;
            color: var(--dark);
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
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .btn-submit {
            background-color: var(--gold);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            transition: background-color 0.3s;
        }
        
        .btn-submit:hover {
            background-color: #b8935a;
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .dashboard-header h2 {
            color: var(--dark);
            font-size: 28px;
        }
        
        .btn-add-service {
            background-color: var(--gold);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            transition: background-color 0.3s;
        }
        
        .btn-add-service:hover {
            background-color: #b8935a;
        }
        
        .services-list h3 {
            color: var(--dark);
            font-size: 24px;
            margin-bottom: 20px;
        }
        
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .service-item {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: 1px solid var(--cream-2);
        }
        
        .service-image {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        
        .service-info h4 {
            color: var(--dark);
            font-size: 18px;
            margin-bottom: 10px;
        }
        
        .service-description {
            color: #666;
            margin-bottom: 10px;
            line-height: 1.5;
        }
        
        .service-price {
            color: var(--gold);
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 15px;
        }
        
        .service-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-edit, .btn-delete {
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
            color: var(--dark);
            border: 1px solid var(--dark);
        }
        
        .btn-edit:hover {
            background-color: var(--gold);
            color: white;
        }
        
        .btn-delete {
            background-color: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background-color: #c82333;
        }
        
        .btn-archive {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-archive:hover {
            background-color: #5a6268;
        }
        
        .btn-unarchive {
            background-color: #28a745;
            color: white;
        }
        
        .btn-unarchive:hover {
            background-color: #218838;
        }
        
        .service-status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }
        
        .status-available {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status-unavailable {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .service-item.archived {
            opacity: 0.7;
            border: 2px dashed #ccc;
        }
        
        .service-item.archived .service-image {
            filter: grayscale(50%);
        }
        
        .no-services {
            text-align: center;
            padding: 60px 20px;
            color: #666;
            background: white;
            border-radius: 15px;
            border: 1px solid var(--cream-2);
        }

        /* Working Hours Styles */
        .btn-edit-hours {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-edit-hours:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .hours-display {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .hours-display h3 {
            color: var(--dark);
            font-size: 18px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .hours-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .hours-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: var(--cream-1);
            border-radius: 10px;
            border: 1px solid var(--cream-2);
        }

        .day-name {
            font-weight: 600;
            color: var(--dark);
        }

        .day-hours {
            color: var(--muted);
            font-size: 14px;
        }

        .closed-status {
            color: #e74c3c;
            font-weight: 500;
        }

        .hours-form-grid {
            display: grid;
            gap: 20px;
            margin-bottom: 20px;
        }

        .hours-form-item {
            padding: 20px;
            background: var(--cream-1);
            border-radius: 10px;
            border: 1px solid var(--cream-2);
        }

        .day-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .day-label {
            font-weight: 600;
            color: var(--dark);
            font-size: 16px;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-size: 14px;
            color: var(--muted);
        }

        .checkbox-label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #b8935a;
        }

        .time-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            transition: opacity 0.3s ease;
        }

        .time-input-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .time-input-group label {
            font-size: 14px;
            color: var(--muted);
            font-weight: 500;
        }

        .time-input-group input[type="time"] {
            padding: 10px;
            border: 1px solid var(--cream-2);
            border-radius: 6px;
            font-size: 14px;
            background: white;
            transition: border-color 0.3s ease;
        }

        .time-input-group input[type="time"]:focus {
            outline: none;
            border-color: #b8935a;
        }

        .time-input-group input[type="time"]:disabled {
            background: var(--cream-2);
            cursor: not-allowed;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
        }

        .btn-cancel {
            background: var(--muted);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-cancel:hover {
            background: #6c757d;
        }
    </style>  comment -->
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
        
        <!-- Salon Header -->
        <div class="salon-header">
            <div>
                <h1>Salon Profile</h1>
                <p>Manage your salon's information and services</p>
            </div>
            <div class="salon-actions">
                <button class="salon-btn" onclick="window.location.href='owner-dashboard.php'">Back to Dashboard</button>
            </div>
        </div>

        <?php if ($salon): ?>
            <div class="content-masonry">
                <!-- Salon Information Card -->
                <div class="content-pin-card">
                    <div class="pin-card-header">
                        <h3>Salon Information</h3>
                    </div>
                    <div class="pin-card-body">
                        <?php if ($salon['logo']): ?>
                            <div style="text-align: center; margin-bottom: 15px;">
                                <img src="<?php echo htmlspecialchars($salon['logo']); ?>" alt="<?php echo htmlspecialchars($salon['salon_name']); ?>" style="max-width: 100px; border-radius: 50%;">
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label>Salon Name</label>
                            <div style="padding: 10px; background: #FAFAF8; border-radius: 8px;">
                                <?php echo htmlspecialchars($salon['salon_name']); ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Address</label>
                            <div style="padding: 10px; background: #FAFAF8; border-radius: 8px;">
                                <?php echo htmlspecialchars($salon['address']); ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Phone</label>
                            <div style="padding: 10px; background: #FAFAF8; border-radius: 8px;">
                                <?php echo htmlspecialchars($salon['phone']); ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Email</label>
                            <div style="padding: 10px; background: #FAFAF8; border-radius: 8px;">
                                <?php echo htmlspecialchars($salon['email']); ?>
                            </div>
                        </div>
                        
                        <button class="salon-btn primary" style="width: 100%; margin-top: 10px;">Edit Information</button>
                    </div>
                </div>

                <!-- Map Location Card -->
                <div class="content-pin-card">
                    <div class="pin-card-header">
                        <h3>Location Map</h3>
                    </div>
                    <div class="pin-card-body">
                        <div id="map"></div>
                        <div class="form-group">
                            <label>Update Address</label>
                            <input type="text" placeholder="Enter new address" id="address-input">
                        </div>
                        <button class="salon-btn primary" style="width: 100%;">Update Location</button>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">🏪</div>
                <h3>No Salon Found</h3>
                <p>Please register your salon first</p>
                <button class="salon-btn primary" onclick="window.location.href='register-salon.php'">Register Salon</button>
            </div>
        <?php endif; ?>
    </main>

<script>
    <?php if ($salon && $salon['latitude'] && $salon['longitude']): ?>
    // Initialize map if coordinates exist
    var map = L.map('map').setView([<?php echo $salon['latitude']; ?>, <?php echo $salon['longitude']; ?>], 13);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    L.marker([<?php echo $salon['latitude']; ?>, <?php echo $salon['longitude']; ?>]).addTo(map)
        .bindPopup('<?php echo htmlspecialchars($salon['salon_name']); ?>');
    <?php endif; ?>
</script>
</body>
</html>
<!-- comment
             configMarker = L.marker(location, { 
                icon: customIcon,
                draggable: true
            }).addTo(configMap);

            // Update form fields
            document.getElementById('latitude').value = location.lat.toFixed(8);
            document.getElementById('longitude').value = location.lng.toFixed(8);

            // Add drag listener
            configMarker.on('dragend', function(event) {
                const position = event.target.getLatLng();
                document.getElementById('latitude').value = position.lat.toFixed(8);
                document.getElementById('longitude').value = position.lng.toFixed(8);
            });
        }

        function searchAddress() {
            const address = document.getElementById('address-search').value;
            if (!address) {
                alert('Please enter an address to search');
                return;
            }

            // Show loading indicator
            const searchBtn = event.target;
            const originalText = searchBtn.innerHTML;
            searchBtn.innerHTML = '🔍 Searching...';
            searchBtn.disabled = true;

            // Use Nominatim (OpenStreetMap) for geocoding
            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}&limit=5`)
                .then(response => response.json())
                .then(data => {
                    searchBtn.innerHTML = originalText;
                    searchBtn.disabled = false;
                    
                    if (data && data.length > 0) {
                        // If multiple results, show options
                        if (data.length > 1) {
                            showSearchResults(data);
                        } else {
                            const lat = parseFloat(data[0].lat);
                            const lng = parseFloat(data[0].lon);
                            const location = L.latLng(lat, lng);
                            
                            configMap.setView(location, 17);
                            placeMarker(location);
                            
                            // Update address field
                            document.getElementById('map_address').value = data[0].display_name;
                        }
                    } else {
                        alert('Address not found. Please try a different address or landmark.');
                    }
                })
                .catch(error => {
                    searchBtn.innerHTML = originalText;
                    searchBtn.disabled = false;
                    console.error('Geocoding error:', error);
                    alert('Error searching for address. Please try again.');
                });
        }

        function showSearchResults(results) {
            let html = '<div style="position: absolute; top: 10px; left: 10px; right: 10px; background: white; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); z-index: 1000; max-height: 300px; overflow-y: auto;">';
            html += '<div style="padding: 15px; border-bottom: 1px solid #eee;"><strong>Select Location:</strong></div>';
            
            results.forEach((result, index) => {
                html += `<div onclick="selectSearchResult(${index})" style="padding: 12px 15px; cursor: pointer; border-bottom: 1px solid #f0f0f0; transition: background 0.2s;" onmouseover="this.style.background='#f8f9fa'" onmouseout="this.style.background='white'">`;
                html += `<div style="font-weight: 500; color: #333;">${result.display_name}</div>`;
                html += `<div style="font-size: 12px; color: #666; margin-top: 4px;">Lat: ${result.lat}, Lng: ${result.lon}</div>`;
                html += `</div>`;
            });
            
            html += '<div onclick="closeSearchResults()" style="padding: 10px 15px; text-align: center; cursor: pointer; background: #f8f9fa; border-radius: 0 0 8px 8px; color: #666; font-weight: 500;">Cancel</div>';
            html += '</div>';
            
            // Create a temporary div to hold results
            const resultsDiv = document.createElement('div');
            resultsDiv.innerHTML = html;
            resultsDiv.id = 'search-results';
            document.getElementById('config-map').appendChild(resultsDiv);
            
            // Store results globally
            window.searchResults = results;
        }

        function selectSearchResult(index) {
            const result = window.searchResults[index];
            const lat = parseFloat(result.lat);
            const lng = parseFloat(result.lon);
            const location = L.latLng(lat, lng);
            
            configMap.setView(location, 17);
            placeMarker(location);
            
            // Update address field
            document.getElementById('map_address').value = result.display_name;
            
            // Clear search input
            document.getElementById('address-search').value = '';
            
            // Close results
            closeSearchResults();
        }

        function closeSearchResults() {
            const resultsDiv = document.getElementById('search-results');
            if (resultsDiv) {
                resultsDiv.remove();
            }
        }

        function getCurrentLocation() {
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser');
                return;
            }

            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '📍 Getting location...';
            btn.disabled = true;

            navigator.geolocation.getCurrentPosition(
                function(position) {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    const location = L.latLng(lat, lng);
                    
                    configMap.setView(location, 16);
                    placeMarker(location);
                    
                    // Update coordinates
                    document.getElementById('latitude').value = lat.toFixed(8);
                    document.getElementById('longitude').value = lng.toFixed(8);
                    
                    // Try to reverse geocode to get address
                    fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data && data.display_name) {
                                document.getElementById('map_address').value = data.display_name;
                            }
                        })
                        .catch(error => console.log('Reverse geocoding failed:', error));
                },
                function(error) {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    
                    let message = 'Unable to get your location. ';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            message += 'Please allow location access.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            message += 'Location information is unavailable.';
                            break;
                        case error.TIMEOUT:
                            message += 'Location request timed out.';
                            break;
                        default:
                            message += 'An unknown error occurred.';
                    }
                    alert(message);
                }
            );
        }

        function searchPopularPlaces() {
            const popularPlaces = [
                { name: 'Mall', query: 'mall' },
                { name: 'Market', query: 'market' },
                { name: 'School', query: 'school' },
                { name: 'Hospital', query: 'hospital' },
                { name: 'Church', query: 'church' },
                { name: 'Bank', query: 'bank' },
                { name: 'Restaurant', query: 'restaurant' }
            ];

            // Create a simple selection dialog
            let html = '<div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); z-index: 1000; min-width: 300px;">';
            html += '<div style="padding: 15px; border-bottom: 1px solid #eee; background: var(--gold); color: white; border-radius: 8px 8px 0 0;"><strong>Search Popular Places</strong></div>';
            
            popularPlaces.forEach(place => {
                html += `<div onclick="searchPopularPlace('${place.query}')" style="padding: 12px 15px; cursor: pointer; border-bottom: 1px solid #f0f0f0; transition: background 0.2s;" onmouseover="this.style.background='#f8f9fa'" onmouseout="this.style.background='white'">`;
                html += `<div style="font-weight: 500; color: #333;">🏢 ${place.name}</div>`;
                html += `</div>`;
            });
            
            html += '<div onclick="closePopularPlaces()" style="padding: 10px 15px; text-align: center; cursor: pointer; background: #f8f9fa; border-radius: 0 0 8px 8px; color: #666; font-weight: 500;">Cancel</div>';
            html += '</div>';
            
            // Create a temporary div
            const placesDiv = document.createElement('div');
            placesDiv.innerHTML = html;
            placesDiv.id = 'popular-places';
            document.getElementById('config-map').appendChild(placesDiv);
        }

        function searchPopularPlace(query) {
            closePopularPlaces();
            
            // Get current map center and search around it
            const center = configMap.getCenter();
            const searchQuery = `${query} near ${center.lat},${center.lng}`;
            
            document.getElementById('address-search').value = searchQuery;
            searchAddress();
        }

        function closePopularPlaces() {
            const placesDiv = document.getElementById('popular-places');
            if (placesDiv) {
                placesDiv.remove();
            }
        }

        function resetMapView() {
            const configCenter = [14.5995, 120.9842]; // Default to Manila
            configMap.setView(configCenter, 15);
            
            // Clear marker
            if (configMarker) {
                configMap.removeLayer(configMarker);
                configMarker = null;
            }
            
            // Clear search
            document.getElementById('address-search').value = '';
        }

        // Initialize preview map on page load if coordinates exist
        document.addEventListener('DOMContentLoaded', function() {
            const lat = parseFloat('<?php echo $salon['latitude'] ?? ''; ?>');
            const lng = parseFloat('<?php echo $salon['longitude'] ?? ''; ?>');
            
            if (!isNaN(lat) && !isNaN(lng) && lat !== 0 && lng !== 0) {
                setTimeout(() => {
                    initializePreviewMap(lat, lng);
                }, 100);
            }
        });
        
        // Synchronize address fields between forms
        function synchronizeAddresses() {
            const editAddress = document.getElementById('edit_address');
            const mapAddress = document.getElementById('map_address');
            
            if (editAddress && mapAddress) {
                // Sync from edit form to map form
                editAddress.addEventListener('input', function() {
                    mapAddress.value = this.value;
                });
                
                // Sync from map form to edit form
                mapAddress.addEventListener('input', function() {
                    editAddress.value = this.value;
                });
            }
        }
        
        // Initialize synchronization when page loads
        document.addEventListener('DOMContentLoaded', function() {
            synchronizeAddresses();
            
            // Handle map form submission
            const mapForm = document.getElementById('map-form');
            if (mapForm) {
                mapForm.addEventListener('submit', function(e) {
                    // Update salon information display with new address
                    const mapAddress = document.getElementById('map_address').value;
                    const salonAddressDisplay = document.getElementById('salon-address-display');
                    
                    if (salonAddressDisplay) {
                        // Update the salon information display
                        salonAddressDisplay.innerHTML = '<strong>Address:</strong> ' + mapAddress;
                    }
                    
                    // Update the edit salon form address field
                    const editAddressField = document.getElementById('edit_address');
                    if (editAddressField) {
                        editAddressField.value = mapAddress;
                    }
                    
                    // Also update the map display address
                    const mapDisplayAddress = document.querySelector('#map-display p strong');
                    if (mapDisplayAddress && mapDisplayAddress.textContent.includes('Address:')) {
                        mapDisplayAddress.parentElement.innerHTML = '<strong>Address:</strong> ' + mapAddress;
                    }
                });
            }
            
            // Handle edit salon form submission
            const editSalonForm = document.getElementById('edit-salon-form-inner');
            if (editSalonForm) {
                editSalonForm.addEventListener('submit', function(e) {
                    // Update map address field with new address
                    const editAddress = document.getElementById('edit_address').value;
                    const mapAddressField = document.getElementById('map_address');
                    
                    if (mapAddressField) {
                        mapAddressField.value = editAddress;
                    }
                    
                    // Update salon information display
                    const salonAddressDisplay = document.getElementById('salon-address-display');
                    if (salonAddressDisplay) {
                        salonAddressDisplay.innerHTML = '<strong>Address:</strong> ' + editAddress;
                    }
                    
                    // Update the map display address
                    const mapDisplayAddress = document.querySelector('#map-display p strong');
                    if (mapDisplayAddress && mapDisplayAddress.textContent.includes('Address:')) {
                        mapDisplayAddress.parentElement.innerHTML = '<strong>Address:</strong> ' + editAddress;
                    }
                });
            }
        });
    </script>
</body>
</html>
