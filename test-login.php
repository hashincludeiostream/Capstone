<?php
// Test login functionality
require_once 'config.php';

echo "<h2>Login Test</h2>";

// Test database connection
if ($conn->connect_error) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $conn->connect_error . "</p>";
} else {
    echo "<p style='color: green;'>✅ Database connected successfully!</p>";
}

// Test if users table exists and has data
$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result) {
    $row = $result->fetch_assoc();
    echo "<p>📊 Users in database: " . $row['count'] . "</p>";
    
    // Show sample users for testing
    $result = $conn->query("SELECT email, user_type FROM users LIMIT 3");
    echo "<h3>Test Accounts:</h3>";
    while ($row = $result->fetch_assoc()) {
        echo "<p><strong>Email:</strong> " . $row['email'] . " | <strong>Type:</strong> " . $row['user_type'] . " | <strong>Password:</strong> password</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Error querying users table: " . $conn->error . "</p>";
}

echo "<p><a href='signin.php'>🔗 Go to Login Page</a></p>";
?>
