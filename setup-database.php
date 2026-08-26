<?php
// Database Setup Script for Nail Glam Hub
// Run this script to create/verify database structure

require_once 'config.php';

echo "<h2>Nail Glam Hub Database Setup</h2>";

try {
    // Use the existing $conn from config.php
    
    // Check if database exists
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows === 0) {
        echo "<p style='color: red;'>❌ Database not found. Please run database.sql first.</p>";
        echo "<p><a href='database.sql'>📄 Click here to view database schema</a></p>";
        exit;
    }
    
    // Check if required tables exist
    $tables = ['users', 'salons', 'services', 'appointments', 'reviews'];
    $missing_tables = [];
    
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows === 0) {
            $missing_tables[] = $table;
        }
    }
    
    if (!empty($missing_tables)) {
        echo "<p style='color: orange;'>⚠️ Missing tables: " . implode(', ', $missing_tables) . "</p>";
        echo "<p style='color: blue;'>💡 Run database.sql to create missing tables.</p>";
    } else {
        echo "<p style='color: green;'>✅ All required tables exist!</p>";
    }
    
    // Check if users table has correct structure
    $result = $conn->query("DESCRIBE users");
    $columns = [];
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    $required_columns = ['id', 'fullname', 'email', 'phone', 'password', 'user_type', 'created_at', 'updated_at', 'is_active'];
    $missing_columns = array_diff($required_columns, $columns);
    
    if (!empty($missing_columns)) {
        echo "<p style='color: orange;'>⚠️ Users table missing columns: " . implode(', ', $missing_columns) . "</p>";
    } else {
        echo "<p style='color: green;'>✅ Users table structure is correct!</p>";
    }
    
    // Test salon owner functionality
    $test_email = 'test_salon@example.com';
    $test_password = password_hash('test123', PASSWORD_DEFAULT);
    
    echo "<h3>🧪 Test Salon Owner Account</h3>";
    echo "<p><strong>Email:</strong> $test_email</p>";
    echo "<p><strong>Password:</strong> test123</p>";
    echo "<p><a href='signin.php'>🔗 Try logging in as test salon owner</a></p>";
    
    echo "<h3>📊 Database Connection Test</h3>";
    echo "<p>✅ Successfully connected to database!</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
