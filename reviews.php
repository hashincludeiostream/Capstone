<?php
require_once 'config.php';

// Get filter parameters
$rating_filter = sanitize_input($_GET['rating'] ?? '');
$sort = sanitize_input($_GET['sort'] ?? 'recent');
$salon_filter = sanitize_input($_GET['salon'] ?? '');

// Build query
$where_conditions = ["r.id IS NOT NULL"];
$params = [];
$types = "";

if (!empty($rating_filter)) {
    $where_conditions[] = "r.rating = ?";
    $params[] = $rating_filter;
    $types .= "i";
}

if (!empty($salon_filter)) {
    $where_conditions[] = "s.id = ?";
    $params[] = $salon_filter;
    $types .= "i";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Sorting
$sort_options = [
    'recent' => 'r.created_at DESC',
    'oldest' => 'r.created_at ASC',
    'rating_high' => 'r.rating DESC',
    'rating_low' => 'r.rating ASC'
];
$order_by = $sort_options[$sort] ?? 'r.created_at DESC';

// Get reviews with user and salon information
$query = "SELECT r.*, u.fullname as customer_name, s.salon_name, s.logo, a.appointment_date, a.appointment_time
          FROM reviews r 
          JOIN users u ON r.customer_id = u.id 
          JOIN salons s ON r.salon_id = s.id 
          LEFT JOIN appointments a ON r.appointment_id = a.id 
          $where_clause 
          ORDER BY $order_by";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get salons for filter dropdown
$salons_query = "SELECT id, salon_name FROM salons WHERE is_active = 1 ORDER BY salon_name";
$salons_result = $conn->query($salons_query);

$message = get_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php require_once 'pinterest-sidebar.php'; ?>

    <main class="main-content">
        <?php if ($message): ?>
            <div style="background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : '#d4edda'; ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : '#155724'; ?>; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <!-- Search Bar -->
        <div class="search-container">
            <form method="GET" class="search-bar">
                <span>🔍</span>
                <input type="text" name="search" placeholder="Search reviews or salons..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                <button type="submit">Search</button>
            </form>
        </div>

        <!-- Rating Filters -->
        <div class="category-filters">
            <button class="category-filter <?php echo $rating_filter === '' ? 'active' : ''; ?>" onclick="filterByRating('')">All Ratings</button>
            <button class="category-filter <?php echo $rating_filter === '5' ? 'active' : ''; ?>" onclick="filterByRating('5')">⭐⭐⭐⭐⭐</button>
            <button class="category-filter <?php echo $rating_filter === '4' ? 'active' : ''; ?>" onclick="filterByRating('4')">⭐⭐⭐⭐</button>
            <button class="category-filter <?php echo $rating_filter === '3' ? 'active' : ''; ?>" onclick="filterByRating('3')">⭐⭐⭐</button>
            <button class="category-filter <?php echo $rating_filter === '2' ? 'active' : ''; ?>" onclick="filterByRating('2')">⭐⭐</button>
            <button class="category-filter <?php echo $rating_filter === '1' ? 'active' : ''; ?>" onclick="filterByRating('1')">⭐</button>
        </div>

        <!-- Sort Options -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div style="color: #666;">
                Found <?php echo count($reviews); ?> review<?php echo count($reviews) !== 1 ? 's' : ''; ?>
            </div>
            <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                <?php if (!empty($rating_filter)): ?>
                    <input type="hidden" name="rating" value="<?php echo htmlspecialchars($rating_filter); ?>">
                <?php endif; ?>
                <?php if (!empty($salon_filter)): ?>
                    <input type="hidden" name="salon" value="<?php echo htmlspecialchars($salon_filter); ?>">
                <?php endif; ?>
                <label for="sort" style="color: #8B008B; font-weight: 600;">Sort by:</label>
                <select name="sort" id="sort" style="padding: 8px 15px; border: 2px solid #FFC0CB; border-radius: 25px; background: white; color: #333;" onchange="this.form.submit()">
                    <option value="recent" <?php echo $sort === 'recent' ? 'selected' : ''; ?>>Most Recent</option>
                    <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                    <option value="rating_high" <?php echo $sort === 'rating_high' ? 'selected' : ''; ?>>Highest Rating</option>
                    <option value="rating_low" <?php echo $sort === 'rating_low' ? 'selected' : ''; ?>>Lowest Rating</option>
                </select>
            </form>
        </div>

        <!-- Masonry Grid -->
        <div class="masonry-grid">
            <?php if (!empty($reviews)): ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="pin-card" onclick="window.location.href='salon-details.php?id=<?php echo $review['salon_id']; ?>'">
                        <?php if ($review['logo']): ?>
                            <img src="<?php echo htmlspecialchars($review['logo']); ?>" alt="<?php echo htmlspecialchars($review['salon_name']); ?>" class="pin-image">
                        <?php else: ?>
                            <div class="pin-image" style="background: linear-gradient(135deg, #FFE4E1 0%, #FFB6C1 100%); display: flex; align-items: center; justify-content: center; font-size: 48px;">⭐</div>
                        <?php endif; ?>
                        <div class="pin-overlay">
                            <button class="pin-save-btn">Read Review</button>
                        </div>
                        <div class="pin-info">
                            <div class="pin-title"><?php echo htmlspecialchars($review['salon_name']); ?></div>
                            <div class="pin-meta">
                                <span class="pin-rating">
                                    <?php echo str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']); ?>
                                </span>
                                <span><?php echo htmlspecialchars($review['customer_name']); ?></span>
                            </div>
                            <div class="pin-meta" style="margin-top: 8px;">
                                <span style="font-size: 11px; color: #999;">
                                    <?php echo date('M d, Y', strtotime($review['created_at'])); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 60px; color: #666;">
                    <p style="font-size: 18px;">No reviews found. Be the first to review a salon!</p>
                    <?php if (is_logged_in() && $_SESSION['user_type'] === 'customer'): ?>
                        <a href="leave-review.php" style="display: inline-block; margin-top: 15px; padding: 10px 20px; background: linear-gradient(135deg, #FF1493 0%, #8B008B 100%); color: white; border-radius: 25px; text-decoration: none;">Write a Review</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function filterByRating(rating) {
            // Update active state
            document.querySelectorAll('.category-filter').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');

            // Update URL with rating
            const url = new URL(window.location);
            if (rating === '') {
                url.searchParams.delete('rating');
            } else {
                url.searchParams.set('rating', rating);
            }
            window.location.href = url.toString();
        }
    </script>
</body>
</html>