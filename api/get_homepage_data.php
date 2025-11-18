<?php
// (ไฟล์ api/get_homepage_data.php - ฉบับแก้ไข "ไม่มีรูป")

require_once 'connectdatabase.php'; // (มี $mysqli)
header('Content-Type: application/json');

// --- 1. ‼️ (FIX 1) - แก้ SQL "สัตว์เลี้ยงแนะนำ" (Featured Pets) ‼️ ---
//
// (ลบ 'image_url' (ตัวจริง) ออก)
// (เพิ่ม 'NULL AS image_url' เข้าไปแทน -> เพื่อไม่ให้ JS พัง)
//
$pets_sql = "SELECT 
                pet_id AS id,
                pet_name AS name,
                pet_type,
                breed,
                NULL AS image_url -- ‼️ (แก้เป็น NULL)
            FROM pets 
            WHERE pet_status = 'Available'
            ORDER BY pet_id DESC 
            LIMIT 3"; 

$pets_result = $mysqli->query($pets_sql);
if (!$pets_result) {
    http_response_code(500); 
    echo json_encode(['error' => 'Pets SQL query failed: ' . $mysqli->error]); 
    die();
}
$featured_pets = [];
while ($row = $pets_result->fetch_assoc()) {
    $featured_pets[] = $row;
}

// --- 2. ‼️ (FIX 2) - แก้ SQL "Report ล่าสุด" (Recent Reports) ‼️ ---
//
// (ลบ 'photo_path' (ตัวจริง) ออก)
// (เพิ่ม 'NULL AS photo_path' เข้าไปแทน -> เพื่อไม่ให้ JS พัง)
//
$reports_sql = "SELECT 
                    found_report_id,
                    report_type,
                    pet_type,
                    breed,
                    last_location,
                    NULL AS photo_path -- ‼️ (แก้เป็น NULL)
                FROM found_reports
                ORDER BY found_report_id DESC 
                LIMIT 3"; 
                
$reports_result = $mysqli->query($reports_sql);
if (!$reports_result) {
    http_response_code(500); 
    echo json_encode(['error' => 'Reports SQL query failed: ' . $mysqli->error]); 
    die();
}
$recent_reports = [];
while ($row = $reports_result->fetch_assoc()) {
    $recent_reports[] = $row;
}

// --- 3. "รวมร่าง" (Combine) 2 ส่วน แล้วส่งกลับ ---
$response_data = [
    'success' => true,
    'pets' => $featured_pets,
    'reports' => $recent_reports
];

ob_clean();
echo json_encode($response_data);

$mysqli->close();
?>