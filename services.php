<?php
require_once 'config.php';

// Get search and filter parameters
$search = sanitize_input($_GET['search'] ?? '');
$price_range = sanitize_input($_GET['price_range'] ?? '');
$sort = sanitize_input($_GET['sort'] ?? 'name_asc');

// Build query
$where_conditions = ["s.is_active = 1", "ser.is_active = 1"];
$params = [];
$types = "";

if (!empty($search)) {
    $where_conditions[] = "(ser.service_name LIKE ? OR ser.description LIKE ? OR s.salon_name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

// Price range filtering
if (!empty($price_range)) {
    switch ($price_range) {
        case 'under_500':
            $where_conditions[] = "ser.price < 500";
            break;
        case '500_1000':
            $where_conditions[] = "ser.price BETWEEN 500 AND 1000";
            break;
        case '1000_2000':
            $where_conditions[] = "ser.price BETWEEN 1000 AND 2000";
            break;
        case 'over_2000':
            $where_conditions[] = "ser.price > 2000";
            break;
    }
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Sorting
$sort_options = [
    'name_asc' => 'ser.service_name ASC',
    'name_desc' => 'ser.service_name DESC',
    'price_asc' => 'ser.price ASC',
    'price_desc' => 'ser.price DESC'
];
$order_by = $sort_options[$sort] ?? 'ser.service_name ASC';

// Get services with salon information
$query = "SELECT ser.*, s.salon_name, s.address, s.logo, AVG(r.rating) as avg_rating
          FROM services ser 
          JOIN salons s ON ser.salon_id = s.id 
          LEFT JOIN reviews r ON s.id = r.salon_id 
          $where_clause 
          GROUP BY ser.id 
          ORDER BY $order_by";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$services = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$message = get_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - Nail Glam Hub</title>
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
                <input type="text" name="search" placeholder="Search services, treatments, or salons..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">Search</button>
            </form>
        </div>

        <!-- Price Filter -->
        <div class="category-filters">
            <button class="category-filter <?php echo $price_range === '' ? 'active' : ''; ?>" onclick="filterByPrice('')">All Prices</button>
            <button class="category-filter <?php echo $price_range === 'under_500' ? 'active' : ''; ?>" onclick="filterByPrice('under_500')">Under ₱500</button>
            <button class="category-filter <?php echo $price_range === '500_1000' ? 'active' : ''; ?>" onclick="filterByPrice('500_1000')">₱500 - ₱1,000</button>
            <button class="category-filter <?php echo $price_range === '1000_2000' ? 'active' : ''; ?>" onclick="filterByPrice('1000_2000')">₱1,000 - ₱2,000</button>
            <button class="category-filter <?php echo $price_range === 'over_2000' ? 'active' : ''; ?>" onclick="filterByPrice('over_2000')">Over ₱2,000</button>
        </div>

        <!-- Sort Options -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div style="color: #666;">
                Found <?php echo count($services); ?> service<?php echo count($services) !== 1 ? 's' : ''; ?>
            </div>
            <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                <?php if (!empty($search)): ?>
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                <?php endif; ?>
                <?php if (!empty($price_range)): ?>
                    <input type="hidden" name="price_range" value="<?php echo htmlspecialchars($price_range); ?>">
                <?php endif; ?>
                <label for="sort" style="color: #8B008B; font-weight: 600;">Sort by:</label>
                <select name="sort" id="sort" style="padding: 8px 15px; border: 2px solid #FFC0CB; border-radius: 25px; background: white; color: #333;" onchange="this.form.submit()">
                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name (A-Z)</option>
                    <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name (Z-A)</option>
                    <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price (Low to High)</option>
                    <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price (High to Low)</option>
                </select>
            </form>
        </div>

        <!-- Masonry Grid -->
        <div class="masonry-grid">
            <?php if (!empty($services)): ?>
                <?php foreach ($services as $service): ?>
                    <div class="pin-card" onclick="window.location.href='salon-details.php?id=<?php echo $service['salon_id']; ?>'">
                        <?php if ($service['logo']): ?>
                            <img src="<?php echo htmlspecialchars($service['logo']); ?>" alt="<?php echo htmlspecialchars($service['salon_name']); ?>" class="pin-image">
                        <?php else: ?>
                            <div class="pin-image" style="background: linear-gradient(135deg, #FFE4E1 0%, #FFB6C1 100%); display: flex; align-items: center; justify-content: center; font-size: 48px;">💇</div>
                        <?php endif; ?>
                        <div class="pin-overlay">
                            <button class="pin-save-btn">View Service</button>
                        </div>
                        <div class="pin-info">
                            <div class="pin-title"><?php echo htmlspecialchars($service['service_name']); ?></div>
                            <div class="pin-meta">
                                <span style="color: #8B008B; font-weight: 600;">₱<?php echo number_format($service['price']); ?></span>
                                <span><?php echo htmlspecialchars($service['salon_name']); ?></span>
                            </div>
                            <div class="pin-meta">
                                <span>⏱️ <?php echo $service['duration']; ?> mins</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 60px; color: #666;">
                    <p style="font-size: 18px;">No services found. Try adjusting your search criteria.</p>
                    <a href="services.php" style="display: inline-block; margin-top: 15px; padding: 10px 20px; background: linear-gradient(135deg, #FF1493 0%, #8B008B 100%); color: white; border-radius: 25px; text-decoration: none;">Clear Filters</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function filterByPrice(priceRange) {
            // Update active state
            document.querySelectorAll('.category-filter').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');

            // Update URL with price range
            const url = new URL(window.location);
            if (priceRange === '') {
                url.searchParams.delete('price_range');
            } else {
                url.searchParams.set('price_range', priceRange);
            }
            window.location.href = url.toString();
        }
    </script>
</body>
</html>