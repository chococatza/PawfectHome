<?php
session_start();
require_once 'connectdatabase.php';
header('Content-Type: application/json');

// --- Check Admin ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access Denied']);
    exit;
}

$sql = "SELECT 
    ar.request_id,
    ar.user_id,
    u.user_name AS user_name,
    ar.pet_id,
    p.pet_name,
    s.shelters_name AS shelter_name,
    ar.request_date,
    ar.request_status
FROM adoption_requests ar
LEFT JOIN users u ON ar.user_id = u.user_id
LEFT JOIN pets p ON ar.pet_id = p.pet_id
LEFT JOIN shelters s ON ar.shelter_id = s.shelter_id
ORDER BY ar.request_date DESC
";


$result = $mysqli->query($sql);

// --- SQL Error ---
if (!$result) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $mysqli->error]);
    exit;
}

$requests = [];

while ($row = $result->fetch_assoc()) {
    $row['request_date_formatted'] = date("M d, Y", strtotime($row['request_date']));
    $requests[] = $row;
}

echo json_encode(['success' => true, 'requests' => $requests]);

$mysqli->close();
?>
