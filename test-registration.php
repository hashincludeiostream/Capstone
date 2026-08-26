<?php
// Simple Registration Test Script
require_once 'config.php';

echo "<h2>🧪 Registration Test</h2>";

// Test 1: Check if user is logged in
echo "<h3>Test 1: User Login Status</h3>";
if (is_logged_in()) {
    echo "<p style='color: green;'>✅ User is logged in</p>";
    echo "<p><strong>User Type:</strong> " . $_SESSION['user_type'] . "</p>";
    echo "<p><strong>User ID:</strong> " . $_SESSION['user_id'] . "</p>";
} else {
    echo "<p style='color: red;'>❌ User is NOT logged in</p>";
}

echo "<hr>";

// Test 2: Check if salon owner function works
echo "<h3>Test 2: Salon Owner Function</h3>";
if (is_salon_owner()) {
    echo "<p style='color: green;'>✅ is_salon_owner() function works</p>";
} else {
    echo "<p style='color: red;'>❌ is_salon_owner() function does NOT work</p>";
}

echo "<hr>";

// Test 3: Check database connection
echo "<h3>Test 3: Database Connection</h3>";
try {
    $conn = get_db_connection();
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    
    // Test if salons table exists
    $result = $conn->query("SHOW TABLES LIKE 'salons'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Salons table exists</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Salons table does NOT exist</p>";
    }
    
    // Test if services table exists
    $result = $conn->query("SHOW TABLES LIKE 'services'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Services table exists</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Services table does NOT exist</p>";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";

// Test 4: Check upload directories
echo "<h3>Test 4: Upload Directories</h3>";
$upload_dirs = ['uploads/', 'uploads/services/', 'uploads/salon_logos/', 'uploads/certificates/'];

foreach ($upload_dirs as $dir) {
    if (is_dir($dir)) {
        echo "<p style='color: green;'>✅ Directory '$dir' exists and is writable</p>";
    } else {
        echo "<p style='color: red;'>❌ Directory '$dir' does NOT exist or is not writable</p>";
    }
}

echo "<hr>";

// Test 5: Form submission simulation
echo "<h3>Test 5: Form Submission</h3>";
echo "<form method='POST' action='register-salon.php'>";
echo "<input type='text' name='salon_name' value='Test Salon' required>";
echo "<input type='text' name='address' value='123 Test Street, Davao City' required>";
echo "<input type='text' name='phone' value='0987654321' required>";
echo "<input type='email' name='email' value='test@example.com' required>";
echo "<input type='text' name='description' value='Test description' required>";
echo "<input type='hidden' name='action' value='test_registration'>";
echo "<button type='submit'>Test Registration</button>";
echo "</form>";

echo "<p><small>Fill out the form above and click 'Test Registration' to simulate a registration attempt.</small>";
?>
