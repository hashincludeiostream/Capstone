<?php
require_once 'config.php';

header('Content-Type: application/json');

$salon_id = sanitize_input($_GET['salon_id'] ?? '');

if (empty($salon_id) || !is_numeric($salon_id)) {
    echo json_encode([]);
    exit;
}

$query = "SELECT id, service_name, price, duration FROM services WHERE salon_id = ? AND is_active = 1 ORDER BY service_name";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $salon_id);
$stmt->execute();
$services = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode($services);
?>
