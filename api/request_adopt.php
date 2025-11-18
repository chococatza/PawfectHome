<?php
// (ไฟล์ api/request_adopt.php - ฉบับ "ความจริง")

session_start();
require_once 'connectdatabase.php'; // (มี $mysqli)
header('Content-Type: application/json');

// --- 1. เช็ค Login ---
if (!isset($_SESSION['user_id'])) {
    http_response_code(401); 
    echo json_encode(['success' => false, 'error' => 'Please login first.']);
    die();
}
$user_id = $_SESSION['user_id'];

// --- 2. เช็ค Method ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); 
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    die();
}

// --- 3. รับค่า Input ---
$pet_id     = intval($_POST['pet_id'] ?? 0);
$shelter_id = intval($_POST['shelter_id'] ?? 0);

if ($pet_id <= 0) {
    http_response_code(400); 
    echo json_encode(['success' => false, 'error' => 'Invalid Pet ID.']);
    die();
}

// --- (โค้ดที่ตรงกับ "ความจริง") ---
// (ใช้ 'adoption_requests' และ 'request_status')

// 1. เช็คซ้ำ
$check_sql = "SELECT request_id FROM adoption_requests WHERE user_id = ? AND pet_id = ? AND request_status <> 'Cancelled'";
$check_stmt = $mysqli->prepare($check_sql);
$check_stmt->bind_param("ii", $user_id, $pet_id);
$check_stmt->execute();
$check_stmt->store_result();

if ($check_stmt->num_rows > 0) {
    http_response_code(409); 
    echo json_encode(['success' => false, 'error' => 'You have already submitted a request for this pet.']);
    $check_stmt->close();
    die();
}
$check_stmt->close();

// 2. INSERT (4 '?')
$insert_sql = "INSERT INTO adoption_requests (user_id, pet_id, shelter_id, request_status) VALUES (?, ?, ?, ?)";
$insert_stmt = $mysqli->prepare($insert_sql);
$status_value = 'Pending'; 
$insert_stmt->bind_param("iiis", $user_id, $pet_id, $shelter_id, $status_value);

if ($insert_stmt->execute()) { 
    ob_clean();
    echo json_encode(['success' => true, 'message' => 'Adoption request submitted successfully!', 'adoption_id' => $insert_stmt->insert_id]);
} else {
    http_response_code(500); 
    echo json_encode(['success' => false, 'error' => 'Database error. Could not submit request.', 'db_error' => $insert_stmt->error]);
}

$insert_stmt->close();
$mysqli->close();
?>
