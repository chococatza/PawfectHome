<?php
// (ไฟล์ api/get_notifications.php - ฉบับแก้ไข)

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

// --- 2. ‼️ (SQL CHECK) - แก้ "ชื่อคอลัมน์จริง" (Real Names) ‼️ ---
//
// 1. ตาราง 'notifications' ?
// 2. JS คาดหวัง: 'message', 'link', 'is_read', 'created_at'
// 3. (แก้ 'created_at' -> 'noti_date AS created_at' (หรือชื่อจริง))
//
$sql = "SELECT 
            noti_message, 
            noti_link, 
            is_read, 
            created_at AS created_at  -- ‼️ (แก้บรรทัดนี้! เช่น 'noti_date AS created_at')
        FROM notifications 
        WHERE user_id = ?
        ORDER BY created_at DESC"; // ‼️ (และแก้ 'ORDER BY' ด้วย! เช่น 'ORDER BY noti_date DESC')
// --------------------------------------------------
        
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$notifications = []; // (ตะกร้าเปล่า)

while ($row = $result->fetch_assoc()) {
    // ‼️ (JS คาดหวัง 'created_at' เพื่อมาจัดรูปแบบ 'time_ago')
    $row['time_ago'] = date("M d, Y", strtotime($row['created_at'])); 
    $notifications[] = $row; 
}

ob_clean();
echo json_encode($notifications); // (ส่งตะกร้า (Array) กลับไป)

$stmt->close();
$mysqli->close();
?>
