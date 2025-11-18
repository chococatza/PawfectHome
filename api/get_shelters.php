<?php
// (ไฟล์ api/get_shelters.php - สร้างใหม่)

require_once 'connectdatabase.php'; // (มี $mysqli)
header('Content-Type: application/json');

// --- 1. ‼️ (SQL CHECK) - เช็ค "ชื่อตาราง" และ "ชื่อคอลัมน์" ‼️ ---
//
// 1. ตารางชื่อ 'shelters' ?
// 2. คอลัมน์ ID ชื่อ 'shelter_id' ?
// 3. คอลัมน์ชื่อ 'shelter_name' ?
// 4. คอลัมน์ที่อยู่ 'shelter_address' ? (หรือ 'address')
// 5. คอลัมน์ติดต่อ 'shelter_contact' ? (หรือ 'phone')
//
$sql = "SELECT 
            shelter_id,
            shelters_name,
            address,
            phone,
            email,
            total_donation
        FROM shelters
        ORDER BY shelters_name ASC"; // (เรียงตาม A-Z)
// --------------------------------------------------
        
$result = $mysqli->query($sql);

if (!$result) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'Database query failed: ' . $mysqli->error]);
    die();
}

$shelters = []; // (ตะกร้าเปล่า)

while ($row = $result->fetch_assoc()) {
    $shelters[] = $row; // (หยิบ Shelter ใส่ตะกร้า)
}

ob_clean();
echo json_encode($shelters); // (ส่งตะกร้า (Array) กลับไป)

$mysqli->close();
?>