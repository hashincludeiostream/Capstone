<?php
require_once 'config.php';

// Check if user is logged in
if (!is_logged_in()) {
    display_message('error', 'Please sign in to manage appointments.');
    redirect('signin.php');
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];
$user_type = $_SESSION['user_type'];

$errors = [];
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $action = sanitize_input($_POST['action'] ?? '');
        $appointment_id = sanitize_input($_POST['appointment_id'] ?? '');
        
        if ($action === 'update_status' && is_salon_owner()) {
            $new_status = sanitize_input($_POST['new_status'] ?? '');
            
            if (empty($appointment_id) || !is_numeric($appointment_id)) {
                $errors[] = 'Invalid appointment ID.';
            }
            
            if (empty($new_status)) {
                $errors[] = 'Please select a status.';
            }

            if (empty($errors)) {
                // Verify salon ownership
                $verify_query = "SELECT a.id FROM appointments a 
                               JOIN salons s ON a.salon_id = s.id 
                               WHERE a.id = ? AND s.owner_id = ?";
                $stmt = $conn->prepare($verify_query);
                $stmt->bind_param("ii", $appointment_id, $user_id);
                $stmt->execute();
                
                if ($stmt->get_result()->num_rows > 0) {
                    $update_query = "UPDATE appointments SET status = ? WHERE id = ?";
                    $stmt = $conn->prepare($update_query);
                    $stmt->bind_param("si", $new_status, $appointment_id);
                    
                    if ($stmt->execute()) {
                        $success = 'Appointment status updated successfully!';
                    } else {
                        $errors[] = 'Failed to update appointment status.';
                    }
                    $stmt->close();
                } else {
                    $errors[] = 'Appointment not found or access denied.';
                }
            }
            
        } elseif ($action === 'cancel_appointment' && is_customer()) {
            if (empty($appointment_id) || !is_numeric($appointment_id)) {
                $errors[] = 'Invalid appointment ID.';
            }

            if (empty($errors)) {
                // Verify customer ownership
                $verify_query = "SELECT id, appointment_date FROM appointments WHERE id = ? AND customer_id = ?";
                $stmt = $conn->prepare($verify_query);
                $stmt->bind_param("ii", $appointment_id, $user_id);
                $stmt->execute();
                $appointment = $stmt->get_result()->fetch_assoc();
                
                if ($appointment) {
                    // Check if appointment is at least 24 hours away
                    $appointment_date = new DateTime($appointment['appointment_date']);
                    $now = new DateTime();
                    $interval = $now->diff($appointment_date);
                    
                    if ($interval->days < 1) {
                        $errors[] = 'Appointments can only be cancelled at least 24 hours in advance.';
                    } else {
                        $update_query = "UPDATE appointments SET status = 'cancelled' WHERE id = ?";
                        $stmt = $conn->prepare($update_query);
                        $stmt->bind_param("i", $appointment_id);
                        
                        if ($stmt->execute()) {
                            $success = 'Appointment cancelled successfully!';
                        } else {
                            $errors[] = 'Failed to cancel appointment.';
                        }
                        $stmt->close();
                    }
                } else {
                    $errors[] = 'Appointment not found or access denied.';
                }
            }
        }
    }
}

// Get appointments based on user type
if (is_customer()) {
    $query = "SELECT a.*, s.salon_name, ser.service_name, ser.price 
              FROM appointments a 
              JOIN salons s ON a.salon_id = s.id 
              JOIN services ser ON a.service_id = ser.id 
              WHERE a.customer_id = ? 
              ORDER BY a.appointment_date DESC, a.appointment_time DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $appointments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
} elseif (is_salon_owner()) {
    // Get salon ID first
    $salon_query = "SELECT id FROM salons WHERE owner_id = ?";
    $stmt = $conn->prepare($salon_query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $salon = $stmt->get_result()->fetch_assoc();
    
    if ($salon) {
        $salon_id = $salon['id'];
        $query = "SELECT a.*, u.fullname as customer_name, ser.service_name, ser.price 
                  FROM appointments a 
                  JOIN users u ON a.customer_id = u.id 
                  JOIN services ser ON a.service_id = ser.id 
                  WHERE a.salon_id = ? 
                  ORDER BY a.appointment_date DESC, a.appointment_time DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $salon_id);
        $stmt->execute();
        $appointments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $appointments = [];
    }
} else {
    $appointments = [];
}

// Calculate pending count for badge (only for salon owners)
$pending_count = 0;
if (is_salon_owner() && !empty($appointments)) {
    $pending_count = count(array_filter($appointments, function($apt) {
        return $apt['status'] === 'pending';
    }));
}

$message = get_message();
$csrf_token = generate_csrf_token();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments — Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Appointments Pinterest-style Additions */
        .appointments-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .appointments-header h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #8B008B;
        }
        
        .appointments-header p {
            color: #666;
            font-size: 14px;
        }
        
        .appointments-actions {
            display: flex;
            gap: 12px;
        }
        
        .appointments-btn {
            padding: 10px 20px;
            border-radius: 25px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid #FFC0CB;
            background: white;
            color: #333;
        }
        
        .appointments-btn:hover {
            border-color: #8B008B;
            background-color: #FFE4E1;
        }
        
        .appointments-btn.primary {
            background: linear-gradient(135deg, #FF1493 0%, #8B008B 100%);
            color: white;
            border-color: #8B008B;
        }
        
        .appointments-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 20, 147, 0.3);
        }
        
        /* Filter tabs in Pinterest style */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            overflow-x: auto;
            padding-bottom: 10px;
        }
        
        .filter-tab {
            padding: 10px 20px;
            border-radius: 25px;
            border: 2px solid #FFC0CB;
            background: white;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.3s;
            font-size: 14px;
            color: #333;
        }
        
        .filter-tab:hover {
            border-color: #8B008B;
            background-color: #FFE4E1;
        }
        
        .filter-tab.active {
            background: linear-gradient(135deg, #8B008B 0%, #FF1493 100%);
            color: white;
            border-color: #8B008B;
        }
        
        /* Pinterest-style appointment cards */
        .appointments-masonry {
            column-count: 3;
            column-gap: 16px;
        }
        
        @media (max-width: 1200px) {
            .appointments-masonry { column-count: 2; }
        }
        
        @media (max-width: 700px) {
            .appointments-masonry { column-count: 1; }
        }
        
        .appointment-pin-card {
            break-inside: avoid;
            margin-bottom: 16px;
            border-radius: 15px;
            overflow: hidden;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .appointment-pin-card:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 25px rgba(139, 0, 139, 0.2);
        }
        
        .appointment-pin-header {
            padding: 15px 20px;
            background: linear-gradient(135deg, #8B008B 0%, #FF1493 100%);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .appointment-pin-header h3 {
            font-size: 16px;
            font-weight: 600;
            margin: 0;
        }
        
        .pin-status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .pin-status-pending {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }
        
        .pin-status-confirmed {
            background: rgba(46, 204, 113, 0.3);
            color: white;
        }
        
        .pin-status-completed {
            background: rgba(52, 152, 219, 0.3);
            color: white;
        }
        
        .pin-status-cancelled {
            background: rgba(231, 76, 60, 0.3);
            color: white;
        }
        
        .appointment-pin-body {
            padding: 20px;
        }
        
        .appointment-detail-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
            font-size: 13px;
            color: #666;
        }
        
        .appointment-detail-row strong {
            color: #8B008B;
            font-weight: 500;
        }
        
        .appointment-pin-actions {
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
        
        .pin-action-btn.confirm {
            background: #2ecc71;
            color: white;
        }
        
        .pin-action-btn.complete {
            background: #3498db;
            color: white;
        }
        
        .pin-action-btn.cancel {
            background: #e74c3c;
            color: white;
        }
        
        .pin-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .no-appointments {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .no-appointments h3 {
            font-size: 24px;
            color: #8B008B;
            margin-bottom: 15px;
        }
        
        .no-appointments .no-appointments-icon {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <?php 
    if (is_salon_owner()) {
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
        
        <?php if (!empty($errors)): ?>
            <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <!-- Appointments Header -->
        <div class="appointments-header">
            <div>
                <h1><?php echo is_customer() ? 'My Appointments' : 'Manage Appointments'; ?></h1>
                <p><?php echo is_customer() ? 'View and manage your upcoming appointments' : 'Manage appointment requests from customers'; ?></p>
            </div>
            <div class="appointments-actions">
                <?php if (is_customer()): ?>
                    <button class="appointments-btn" onclick="window.location.href='salons.php'">Browse Salons</button>
                <?php else: ?>
                    <button class="appointments-btn" onclick="window.location.href='manage-services.php'">Manage Services</button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <button class="filter-tab active" onclick="filterAppointments('all')">All</button>
            <button class="filter-tab" onclick="filterAppointments('pending')">Pending</button>
            <button class="filter-tab" onclick="filterAppointments('confirmed')">Confirmed</button>
            <button class="filter-tab" onclick="filterAppointments('completed')">Completed</button>
            <button class="filter-tab" onclick="filterAppointments('cancelled')">Cancelled</button>
        </div>

        <?php if (!empty($appointments)): ?>
            <div class="appointments-masonry">
                <?php foreach ($appointments as $appointment): ?>
                    <div class="appointment-pin-card" data-status="<?php echo $appointment['status']; ?>">
                        <div class="appointment-pin-header">
                            <h3>
                                <?php 
                                if (is_customer()) {
                                    echo htmlspecialchars($appointment['salon_name']);
                                } else {
                                    echo htmlspecialchars($appointment['customer_name']);
                                }
                                ?>
                            </h3>
                            <span class="pin-status-badge pin-status-<?php echo $appointment['status']; ?>">
                                <?php echo ucfirst($appointment['status']); ?>
                            </span>
                        </div>
                        <div class="appointment-pin-body">
                            <div class="appointment-detail-row">
                                <strong>Service:</strong> <?php echo htmlspecialchars($appointment['service_name']); ?>
                            </div>
                            <div class="appointment-detail-row">
                                <strong>Date:</strong> <?php echo date('F j, Y', strtotime($appointment['appointment_date'])); ?>
                            </div>
                            <div class="appointment-detail-row">
                                <strong>Time:</strong> <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                            </div>
                            <div class="appointment-detail-row">
                                <strong>Price:</strong> $<?php echo number_format($appointment['price'], 2); ?>
                            </div>
                            <?php if (is_salon_owner()): ?>
                                <div class="appointment-pin-actions">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                        <select name="new_status" class="status-select" onchange="this.form.submit()">
                                            <option value="pending" <?php echo $appointment['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="confirmed" <?php echo $appointment['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                            <option value="completed" <?php echo $appointment['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="cancelled" <?php echo $appointment['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                    </form>
                                </div>
                            <?php elseif (is_customer() && $appointment['status'] === 'pending'): ?>
                                <div class="appointment-pin-actions">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <input type="hidden" name="action" value="cancel_appointment">
                                        <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                        <button type="submit" class="pin-action-btn cancel">Cancel Appointment</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-appointments">
                <div class="no-appointments-icon">📅</div>
                <h3>No appointments found</h3>
                <p><?php echo is_customer() ? 'You don\'t have any appointments yet.' : 'No appointments to manage.'; ?></p>
            </div>
        <?php endif; ?>
    </main>

<script>
    function filterAppointments(status) {
        // Update active state
        document.querySelectorAll('.filter-tab').forEach(btn => {
            btn.classList.remove('active');
        });
        event.target.classList.add('active');

        // Filter the cards
        if (status === 'all') {
            document.querySelectorAll('.appointment-pin-card').forEach(card => {
                card.style.display = 'block';
            });
        } else {
            document.querySelectorAll('.appointment-pin-card').forEach(card => {
                if (card.dataset.status === status) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
    }
</script>
</body>
</html>
