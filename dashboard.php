<?php
require_once 'config.php';

// Check if user is logged in
if (!is_logged_in()) {
    display_message('error', 'Please sign in to access your dashboard.');
    redirect('signin.php');
}

// Get user type
$user_type = $_SESSION['user_type'];

// Redirect to appropriate dashboard based on user type
switch ($user_type) {
    case 'customer':
        redirect('customer-dashboard.php');
        break;
    case 'salon_owner':
        redirect('salon-dashboard.php');
        break;
    case 'admin':
        // Admin stays on the original dashboard
        break;
    default:
        display_message('error', 'Invalid user type.');
        redirect('signin.php');
        break;
}

// Get user information
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];

// Get dashboard data for admin
$dashboard_data = [];

if ($user_type === 'admin') {
    // Get system statistics
    $stats_query = "SELECT 
                    (SELECT COUNT(*) FROM users WHERE user_type = 'customer') as total_customers,
                    (SELECT COUNT(*) FROM users WHERE user_type = 'salon_owner') as total_salon_owners,
                    (SELECT COUNT(*) FROM salons WHERE is_active = 1) as total_salons,
                    (SELECT COUNT(*) FROM appointments) as total_appointments,
                    (SELECT COUNT(*) FROM appointments WHERE status = 'pending') as pending_appointments";
    $result = $conn->query($stats_query);
    $dashboard_data['stats'] = $result->fetch_assoc();
    
    // Get recent registrations
    $recent_users_query = "SELECT id, fullname, email, user_type, created_at 
                          FROM users 
                          ORDER BY created_at DESC 
                          LIMIT 5";
    $dashboard_data['recent_users'] = $conn->query($recent_users_query)->fetch_all(MYSQLI_ASSOC);
    
    // Get pending appointments
    $pending_appointments_query = "SELECT a.*, u.fullname as customer_name, s.salon_name 
                                  FROM appointments a 
                                  JOIN users u ON a.customer_id = u.id 
                                  JOIN salons s ON a.salon_id = s.id 
                                  WHERE a.status = 'pending' 
                                  ORDER BY a.created_at DESC 
                                  LIMIT 5";
    $dashboard_data['pending_appointments'] = $conn->query($pending_appointments_query)->fetch_all(MYSQLI_ASSOC);
}

$message = get_message();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .dashboard-header {
            background-color: #FFE4E1;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .dashboard-header h1 {
            color: #8B008B;
            margin-bottom: 10px;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .dashboard-card {
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .dashboard-card h3 {
            color: #8B008B;
            margin-bottom: 15px;
        }
        
        .stat-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .stat-item:last-child {
            border-bottom: none;
        }
        
        .stat-number {
            font-weight: bold;
            color: #FF69B4;
        }
        
        .appointment-item, .review-item {
            padding: 15px;
            border: 1px solid #eee;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        
        .appointment-item h4, .review-item h4 {
            color: #8B008B;
            margin-bottom: 5px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-pending { background-color: #fff3cd; color: #856404; }
        .status-confirmed { background-color: #d4edda; color: #155724; }
        .status-completed { background-color: #d1ecf1; color: #0c5460; }
        .status-cancelled { background-color: #f8d7da; color: #721c24; }
        
        .rating {
            color: #FFD700;
        }
        
        .action-buttons {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn-action {
            background-color: #FF69B4;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-action:hover {
            background-color: #FF1493;
        }
    </style>
</head>
<body>
    <?php require_once 'admin-pinterest-sidebar.php'; ?>

    <main class="main-content">
        <div class="dashboard-container">
        <?php if ($message): ?>
            <div class="message <?php echo $message['type']; ?>" style="background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : ($message['type'] === 'success' ? '#d4edda' : '#d1ecf1'); ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : ($message['type'] === 'success' ? '#155724' : '#0c5460'); ?>; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <div class="dashboard-header">
            <h1>Welcome back, <?php echo htmlspecialchars($user_name); ?>!</h1>
            <p>Admin Dashboard</p>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h3>System Statistics</h3>
                <div class="stat-item">
                    <span>Total Customers</span>
                    <span class="stat-number"><?php echo $dashboard_data['stats']['total_customers'] ?? 0; ?></span>
                </div>
                <div class="stat-item">
                    <span>Total Salon Owners</span>
                    <span class="stat-number"><?php echo $dashboard_data['stats']['total_salon_owners'] ?? 0; ?></span>
                </div>
                <div class="stat-item">
                    <span>Total Salons</span>
                    <span class="stat-number"><?php echo $dashboard_data['stats']['total_salons'] ?? 0; ?></span>
                </div>
                <div class="stat-item">
                    <span>Total Appointments</span>
                    <span class="stat-number"><?php echo $dashboard_data['stats']['total_appointments'] ?? 0; ?></span>
                </div>
                <div class="stat-item">
                    <span>Pending Appointments</span>
                    <span class="stat-number"><?php echo $dashboard_data['stats']['pending_appointments'] ?? 0; ?></span>
                </div>
            </div>

            <div class="dashboard-card">
                <h3>Recent Registrations</h3>
                <?php if (!empty($dashboard_data['recent_users'])): ?>
                    <?php foreach ($dashboard_data['recent_users'] as $user): ?>
                        <div class="stat-item">
                            <span><?php echo htmlspecialchars($user['fullname']); ?></span>
                            <span><?php echo ucfirst($user['user_type']); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No recent registrations.</p>
                <?php endif; ?>
            </div>

            <div class="dashboard-card">
                <h3>Pending Appointments</h3>
                <?php if (!empty($dashboard_data['pending_appointments'])): ?>
                    <?php foreach ($dashboard_data['pending_appointments'] as $appointment): ?>
                        <div class="appointment-item">
                            <h4><?php echo htmlspecialchars($appointment['customer_name']); ?></h4>
                            <p><?php echo htmlspecialchars($appointment['salon_name']); ?></p>
                            <p><?php echo date('M d, Y', strtotime($appointment['appointment_date'])); ?> at <?php echo date('h:i A', strtotime($appointment['appointment_time'])); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No pending appointments.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="action-buttons">
            <a href="manage-users.php" class="btn-action">Manage Users</a>
            <a href="manage-salons.php" class="btn-action">Manage Salons</a>
            <a href="reports.php" class="btn-action">View Reports</a>
        </div>
        </div>
    </main>
</body>
</html>
