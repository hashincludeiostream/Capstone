<?php
require_once 'config.php';

// Start output buffering to prevent header issues
ob_start();

echo "<h2>Marketplace Database Update</h2>";
echo "<p>This script will add the necessary tables and sample data for the marketplace features.</p>";

// Create business categories table
$create_categories = "CREATE TABLE IF NOT EXISTS business_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($create_categories)) {
    echo "<p>✓ Business categories table created or already exists.</p>";
} else {
    echo "<p>✗ Error creating business categories table: " . $conn->error . "</p>";
}

// Create featured businesses table
$create_featured = "CREATE TABLE IF NOT EXISTS featured_businesses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    salon_id INT NOT NULL,
    featured_until DATE NOT NULL,
    is_premium BOOLEAN DEFAULT FALSE,
    priority_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE
)";

if ($conn->query($create_featured)) {
    echo "<p>✓ Featured businesses table created or already exists.</p>";
} else {
    echo "<p>✗ Error creating featured businesses table: " . $conn->error . "</p>";
}

// Create promotions table
$create_promotions = "CREATE TABLE IF NOT EXISTS promotions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    salon_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    discount_percentage DECIMAL(5,2),
    discount_amount DECIMAL(10,2),
    promo_code VARCHAR(50) UNIQUE,
    valid_from DATE NOT NULL,
    valid_until DATE NOT NULL,
    image_url VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE
)";

if ($conn->query($create_promotions)) {
    echo "<p>✓ Promotions table created or already exists.</p>";
} else {
    echo "<p>✗ Error creating promotions table: " . $conn->error . "</p>";
}

// Create promotion categories table
$create_promo_categories = "CREATE TABLE IF NOT EXISTS promotion_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    promotion_id INT NOT NULL,
    category_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES business_categories(id) ON DELETE CASCADE
)";

if ($conn->query($create_promo_categories)) {
    echo "<p>✓ Promotion categories table created or already exists.</p>";
} else {
    echo "<p>✗ Error creating promotion categories table: " . $conn->error . "</p>";
}

// Create business listings table
$create_listings = "CREATE TABLE IF NOT EXISTS business_listings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    salon_id INT NOT NULL,
    category_id INT NOT NULL,
    listing_title VARCHAR(200) NOT NULL,
    listing_description TEXT,
    price_range VARCHAR(50),
    tags TEXT,
    views_count INT DEFAULT 0,
    is_featured BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES business_categories(id) ON DELETE CASCADE
)";

if ($conn->query($create_listings)) {
    echo "<p>✓ Business listings table created or already exists.</p>";
} else {
    echo "<p>✗ Error creating business listings table: " . $conn->error . "</p>";
}

// Insert sample business categories (only if table is empty)
$check_categories = $conn->query("SELECT COUNT(*) as count FROM business_categories");
$category_count = $check_categories->fetch_assoc()['count'];

if ($category_count == 0) {
    $insert_categories = "INSERT INTO business_categories (category_name, description, icon) VALUES 
        ('Nail Services', 'Professional nail care and beauty services', '💅'),
        ('Hair Services', 'Hair styling, cutting, and treatment services', '💇'),
        ('Spa & Wellness', 'Relaxation and wellness treatments', '🧖'),
        ('Beauty & Makeup', 'Makeup and beauty enhancement services', '💄'),
        ('Massage Therapy', 'Therapeutic and relaxation massage', '💆'),
        ('Skin Care', 'Facial treatments and skin care services', '✨'),
        ('Bridal Services', 'Wedding and special occasion packages', '👰'),
        ('Men\\'s Grooming', 'Barber and grooming services for men', '👨')";
    
    if ($conn->query($insert_categories)) {
        echo "<p>✓ Sample business categories inserted.</p>";
    } else {
        echo "<p>✗ Error inserting sample categories: " . $conn->error . "</p>";
    }
} else {
    echo "<p>ℹ Business categories already exist (" . $category_count . " records).</p>";
}

// Insert sample promotions (only if no promotions exist)
$check_promotions = $conn->query("SELECT COUNT(*) as count FROM promotions");
$promo_count = $check_promotions->fetch_assoc()['count'];

if ($promo_count == 0) {
    // Get existing salons
    $salons = $conn->query("SELECT id FROM salons LIMIT 2");
    $salon_ids = [];
    while ($row = $salons->fetch_assoc()) {
        $salon_ids[] = $row['id'];
    }
    
    if (!empty($salon_ids)) {
        $insert_promotions = "INSERT INTO promotions (salon_id, title, description, discount_percentage, valid_from, valid_until, is_active) VALUES 
            (" . $salon_ids[0] . ", 'Summer Special', 'Get 20% off on all nail services this summer!', 20.00, '2024-06-01', '2024-12-31', TRUE),
            (" . $salon_ids[0] . ", 'First Visit Discount', 'New customers get 15% off on first appointment', 15.00, '2024-01-01', '2024-12-31', TRUE)";
        
        if (count($salon_ids) > 1) {
            $insert_promotions .= ", (" . $salon_ids[1] . ", 'Weekend Promo', 'Book on weekends and save 10%', 10.00, '2024-06-01', '2024-12-31', TRUE)";
        }
        
        if ($conn->query($insert_promotions)) {
            echo "<p>✓ Sample promotions inserted.</p>";
        } else {
            echo "<p>✗ Error inserting sample promotions: " . $conn->error . "</p>";
        }
    } else {
        echo "<p>⚠ No salons found to create sample promotions.</p>";
    }
} else {
    echo "<p>ℹ Promotions already exist (" . $promo_count . " records).</p>";
}

// Insert sample featured businesses (only if none exist)
$check_featured = $conn->query("SELECT COUNT(*) as count FROM featured_businesses");
$featured_count = $check_featured->fetch_assoc()['count'];

if ($featured_count == 0) {
    $salons = $conn->query("SELECT id FROM salons LIMIT 2");
    $salon_ids = [];
    while ($row = $salons->fetch_assoc()) {
        $salon_ids[] = $row['id'];
    }
    
    if (!empty($salon_ids)) {
        $insert_featured = "INSERT INTO featured_businesses (salon_id, featured_until, is_premium, priority_order) VALUES 
            (" . $salon_ids[0] . ", '2024-12-31', TRUE, 1)";
        
        if (count($salon_ids) > 1) {
            $insert_featured .= ", (" . $salon_ids[1] . ", '2024-12-31', FALSE, 2)";
        }
        
        if ($conn->query($insert_featured)) {
            echo "<p>✓ Sample featured businesses inserted.</p>";
        } else {
            echo "<p>✗ Error inserting sample featured businesses: " . $conn->error . "</p>";
        }
    } else {
        echo "<p>⚠ No salons found to create sample featured businesses.</p>";
    }
} else {
    echo "<p>ℹ Featured businesses already exist (" . $featured_count . " records).</p>";
}

// Insert sample business listings (only if none exist)
$check_listings = $conn->query("SELECT COUNT(*) as count FROM business_listings");
$listing_count = $check_listings->fetch_assoc()['count'];

if ($listing_count == 0) {
    $salons = $conn->query("SELECT id FROM salons LIMIT 2");
    $salon_ids = [];
    while ($row = $salons->fetch_assoc()) {
        $salon_ids[] = $row['id'];
    }
    
    if (!empty($salon_ids)) {
        $insert_listings = "INSERT INTO business_listings (salon_id, category_id, listing_title, listing_description, price_range, tags, is_featured) VALUES 
            (" . $salon_ids[0] . ", 1, 'Premium Nail Art Studio', 'Expert nail technicians specializing in intricate nail art designs', '₱500-₱2000', 'nail art, gel nails, acrylic', TRUE),
            (" . $salon_ids[0] . ", 2, 'Professional Hair Styling', 'Complete hair care from cuts to coloring', '₱300-₱1500', 'hair cut, coloring, treatment', FALSE)";
        
        if (count($salon_ids) > 1) {
            $insert_listings .= ", (" . $salon_ids[1] . ", 1, 'Quick Nail Services', 'Fast and affordable nail care for busy professionals', '₱200-₱800', 'manicure, pedicure, quick service', TRUE),
            (" . $salon_ids[1] . ", 5, 'Relaxing Massage', 'Professional massage therapy for stress relief', '₱400-₱1200', 'massage, therapy, relaxation', FALSE)";
        }
        
        if ($conn->query($insert_listings)) {
            echo "<p>✓ Sample business listings inserted.</p>";
        } else {
            echo "<p>✗ Error inserting sample business listings: " . $conn->error . "</p>";
        }
    } else {
        echo "<p>⚠ No salons found to create sample business listings.</p>";
    }
} else {
    echo "<p>ℹ Business listings already exist (" . $listing_count . " records).</p>";
}

echo "<hr>";
echo "<h3>✓ Database Update Complete!</h3>";
echo "<p>Your marketplace features are now ready to use.</p>";
echo "<p><a href='customer-dashboard.php'>Go to Customer Dashboard</a></p>";
echo "<p><a href='index.php'>Return to Home</a></p>";

ob_end_flush();
?>
