<?php
// Add missing marketplace tables to the database

require_once 'config.php';

echo "<h2>Adding Missing Marketplace Tables</h2>";

try {
    // Create business_categories table
    $create_categories = "CREATE TABLE IF NOT EXISTS business_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_name VARCHAR(100) NOT NULL,
        description TEXT,
        icon VARCHAR(50),
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($create_categories)) {
        echo "<p style='color: green;'>✅ business_categories table created or already exists</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating business_categories: " . $conn->error . "</p>";
    }
    
    // Create featured_businesses table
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
        echo "<p style='color: green;'>✅ featured_businesses table created or already exists</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating featured_businesses: " . $conn->error . "</p>";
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
        echo "<p style='color: green;'>✅ promotions table created or already exists</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating promotions: " . $conn->error . "</p>";
    }
    
    // Create promotion_categories table
    $create_promo_categories = "CREATE TABLE IF NOT EXISTS promotion_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        promotion_id INT NOT NULL,
        category_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES business_categories(id) ON DELETE CASCADE
    )";
    
    if ($conn->query($create_promo_categories)) {
        echo "<p style='color: green;'>✅ promotion_categories table created or already exists</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating promotion_categories: " . $conn->error . "</p>";
    }
    
    // Create business_listings table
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
        echo "<p style='color: green;'>✅ business_listings table created or already exists</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating business_listings: " . $conn->error . "</p>";
    }
    
    // Insert sample business categories if they don't exist
    $check_categories = $conn->query("SELECT COUNT(*) as count FROM business_categories");
    $cat_count = $check_categories->fetch_assoc()['count'];
    
    if ($cat_count == 0) {
        $insert_categories = "INSERT INTO business_categories (category_name, description, icon) VALUES 
            ('Nail Services', 'Professional nail care and beauty services', '💅'),
            ('Hair Services', 'Hair styling, cutting, and treatment services', '💇'),
            ('Spa & Wellness', 'Relaxation and wellness treatments', '🧖'),
            ('Beauty & Makeup', 'Makeup and beauty enhancement services', '💄'),
            ('Massage Therapy', 'Therapeutic and relaxation massage', '💆'),
            ('Skin Care', 'Facial treatments and skin care services', '✨'),
            ('Bridal Services', 'Wedding and special occasion packages', '👰'),
            ('Men\'s Grooming', 'Barber and grooming services for men', '👨')";
        
        if ($conn->query($insert_categories)) {
            echo "<p style='color: green;'>✅ Sample business categories inserted</p>";
        } else {
            echo "<p style='color: red;'>❌ Error inserting categories: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: blue;'>ℹ️ Business categories already exist</p>";
    }
    
    echo "<h3>✅ Setup Complete!</h3>";
    echo "<p><a href='customer-dashboard.php'>🔗 Go to Customer Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
