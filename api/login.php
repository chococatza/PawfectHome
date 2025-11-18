<?php
// (ไฟล์ api/login.php - ฉบับอัปเกรด Admin)

session_start();
require_once 'connectdatabase.php'; // (มี $mysqli)
header('Content-Type: application/json');

// ... (โค้ดเช็ค POST, email, password เหมือนเดิม) ...
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { /* ... */ }
$email = trim($_POST["email"] ?? '');
$password = $_POST["password"] ?? '';
if (empty($email) || empty($password)) { /* ... */ }

// --- ‼️ 1. (FIX) แก้ SQL (เพิ่ม 'role') ‼️ ---
$sql = "SELECT 
            user_id AS id,
            user_name, -- (หรือ 'full_name AS name')
            user_password, -- (หรือ 'password_hash')
            role -- ‼️ (เพิ่ม 'role' เข้ามา)
        FROM users 
        WHERE email = ?";
// ------------------------------------
        
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    
    if (password_verify($password, $row["user_password"])) { // (แก้ 'password' ถ้าจำเป็น)
        
        // --- ‼️ 2. (FIX) เก็บ 'role' ลง Session ‼️ ---
        $_SESSION["user_id"] = $row["id"]; 
        $_SESSION["user_name"] = $row["name"];
        $_SESSION["user_role"] = $row["role"]; // ‼️ (เก็บ 'role' ลง Session)

        ob_clean(); 
        echo json_encode([
            'success' => true,
            'message' => 'Login successful!',
            'user_id' => $row["id"],
            'user_name' => $row["user_name"],
            'user_role' => $row["role"] // ‼️ (ส่ง 'role' กลับไปให้ JS ด้วย)
        ]);

    } else {
        http_response_code(401); 
        echo json_encode(['success' => false, 'error' => 'Incorrect password.']);
    }
} else {
    http_response_code(401); 
    echo json_encode(['success' => false, 'error' => 'Email not found.']);
}
$stmt->close();
$mysqli->close();
?>
