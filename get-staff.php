<?php
require_once 'config.php';

header('Content-Type: application/json');

// Get salon_id from query parameter
$salon_id = $_GET['salon_id'] ?? 0;

if (!$salon_id) {
    echo json_encode([]);
    exit;
}

// Validate salon exists
$salon_check = "SELECT id FROM salons WHERE id = ? AND is_active = 1";
$stmt = $conn->prepare($salon_check);
$stmt->bind_param("i", $salon_id);
$stmt->execute();
$salon_result = $stmt->get_result();

if ($salon_result->num_rows === 0) {
    echo json_encode([]);
    exit;
}

// Get active technicians for this salon
$technicians_query = "SELECT id, name, bio, specialties, profile_image, is_active 
                      FROM technicians 
                      WHERE salon_id = ? AND is_active = 1 
                      ORDER BY name";
$stmt = $conn->prepare($technicians_query);
$stmt->bind_param("i", $salon_id);
$stmt->execute();
$technicians = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Format technicians for JSON response
$formatted_technicians = [];
foreach ($technicians as $tech) {
    $formatted_technicians[] = [
        'id' => (int)$tech['id'],
        'name' => htmlspecialchars($tech['name']),
        'title' => htmlspecialchars($tech['specialties'] ?? 'Nail Technician'),
        'bio' => htmlspecialchars($tech['bio'] ?? ''),
        'profile_image' => $tech['profile_image'] ? htmlspecialchars($tech['profile_image']) : null,
        'is_active' => (bool)$tech['is_active']
    ];
}

echo json_encode($formatted_technicians);
?>
