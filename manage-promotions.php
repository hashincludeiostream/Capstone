<?php
require_once 'config.php';

// Check if user is logged in and is a salon owner
if (!is_logged_in() || !is_salon_owner()) {
    display_message('error', 'Please sign in as a salon owner to access this page.');
    redirect('signin.php');
}

$user_id = $_SESSION['user_id'];

// Get the salon owned by this user
$salon_query = "SELECT * FROM salons WHERE owner_id = ? AND is_active = 1";
$stmt = $conn->prepare($salon_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$salon = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$salon) {
    display_message('error', 'No active salon found. Please register your salon first.');
    redirect('register-salon.php');
}

$salon_id = $salon['id'];

// Handle form submission for new promotion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_promotion'])) {
    $title = sanitize_input($_POST['title']);
    $description = sanitize_input($_POST['description']);
    $discount_percentage = !empty($_POST['discount_percentage']) ? floatval($_POST['discount_percentage']) : null;
    $discount_amount = !empty($_POST['discount_amount']) ? floatval($_POST['discount_amount']) : null;
    $promo_code = !empty($_POST['promo_code']) ? sanitize_input($_POST['promo_code']) : null;
    $valid_from = sanitize_input($_POST['valid_from']);
    $valid_until = sanitize_input($_POST['valid_until']);
    
    $insert_query = "INSERT INTO promotions (salon_id, title, description, discount_percentage, discount_amount, promo_code, valid_from, valid_until, is_active) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, TRUE)";
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("isddssss", $salon_id, $title, $description, $discount_percentage, $discount_amount, $promo_code, $valid_from, $valid_until);
    
    if ($stmt->execute()) {
        display_message('success', 'Promotion created successfully!');
    } else {
        display_message('error', 'Error creating promotion: ' . $conn->error);
    }
    $stmt->close();
    redirect('manage-promotions.php');
}

// Handle promotion status toggle
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $promo_id = intval($_GET['id']);
    $toggle_query = "UPDATE promotions SET is_active = NOT is_active WHERE id = ? AND salon_id = ?";
    $stmt = $conn->prepare($toggle_query);
    $stmt->bind_param("ii", $promo_id, $salon_id);
    $stmt->execute();
    $stmt->close();
    display_message('success', 'Promotion status updated!');
    redirect('manage-promotions.php');
}

// Handle promotion deletion
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $promo_id = intval($_GET['id']);
    $delete_query = "DELETE FROM promotions WHERE id = ? AND salon_id = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("ii", $promo_id, $salon_id);
    $stmt->execute();
    $stmt->close();
    display_message('success', 'Promotion deleted successfully!');
    redirect('manage-promotions.php');
}

// Get salon's promotions
$promotions_query = "SELECT * FROM promotions WHERE salon_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($promotions_query);
$stmt->bind_param("i", $salon_id);
$stmt->execute();
$promotions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get business categories for reference
$categories_query = "SELECT * FROM business_categories WHERE is_active = 1 ORDER BY category_name ASC";
$categories = $conn->query($categories_query)->fetch_all(MYSQLI_ASSOC);

$message = get_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Promotions - Nail Glam Hub</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .page-header {
            background: linear-gradient(135deg, #FFE4E1 0%, #FFB6C1 100%);
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .page-header h1 {
            color: #8B008B;
            margin-bottom: 10px;
        }
        
        .section-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        @media (max-width: 768px) {
            .section-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .card {
            background-color: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .card h3 {
            color: #8B008B;
            margin-bottom: 20px;
            font-size: 22px;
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
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #FFB6C1;
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #FF69B4;
        }
        
        .btn-submit {
            background-color: #FF69B4;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
            width: 100%;
        }
        
        .btn-submit:hover {
            background-color: #FF1493;
        }
        
        .promotion-list {
            display: grid;
            gap: 20px;
        }
        
        .promotion-item {
            background: linear-gradient(135deg, #FFE4E1 0%, #FFB6C1 100%);
            padding: 20px;
            border-radius: 10px;
            position: relative;
        }
        
        .promotion-item.inactive {
            background: #f0f0f0;
            opacity: 0.7;
        }
        
        .promotion-title {
            font-size: 20px;
            font-weight: bold;
            color: #8B008B;
            margin-bottom: 10px;
        }
        
        .promotion-description {
            color: #666;
            margin-bottom: 15px;
        }
        
        .promotion-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin-bottom: 15px;
            font-size: 14px;
            color: #666;
        }
        
        .promotion-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn-action {
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
            border: none;
            transition: background-color 0.3s;
        }
        
        .btn-toggle {
            background-color: #4CAF50;
            color: white;
        }
        
        .btn-toggle:hover {
            background-color: #45a049;
        }
        
        .btn-delete {
            background-color: #f44336;
            color: white;
        }
        
        .btn-delete:hover {
            background-color: #da190b;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-active {
            background-color: #4CAF50;
            color: white;
        }
        
        .status-inactive {
            background-color: #9e9e9e;
            color: white;
        }
        
        .no-promotions {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #FFE4E1 0%, #FFB6C1 100%);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #8B008B;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo-section">
                <div class="logo">
                    <img src="logo_nail.png" alt="Nail Glam Hub Logo" class="logo-image">
                </div>
                <h1 class="site-title">Nail Glam Hub</h1>
            </div>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="owner-dashboard.php">Dashboard</a></li>
                    <li><a href="manage-promotions.php" class="active">Promotions</a></li>
                    <li><a href="manage-services.php">Services</a></li>
                    <li><a href="manage-appointments.php">Appointments</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if ($message): ?>
            <div class="message <?php echo $message['type']; ?>" style="background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : ($message['type'] === 'success' ? '#d4edda' : '#d1ecf1'); ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : ($message['type'] === 'success' ? '#155724' : '#0c5460'); ?>; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <div class="page-header">
            <h1>🎉 Manage Your Promotions</h1>
            <p>Create and manage advertising promotions for <?php echo htmlspecialchars($salon['salon_name']); ?></p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($promotions); ?></div>
                <div class="stat-label">Total Promotions</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($promotions, fn($p) => $p['is_active'] && $p['valid_from'] <= date('Y-m-d') && $p['valid_until'] >= date('Y-m-d'))); ?></div>
                <div class="stat-label">Active Now</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($promotions, fn($p) => !$p['is_active'])); ?></div>
                <div class="stat-label">Inactive</div>
            </div>
        </div>

        <div class="section-grid">
            <!-- Add Promotion Form -->
            <div class="card">
                <h3>➕ Create New Promotion</h3>
                <form method="POST">
                    <div class="form-group">
                        <label for="title">Promotion Title *</label>
                        <input type="text" id="title" name="title" required placeholder="e.g., Summer Special">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" placeholder="Describe your promotion..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="discount_percentage">Discount Percentage (%)</label>
                        <input type="number" id="discount_percentage" name="discount_percentage" min="0" max="100" step="0.01" placeholder="e.g., 20">
                    </div>
                    
                    <div class="form-group">
                        <label for="discount_amount">Discount Amount (₱)</label>
                        <input type="number" id="discount_amount" name="discount_amount" min="0" step="0.01" placeholder="e.g., 100">
                    </div>
                    
                    <div class="form-group">
                        <label for="promo_code">Promo Code (Optional)</label>
                        <input type="text" id="promo_code" name="promo_code" placeholder="e.g., SUMMER2024">
                    </div>
                    
                    <div class="form-group">
                        <label for="valid_from">Valid From *</label>
                        <input type="date" id="valid_from" name="valid_from" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="valid_until">Valid Until *</label>
                        <input type="date" id="valid_until" name="valid_until" required>
                    </div>
                    
                    <button type="submit" name="add_promotion" class="btn-submit">Create Promotion</button>
                </form>
            </div>

            <!-- Promotions List -->
            <div class="card">
                <h3>📋 Your Promotions</h3>
                <?php if (!empty($promotions)): ?>
                    <div class="promotion-list">
                        <?php foreach ($promotions as $promotion): ?>
                            <div class="promotion-item <?php echo $promotion['is_active'] ? '' : 'inactive'; ?>">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                                    <div class="promotion-title"><?php echo htmlspecialchars($promotion['title']); ?></div>
                                    <span class="status-badge <?php echo $promotion['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $promotion['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                                
                                <?php if ($promotion['description']): ?>
                                    <div class="promotion-description"><?php echo htmlspecialchars($promotion['description']); ?></div>
                                <?php endif; ?>
                                
                                <div class="promotion-details">
                                    <?php if ($promotion['discount_percentage']): ?>
                                        <div>💰 <?php echo number_format($promotion['discount_percentage'], 0); ?>% OFF</div>
                                    <?php endif; ?>
                                    <?php if ($promotion['discount_amount']): ?>
                                        <div>💵 ₱<?php echo number_format($promotion['discount_amount'], 2); ?> OFF</div>
                                    <?php endif; ?>
                                    <?php if ($promotion['promo_code']): ?>
                                        <div>🎫 Code: <?php echo htmlspecialchars($promotion['promo_code']); ?></div>
                                    <?php endif; ?>
                                    <div>📅 <?php echo date('M d, Y', strtotime($promotion['valid_from'])); ?> - <?php echo date('M d, Y', strtotime($promotion['valid_until'])); ?></div>
                                </div>
                                
                                <div class="promotion-actions">
                                    <a href="manage-promotions.php?toggle=<?php echo $promotion['id']; ?>" class="btn-action btn-toggle">
                                        <?php echo $promotion['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </a>
                                    <a href="manage-promotions.php?delete=<?php echo $promotion['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Are you sure you want to delete this promotion?');">
                                        Delete
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-promotions">
                        <p>No promotions yet. Create your first promotion to start advertising!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // Set default dates
        document.getElementById('valid_from').valueAsDate = new Date();
        const validUntil = new Date();
        validUntil.setMonth(validUntil.getMonth() + 1);
        document.getElementById('valid_until').valueAsDate = validUntil;
    </script>
</body>
</html>
