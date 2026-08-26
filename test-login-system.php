<?php
require_once 'config.php';

echo "<h2>Login System Test</h2>";

// Test session
echo "<h3>Session Status</h3>";
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "<p style='color: green;'>✅ Session is active</p>";
} else {
    echo "<p style='color: red;'>❌ Session is not active</p>";
}

// Check if user is logged in
echo "<h3>Login Status</h3>";
if (is_logged_in()) {
    echo "<p style='color: green;'>✅ User is logged in</p>";
    echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
    echo "<p>User Name: " . $_SESSION['user_name'] . "</p>";
    echo "<p>User Email: " . $_SESSION['user_email'] . "</p>";
    echo "<p>User Type: " . $_SESSION['user_type'] . "</p>";
} else {
    echo "<p style='color: orange;'>⚠️ User is not logged in</p>";
}

// Test session variables
echo "<h3>Session Variables</h3>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";

// Test database connection
echo "<h3>Database Connection</h3>";
if ($conn->connect_error) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $conn->connect_error . "</p>";
} else {
    echo "<p style='color: green;'>✅ Database connected successfully</p>";
}

// Check if test users exist
echo "<h3>Test Users in Database</h3>";
$test_emails = [
    'customer@nailglamhub.com',
    'salon@nailglamhub.com', 
    'admin@nailglamhub.com'
];

foreach ($test_emails as $email) {
    $stmt = $conn->prepare("SELECT id, fullname, user_type, is_active FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $status = $user['is_active'] ? 'Active' : 'Inactive';
        echo "<p style='color: green;'>✅ $email - {$user['fullname']} ({$user['user_type']}) - $status</p>";
    } else {
        echo "<p style='color: red;'>❌ $email - Not found</p>";
    }
    $stmt->close();
}

// Create test users if they don't exist
echo "<h3>Create Test Users</h3>";
$test_users = [
    [
        'email' => 'customer@nailglamhub.com',
        'fullname' => 'Test Customer',
        'phone' => '1234567890',
        'user_type' => 'customer',
        'password' => 'password'
    ],
    [
        'email' => 'salon@nailglamhub.com',
        'fullname' => 'Test Salon Owner',
        'phone' => '0987654321',
        'user_type' => 'salon_owner',
        'password' => 'password'
    ],
    [
        'email' => 'admin@nailglamhub.com',
        'fullname' => 'Test Admin',
        'phone' => '5555555555',
        'user_type' => 'admin',
        'password' => 'password'
    ]
];

foreach ($test_users as $user) {
    // Check if user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $user['email']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // Create user
        $hashed_password = password_hash($user['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (fullname, email, phone, password, user_type) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $user['fullname'], $user['email'], $user['phone'], $hashed_password, $user['user_type']);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>✅ Created test user: {$user['email']}</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create {$user['email']}: " . $stmt->error . "</p>";
        }
    } else {
        echo "<p style='color: blue;'>ℹ️ Test user already exists: {$user['email']}</p>";
    }
    $stmt->close();
}

echo "<h3>Test Login Links</h3>";
echo "<p><a href='signin.php' target='_blank'>🔗 Go to Sign In Page</a></p>";
echo "<p><a href='register.php' target='_blank'>🔗 Go to Register Page</a></p>";
echo "<p><a href='book-appointment.php' target='_blank'>🔗 Go to Booking Page</a></p>";

// Logout link if logged in
if (is_logged_in()) {
    echo "<p><a href='logout.php' target='_blank'>🔗 Logout</a></p>";
}
?>
