<?php
require_once 'config.php';

// Check if user is logged in and is a customer
if (!is_logged_in() || $_SESSION['user_type'] !== 'customer') {
    display_message('error', 'Please sign in as a customer to access your dashboard.');
    redirect('signin.php');
}

// Get user information
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];

// Get all salons with their images for Pinterest-style gallery
$gallery_query = "SELECT s.*, AVG(r.rating) as avg_rating, COUNT(r.id) as review_count
                  FROM salons s
                  LEFT JOIN reviews r ON s.id = r.salon_id
                  WHERE s.is_active = 1
                  GROUP BY s.id
                  ORDER BY s.created_at DESC
                  LIMIT 50";
$gallery_items = $conn->query($gallery_query)->fetch_all(MYSQLI_ASSOC);

// Get business categories for filtering
$categories_query = "SELECT * FROM business_categories WHERE is_active = 1 ORDER BY category_name ASC";
$categories = $conn->query($categories_query)->fetch_all(MYSQLI_ASSOC);

$message = get_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nail Glam Hub - Discover</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
</head>
<body>
    <?php require_once 'pinterest-sidebar.php'; ?>

    <!-- Main Content -->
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
                <input type="text" name="search" placeholder="Search for salons, services, or inspiration..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                <button type="submit">Search</button>
            </form>
        </div>

        <!-- Category Filters -->
        <div class="category-filters">
            <button class="category-filter active" onclick="filterByCategory('')">All</button>
            <?php foreach ($categories as $category): ?>
                <button class="category-filter" onclick="filterByCategory('<?php echo $category['id']; ?>')">
                    <?php echo htmlspecialchars($category['icon'] . ' ' . $category['category_name']); ?>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Masonry Grid -->
        <div class="masonry-grid">
            <?php if (!empty($gallery_items)): ?>
                <?php foreach ($gallery_items as $item): ?>
                    <div class="pin-card" onclick="window.location.href='salon-details.php?id=<?php echo $item['id']; ?>'">
                        <?php if ($item['logo']): ?>
                            <img src="<?php echo htmlspecialchars($item['logo']); ?>" alt="<?php echo htmlspecialchars($item['salon_name']); ?>" class="pin-image">
                        <?php else: ?>
                            <div class="pin-image" style="background: linear-gradient(135deg, #FFE4E1 0%, #FFB6C1 100%); display: flex; align-items: center; justify-content: center; font-size: 48px;">💅</div>
                        <?php endif; ?>
                        <div class="pin-overlay">
                            <button class="pin-save-btn">View Details</button>
                        </div>
                        <div class="pin-info">
                            <div class="pin-title"><?php echo htmlspecialchars($item['salon_name']); ?></div>
                            <div class="pin-meta">
                                <span class="pin-rating">
                                    <?php 
                                    $rating = round($item['avg_rating'] ?? 0);
                                    echo str_repeat('★', $rating) . str_repeat('☆', 5 - $rating); 
                                    ?>
                                </span>
                                <span><?php echo $item['avg_rating'] ? number_format($item['avg_rating'], 1) : 'New'; ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 60px; color: #666;">
                    <p style="font-size: 18px;">No salons found yet. Check back soon!</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function filterByCategory(categoryId) {
            // Update active state
            document.querySelectorAll('.category-filter').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');

            // Filter the grid
            if (categoryId === '') {
                // Show all
                document.querySelectorAll('.pin-card').forEach(card => {
                    card.style.display = 'block';
                });
            } else {
                // Hide cards that don't match the category
                // This would need backend implementation for proper filtering
                window.location.href = 'customer-dashboard.php?category=' + categoryId;
            }
        }
    </script>
</body>
</html>