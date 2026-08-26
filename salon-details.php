<?php
require_once 'config.php';

// Get salon ID from URL
$salon_id = sanitize_input($_GET['id'] ?? '');

if (empty($salon_id) || !is_numeric($salon_id)) {
    display_message('error', 'Invalid salon ID.');
    redirect('salons.php');
}

// Get salon details
$query = "SELECT s.*, u.fullname as owner_name, AVG(r.rating) as avg_rating, COUNT(r.id) as review_count
          FROM salons s 
          JOIN users u ON s.owner_id = u.id 
          LEFT JOIN reviews r ON s.id = r.salon_id 
          WHERE s.id = ? AND s.is_active = 1 
          GROUP BY s.id";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $salon_id);
$stmt->execute();
$salon = $stmt->get_result()->fetch_assoc();

if (!$salon) {
    display_message('error', 'Salon not found.');
    redirect('salons.php');
}

// Get salon services
$services_query = "SELECT * FROM services WHERE salon_id = ? AND is_active = 1 ORDER BY service_name";
$stmt = $conn->prepare($services_query);
$stmt->bind_param("i", $salon_id);
$stmt->execute();
$services = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get reviews
$reviews_query = "SELECT r.*, u.fullname as customer_name 
                 FROM reviews r 
                 JOIN users u ON r.customer_id = u.id 
                 WHERE r.salon_id = ? 
                 ORDER BY r.created_at DESC 
                 LIMIT 5";
$stmt = $conn->prepare($reviews_query);
$stmt->bind_param("i", $salon_id);
$stmt->execute();
$reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$message = get_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($salon['salon_name']); ?> - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .salon-header {
            background: linear-gradient(135deg, #FFE4E1 0%, #FFB6C1 100%);
            padding: 40px;
            border-radius: 25px;
            margin-bottom: 30px;
            display: flex;
            gap: 30px;
            align-items: center;
        }

        .salon-logo-large {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .salon-header-info h1 {
            color: #8B008B;
            font-size: 32px;
            margin-bottom: 10px;
        }

        .salon-rating-large {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 15px 0;
        }

        .salon-rating-large .stars {
            font-size: 24px;
            color: #C9A96E;
        }

        .section-title {
            color: #8B008B;
            font-size: 28px;
            margin-bottom: 20px;
            border-bottom: 2px solid #FFC0CB;
            padding-bottom: 10px;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .service-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            border: 2px solid #FFC0CB;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(139, 0, 139, 0.2);
        }

        .service-name {
            color: #8B008B;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .service-price {
            color: #FF1493;
            font-size: 20px;
            font-weight: bold;
        }

        .btn-book {
            background: linear-gradient(135deg, #FF1493 0%, #8B008B 100%);
            color: white;
            padding: 12px 25px;
            border-radius: 25px;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
            transition: transform 0.3s;
        }

        .btn-book:hover {
            transform: translateY(-2px);
        }

        .review-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            border: 2px solid #FFC0CB;
            margin-bottom: 15px;
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .review-author {
            color: #8B008B;
            font-weight: bold;
        }

        .contact-info {
            background: #FFE4E1;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            color: #333;
        }
    </style>
</head>
<body>
    <?php require_once 'pinterest-sidebar.php'; ?>

    <main class="main-content">
        <?php if ($message): ?>
            <div style="background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : '#d4edda'; ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : '#155724'; ?>; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <!-- Salon Header -->
        <div class="salon-header">
            <?php if ($salon['logo']): ?>
                <img src="<?php echo htmlspecialchars($salon['logo']); ?>" alt="<?php echo htmlspecialchars($salon['salon_name']); ?>" class="salon-logo-large">
            <?php else: ?>
                <div class="salon-logo-large" style="background: linear-gradient(135deg, #8B008B 0%, #FF1493 100%); display: flex; align-items: center; justify-content: center; font-size: 48px; color: white;">💅</div>
            <?php endif; ?>
            <div class="salon-header-info">
                <h1><?php echo htmlspecialchars($salon['salon_name']); ?></h1>
                <div class="salon-rating-large">
                    <div class="stars">
                        <?php 
                        $rating = round($salon['avg_rating'] ?? 0);
                        echo str_repeat('★', $rating) . str_repeat('☆', 5 - $rating); 
                        ?>
                    </div>
                    <span style="color: #666; font-size: 18px;">
                        <?php echo $salon['avg_rating'] ? number_format($salon['avg_rating'], 1) . ' (' . $salon['review_count'] . ' reviews)' : 'New salon'; ?>
                    </span>
                </div>
                <p style="color: #666; margin-bottom: 15px;"><?php echo htmlspecialchars($salon['description'] ?? 'No description available.'); ?></p>
                <?php if (is_logged_in() && $_SESSION['user_type'] === 'customer'): ?>
                    <a href="book-appointment.php?salon_id=<?php echo $salon['id']; ?>" class="btn-book">Book Appointment</a>
                <?php elseif (!is_logged_in()): ?>
                    <a href="signin.php" class="btn-book">Sign In to Book</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Contact Information -->
        <div class="contact-info">
            <h3 class="section-title" style="border: none; padding: 0; margin-bottom: 15px;">Contact Information</h3>
            <div class="contact-item">
                <span>📍</span>
                <span><?php echo htmlspecialchars($salon['address']); ?></span>
            </div>
            <div class="contact-item">
                <span>📞</span>
                <span><?php echo htmlspecialchars($salon['phone']); ?></span>
            </div>
            <?php if (!empty($salon['email'])): ?>
                <div class="contact-item">
                    <span>📧</span>
                    <span><?php echo htmlspecialchars($salon['email']); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Services -->
        <h3 class="section-title">Services</h3>
        <?php if (!empty($services)): ?>
            <div class="services-grid">
                <?php foreach ($services as $service): ?>
                    <div class="service-card">
                        <div class="service-name"><?php echo htmlspecialchars($service['service_name']); ?></div>
                        <div style="color: #666; margin-bottom: 10px;"><?php echo htmlspecialchars($service['description'] ?? ''); ?></div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div class="service-price">₱<?php echo number_format($service['price']); ?></div>
                            <div style="color: #666;">⏱️ <?php echo $service['duration']; ?> mins</div>
                        </div>
                        <?php if (is_logged_in() && $_SESSION['user_type'] === 'customer'): ?>
                            <a href="book-appointment.php?salon_id=<?php echo $salon['id']; ?>&service_id=<?php echo $service['id']; ?>" class="btn-book" style="font-size: 14px; padding: 8px 16px;">Book</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color: #666; margin-bottom: 30px;">No services listed yet.</p>
        <?php endif; ?>

        <!-- Reviews -->
        <h3 class="section-title">Recent Reviews</h3>
        <?php if (!empty($reviews)): ?>
            <?php foreach ($reviews as $review): ?>
                <div class="review-card">
                    <div class="review-header">
                        <div class="review-author"><?php echo htmlspecialchars($review['customer_name']); ?></div>
                        <div style="color: #C9A96E;">
                            <?php echo str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']); ?>
                        </div>
                    </div>
                    <p style="color: #666;"><?php echo htmlspecialchars($review['review_text']); ?></p>
                    <div style="color: #999; font-size: 12px; margin-top: 10px;">
                        <?php echo date('M d, Y', strtotime($review['created_at'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color: #666;">No reviews yet. Be the first to review!</p>
        <?php endif; ?>

        <!-- Back Button -->
        <div style="margin-top: 30px;">
            <a href="salons.php" style="display: inline-block; padding: 10px 20px; background: #f8f9fa; color: #8B008B; border-radius: 25px; text-decoration: none; border: 2px solid #8B008B;">← Back to Salons</a>
        </div>
    </main>
</body>
</html>