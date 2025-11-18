<?php
// (ไฟล์ api/update_profile.php)

session_start();
require_once 'connectdatabase.php'; // (มี $mysqli)
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    die();
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Please login first.']);
    die();
}
$user_id = $_SESSION['user_id'];

// --- (รับค่าจากฟอร์ม - JS ส่งมาถูกแล้ว) ---
// JS ส่ง: 'full_name', 'phone', 'address'
$name_from_form    = $_POST['full_name'] ?? '';
$phone_from_form   = $_POST['phone'] ?? null;
$address_from_form = $_POST['address'] ?? null;

if (empty($name_from_form)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Name cannot be empty.']);
    die();
}

// --- ‼️‼️ (SQL CHECK) - ใช้ "ชื่อคอลัมน์จริง" ใน DB ‼️‼️ ---
// DB ชื่อ: user_name, user_phone, user_address, user_id
//
$sql = "UPDATE users SET 
            user_name = ?,       -- ‼️ (แก้เป็น user_name)
            user_phone = ?,      -- ‼️ (แก้เป็น user_phone)
            user_address = ?     -- ‼️ (แก้เป็น user_address)
        WHERE user_id = ?";    
// ------------------------------------

$stmt = $mysqli->prepare($sql);
$stmt->bind_param("sssi", $name_from_form, $phone_from_form, $address_from_form, $user_id);

if ($stmt->execute()) {
    ob_clean();
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully.']);
    
    $_SESSION['user_name'] = $name_from_form;

} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error. Could not update profile.']);
}

$stmt->close();
$mysqli->close();
?>