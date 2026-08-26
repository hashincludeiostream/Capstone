<?php
require_once 'config.php';

// Get search and filter parameters
$search = sanitize_input($_GET['search'] ?? '');
$location = sanitize_input($_GET['location'] ?? '');
$sort = sanitize_input($_GET['sort'] ?? 'name_asc');

// Build query
$where_conditions = ["s.is_active = 1"];
$params = [];
$types = "";

if (!empty($search)) {
    $where_conditions[] = "(s.salon_name LIKE ? OR s.address LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if (!empty($location)) {
    $where_conditions[] = "s.address LIKE ?";
    $location_param = "%$location%";
    $params[] = $location_param;
    $types .= "s";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Sorting
$sort_options = [
    'name_asc' => 's.salon_name ASC',
    'name_desc' => 's.salon_name DESC',
    'rating_desc' => 'AVG(r.rating) DESC',
    'rating_asc' => 'AVG(r.rating) ASC'
];
$order_by = $sort_options[$sort] ?? 's.salon_name ASC';

// Get salons with ratings
$query = "SELECT s.*, u.fullname as owner_name, AVG(r.rating) as avg_rating, COUNT(r.id) as review_count
          FROM salons s 
          JOIN users u ON s.owner_id = u.id 
          LEFT JOIN reviews r ON s.id = r.salon_id 
          $where_clause 
          GROUP BY s.id 
          ORDER BY $order_by";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$salons = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$message = get_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salons - Nail Glam Hub</title>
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
                <input type="text" name="search" placeholder="Search salons by name or location..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">Search</button>
            </form>
        </div>

        <!-- Sort Options -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div style="color: #666;">
                Found <?php echo count($salons); ?> salon<?php echo count($salons) !== 1 ? 's' : ''; ?>
            </div>
            <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                <?php if (!empty($search)): ?>
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                <?php endif; ?>
                <?php if (!empty($location)): ?>
                    <input type="hidden" name="location" value="<?php echo htmlspecialchars($location); ?>">
                <?php endif; ?>
                <label for="sort" style="color: #8B008B; font-weight: 600;">Sort by:</label>
                <select name="sort" id="sort" style="padding: 8px 15px; border: 2px solid #FFC0CB; border-radius: 25px; background: white; color: #333;" onchange="this.form.submit()">
                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name (A-Z)</option>
                    <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name (Z-A)</option>
                    <option value="rating_desc" <?php echo $sort === 'rating_desc' ? 'selected' : ''; ?>>Highest Rating</option>
                    <option value="rating_asc" <?php echo $sort === 'rating_asc' ? 'selected' : ''; ?>>Lowest Rating</option>
                </select>
            </form>
        </div>

        <!-- Masonry Grid -->
        <div class="masonry-grid">
            <?php if (!empty($salons)): ?>
                <?php foreach ($salons as $salon): ?>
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
                                <span>(<?php echo $salon['review_count']; ?>)</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 60px; color: #666;">
                    <p style="font-size: 18px;">No salons found. Try adjusting your search criteria.</p>
                    <a href="salons.php" style="display: inline-block; margin-top: 15px; padding: 10px 20px; background: linear-gradient(135deg, #FF1493 0%, #8B008B 100%); color: white; border-radius: 25px; text-decoration: none;">Clear Filters</a>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>