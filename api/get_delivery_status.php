<?php
// (ไฟล์ api/get_delivery_status.php)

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

// --- 2. ‼️ (SQL CHECK) - เช็ค "ชื่อตาราง" และ "ชื่อคอลัมน์" ‼️ ---
//
// 1. ตาราง 'adoption_requests' (หรือ 'adoptions') ?
// 2. คอลัมน์ 'request_status' (หรือ 'status') ?
// 3. ตาราง 'pets' (join)
//
$sql = "SELECT 
            ar.request_id,
            ar.request_status,
            ar.request_date,
            p.pet_name
        FROM adoption_requests ar
        LEFT JOIN pets p ON ar.pet_id = p.pet_id
        WHERE ar.user_id = ?
        AND ar.request_status IN ('Approved', 'In Transit', 'Delivered') -- (ดึงเฉพาะตัวที่อนุมัติแล้ว)
        ORDER BY ar.request_date DESC
        LIMIT 1"; // (สมมติว่าดึงแค่ "ตัวล่าสุด" ที่กำลังส่ง)
// --------------------------------------------------
        
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$delivery_data = []; // (ตะกร้าเปล่า)

if ($row = $result->fetch_assoc()) {
    // (เจอข้อมูล)
    $delivery_data = $row;
    $delivery_data['success'] = true;
} else {
    // (ไม่เจอข้อมูล = ไม่มีอะไรต้องส่ง)
    $delivery_data['success'] = false;
    $delivery_data['message'] = 'No active deliveries found.';
}

ob_clean();
echo json_encode($delivery_data); // (ส่งตะกร้า (Array) กลับไป)

$stmt->close();
$mysqli->close();
?>