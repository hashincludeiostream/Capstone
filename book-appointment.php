<?php
require_once 'config.php';

if (!is_logged_in() || !is_customer()) {
    display_message('error', 'Please sign in as a customer to book appointments.');
    redirect('signin.php');
}

$salon_id = sanitize_input($_GET['salon_id'] ?? '');
$service_id = sanitize_input($_GET['service_id'] ?? '');

$errors = [];
$success = '';

$salon = null;
$service = null;

if ($salon_id) {
    $query = "SELECT * FROM salons WHERE id = ? AND is_active = 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $salon_id);
    $stmt->execute();
    $salon = $stmt->get_result()->fetch_assoc();
}

if ($service_id) {
    $query = "SELECT ser.*, s.salon_name FROM services ser JOIN salons s ON ser.salon_id = s.id WHERE ser.id = ? AND ser.is_active = 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $service_id);
    $stmt->execute();
    $service = $stmt->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $appointment_salon_id = sanitize_input($_POST['salon_id'] ?? '');
        $appointment_service_id = sanitize_input($_POST['service_id'] ?? '');
        $appointment_date = sanitize_input($_POST['appointment_date'] ?? '');
        $appointment_time = sanitize_input($_POST['appointment_time'] ?? '');
        $staff_id = sanitize_input($_POST['staff_id'] ?? '');
        $notes = sanitize_input($_POST['notes'] ?? '');
        $customer_name = sanitize_input($_POST['customer_name'] ?? '');
        $customer_phone = sanitize_input($_POST['customer_phone'] ?? '');
        $customer_email = sanitize_input($_POST['customer_email'] ?? '');

        if (empty($appointment_salon_id) || !is_numeric($appointment_salon_id)) $errors[] = 'Please select a salon.';
        if (empty($appointment_service_id) || !is_numeric($appointment_service_id)) $errors[] = 'Please select a service.';
        if (empty($appointment_date)) $errors[] = 'Appointment date is required.';
        elseif (strtotime($appointment_date) < strtotime(date('Y-m-d'))) $errors[] = 'Appointment date cannot be in the past.';
        if (empty($appointment_time)) $errors[] = 'Appointment time is required.';
        if (empty($customer_name)) $errors[] = 'Your name is required.';
        if (empty($customer_phone)) $errors[] = 'Phone number is required.';

        if (empty($errors)) {
            $day_of_week = date('l', strtotime($appointment_date));
            $hours_query = "SELECT * FROM working_hours WHERE salon_id = ? AND day_of_week = ? AND is_closed = 0";
            $stmt = $conn->prepare($hours_query);
            $stmt->bind_param("is", $appointment_salon_id, $day_of_week);
            $stmt->execute();
            $working_hours = $stmt->get_result()->fetch_assoc();

            if (!$working_hours) {
                $errors[] = 'The salon is closed on ' . $day_of_week . '.';
            } else {
                $appointment_time_obj = new DateTime($appointment_time);
                $opening_time = new DateTime($working_hours['opening_time']);
                $closing_time = new DateTime($working_hours['closing_time']);
                if ($appointment_time_obj < $opening_time || $appointment_time_obj > $closing_time) {
                    $errors[] = 'The selected time is outside working hours (' . $opening_time->format('h:i A') . ' - ' . $closing_time->format('h:i A') . ').';
                }
            }
        }

        if (empty($errors)) {
            $check_query = "SELECT id FROM appointments WHERE salon_id = ? AND appointment_date = ? AND appointment_time = ? AND status IN ('pending', 'confirmed')";
            $stmt = $conn->prepare($check_query);
            $stmt->bind_param("iss", $appointment_salon_id, $appointment_date, $appointment_time);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            if ($existing) $errors[] = 'This time slot is already booked. Please choose a different time.';
        }

        if (empty($errors)) {
            $customer_id = $_SESSION['user_id'];
            // Convert staff_id to NULL if "Any Available" (0) is selected
            if ($staff_id == 0) {
                $staff_id_for_db = null;
                $insert_query = "INSERT INTO appointments (customer_id, salon_id, service_id, staff_id, appointment_date, appointment_time, notes, status) VALUES (?, ?, ?, NULL, ?, ?, ?, 'pending')";
                $stmt = $conn->prepare($insert_query);
                $stmt->bind_param("iiisss", $customer_id, $appointment_salon_id, $appointment_service_id, $appointment_date, $appointment_time, $notes);
            } else {
                // Verify that the technician exists and belongs to the selected salon
                $tech_check_query = "SELECT id FROM technicians WHERE id = ? AND salon_id = ? AND is_active = 1";
                $tech_stmt = $conn->prepare($tech_check_query);
                $tech_stmt->bind_param("ii", $staff_id, $appointment_salon_id);
                $tech_stmt->execute();
                $tech_result = $tech_stmt->get_result();
                
                if ($tech_result->num_rows === 0) {
                    $errors[] = 'Selected technician is not available. Please choose a different technician or select "Any Available".';
                    $tech_stmt->close();
                } else {
                    $staff_id_for_db = $staff_id;
                    $insert_query = "INSERT INTO appointments (customer_id, salon_id, service_id, staff_id, appointment_date, appointment_time, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
                    $stmt = $conn->prepare($insert_query);
                    $stmt->bind_param("iiissss", $customer_id, $appointment_salon_id, $appointment_service_id, $staff_id_for_db, $appointment_date, $appointment_time, $notes);
                    $tech_stmt->close();
                }
            }
            if (empty($errors) && isset($stmt) && $stmt->execute()) {
                $success = 'Appointment booked successfully! The salon will confirm your booking soon.';
                $_POST = [];
                header("refresh:3;url=dashboard.php");
            } elseif (empty($errors)) {
                $errors[] = 'Failed to book appointment. Please try again.';
            }
            if (isset($stmt)) {
                $stmt->close();
            }
        }
    }
}

$salons_query = "SELECT id, salon_name FROM salons WHERE is_active = 1 ORDER BY salon_name";
$salons_result = $conn->query($salons_query);

$message = get_message();
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - Nail Glam Hub</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --pink: #E91E8C;
            --pink-dark: #C2166E;
            --pink-light: #FDEEF6;
            --pink-mid: #F7C8E8;
            --rose: #FF6BAE;
            --magenta: #9B1060;
            --text: #2D1A28;
            --muted: #8B6880;
            --border: #EAC8DC;
            --white: #FFFFFF;
            --bg: #FDF5FA;
            --step-done: #E91E8C;
            --step-active: #E91E8C;
            --step-inactive: #D9B8CE;
            --radius: 16px;
            --shadow: 0 8px 32px rgba(233,30,140,0.12);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ── HEADER (matching customer-dashboard.php) ── */
        header { 
            background: #fff; 
            border-bottom: 1px solid var(--border); 
            padding: 0 40px; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header-container { 
            display: flex; 
            align-items: center; 
            justify-content: space-between; 
            height: 70px; 
            max-width: 1200px;
            margin: 0 auto;
        }
        .logo-section { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
        }
        .logo {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .logo-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .site-title { 
            font-family: 'Playfair Display', serif; 
            font-size: 24px; 
            font-weight: 700; 
            color: #8B008B; 
            margin: 0;
        }
        nav ul { 
            list-style: none; 
            display: flex; 
            gap: 25px; 
            margin: 0;
            padding: 0;
        }
        nav ul li a { 
            text-decoration: none; 
            color: #666; 
            font-size: 14px; 
            font-weight: 500; 
            transition: color .2s; 
            padding: 8px 0;
        }
        nav ul li a:hover { 
            color: #8B008B; 
        }
        nav ul li a[href="customer-dashboard.php"],
        nav ul li a[href="book-appointment.php"] {
            color: #8B008B;
            font-weight: 600;
        }

        /* ── PAGE LAYOUT ── */
        .page-wrap {
            max-width: 780px;
            margin: 48px auto;
            padding: 0 20px 80px;
        }

        .page-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 38px;
            font-weight: 700;
            color: var(--magenta);
            text-align: center;
            margin-bottom: 6px;
        }
        .page-subtitle {
            text-align: center;
            color: var(--muted);
            font-size: 15px;
            margin-bottom: 40px;
        }

        /* ── STEPPER ── */
        .stepper {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 40px;
            gap: 0;
        }
        .step-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            flex: 1;
            max-width: 120px;
        }
        .step-item:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 20px;
            left: calc(50% + 20px);
            width: calc(100% - 40px);
            height: 2px;
            background: var(--step-inactive);
            transition: background .4s;
        }
        .step-item.done:not(:last-child)::after,
        .step-item.active:not(:last-child)::after {
            background: var(--pink);
        }
        .step-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--step-inactive);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 700;
            transition: background .3s, transform .3s;
            position: relative;
            z-index: 1;
        }
        .step-item.done .step-circle {
            background: var(--pink);
        }
        .step-item.active .step-circle {
            background: var(--pink);
            transform: scale(1.15);
            box-shadow: 0 0 0 5px rgba(233,30,140,0.18);
        }
        .step-label {
            font-size: 11px;
            margin-top: 7px;
            color: var(--muted);
            font-weight: 500;
            text-align: center;
            white-space: nowrap;
        }
        .step-item.active .step-label,
        .step-item.done .step-label {
            color: var(--pink);
        }
        .checkmark { font-size: 16px; }

        /* ── CARD ── */
        .card {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 40px 44px;
        }

        .step-panel { display: none; }
        .step-panel.active { display: block; animation: fadeSlide .35s ease; }

        @keyframes fadeSlide {
            from { opacity: 0; transform: translateX(24px); }
            to   { opacity: 1; transform: translateX(0); }
        }

        .panel-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 26px;
            font-weight: 700;
            color: var(--magenta);
            margin-bottom: 6px;
        }
        .panel-desc {
            color: var(--muted);
            font-size: 14px;
            margin-bottom: 28px;
        }

        /* ── FORM ELEMENTS ── */
        .form-group { margin-bottom: 22px; }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: var(--magenta);
            margin-bottom: 7px;
            letter-spacing: .3px;
        }
        .form-group select,
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-size: 15px;
            font-family: 'DM Sans', sans-serif;
            color: var(--text);
            background: #FDFAFC;
            transition: border-color .2s, box-shadow .2s;
            outline: none;
        }
        .form-group select:focus,
        .form-group input:focus,
        .form-group textarea:focus {
            border-color: var(--pink);
            box-shadow: 0 0 0 3px rgba(233,30,140,0.1);
        }
        .form-group textarea { min-height: 100px; resize: vertical; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

        /* ── SERVICE CARDS ── */
        .service-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 10px;
        }
        .service-card {
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 18px 16px;
            cursor: pointer;
            transition: border-color .2s, background .2s, transform .15s;
            position: relative;
        }
        .service-card:hover { border-color: var(--rose); background: var(--pink-light); transform: translateY(-2px); }
        .service-card.selected { border-color: var(--pink); background: var(--pink-light); }
        .service-card.selected::after {
            content: '✓';
            position: absolute;
            top: 10px; right: 12px;
            width: 22px; height: 22px;
            background: var(--pink);
            color: #fff;
            border-radius: 50%;
            font-size: 12px;
            display: flex; align-items: center; justify-content: center;
        }
        .service-card input[type="checkbox"] { display: none; }
        .service-name { font-weight: 600; font-size: 14px; color: var(--text); margin-bottom: 4px; }
        .service-meta { display: flex; justify-content: space-between; align-items: center; margin-top: 8px; }
        .service-price { color: var(--pink); font-weight: 700; font-size: 16px; }
        .service-dur { font-size: 12px; color: var(--muted); }

        /* ── STAFF CARDS ── */
        .staff-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-bottom: 10px;
        }
        .staff-card {
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 18px 12px;
            text-align: center;
            cursor: pointer;
            transition: border-color .2s, background .2s, transform .15s;
            position: relative;
        }
        .staff-card:hover { border-color: var(--rose); background: var(--pink-light); }
        .staff-card.selected { border-color: var(--pink); background: var(--pink-light); }
        .staff-card.selected::after {
            content: '✓';
            position: absolute;
            top: 8px; right: 10px;
            width: 20px; height: 20px;
            background: var(--pink);
            color: #fff;
            border-radius: 50%;
            font-size: 11px;
            display: flex; align-items: center; justify-content: center;
        }
        .staff-card input[type="radio"] { display: none; }
        .staff-avatar {
            width: 52px; height: 52px;
            border-radius: 50%;
            background: var(--pink-mid);
            margin: 0 auto 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
        }
        .staff-name { font-weight: 600; font-size: 13px; color: var(--text); }
        .staff-title { font-size: 11px; color: var(--muted); margin-top: 3px; }
        .any-staff { grid-column: 1 / -1; }

        /* ── TIME SLOTS ── */
        .time-slots {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
        }
        .time-slot {
            padding: 9px 18px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            color: var(--text);
            background: #fff;
            transition: all .18s;
        }
        .time-slot:hover { border-color: var(--pink); color: var(--pink); background: var(--pink-light); }
        .time-slot.selected { background: var(--pink); color: #fff; border-color: var(--pink); }
        .time-slot.booked { background: #f0f0f0; color: #bbb; cursor: not-allowed; border-color: #e0e0e0; }

        /* ── CONFIRM SUMMARY ── */
        .summary-block {
            background: var(--pink-light);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
        }
        .summary-block h4 {
            font-size: 13px;
            font-weight: 700;
            color: var(--magenta);
            text-transform: uppercase;
            letter-spacing: .8px;
            margin-bottom: 14px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 8px 0;
            border-bottom: 1px solid var(--pink-mid);
            font-size: 14px;
        }
        .summary-row:last-child { border-bottom: none; }
        .summary-row .label { color: var(--muted); }
        .summary-row .value { font-weight: 600; color: var(--text); text-align: right; max-width: 60%; }
        .summary-total {
            background: var(--pink);
            color: #fff;
            border-radius: 10px;
            padding: 14px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 700;
            font-size: 17px;
            margin-top: 12px;
        }

        /* ── BUTTONS ── */
        .btn-row { display: flex; gap: 12px; justify-content: flex-end; margin-top: 32px; }
        .btn {
            padding: 13px 32px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all .2s;
            font-family: 'DM Sans', sans-serif;
        }
        .btn-outline {
            background: transparent;
            border: 2px solid var(--border);
            color: var(--muted);
        }
        .btn-outline:hover { border-color: var(--pink); color: var(--pink); }
        .btn-primary {
            background: var(--pink);
            color: #fff;
            box-shadow: 0 4px 14px rgba(233,30,140,0.3);
        }
        .btn-primary:hover { background: var(--pink-dark); transform: translateY(-1px); }

        /* ── ALERTS ── */
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-error { background: #fdeef2; color: #c0143c; border-left: 4px solid #e91e63; }
        .alert-success { background: #e8f8f0; color: #1a7a4a; border-left: 4px solid #28a745; }

        /* ── SUCCESS STATE ── */
        .success-screen {
            text-align: center;
            padding: 40px 20px;
        }
        .success-icon {
            width: 80px; height: 80px;
            background: linear-gradient(135deg, var(--pink), var(--rose));
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 36px;
            margin: 0 auto 24px;
            animation: popIn .5s cubic-bezier(.17,.67,.35,1.4);
        }
        @keyframes popIn {
            from { transform: scale(0); opacity: 0; }
            to   { transform: scale(1); opacity: 1; }
        }
        .success-screen h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 32px;
            color: var(--magenta);
            margin-bottom: 12px;
        }
        .success-screen p { color: var(--muted); font-size: 15px; }

        @media (max-width: 600px) {
            .card { padding: 28px 20px; }
            .service-grid, .staff-grid { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
            .stepper { gap: 0; }
            .step-label { font-size: 10px; }
        }
    </style>
</head>
<body>

    <?php require_once 'navigation.php'; ?>

<div class="page-wrap">
    <h1 class="page-title">Book an Appointment</h1>
    <p class="page-subtitle">Schedule your nail care service in just a few steps</p>

    <!-- STEPPER -->
    <div class="stepper" id="stepper">
        <div class="step-item active" data-step="1">
            <div class="step-circle" id="sc1">1</div>
            <span class="step-label">Services</span>
        </div>
        <div class="step-item" data-step="2">
            <div class="step-circle" id="sc2">2</div>
            <span class="step-label">Date &amp; Time</span>
        </div>
        <div class="step-item" data-step="3">
            <div class="step-circle" id="sc3">3</div>
            <span class="step-label">Staff</span>
        </div>
        <div class="step-item" data-step="4">
            <div class="step-circle" id="sc4">4</div>
            <span class="step-label">Contact</span>
        </div>
        <div class="step-item" data-step="5">
            <div class="step-circle" id="sc5">5</div>
            <span class="step-label">Confirm</span>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $message['type']; ?>"><?php echo htmlspecialchars($message['text']); ?></div>
    <?php endif; ?>

    <div class="card">

        <?php if ($success): ?>
        <!-- SUCCESS SCREEN -->
        <div class="success-screen">
            <div class="success-icon">💅</div>
            <h2>You're All Set!</h2>
            <p><?php echo htmlspecialchars($success); ?></p>
            <p style="margin-top:8px;">Redirecting to your dashboard…</p>
        </div>

        <?php else: ?>

        <form method="POST" id="bookingForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="salon_id" id="hidden_salon_id" value="">
            <input type="hidden" name="service_id" id="hidden_service_id" value="">
            <input type="hidden" name="staff_id" id="hidden_staff_id" value="">
            <input type="hidden" name="appointment_date" id="hidden_date" value="">
            <input type="hidden" name="appointment_time" id="hidden_time" value="">

            <!-- ═══ STEP 1: SERVICES ═══ -->
            <div class="step-panel active" id="panel1">
                <p class="panel-title">Choose Your Service</p>
                <p class="panel-desc">Select the salon and the service(s) you'd like to book.</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error"><?php foreach($errors as $e) echo '<p>' . htmlspecialchars($e) . '</p>'; ?></div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="salon_select">Select Salon *</label>
                    <select id="salon_select" required>
                        <option value="">Choose a salon…</option>
                        <?php while ($row = $salons_result->fetch_assoc()): ?>
                            <option value="<?php echo $row['id']; ?>" <?php echo ($salon_id == $row['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($row['salon_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <label style="font-size:13px;font-weight:500;color:var(--magenta);display:block;margin-bottom:10px;">Select Service *</label>
                <div class="service-grid" id="serviceGrid">
                    <p style="color:var(--muted);font-size:14px;grid-column:1/-1;">Please select a salon to see available services.</p>
                </div>
            </div>

            <!-- ═══ STEP 2: DATE & TIME ═══ -->
            <div class="step-panel" id="panel2">
                <p class="panel-title">Pick a Date &amp; Time</p>
                <p class="panel-desc">Choose when you'd like to come in.</p>

                <div class="form-group">
                    <label for="appt_date">Appointment Date *</label>
                    <input type="date" id="appt_date" min="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Preferred Time *</label>
                    <div class="time-slots" id="timeSlots">
                        <p style="color:var(--muted);font-size:14px;">Select a date first to see available times.</p>
                    </div>
                    <input type="hidden" id="appt_time" required>
                </div>
            </div>

            <!-- ═══ STEP 3: STAFF ═══ -->
            <div class="step-panel" id="panel3">
                <p class="panel-title">Choose Your Technician</p>
                <p class="panel-desc">Pick a staff member or let us assign one for you.</p>

                <div class="staff-grid" id="staffGrid">
                    <!-- Populated by JS -->
                    <div class="staff-card any-staff selected" data-id="0" onclick="selectStaff(this)">
                        <input type="radio" name="staff_pick" value="0" checked>
                        <div class="staff-avatar">✨</div>
                        <div class="staff-name">Any Available</div>
                        <div class="staff-title">No preference</div>
                    </div>
                </div>
            </div>

            <!-- ═══ STEP 4: CONTACT ═══ -->
            <div class="step-panel" id="panel4">
                <p class="panel-title">Your Contact Details</p>
                <p class="panel-desc">So the salon can reach you about your appointment.</p>

                <div class="form-row">
                    <div class="form-group">
                        <label for="cust_name">Full Name *</label>
                        <input type="text" id="cust_name" name="customer_name" placeholder="e.g. Maria Santos" required>
                    </div>
                    <div class="form-group">
                        <label for="cust_phone">Phone Number *</label>
                        <input type="tel" id="cust_phone" name="customer_phone" placeholder="e.g. 09171234567" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="cust_email">Email Address</label>
                    <input type="email" id="cust_email" name="customer_email" placeholder="your@email.com">
                </div>
                <div class="form-group">
                    <label for="notes">Special Requests</label>
                    <textarea id="notes" name="notes" placeholder="Any preferences, allergies, or special requests…"></textarea>
                </div>
            </div>

            <!-- ═══ STEP 5: CONFIRM ═══ -->
            <div class="step-panel" id="panel5">
                <p class="panel-title">Confirm Your Booking</p>
                <p class="panel-desc">Please review your appointment details before confirming.</p>

                <div class="summary-block">
                    <h4>Appointment Details</h4>
                    <div class="summary-row"><span class="label">Date:</span><span class="value" id="sum_date">—</span></div>
                    <div class="summary-row"><span class="label">Time:</span><span class="value" id="sum_time">—</span></div>
                    <div class="summary-row"><span class="label">Technician:</span><span class="value" id="sum_staff">Any Available</span></div>
                    <div class="summary-row"><span class="label">Salon:</span><span class="value" id="sum_salon">—</span></div>
                </div>

                <div class="summary-block" style="margin-bottom:0">
                    <h4>Services</h4>
                    <div id="sum_services">—</div>
                    <div class="summary-total">
                        <span>Total</span>
                        <span id="sum_total">₱0.00</span>
                    </div>
                </div>

                <div style="margin-top:20px;padding:14px 18px;background:#fff8f0;border-radius:10px;border-left:4px solid #FF9800;font-size:13px;color:#8a5c00;">
                    ℹ️ Appointments are subject to confirmation. Cancellations must be made at least 24 hours in advance.
                </div>
            </div>

            <!-- ── NAV BUTTONS ── -->
            <div class="btn-row">
                <button type="button" class="btn btn-outline" id="btnBack" onclick="prevStep()" style="display:none;">← Back</button>
                <button type="button" class="btn btn-primary" id="btnNext" onclick="nextStep()">Next →</button>
                <button type="submit" class="btn btn-primary" id="btnSubmit" style="display:none;">Confirm Booking 💅</button>
            </div>
        </form>

        <?php endif; ?>
    </div>
</div>

<script>
// ── STATE ──
let currentStep = 1;
const totalSteps = 5;
let selectedServices = [];   // [{id, name, price, duration}]
let selectedStaffId = 0;
let selectedStaffName = 'Any Available';
let selectedDate = '';
let selectedTime = '';
let salonName = '';

// ── STEP NAVIGATION ──
function showStep(step) {
    for (let i = 1; i <= totalSteps; i++) {
        const panel = document.getElementById('panel' + i);
        const item  = document.querySelector(`.step-item[data-step="${i}"]`);
        const circle = document.getElementById('sc' + i);
        panel.classList.toggle('active', i === step);
        item.classList.remove('active','done');
        if (i < step)  { item.classList.add('done');   circle.innerHTML = '✓'; }
        if (i === step) { item.classList.add('active'); circle.innerHTML = i; }
        if (i > step)  { circle.innerHTML = i; }
    }
    document.getElementById('btnBack').style.display   = step > 1 ? 'inline-flex' : 'none';
    document.getElementById('btnNext').style.display   = step < totalSteps ? 'inline-flex' : 'none';
    document.getElementById('btnSubmit').style.display = step === totalSteps ? 'inline-flex' : 'none';
    currentStep = step;
}

function prevStep() { if (currentStep > 1) showStep(currentStep - 1); }

function nextStep() {
    if (!validateStep(currentStep)) return;
    if (currentStep === totalSteps - 1) buildSummary();
    showStep(currentStep + 1);
}

// ── VALIDATION ──
function validateStep(step) {
    if (step === 1) {
        if (!document.getElementById('salon_select').value) { alert('Please select a salon.'); return false; }
        if (selectedServices.length === 0) { alert('Please select at least one service.'); return false; }
        document.getElementById('hidden_salon_id').value = document.getElementById('salon_select').value;
        document.getElementById('hidden_service_id').value = selectedServices[0].id;
        salonName = document.getElementById('salon_select').options[document.getElementById('salon_select').selectedIndex].text;
        loadStaff();
    }
    if (step === 2) {
        if (!document.getElementById('appt_date').value) { alert('Please select a date.'); return false; }
        if (!document.getElementById('appt_time').value) { alert('Please select a time slot.'); return false; }
        selectedDate = document.getElementById('appt_date').value;
        selectedTime = document.getElementById('appt_time').value;
        document.getElementById('hidden_date').value = selectedDate;
        document.getElementById('hidden_time').value = selectedTime;
    }
    if (step === 4) {
        if (!document.getElementById('cust_name').value.trim()) { alert('Please enter your name.'); return false; }
        if (!document.getElementById('cust_phone').value.trim()) { alert('Please enter your phone number.'); return false; }
    }
    return true;
}

// ── LOAD SERVICES ──
document.getElementById('salon_select').addEventListener('change', function() {
    const salonId = this.value;
    const grid = document.getElementById('serviceGrid');
    if (!salonId) { grid.innerHTML = '<p style="color:var(--muted);font-size:14px;grid-column:1/-1;">Please select a salon to see available services.</p>'; return; }
    grid.innerHTML = '<p style="color:var(--muted);font-size:14px;grid-column:1/-1;">Loading services…</p>';
    selectedServices = [];
    fetch(`get-services.php?salon_id=${salonId}`)
        .then(r => r.json())
        .then(data => {
            if (!data.length) { grid.innerHTML = '<p style="color:var(--muted);font-size:14px;grid-column:1/-1;">No services available.</p>'; return; }
            grid.innerHTML = data.map(s => `
                <div class="service-card" data-id="${s.id}" data-name="${s.service_name}" data-price="${s.price}" data-dur="${s.duration}" onclick="toggleService(this)">
                    <input type="checkbox" value="${s.id}">
                    <div class="service-name">${s.service_name}</div>
                    <div style="font-size:12px;color:var(--muted);margin-top:4px;">${s.description || ''}</div>
                    <div class="service-meta">
                        <span class="service-price">₱${parseFloat(s.price).toFixed(2)}</span>
                        <span class="service-dur">⏱ ${s.duration} min</span>
                    </div>
                </div>`).join('');
            // Auto-select if pre-selected from URL
            <?php if ($service_id): ?>
            const pre = grid.querySelector('[data-id="<?php echo $service_id; ?>"]');
            if (pre) toggleService(pre);
            <?php endif; ?>
        })
        .catch(() => { grid.innerHTML = '<p style="color:#c0143c;font-size:14px;grid-column:1/-1;">Failed to load services.</p>'; });
});

// Trigger load if salon_id pre-selected
<?php if ($salon_id): ?>
document.getElementById('salon_select').dispatchEvent(new Event('change'));
<?php endif; ?>

function toggleService(card) {
    const id    = card.dataset.id;
    const name  = card.dataset.name;
    const price = parseFloat(card.dataset.price);
    const dur   = parseInt(card.dataset.dur);
    const idx   = selectedServices.findIndex(s => s.id === id);
    if (idx > -1) { selectedServices.splice(idx, 1); card.classList.remove('selected'); }
    else          { selectedServices.push({id, name, price, dur}); card.classList.add('selected'); }
}

// ── TIME SLOTS ──
const allSlots = ['09:00','09:30','10:00','10:30','11:00','11:30','12:00','12:30',
                  '13:00','13:30','14:00','14:30','15:00','15:30','16:00','16:30',
                  '17:00','17:30','18:00','18:30'];

document.getElementById('appt_date').addEventListener('change', function() {
    const date = this.value;
    const container = document.getElementById('timeSlots');
    if (!date) return;
    container.innerHTML = '<p style="color:var(--muted);font-size:14px;">Loading available times…</p>';

    fetch(`get-available-times.php?salon_id=${document.getElementById('salon_select').value}&date=${date}`)
        .then(r => r.json())
        .then(booked => {
            container.innerHTML = allSlots.map(t => {
                const isBooked = booked.includes(t);
                const label = formatTime(t);
                return `<div class="time-slot${isBooked ? ' booked' : ''}" onclick="${isBooked ? '' : `selectTime(this,'${t}')`}">${label}</div>`;
            }).join('');
        })
        .catch(() => {
            container.innerHTML = allSlots.map(t =>
                `<div class="time-slot" onclick="selectTime(this,'${t}')">${formatTime(t)}</div>`
            ).join('');
        });
});

function selectTime(el, t) {
    document.querySelectorAll('.time-slot').forEach(s => s.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('appt_time').value = t;
    selectedTime = t;
}

function formatTime(t) {
    const [h, m] = t.split(':').map(Number);
    const ampm = h >= 12 ? 'PM' : 'AM';
    const hh = h % 12 || 12;
    return `${hh}:${m.toString().padStart(2,'0')} ${ampm}`;
}

// ── STAFF ──
function loadStaff() {
    const salonId = document.getElementById('salon_select').value;
    const grid = document.getElementById('staffGrid');
    fetch(`get-staff.php?salon_id=${salonId}`)
        .then(r => r.json())
        .then(data => {
            const extras = data.map(st => `
                <div class="staff-card" data-id="${st.id}" data-name="${st.name}" onclick="selectStaff(this)">
                    <input type="radio" name="staff_pick" value="${st.id}">
                    <div class="staff-avatar">💅</div>
                    <div class="staff-name">${st.name}</div>
                    <div class="staff-title">${st.title || 'Nail Technician'}</div>
                </div>`).join('');
            grid.innerHTML = `
                <div class="staff-card any-staff selected" data-id="0" data-name="Any Available" onclick="selectStaff(this)">
                    <input type="radio" name="staff_pick" value="0" checked>
                    <div class="staff-avatar">✨</div>
                    <div class="staff-name">Any Available</div>
                    <div class="staff-title">No preference</div>
                </div>${extras}`;
        })
        .catch(() => {}); // silently keep default
}

function selectStaff(card) {
    document.querySelectorAll('.staff-card').forEach(c => c.classList.remove('selected'));
    card.classList.add('selected');
    selectedStaffId   = card.dataset.id;
    selectedStaffName = card.dataset.name;
    document.getElementById('hidden_staff_id').value = selectedStaffId;
}

// ── SUMMARY ──
function buildSummary() {
    const dateObj = new Date(selectedDate + 'T00:00:00');
    const opts = {weekday:'long', year:'numeric', month:'long', day:'numeric'};
    document.getElementById('sum_date').textContent  = dateObj.toLocaleDateString('en-PH', opts);
    document.getElementById('sum_time').textContent  = formatTime(selectedTime);
    document.getElementById('sum_staff').textContent = selectedStaffName;
    document.getElementById('sum_salon').textContent = salonName;

    let total = 0;
    document.getElementById('sum_services').innerHTML = selectedServices.map(s => {
        total += s.price;
        return `<div class="summary-row"><span class="label">${s.name}</span><span class="value">₱${s.price.toFixed(2)}</span></div>`;
    }).join('');
    document.getElementById('sum_total').textContent = '₱' + total.toFixed(2);
}

// Init
showStep(1);
</script>
</body>
</html>