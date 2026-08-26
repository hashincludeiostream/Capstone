<?php
require_once 'config.php';

// Redirect logged-in users to their dashboard
if (is_logged_in()) {
    if ($_SESSION['user_type'] === 'customer') {
        redirect('customer-dashboard.php');
    } elseif ($_SESSION['user_type'] === 'salon_owner') {
        redirect('salon-dashboard.php');
    } elseif ($_SESSION['user_type'] === 'admin') {
        redirect('dashboard.php');
    }
}

// Get featured salons for landing page
$featured_query = "SELECT s.*, AVG(r.rating) as avg_rating, COUNT(r.id) as review_count
                  FROM salons s
                  LEFT JOIN reviews r ON s.id = r.salon_id
                  WHERE s.is_active = 1
                  GROUP BY s.id
                  ORDER BY s.created_at DESC
                  LIMIT 12";
$featured_salons = $conn->query($featured_query)->fetch_all(MYSQLI_ASSOC);

// Get statistics
$stats_query = "SELECT 
                COUNT(DISTINCT s.id) as total_salons,
                COUNT(DISTINCT r.id) as total_reviews,
                AVG(r.rating) as avg_rating
                FROM salons s
                LEFT JOIN reviews r ON s.id = r.salon_id
                WHERE s.is_active = 1";
$stats = $conn->query($stats_query)->fetch_assoc();

$message = get_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nail Glam Hub - Discover Beautiful Nail Salons</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #FFE4E1 0%, #FFB6C1 100%);
        }

        .landing-hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            text-align: center;
        }

        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }

        .hero-logo {
            width: 120px;
            height: 120px;
            margin: 0 auto 30px;
            border-radius: 50%;
            border: 4px solid #8B008B;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            box-shadow: 0 8px 30px rgba(139, 0, 139, 0.2);
        }

        .hero-title {
            font-size: 48px;
            color: #8B008B;
            margin-bottom: 20px;
            font-weight: 700;
        }

        .hero-subtitle {
            font-size: 24px;
            color: #666;
            margin-bottom: 40px;
            line-height: 1.6;
        }

        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 60px;
        }

        .btn-hero {
            padding: 18px 40px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            font-size: 18px;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #FF1493 0%, #8B008B 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 20, 147, 0.3);
        }

        .btn-secondary {
            background: white;
            color: #8B008B;
            border: 3px solid #8B008B;
        }

        .btn-hero:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(139, 0, 139, 0.4);
        }

        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            margin: 60px 0;
        }

        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .stat-number {
            font-size: 42px;
            color: #8B008B;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #666;
            font-size: 16px;
        }

        .features-section {
            background: white;
            padding: 60px 40px;
            border-radius: 30px;
            margin: 60px 0;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-top: 40px;
        }

        .feature-item {
            text-align: center;
        }

        .feature-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }

        .feature-title {
            color: #8B008B;
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .feature-description {
            color: #666;
            line-height: 1.6;
        }

        .preview-section {
            background: white;
            padding: 60px 40px;
            border-radius: 30px;
            margin: 60px 0;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
        }

        .section-title {
            color: #8B008B;
            font-size: 32px;
            text-align: center;
            margin-bottom: 40px;
        }

        @media (max-width: 768px) {
            .hero-title {
                font-size: 32px;
            }
            
            .hero-subtitle {
                font-size: 18px;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .btn-hero {
                width: 100%;
                max-width: 300px;
            }
        }
    </style>
</head>
<body>
    <?php if ($message): ?>
        <div style="position: fixed; top: 20px; right: 20px; z-index: 1000; background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : '#d4edda'; ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : '#155724'; ?>; padding: 15px 20px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <?php echo htmlspecialchars($message['text']); ?>
        </div>
    <?php endif; ?>

    <div class="landing-hero">
        <div class="hero-content">
            <div class="hero-logo">💅</div>
            <h1 class="hero-title">Welcome to Nail Glam Hub</h1>
            <p class="hero-subtitle">Discover beautiful nail salons, browse stunning services, and book your perfect appointment with our Pinterest-inspired discovery platform.</p>
            <div class="hero-buttons">
                <a href="signin.php" class="btn-hero btn-primary">Sign In</a>
                <a href="register.php" class="btn-hero btn-secondary">Create Account</a>
                <a href="salons.php" class="btn-hero btn-secondary">Explore Salons</a>
            </div>

            <!-- Stats Section -->
            <div class="stats-section">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_salons'] ?? 0; ?>+</div>
                    <div class="stat-label">Partner Salons</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_reviews'] ?? 0; ?>+</div>
                    <div class="stat-label">Customer Reviews</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['avg_rating'] ? number_format($stats['avg_rating'], 1) : '5.0'; ?>★</div>
                    <div class="stat-label">Average Rating</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Features Section -->
    <div class="features-section">
        <h2 class="section-title">Why Choose Nail Glam Hub?</h2>
        <div class="features-grid">
            <div class="feature-item">
                <div class="feature-icon">🎨</div>
                <div class="feature-title">Visual Discovery</div>
                <div class="feature-description">Browse salons and services in a beautiful Pinterest-style layout designed for visual inspiration.</div>
            </div>
            <div class="feature-item">
                <div class="feature-icon">📅</div>
                <div class="feature-title">Easy Booking</div>
                <div class="feature-description">Book appointments instantly with our streamlined booking system.</div>
            </div>
            <div class="feature-item">
                <div class="feature-icon">⭐</div>
                <div class="feature-title">Trusted Reviews</div>
                <div class="feature-description">Read authentic reviews from real customers to make informed decisions.</div>
            </div>
            <div class="feature-item">
                <div class="feature-icon">💎</div>
                <div class="feature-title">Premium Salons</div>
                <div class="feature-description">Access verified, high-quality nail salons in your area.</div>
            </div>
        </div>
    </div>

    <!-- Preview Section -->
    <div class="preview-section">
        <h2 class="section-title">Featured Salons</h2>
        <div class="masonry-grid">
            <?php if (!empty($featured_salons)): ?>
                <?php foreach ($featured_salons as $salon): ?>
                    <div class="pin-card" onclick="window.location.href='salon-details.php?id=<?php echo $salon['id']; ?>'">
                        <?php if ($salon['logo']): ?>
                            <img src="<?php echo htmlspecialchars($salon['logo']); ?>" alt="<?php echo htmlspecialchars($salon['salon_name']); ?>" class="pin-image">
                        <?php else: ?>
                            <div class="pin-image" style="background: linear-gradient(135deg, #FFE4E1 0%, #FFB6C1 100%); display: flex; align-items: center; justify-content: center; font-size: 48px;">💅</div>
                        <?php endif; ?>
                        <div class="pin-overlay">
                            <button class="pin-save-btn">View Details</button>
                        </div>
                        <div class="pin-info">
                            <div class="pin-title"><?php echo htmlspecialchars($salon['salon_name']); ?></div>
                            <div class="pin-meta">
                                <span class="pin-rating">
                                    <?php 
                                    $rating = round($salon['avg_rating'] ?? 0);
                                    echo str_repeat('★', $rating) . str_repeat('☆', 5 - $rating); 
                                    ?>
                                </span>
                                <span><?php echo $salon['avg_rating'] ? number_format($salon['avg_rating'], 1) : 'New'; ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 60px; color: #666;">
                    <p style="font-size: 18px;">No salons available yet. Check back soon!</p>
                </div>
            <?php endif; ?>
        </div>
        <div style="text-align: center; margin-top: 40px;">
            <a href="salons.php" class="btn-hero btn-primary">View All Salons</a>
        </div>
    </div>

    <!-- CTA Section -->
    <div style="text-align: center; padding: 60px 40px; background: white; border-radius: 30px; margin: 60px 40px; box-shadow: 0 8px 30px rgba(0,0,0,0.1);">
        <h2 style="color: #8B008B; font-size: 32px; margin-bottom: 20px;">Ready to Transform Your Nail Experience?</h2>
        <p style="color: #666; font-size: 18px; margin-bottom: 30px; max-width: 600px; margin-left: auto; margin-right: auto;">Join thousands of happy customers discovering their perfect nail salon experience through our beautiful, intuitive platform.</p>
        <a href="register.php" class="btn-hero btn-primary">Get Started Free</a>
    </div>
</body>
</html>