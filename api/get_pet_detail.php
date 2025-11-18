<?php
// (ไฟล์นี้ต้องสร้างใหม่ชื่อ api/get_pet_detail.php)

require_once 'connectdatabase.php'; // (มี $mysqli)
header('Content-Type: application/json');

// --- 1. รับ ID จาก URL ---
// (JS ของเราจะยิงมาว่า ...php?id=123)
$pet_id = intval($_GET['id'] ?? 0);

if ($pet_id <= 0) {
    // ถ้าไม่ส่ง ID มา หรือ ID = 0
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'Invalid Pet ID specified.']);
    die();
}

// --- 2. (SQL CHECK 1) - "ตัวแปร" ที่ต้องเช็ค ---
//
// 🚨 นี่คือ "จุดเชื่อมต่อ" ที่สำคัญที่สุด
// เราต้องดึงข้อมูลจาก 2 ตาราง คือ `pets` และ `shelters`
// และต้อง "เปลี่ยนชื่อ" (AS) คอลัมน์ ให้ตรงกับที่ JS ต้องการ
//
// JS (Frontend) ต้องการ:
// data.id, data.name, data.pet_type, data.breed, data.gender,
// data.age, data.details, data.health_info, data.image_url,
// data.shelter_id, data.shelter.name, data.shelter.contact
//
// ----------------------------------------------------
$sql = "SELECT 
            p.pet_id AS id,
            p.pet_name,
            p.pet_type,
            p.breed,
            p.gender,
            p.age,
            p.details,         
            p.shelter_id,      -- (Foreign Key)
            
            s.shelters_name AS shelter_name,    -- (จากตาราง shelters)
            s.phone AS shelter_contact  -- (จากตาราง shelters)
            
        FROM pets p
        LEFT JOIN shelters s ON p.shelter_id = s.shelter_id
        WHERE p.pet_id = ?"; // ดึงตัวที่ ID ตรงกัน

// --- 3. รันคำสั่ง SQL (แบบ Prepared) ---
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $pet_id); // "i" = integer
$stmt->execute();
$result = $stmt->get_result();

// --- 4. ตรวจสอบผลลัพธ์ ---
if ($row = $result->fetch_assoc()) {
    
    // --- 5. (สำคัญ!) "จัดรูปแบบ" ข้อมูล ---
    //
    // $row ตอนนี้มัน "แบน" (flat):
    // ['id'=>1, 'name'=>'Brownie', 'shelter_name'=>'บ้านอุ่นรัก']
    //
    // แต่ JS ของเราต้องการ "ซ้อน" (nested):
    // { 'id':1, 'name':'Brownie', 'shelter': {'name':'บ้านอุ่นรัก'} }
    //
    // เราเลยต้องสร้าง Array ใหม่ขึ้นมา "ห่อ" มันเอง:
    
    $pet_data = [
        'id'          => $row['id'],
        'shelter_id'  => $row['shelter_id'],
        'pet_name'    => $row['pet_name'],
        'pet_type'    => $row['pet_type'],
        'breed'       => $row['breed'],
        'gender'      => $row['gender'],
        'age'         => $row['age'],
        'details'     => $row['details'],
        
        
        // นี่คือส่วนที่ "ซ้อน" ครับ
        'shelter' => [
            'name'    => $row['shelter_name'],
            'contact' => $row['shelter_contact']
        ]
    ];
    
    // 6. ล้างขยะ Warning (ถ้ามี)
    ob_clean(); 
    
    // 7. ส่ง JSON ที่ "จัดรูปแบบแล้ว" กลับไป
    echo json_encode($pet_data);

} else {
    // ถ้าไม่พบ pet ID นี้
    http_response_code(404); // Not Found
    echo json_encode(['error' => 'Pet not found.']);
}

$stmt->close();
$mysqli->close();
?>