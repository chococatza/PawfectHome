<?php
// (ไฟล์ api/get_profile.php)

session_start();
require_once 'connectdatabase.php'; // (มี $mysqli)
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Please login first.']);
    die();
}
$user_id = $_SESSION['user_id'];

// --- ‼️ (SQL CHECK) - ใช้ AS "เปลี่ยนชื่อ" ให้ตรงกับ JS ‼️ ---
// JS ต้องการ: id, name, email, phone, address
//
$sql = "SELECT 
            user_id AS id,
            user_name AS name,     -- ‼️ (เปลี่ยน user_name -> name)
            email, 
            user_phone AS phone,   -- ‼️ (เปลี่ยน user_phone -> phone)
            user_address AS address  -- ‼️ (เปลี่ยน user_address -> address)
        FROM users 
        WHERE user_id = ?";
        
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($user_data = $result->fetch_assoc()) {
    
    // --- ‼️ (จัดโครงสร้าง JSON) - ใช้ 'user' (เอกพจน์) ‼️ ---
    $response_data = [
        'success' => true,
        'user' => $user_data // <-- ‼️ ใช้ 'user' (เอกพจน์)
    ];
    
    ob_clean();
    echo json_encode($response_data); 

} else {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'User not found.']);
}

$stmt->close();
$mysqli->close();
?>