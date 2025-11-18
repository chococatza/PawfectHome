<?php
// (ไฟล์ api/cancel_request.php - สร้างใหม่)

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

// --- 2. เช็ค Method (ต้องเป็น POST) ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); 
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    die();
}

// --- 3. รับ ID ที่จะ "ยกเลิก" (จาก JS) ---
$request_id = intval($_POST['request_id'] ?? 0);

if ($request_id <= 0) {
    http_response_code(400); 
    echo json_encode(['success' => false, 'error' => 'Invalid Request ID.']);
    die();
}

// --- 4. ‼️ (SQL CHECK) - "อัปเดต" สถานะ ‼️ ---
// (เราจะ "อัปเดต" ก็ต่อเมื่อ ID นี้ "เป็นของเรา" (user_id) จริงๆ -> เพื่อความปลอดภัย)
$sql = "UPDATE adoption_requests 
        SET request_status = 'Cancelled' 
        WHERE request_id = ? 
        AND user_id = ?"; // (บังคับว่าต้องเป็นของเราเท่านั้น)

$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ii", $request_id, $user_id);

if ($stmt->execute()) {
    // (เช็คว่า "อัปเดตสำเร็จ" จริงไหม (อาจจะ 0 แถว ถ้า ID ไม่ใช่ของเรา))
    if ($stmt->affected_rows > 0) {
        ob_clean();
        echo json_encode(['success' => true, 'message' => 'Request has been cancelled.']);
    } else {
        http_response_code(403); // Forbidden
        echo json_encode(['success' => false, 'error' => 'You do not have permission to cancel this request.']);
    }
} else {
    http_response_code(500); 
    echo json_encode(['success' => false, 'error' => 'Database error.', 'db_error' => $stmt->error]);
}

$stmt->close();
$mysqli->close();
?>
