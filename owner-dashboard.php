<?php
require_once 'config.php';

// Check if user is logged in and is a salon owner
if (!is_logged_in() || $_SESSION['user_type'] !== 'salon_owner') {
    display_message('error', 'Please sign in as a salon owner to access your dashboard.');
    redirect('signin.php');
}

// Get user information
$user_id    = $_SESSION['user_id'];
$user_name  = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];

// Get salon information
$salon_query = "SELECT * FROM salons WHERE owner_id = ?";
$stmt = $conn->prepare($salon_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$salon = $stmt->get_result()->fetch_assoc();
$stmt->close();

$dashboard_data = [];
$dashboard_data['salon'] = $salon;

if ($salon) {
    $salon_id = $salon['id'];

    // Recent appointments
    $appointments_query = "SELECT a.*, u.fullname as customer_name, ser.service_name 
                          FROM appointments a 
                          JOIN users u ON a.customer_id = u.id 
                          JOIN services ser ON a.service_id = ser.id 
                          WHERE a.salon_id = ? 
                          ORDER BY a.appointment_date DESC, a.appointment_time DESC 
                          LIMIT 5";
    $stmt = $conn->prepare($appointments_query);
    $stmt->bind_param("i", $salon_id);
    $stmt->execute();
    $dashboard_data['appointments'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Services
    $services_query = "SELECT * FROM services WHERE salon_id = ? AND is_active = 1";
    $stmt = $conn->prepare($services_query);
    $stmt->bind_param("i", $salon_id);
    $stmt->execute();
    $dashboard_data['services'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Reviews
    $reviews_query = "SELECT r.*, u.fullname as customer_name 
                     FROM reviews r 
                     JOIN users u ON r.customer_id = u.id 
                     WHERE r.salon_id = ? 
                     ORDER BY r.created_at DESC 
                     LIMIT 3";
    $stmt = $conn->prepare($reviews_query);
    $stmt->bind_param("i", $salon_id);
    $stmt->execute();
    $dashboard_data['reviews'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Counts for KPI cards
    $count_query = "SELECT 
        COUNT(*) as total,
        SUM(status = 'pending') as pending,
        SUM(status = 'confirmed') as confirmed,
        SUM(DATE(appointment_date) = CURDATE()) as today
        FROM appointments WHERE salon_id = ?";
    $stmt = $conn->prepare($count_query);
    $stmt->bind_param("i", $salon_id);
    $stmt->execute();
    $dashboard_data['counts'] = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Average rating
    $rating_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM reviews WHERE salon_id = ?";
    $stmt = $conn->prepare($rating_query);
    $stmt->bind_param("i", $salon_id);
    $stmt->execute();
    $dashboard_data['rating'] = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Reel performance
    $reels_query = "SELECT
        r.id,
        r.title,
        r.views,
        r.likes,
        r.created_at,
        COUNT(DISTINCT rc.id) as comments,
        COUNT(DISTINCT rs.id) as shares,
        COUNT(DISTINCT rsv.id) as saves
        FROM reels r
        LEFT JOIN reel_comments rc ON rc.reel_id = r.id
        LEFT JOIN reel_shares rs ON rs.reel_id = r.id
        LEFT JOIN reel_saves rsv ON rsv.reel_id = r.id
        WHERE r.salon_id = ?
        GROUP BY r.id
        ORDER BY r.created_at DESC";
    $stmt = $conn->prepare($reels_query);
    $stmt->bind_param("i", $salon_id);
    $stmt->execute();
    $dashboard_data['reels'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $reel_totals_query = "SELECT
        COUNT(*) as total_reels,
        COALESCE(SUM(r.views), 0) as total_views,
        COALESCE(SUM(r.likes), 0) as total_likes,
        COALESCE(SUM((SELECT COUNT(*) FROM reel_comments rc WHERE rc.reel_id = r.id)), 0) as total_comments,
        COALESCE(SUM((SELECT COUNT(*) FROM reel_shares rs WHERE rs.reel_id = r.id)), 0) as total_shares,
        COALESCE(SUM((SELECT COUNT(*) FROM reel_saves rsv WHERE rsv.reel_id = r.id)), 0) as total_saves
        FROM reels r
        WHERE r.salon_id = ?";
    $stmt = $conn->prepare($reel_totals_query);
    $stmt->bind_param("i", $salon_id);
    $stmt->execute();
    $dashboard_data['reel_totals'] = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Monthly appointment data for graph
    $monthly_query = "SELECT 
        MONTH(appointment_date) as month,
        COUNT(*) as count
        FROM appointments 
        WHERE salon_id = ? AND YEAR(appointment_date) = YEAR(CURDATE())
        GROUP BY MONTH(appointment_date)
        ORDER BY MONTH(appointment_date)";
    $stmt = $conn->prepare($monthly_query);
    $stmt->bind_param("i", $salon_id);
    $stmt->execute();
    $monthly_result = $stmt->get_result();
    $monthly_data = array_fill(1, 12, 0); // Initialize all months with 0
    while ($row = $monthly_result->fetch_assoc()) {
        $monthly_data[$row['month']] = $row['count'];
    }
    $stmt->close();
    $dashboard_data['monthly_appointments'] = $monthly_data;
}

$message = get_message();

// Handle AJAX status update requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    header('Content-Type: application/json');
    
    $appointment_id = $_POST['appointment_id'] ?? 0;
    $new_status = $_POST['status'] ?? '';
    
    // Validate inputs
    if (!$appointment_id || !in_array($new_status, ['pending', 'confirmed', 'completed', 'cancelled'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }
    
    // Verify appointment belongs to this salon
    $verify_query = "SELECT id FROM appointments WHERE id = ? AND salon_id = ?";
    $stmt = $conn->prepare($verify_query);
    $stmt->bind_param("ii", $appointment_id, $salon_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Appointment not found']);
        exit;
    }
    
    // Update appointment status
    $update_query = "UPDATE appointments SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("si", $new_status, $appointment_id);
    
    if ($stmt->execute()) {
        // Recalculate stats
        $count_query = "SELECT 
            COUNT(*) as total,
            SUM(status = 'pending') as pending,
            SUM(status = 'confirmed') as confirmed,
            SUM(DATE(appointment_date) = CURDATE()) as today
            FROM appointments WHERE salon_id = ?";
        $stmt = $conn->prepare($count_query);
        $stmt->bind_param("i", $salon_id);
        $stmt->execute();
        $new_counts = $stmt->get_result()->fetch_assoc();
        
        echo json_encode([
            'success' => true,
            'message' => 'Status updated successfully',
            'stats' => [
                'total' => $new_counts['total'],
                'pending' => $new_counts['pending'],
                'confirmed' => $new_counts['confirmed'],
                'today' => $new_counts['today']
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    
    exit;
}

// Helper: today's count
$today_count   = $dashboard_data['counts']['today']     ?? 0;
$pending_count = $dashboard_data['counts']['pending']   ?? 0;
$total_reviews = $dashboard_data['rating']['total_reviews'] ?? 0;
$avg_rating    = number_format($dashboard_data['rating']['avg_rating'] ?? 0, 1);
$total_services = count($dashboard_data['services'] ?? []);
$reel_totals = $dashboard_data['reel_totals'] ?? [
    'total_reels' => 0,
    'total_views' => 0,
    'total_likes' => 0,
    'total_comments' => 0,
    'total_shares' => 0,
    'total_saves' => 0
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard — Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Owner Dashboard Pinterest-style Additions */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .dashboard-header h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #8B008B;
        }
        
        .dashboard-header p {
            color: #666;
            font-size: 14px;
        }
        
        .dashboard-actions {
            display: flex;
            gap: 12px;
        }
        
        .dashboard-btn {
            padding: 10px 20px;
            border-radius: 25px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid #FFC0CB;
            background: white;
            color: #333;
        }
        
        .dashboard-btn:hover {
            border-color: #8B008B;
            background-color: #FFE4E1;
        }
        
        .dashboard-btn.primary {
            background: linear-gradient(135deg, #FF1493 0%, #8B008B 100%);
            color: white;
            border-color: #8B008B;
        }
        
        .dashboard-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 20, 147, 0.3);
        }
        
        /* Pinterest-style KPI Cards */
        .kpi-masonry {
            column-count: 4;
            column-gap: 16px;
            margin-bottom: 30px;
        }
        
        @media (max-width: 1400px) {
            .kpi-masonry { column-count: 3; }
        }
        
        @media (max-width: 1100px) {
            .kpi-masonry { column-count: 2; }
        }
        
        @media (max-width: 600px) {
            .kpi-masonry { column-count: 1; }
        }
        
        .kpi-pin-card {
            break-inside: avoid;
            margin-bottom: 16px;
            border-radius: 15px;
            overflow: hidden;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }
        
        .kpi-pin-card:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 25px rgba(139, 0, 139, 0.2);
        }
        
        .kpi-pin-content {
            padding: 20px;
            background: linear-gradient(135deg, #FFE4E1 0%, #FFB6C1 100%);
        }
        
        .kpi-pin-value {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            font-weight: bold;
            color: #8B008B;
            margin-bottom: 8px;
        }
        
        .kpi-pin-label {
            font-size: 14px;
            color: #333;
            margin-bottom: 4px;
        }
        
        .kpi-pin-sub {
            font-size: 12px;
            color: #666;
        }
        
        /* Pinterest-style Content Cards */
        .content-masonry {
            column-count: 3;
            column-gap: 16px;
        }
        
        @media (max-width: 1200px) {
            .content-masonry { column-count: 2; }
        }
        
        @media (max-width: 700px) {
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
        
        .pin-card-header .card-link {
            color: white;
            text-decoration: none;
            font-size: 12px;
            opacity: 0.9;
        }
        
        .pin-card-header .card-link:hover {
            text-decoration: underline;
        }
        
        .pin-card-body {
            padding: 20px;
        }
        
        /* Status badges for Pinterest style */
        .pin-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .pin-badge:hover {
            transform: scale(1.05);
        }
        
        .pin-badge::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            flex-shrink: 0;
        }
        
        .pin-badge-pending   { background: #FEF5E4; color: #B07010; }
        .pin-badge-confirmed { background: #EAF7EE; color: #3D8B5E; }
        .pin-badge-completed { background: #EAF0FE; color: #4070C9; }
        .pin-badge-cancelled { background: #FEE8E8; color: #C96E6E; }
        
        /* Appointment items in Pinterest style */
        .pin-appointment-item {
            padding: 12px;
            background: #FAFAF8;
            border-radius: 10px;
            margin-bottom: 10px;
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }
        
        .pin-appointment-item:hover {
            background: #FFE4E1;
            border-color: #8B008B;
            transform: translateY(-2px);
        }
        
        /* Review items in Pinterest style */
        .pin-review-item {
            padding: 12px 0;
            border-bottom: 1px solid #F8F6F2;
        }
        
        .pin-review-item:last-child {
            border-bottom: none;
        }
        
        .pin-review-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
        }
        
        .pin-review-name {
            font-size: 14px;
            font-weight: 500;
            color: #8B008B;
        }
        
        .pin-stars {
            color: #C9A96E;
            font-size: 14px;
            letter-spacing: 1px;
        }
        
        .pin-review-text {
            font-size: 13px;
            color: #666;
            line-height: 1.6;
        }

        .reel-metrics-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 18px;
        }

        .reel-metric {
            background: #FAFAF8;
            border: 1px solid #F4DCE6;
            border-radius: 10px;
            padding: 10px;
            text-align: center;
        }

        .reel-metric strong {
            display: block;
            color: #8B008B;
            font-size: 18px;
            line-height: 1.2;
        }

        .reel-metric span {
            color: #666;
            font-size: 11px;
        }

        .reel-performance-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .reel-performance-row {
            padding: 12px;
            background: #FAFAF8;
            border-radius: 10px;
            border: 1px solid transparent;
        }

        .reel-performance-row:hover {
            background: #FFE4E1;
            border-color: #8B008B;
        }

        .reel-performance-title {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 8px;
        }

        .reel-performance-title strong {
            color: #8B008B;
            font-size: 14px;
        }

        .reel-performance-title span,
        .reel-performance-stats span {
            color: #666;
            font-size: 11px;
        }

        .reel-performance-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        
        /* Empty state */
        .pin-empty-state {
            padding: 30px;
            text-align: center;
            color: #999;
            font-size: 14px;
        }
        
        .pin-empty-state .pin-empty-icon {
            font-size: 40px;
            margin-bottom: 12px;
            opacity: 0.5;
        }
        
        /* Chart container */
        .chart-container {
            height: 200px;
            background: linear-gradient(to top, rgba(201,169,110,0.1), transparent);
            border-radius: 10px;
            padding: 15px;
            position: relative;
        }
        
        /* Status dropdown - adapted for Pinterest style */
        .status-dropdown {
            position: fixed;
            background: white;
            border: 2px solid #FFC0CB;
            border-radius: 15px;
            box-shadow: 0 8px 24px rgba(139, 0, 139, 0.2);
            z-index: 10000;
            min-width: 150px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.2s ease;
        }
        
        .status-dropdown.active {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .status-option {
            padding: 12px 16px;
            font-size: 13px;
            cursor: pointer;
            transition: background 0.2s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 1px solid #F8F6F2;
        }
        
        .status-option:last-child {
            border-bottom: none;
        }
        
        .status-option:hover {
            background: #FFE4E1;
        }
        
        .status-option.selected {
            background: rgba(139, 0, 139, 0.1);
            color: #8B008B;
            font-weight: 500;
        }
        
        .status-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            flex-shrink: 0;
        }
        
        .status-indicator.pending { background: #B07010; }
        .status-indicator.confirmed { background: #3D8B5E; }
        .status-indicator.completed { background: #4070C9; }
        .status-indicator.cancelled { background: #C96E6E; }
        
        /* Loading state */
        .pin-badge.updating {
            pointer-events: none;
            opacity: 0.6;
        }
        
        .pin-badge.updating::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 12px;
            height: 12px;
            margin: -6px 0 0 -6px;
            border: 2px solid currentColor;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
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

        <?php if ($message): ?>
            <div class="flash <?php echo htmlspecialchars($message['type']); ?>">
                <?php echo $message['type'] === 'error' ? '⚠️' : ($message['type'] === 'success' ? '✅' : 'ℹ️'); ?>
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div>
                <h1>Good morning, <?php echo htmlspecialchars($user_name); ?></h1>
                <p><?php echo date('l, F j, Y'); ?></p>
            </div>
            <div class="dashboard-actions">
                <button class="dashboard-btn" onclick="window.location.href='manage-appointments.php'">View Reports</button>
                <button class="dashboard-btn primary" onclick="window.location.href='manage-appointments.php'">+ New Appointment</button>
            </div>
        </div>

        <!-- KPI Cards in Masonry Layout -->
        <div class="kpi-masonry">
            <div class="kpi-pin-card">
                <div class="kpi-pin-content">
                    <div class="kpi-pin-value"><?php echo $dashboard_data['counts']['total'] ?? 0; ?></div>
                    <div class="kpi-pin-label">Total Appointments</div>
                    <div class="kpi-pin-sub">All time bookings</div>
                </div>
            </div>
            <div class="kpi-pin-card">
                <div class="kpi-pin-content">
                    <div class="kpi-pin-value"><?php echo $pending_count; ?></div>
                    <div class="kpi-pin-label">Pending Appointments</div>
                    <div class="kpi-pin-sub">Awaiting confirmation</div>
                </div>
            </div>
            <div class="kpi-pin-card">
                <div class="kpi-pin-content">
                    <div class="kpi-pin-value"><?php echo $today_count; ?></div>
                    <div class="kpi-pin-label">Today's Appointments</div>
                    <div class="kpi-pin-sub">Scheduled for today</div>
                </div>
            </div>
            <div class="kpi-pin-card">
                <div class="kpi-pin-content">
                    <div class="kpi-pin-value"><?php echo $avg_rating; ?></div>
                    <div class="kpi-pin-label">Average Rating</div>
                    <div class="kpi-pin-sub">From <?php echo $total_reviews; ?> reviews</div>
                </div>
            </div>
        </div>

        <!-- Content Cards in Masonry Layout -->
        <div class="content-masonry">
            <!-- Appointment Overview -->
            <div class="content-pin-card">
                <div class="pin-card-header">
                    <h3>Appointment Overview</h3>
                    <select style="padding: 4px 8px; border: 1px solid rgba(255,255,255,0.3); border-radius: 15px; font-size: 12px; background: rgba(255,255,255,0.2); color: white;">
                        <option>This Year</option>
                        <option>Last Year</option>
                    </select>
                </div>
                <div class="pin-card-body">
                    <p style="font-size: 12px; color: #666; margin-bottom: 16px;">Monthly comparison</p>
                    <div class="chart-container" id="appointment-chart">
                        <canvas id="appointmentChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Appointments -->
            <div class="content-pin-card">
                <div class="pin-card-header">
                    <h3>Recent Appointments</h3>
                    <a href="manage-appointments.php" class="card-link">See All</a>
                </div>
                <div class="pin-card-body">
                    <p style="font-size: 12px; color: #666; margin-bottom: 16px;">Latest appointments</p>
                    <?php if (!empty($dashboard_data['appointments'])): ?>
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <?php foreach (array_slice($dashboard_data['appointments'], 0, 3) as $appointment): ?>
                                <div class="pin-appointment-item">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                        <span style="font-weight: 500; color: #8B008B;"><?php echo htmlspecialchars($appointment['customer_name']); ?></span>
                                        <span style="font-size: 12px; color: #999;">#<?php echo $appointment['id']; ?></span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                        <span style="font-size: 13px; color: #666;"><?php echo htmlspecialchars($appointment['service_name']); ?></span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <span style="font-size: 12px; color: #999;">
                                            <?php echo date('M d', strtotime($appointment['appointment_date'])); ?> at <?php echo date('h:i A', strtotime($appointment['appointment_time'])); ?>
                                        </span>
                                        <div class="status-container" style="position: relative;">
                                            <span class="pin-badge pin-badge-<?php echo $appointment['status']; ?> status-badge" 
                                                  data-appointment-id="<?php echo $appointment['id']; ?>" 
                                                  data-current-status="<?php echo $appointment['status']; ?>">
                                                <?php echo ucfirst($appointment['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="pin-empty-state">
                            <div class="pin-empty-icon">📅</div>
                            <p>No appointments yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Reel Performance -->
            <div class="content-pin-card reel-performance-card">
                <div class="pin-card-header">
                    <h3>Reel Performance</h3>
                    <a href="upload-reel.php" class="card-link">Upload</a>
                </div>
                <div class="pin-card-body">
                    <p style="font-size: 12px; color: #666; margin-bottom: 16px;">Views, likes, comments, shares, and saves</p>

                    <div class="reel-metrics-grid">
                        <div class="reel-metric">
                            <strong><?php echo number_format($reel_totals['total_reels'] ?? 0); ?></strong>
                            <span>Reels</span>
                        </div>
                        <div class="reel-metric">
                            <strong><?php echo number_format($reel_totals['total_views'] ?? 0); ?></strong>
                            <span>Views</span>
                        </div>
                        <div class="reel-metric">
                            <strong><?php echo number_format($reel_totals['total_likes'] ?? 0); ?></strong>
                            <span>Likes</span>
                        </div>
                        <div class="reel-metric">
                            <strong><?php echo number_format($reel_totals['total_comments'] ?? 0); ?></strong>
                            <span>Comments</span>
                        </div>
                        <div class="reel-metric">
                            <strong><?php echo number_format($reel_totals['total_shares'] ?? 0); ?></strong>
                            <span>Shares</span>
                        </div>
                        <div class="reel-metric">
                            <strong><?php echo number_format($reel_totals['total_saves'] ?? 0); ?></strong>
                            <span>Saves</span>
                        </div>
                    </div>

                    <?php if (!empty($dashboard_data['reels'])): ?>
                        <div class="reel-performance-list">
                            <?php foreach ($dashboard_data['reels'] as $reel): ?>
                                <div class="reel-performance-row">
                                    <div class="reel-performance-title">
                                        <strong><?php echo htmlspecialchars($reel['title']); ?></strong>
                                        <span><?php echo date('M d, Y', strtotime($reel['created_at'])); ?></span>
                                    </div>
                                    <div class="reel-performance-stats">
                                        <span><?php echo number_format($reel['views'] ?? 0); ?> views</span>
                                        <span><?php echo number_format($reel['likes'] ?? 0); ?> likes</span>
                                        <span><?php echo number_format($reel['comments'] ?? 0); ?> comments</span>
                                        <span><?php echo number_format($reel['shares'] ?? 0); ?> shares</span>
                                        <span><?php echo number_format($reel['saves'] ?? 0); ?> saves</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="pin-empty-state">
                            <div class="pin-empty-icon">🎬</div>
                            <p>No reels posted yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Ratings -->
            <div class="content-pin-card">
                <div class="pin-card-header">
                    <h3>Recent Ratings</h3>
                    <a href="reviews.php" class="card-link">See All</a>
                </div>
                <div class="pin-card-body">
                    <p style="font-size: 12px; color: #666; margin-bottom: 16px;">Latest customer reviews</p>
                    <?php if (!empty($dashboard_data['reviews'])): ?>
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <?php foreach ($dashboard_data['reviews'] as $review): ?>
                                <div class="pin-review-item">
                                    <div class="pin-review-top">
                                        <span class="pin-review-name"><?php echo htmlspecialchars($review['customer_name']); ?></span>
                                        <span class="pin-stars"><?php echo str_repeat('★', $review['rating']); ?><?php echo str_repeat('☆', 5 - $review['rating']); ?></span>
                                    </div>
                                    <div class="pin-review-text"><?php echo htmlspecialchars($review['review_text'] ?? 'No comment provided'); ?></div>
                                    <div style="font-size: 11px; color: #999; margin-top: 4px;">
                                        <?php echo date('M d, Y', strtotime($review['created_at'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="pin-empty-state">
                            <div class="pin-empty-icon">⭐</div>
                            <p>No reviews yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
<script>
    // Pass monthly appointment data to JavaScript
    const monthlyAppointments = <?php echo json_encode($dashboard_data['monthly_appointments'] ?? array_fill(1, 12, 0)); ?>;
</script>
<script>
        // Status change functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize appointment chart
            initAppointmentChart();

            const statusBadges = document.querySelectorAll('.status-badge');
            let currentDropdown = null;

            statusBadges.forEach(badge => {
                badge.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const appointmentId = this.dataset.appointmentId;
                    const currentStatus = this.dataset.currentStatus;
                    
                    // Close any existing dropdown
                    if (currentDropdown && currentDropdown !== this) {
                        closeDropdown(currentDropdown);
                    }
                    
                    // Toggle dropdown for this badge
                    const dropdown = this.nextElementSibling;
                    if (dropdown && dropdown.classList.contains('status-dropdown')) {
                        if (dropdown.classList.contains('active')) {
                            closeDropdown(this);
                        } else {
                            openDropdown(this);
                        }
                    } else {
                        // Create dropdown if it doesn't exist
                        createStatusDropdown(this, appointmentId, currentStatus);
                    }
                });
            });

            // Close dropdowns when clicking outside
            document.addEventListener('click', function() {
                if (currentDropdown) {
                    closeDropdown(currentDropdown);
                }
            });

            function createStatusDropdown(badge, appointmentId, currentStatus) {
                const dropdown = document.createElement('div');
                dropdown.className = 'status-dropdown';
                
                const statuses = ['pending', 'confirmed', 'completed', 'cancelled'];
                const statusLabels = {
                    'pending': 'Pending',
                    'confirmed': 'Confirmed', 
                    'completed': 'Completed',
                    'cancelled': 'Cancelled'
                };
                
                statuses.forEach(status => {
                    const option = document.createElement('div');
                    option.className = 'status-option';
                    if (status === currentStatus) {
                        option.classList.add('selected');
                    }
                    
                    option.innerHTML = `
                        <span class="status-indicator ${status}"></span>
                        <span>${statusLabels[status]}</span>
                    `;
                    
                    option.addEventListener('click', function(e) {
                        e.stopPropagation();
                        if (status !== currentStatus) {
                            updateAppointmentStatus(appointmentId, status, badge);
                        }
                        closeDropdown(badge);
                    });
                    
                    dropdown.appendChild(option);
                });
                
                // Calculate position for fixed dropdown
                const badgeRect = badge.getBoundingClientRect();
                dropdown.style.top = (badgeRect.bottom + 4) + 'px';
                dropdown.style.right = (window.innerWidth - badgeRect.right) + 'px';
                
                document.body.appendChild(dropdown);
                setTimeout(() => openDropdown(badge), 10);
            }

            function openDropdown(badge) {
                // Find the dropdown associated with this badge
                const badgeRect = badge.getBoundingClientRect();
                const dropdowns = document.querySelectorAll('.status-dropdown');
                
                dropdowns.forEach(dropdown => {
                    // Update position in case of scroll/resize
                    dropdown.style.top = (badgeRect.bottom + 4) + 'px';
                    dropdown.style.right = (window.innerWidth - badgeRect.right) + 'px';
                    dropdown.classList.add('active');
                });
                
                currentDropdown = badge;
            }

            function closeDropdown(badge) {
                // Find dropdown in document body (since it's now fixed positioned)
                const dropdowns = document.querySelectorAll('.status-dropdown');
                dropdowns.forEach(dropdown => {
                    if (dropdown.classList.contains('active')) {
                        dropdown.classList.remove('active');
                        setTimeout(() => dropdown.remove(), 200); // Remove after transition
                    }
                });
                currentDropdown = null;
            }

            function updateAppointmentStatus(appointmentId, newStatus, badge) {
                // Add loading state
                badge.classList.add('updating');
                
                // Create form data for AJAX request
                const formData = new FormData();
                formData.append('appointment_id', appointmentId);
                formData.append('status', newStatus);
                formData.append('action', 'update_status');
                
                // Send AJAX request
                fetch('owner-dashboard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update badge appearance
                        badge.className = `pin-badge pin-badge-${newStatus} status-badge`;
                        badge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                        badge.dataset.currentStatus = newStatus;
                        
                        // Show success feedback
                        showNotification('Status updated successfully', 'success');
                        
                        // Update dashboard stats if needed
                        updateDashboardStats(data.stats);
                    } else {
                        showNotification('Failed to update status', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error updating status:', error);
                    showNotification('Error updating status', 'error');
                })
                .finally(() => {
                    badge.classList.remove('updating');
                });
            }

            function showNotification(message, type) {
                // Create notification element
                const notification = document.createElement('div');
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    padding: 14px 20px;
                    border-radius: 4px;
                    font-size: 13px;
                    z-index: 10000;
                    opacity: 0;
                    transform: translateX(100%);
                    transition: all 0.3s ease;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                `;
                
                if (type === 'success') {
                    notification.style.background = '#EAF7EE';
                    notification.style.color = '#155724';
                    notification.style.borderLeft = '3px solid #5A9E6F';
                } else {
                    notification.style.background = '#FEE8E8';
                    notification.style.color = '#721c24';
                    notification.style.borderLeft = '3px solid #C96E6E';
                }
                
                notification.textContent = message;
                document.body.appendChild(notification);
                
                // Animate in
                setTimeout(() => {
                    notification.style.opacity = '1';
                    notification.style.transform = 'translateX(0)';
                }, 10);
                
                // Remove after 3 seconds
                setTimeout(() => {
                    notification.style.opacity = '0';
                    notification.style.transform = 'translateX(100%)';
                    setTimeout(() => notification.remove(), 300);
                }, 3000);
            }

            function updateDashboardStats(stats) {
                // Update KPI cards if stats are provided
                if (stats) {
                    // You can update specific stats here if needed
                    console.log('Dashboard stats updated:', stats);
                }
            }

            function initAppointmentChart() {
                console.log('Initializing appointment chart with Chart.js...');
                console.log('monthlyAppointments data:', monthlyAppointments);

                const ctx = document.getElementById('appointmentChart');
                if (!ctx) {
                    console.log('Chart canvas not found');
                    return;
                }

                // Convert object to array of values
                const monthlyValues = Object.values(monthlyAppointments);
                console.log('Monthly values:', monthlyValues);

                const chartData = {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                    datasets: [{
                        label: 'Appointments',
                        data: monthlyValues,
                        borderColor: '#C9A96E',
                        backgroundColor: 'rgba(201, 169, 110, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#C9A96E',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }]
                };

                const chartConfig = {
                    type: 'line',
                    data: chartData,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                backgroundColor: '#1A1410',
                                titleColor: '#C9A96E',
                                bodyColor: '#fff',
                                padding: 12,
                                cornerRadius: 4,
                                displayColors: false
                            }
                        },
                        scales: {
                            x: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    color: '#6B6460',
                                    font: {
                                        size: 10
                                    }
                                }
                            },
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(201, 169, 110, 0.1)'
                                },
                                ticks: {
                                    color: '#6B6460',
                                    font: {
                                        size: 10
                                    }
                                }
                            }
                        }
                    }
                };

                new Chart(ctx, chartConfig);
            }
        });

        // Add keyboard support for status badges
        document.addEventListener('keydown', function(e) {
            if (e.target.classList.contains('status-badge')) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    e.target.click();
                }
            }
        });
    </script>
</body>
</html>
