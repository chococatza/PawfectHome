<?php
// (ไฟล์นี้ต้องสร้างใหม่ชื่อ api/get_pets.php)

// 1. เชื่อมต่อ Database
require_once 'connectdatabase.php'; // (ต้องมีตัวแปร $mysqli หรือ $conn)
// 2. บอกว่าเราจะส่ง JSON กลับไป
header('Content-Type: application/json');

// --- 3. (SQL CHECK 1) - "ตัวแปร" ที่ต้องเช็ค ---
// 
// 🚨 นี่คือ "จุดเชื่อมต่อ" ที่สำคัญ
// โค้ด JavaScript ในหน้า adoption.html คาดหวังจะได้
// id, name, pet_type, breed, gender, age, image_url
//
// 1. `pets` -> ต้องเป็น "ชื่อตาราง" สัตว์เลี้ยงของคุณ
// 2. `pet_status` -> ต้องเป็น "ชื่อคอลัมน์" ที่บอกสถานะ
// 3. `'Available'` -> ต้องเป็น "ค่า" ที่บอกว่า "พร้อมรับเลี้ยง"
// 4. `id, pet_name AS name, ...` -> คุณต้องแก้ `pet_name` ให้เป็นคอลัมน์จริง
//    (ถ้าชื่อตรงกัน เช่น `name` ก็ใช้ `name` ได้เลย)
//
// ----------------------------------------------------
$sql = "SELECT 
            pet_id AS id, 
            shelter_id,
            pet_name, 
            pet_type, 
            breed, 
            gender, 
            age, 
            pet_status,
            microchip_id
        FROM pets 
        WHERE pet_status = 'Available'";

// 4. สั่งรันคำสั่ง SQL
// (ใช้ $mysqli หรือ $conn ขึ้นอยู่กับไฟล์ connectdatabase.php ของคุณ)
$result = $mysqli->query($sql);

// 5. เช็คว่า SQL พังหรือไม่
if (!$result) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'Database query failed: ' . $mysqli->error]);
    die();
}

// 6. สร้าง "ตะกร้า" (Array) เปล่าๆ
$pets = [];

// 7. วนลูปดึงข้อมูลใส่ตะกร้า
while ($row = $result->fetch_assoc()) {
    $pets[] = $row;
}

// 8. ส่งตะกร้า (Array) ทั้งหมดกลับไปเป็น JSON
echo json_encode($pets);

$mysqli->close();
?>