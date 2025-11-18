<?php
// เริ่ม session เพื่อเช็ค login
session_start();
// เรียกไฟล์เชื่อมต่อ database
// (ไฟล์นี้ควรกำหนดตัวแปร $mysqli หรือ $conn ที่ใช้เชื่อมต่อ)
require_once 'connectdatabase.php'; 

// --- 1. เช็ค Login (ส่วนที่เพิ่มเข้ามา) ---
if (!isset($_SESSION['user_id'])) {
    // ถ้ายังไม่ login ให้ส่ง Error กลับไปเป็น JSON
    header('Content-Type: application/json');
    http_response_code(401); // Unauthorized
    echo json_encode(['error' => 'Please login first.']);
    die();
}
// ดึง user_id จาก session
$user_id = $_SESSION['user_id'];

// --- 2. ส่วน Logic และดึงข้อมูล (ปรับปรุง SQL) ---

// (ปรับ SQL ให้ดึงเฉพาะ user_id ของคนที่ login อยู่)
$sql = "SELECT id, trans_type, amount, status, created_at 
        FROM transactions 
        WHERE user_id = ? 
        ORDER BY created_at DESC";

// (ใช้ Prepared Statement เพื่อความปลอดภัย)
$stmt = $mysqli->prepare($sql); // หรือ $conn->prepare($sql) ขึ้นอยู่กับชื่อตัวแปรใน connectdatabase.php
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

// --- 3. ส่วนที่แปลงข้อมูลเป็น JSON ---

// สร้าง Array (ตะกร้า) ว่างๆ เพื่อเตรียมเก็บข้อมูล
$transactions_data = [];

// วนลูปดึงข้อมูลจาก $result มาใส่ในตะกร้า
while ($row = $result->fetch_assoc()) {
    
    // จัดรูปแบบข้อมูลให้สวยงามก่อนส่งกลับ (เหมือนที่โค้ดเดิมคุณทำ)
    $row['date_formatted'] = date("M d, Y", strtotime($row['created_at']));
    $row['amount_formatted'] = number_format($row['amount'], 2);
    
    // เอา $row ที่จัดการแล้ว ใส่เข้าไปในตะกร้า
    $transactions_data[] = $row;
}

// --- 4. ส่วนส่งข้อมูลกลับ (สำคัญที่สุด) ---

// บอก Browser ว่าเรากำลังจะส่งข้อมูลแบบ JSON กลับไป
header('Content-Type: application/json');

// แปลง "ตะกร้า" (Array) ของเราให้เป็น "ข้อความ JSON" แล้วส่งกลับไป
echo json_encode($transactions_data);

// จบการทำงาน (ไม่มีโค้ด HTML)
?>