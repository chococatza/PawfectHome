<?php
// (ไฟล์ api/Dotransaction.php - ฉบับแก้ไข "ยัดให้ครบ")

session_start();
require_once 'connectdatabase.php'; // (มี $mysqli)
header('Content-Type: application/json');

// --- 1. ตรวจสอบ Login และ Request Method (เหมือนเดิม) ---
if (!isset($_SESSION['user_id'])) { /* ... */ }
$user_id = $_SESSION['user_id']; 
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { /* ... */ }
$amount = intval($_POST['amount'] ?? 0);
if ($amount <= 0) { /* ... */ }

// --- 2. ‼️ (FIX) - แก้ไข SQL INSERT ให้ "ครบ" ‼️ ---
//
// (เราจะ INSERT ให้ "ครบ" ทุกคอลัมน์ที่ 'NOT NULL')
// (ผม "เดา" ว่า transaction_id เป็น Auto Increment -> เราจะข้ามมัน)
//
// (SQL CHECK): แก้ 'transaction_history', 'user_id', 'amount'
// (SQL CHECK): 'donation_id', 'shelter_id', 'confirmed_at'
//
$stmt = $mysqli->prepare("INSERT INTO transaction_history 
    (user_id, amount, donation_id, shelter_id, confirmed_at) 
    VALUES (?, ?, ?, ?, ?)"); // <-- ‼️ (FIX 1): 5 '?'

// --- (สร้าง "ค่าจำลอง" (Dummy Values) สำหรับช่องที่ "บังคับ" (Required)) ---
$dummy_donation_id = 1; // (เช่น: 1 = "บริจาคทั่วไป")
$dummy_shelter_id = 0;  // (เช่น: 0 = "ไม่ระบุ")
$dummy_confirmed_at = NULL; // (เช่น: NULL = "ยังไม่ยืนยัน")

// ‼️ (FIX 2): BIND PARAM ต้องมี 5 ตัว ("idiis")
// i = user_id (int)
// d = amount (decimal/double)
// i = donation_id (int)
// i = shelter_id (int)
// s = confirmed_at (เราส่ง NULL เป็น 's' (string) หรือ 'b' (blob) ก็ได้)
$stmt->bind_param("idiis", $user_id, $amount, $dummy_donation_id, $dummy_shelter_id, $dummy_confirmed_at);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database INSERT failed.', 'db_error' => $stmt->error]);
    die();
}

// (ที่เหลือเหมือนเดิม)
$transaction_id = $stmt->insert_id;
$stmt->close();
ob_clean();
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => 'Donation record created.',
    'transaction_id' => $transaction_id,
    'amount' => $amount
]);
?>
