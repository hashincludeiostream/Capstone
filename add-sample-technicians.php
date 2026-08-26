<?php
require_once 'config.php';

// Get first salon (for testing)
$salon_query = "SELECT id FROM salons LIMIT 1";
$stmt = $conn->prepare($salon_query);
$stmt->execute();
$salon_result = $stmt->get_result();
$salon = $salon_result->fetch_assoc();

if (!$salon) {
    die("No salon found. Please register a salon first.");
}

$salon_id = $salon['id'];

// Sample technicians
$technicians = [
    [
        'name' => 'Sarah Johnson',
        'email' => 'sarah@nailglam.com',
        'phone' => '09123456789',
        'specialties' => 'Gel Nails, Nail Art, Manicure',
        'bio' => '5 years of experience in nail care and design'
    ],
    [
        'name' => 'Maria Santos',
        'email' => 'maria@nailglam.com',
        'phone' => '09234567890',
        'specialties' => 'Pedicure, Foot Spa, Nail Extensions',
        'bio' => 'Specialized in therapeutic foot treatments'
    ],
    [
        'name' => 'Emily Chen',
        'email' => 'emily@nailglam.com',
        'phone' => '09345678901',
        'specialties' => 'Acrylic Nails, 3D Nail Art',
        'bio' => 'Expert in creative nail designs and extensions'
    ]
];

$insert_query = "INSERT INTO technicians (salon_id, name, email, phone, specialties, bio) 
                 VALUES (?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($insert_query);

foreach ($technicians as $tech) {
    $stmt->bind_param("isssss", $salon_id, $tech['name'], $tech['email'], 
                     $tech['phone'], $tech['specialties'], $tech['bio']);
    $stmt->execute();
    echo "Added technician: " . $tech['name'] . "<br>";
}

$stmt->close();
echo "<br>Sample technicians added successfully! <a href='manage-technicians.php'>Manage Technicians</a>";
?>
