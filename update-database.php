<?php
require_once 'config.php';

echo "<h2>Updating Nail Glam Hub Database Schema</h2>";

try {
    // Start transaction
    $conn->begin_transaction();
    
    echo "<h3>2. Updating salons table...</h3>";
    
    // Check if latitude column exists
    $result = $conn->query("SHOW COLUMNS FROM salons LIKE 'latitude'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE salons ADD COLUMN latitude DECIMAL(10, 8) AFTER description");
        echo "<p>✓ Added latitude column to salons table</p>";
    } else {
        echo "<p>✓ Latitude column already exists</p>";
    }
    
    // Check if longitude column exists
    $result = $conn->query("SHOW COLUMNS FROM salons LIKE 'longitude'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE salons ADD COLUMN longitude DECIMAL(11, 8) AFTER latitude");
        echo "<p>✓ Added longitude column to salons table</p>";
    } else {
        echo "<p>✓ Longitude column already exists</p>";
    }
    
    echo "<h3>3. Updating appointments table...</h3>";
    
    // Check if staff_id column exists
    $result = $conn->query("SHOW COLUMNS FROM appointments LIKE 'staff_id'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE appointments ADD COLUMN staff_id INT AFTER service_id");
        echo "<p>✓ Added staff_id column to appointments table</p>";
        
        // Add foreign key constraint
        $conn->query("ALTER TABLE appointments ADD FOREIGN KEY (staff_id) REFERENCES technicians(id) ON DELETE SET NULL");
        echo "<p>✓ Added foreign key constraint for staff_id</p>";
    } else {
        echo "<p>✓ Staff_id column already exists</p>";
    }
    
    echo "<h3>3. Updating services table...</h3>";
    
    // Check if category column exists
    $result = $conn->query("SHOW COLUMNS FROM services LIKE 'category'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE services ADD COLUMN category VARCHAR(50) DEFAULT 'General' AFTER description");
        echo "<p>✓ Added category column to services table</p>";
    } else {
        echo "<p>✓ Category column already exists</p>";
    }
    
    // Check if difficulty_level column exists
    $result = $conn->query("SHOW COLUMNS FROM services LIKE 'difficulty_level'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE services ADD COLUMN difficulty_level ENUM('Beginner', 'Intermediate', 'Advanced') DEFAULT 'Beginner' AFTER category");
        echo "<p>✓ Added difficulty_level column to services table</p>";
    } else {
        echo "<p>✓ difficulty_level column already exists</p>";
    }
    
    // Check if requirements column exists
    $result = $conn->query("SHOW COLUMNS FROM services LIKE 'requirements'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE services ADD COLUMN requirements TEXT AFTER difficulty_level");
        echo "<p>✓ Added requirements column to services table</p>";
    } else {
        echo "<p>✓ Requirements column already exists</p>";
    }
    
    echo "<h3>4. Creating technicians table...</h3>";
    
    // Create technicians table
    $create_technicians = "CREATE TABLE IF NOT EXISTS technicians (
        id INT AUTO_INCREMENT PRIMARY KEY,
        salon_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(20),
        specialties TEXT,
        bio TEXT,
        profile_image VARCHAR(255),
        experience_years INT DEFAULT 0,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE
    )";
    
    if ($conn->query($create_technicians)) {
        echo "<p>✓ Technicians table created successfully</p>";
    } else {
        echo "<p>✓ Technicians table already exists</p>";
    }
    
    // Check if bio column exists in technicians table
    $result = $conn->query("SHOW COLUMNS FROM technicians LIKE 'bio'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE technicians ADD COLUMN bio TEXT AFTER specialties");
        echo "<p>✓ Added bio column to technicians table</p>";
    } else {
        echo "<p>✓ Bio column already exists in technicians table</p>";
    }
    
    // Check if profile_image column exists in technicians table
    $result = $conn->query("SHOW COLUMNS FROM technicians LIKE 'profile_image'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE technicians ADD COLUMN profile_image VARCHAR(255) AFTER bio");
        echo "<p>✓ Added profile_image column to technicians table</p>";
    } else {
        echo "<p>✓ Profile_image column already exists in technicians table</p>";
    }
    
    echo "<h3>5. Creating service_images table...</h3>";
    
    // Create service_images table
    $create_service_images = "CREATE TABLE IF NOT EXISTS service_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        service_id INT NOT NULL,
        image_path VARCHAR(255) NOT NULL,
        image_caption TEXT,
        is_primary BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
    )";
    
    if ($conn->query($create_service_images)) {
        echo "<p>✓ Service images table created successfully</p>";
    } else {
        echo "<p>✓ Service images table already exists</p>";
    }
    
    echo "<h3>6. Creating service_price_tiers table...</h3>";
    
    // Create service_price_tiers table
    $create_price_tiers = "CREATE TABLE IF NOT EXISTS service_price_tiers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        service_id INT NOT NULL,
        tier_name VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        description TEXT,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
    )";
    
    if ($conn->query($create_price_tiers)) {
        echo "<p>✓ Service price tiers table created successfully</p>";
    } else {
        echo "<p>✓ Service price tiers table already exists</p>";
    }
    
    echo "<h3>7. Creating service_locations table...</h3>";
    
    // Create service_locations table
    $create_service_locations = "CREATE TABLE IF NOT EXISTS service_locations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        service_id INT NOT NULL,
        location_name VARCHAR(100) NOT NULL,
        address TEXT NOT NULL,
        phone VARCHAR(20),
        email VARCHAR(100),
        is_primary BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
    )";
    
    if ($conn->query($create_service_locations)) {
        echo "<p>✓ Service locations table created successfully</p>";
    } else {
        echo "<p>✓ Service locations table already exists</p>";
    }
    
    echo "<h3>8. Creating service_technicians table...</h3>";
    
    // Create service_technicians table
    $create_service_technicians = "CREATE TABLE IF NOT EXISTS service_technicians (
        id INT AUTO_INCREMENT PRIMARY KEY,
        service_id INT NOT NULL,
        technician_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
        FOREIGN KEY (technician_id) REFERENCES technicians(id) ON DELETE CASCADE,
        UNIQUE KEY unique_service_technician (service_id, technician_id)
    )";
    
    if ($conn->query($create_service_technicians)) {
        echo "<p>✓ Service technicians table created successfully</p>";
    } else {
        echo "<p>✓ Service technicians table already exists</p>";
    }
    
    echo "<h3>9. Creating salon_favorites table...</h3>";
    
    // Create salon_favorites table
    $create_salon_favorites = "CREATE TABLE IF NOT EXISTS salon_favorites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        salon_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_salon (user_id, salon_id)
    )";
    
    if ($conn->query($create_salon_favorites)) {
        echo "<p>✓ Salon favorites table created successfully</p>";
    } else {
        echo "<p>✓ Salon favorites table already exists</p>";
    }
    
    // Commit transaction
    $conn->commit();
    
    echo "<h2 style='color: green;'>✓ Database schema updated successfully!</h2>";
    echo "<p><a href='manage-services.php' style='background-color: #FF69B4; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Manage Services</a></p>";
    
} catch (Exception $e) {
    $conn->rollback();
    echo "<h2 style='color: red;'>✗ Error updating database schema:</h2>";
    echo "<p style='color: red;'>" . $e->getMessage() . "</p>";
}

$conn->close();
?>
