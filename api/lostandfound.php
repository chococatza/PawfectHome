<?php
// (ไฟล์ api/lostandfound.php - ฉบับแก้ไข)

session_start(); 
require_once 'connectdatabase.php'; // (มี $mysqli)
header('Content-Type: application/json');

// --- 1. เช็ค Login (โค้ดเดิม) ---
if (!isset($_SESSION['user_id'])) {
    http_response_code(401); 
    echo json_encode(['success' => false, 'error' => 'You must be logged in to file a report.']);
    die();
}
$user_id = $_SESSION['user_id']; // (ID อัตโนมัติ)

// --- 2. เช็ค Method (โค้ดเดิม) ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); 
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    die();
}

// --- 3. รับค่า (โค้ดเดิม) ---
$report_type     = $_POST['report_type'] ?? '';
$pet_name        = $_POST['pet_name'] ?? null;
$pet_type        = $_POST['pet_type'] ?? '';
$breed           = $_POST['breed'] ?? null;
$last_location   = $_POST['last_location'] ?? null;
$date_lost_found = $_POST['date_lost_found'] ?? null;
$details         = $_POST['description'] ?? null; 
$reporter_name   = $_POST['contact_name'] ?? null;
$reporter_phone  = $_POST['contact_phone'] ?? null; 

// --- 4. Validate (โค้ดเดิม) ---
$errors = [];
// ... (โค้ด Validation เดิมของคุณดีอยู่แล้ว) ...
if (empty($pet_type)) { $errors[] = "Pet type is required."; }
if (empty($last_location)) { $errors[] = "Last location is required."; }
// ... (ฯลฯ) ...

// --- 5. Upload Image (โค้ดเดิม) ---
$photo_path = null;
if (isset($_FILES['pet_photo']) && $_FILES['pet_photo']['error'] === UPLOAD_ERR_OK) {
    // ... (โค้ด Upload Image เดิมของคุณดีอยู่แล้ว) ...
    $upload_dir = __DIR__ . '/uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    $ext = pathinfo($_FILES['pet_photo']['name'], PATHINFO_EXTENSION);
    $new_filename = 'pet_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
    $target_path = $upload_dir . $new_filename;
    if (move_uploaded_file($_FILES['pet_photo']['tmp_name'], $target_path)) {
        $photo_path = 'uploads/' . $new_filename; 
    } else {
        $errors[] = "Cannot upload photo.";
    }
}

// --- 6. จัดการ Errors (โค้ดเดิม) ---
if (!empty($errors)) {
    http_response_code(400); 
    echo json_encode(['success' => false, 'errors' => $errors]);
    die();
}

// --- 7. ‼️‼️ (FIX 1) - แก้ไข SQL INSERT ‼️‼️ ---
// (ผม "เดา" ว่าตารางคุณชื่อ `pet_reports` (เก็บทั้ง Lost/Found)
// (ถ้าชื่อ `found_reports` จริงๆ ก็แก้กลับได้ครับ)
$stmt = $mysqli->prepare("
    INSERT INTO found_reports 
    (user_id, report_type, pet_name, pet_type, breed, last_location, date_lost_found, details, photo_path, reporter_name, reporter_phone)
    -- ‼️ (เพิ่ม 'user_id' เข้าไปในคอลัมน์)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    -- ‼️ (เพิ่ม '?' เข้าไปอีก 1 ตัว)
");

// --- 8. ‼️‼️ (FIX 2) - แก้ไข BIND PARAM ‼️‼️ ---
// (ตอนนี้เรามี 11 คอลัมน์ และ 11 ตัวแปร - ถูกต้องแล้ว)
$stmt->bind_param(
    "issssssssss",  // (11 ประเภท)
    $user_id,       // (11 ตัวแปร)
    $report_type,
    $pet_name,
    $pet_type,
    $breed,
    $last_location,
    $date_lost_found,
    $details,
    $photo_path,
    $reporter_name,
    $reporter_phone
);

// --- 9. ‼️‼️ (FIX 3) - แก้ไขโครงสร้าง IF/ELSE ‼️‼️ ---
// (เราจะมี if/else แค่ "ชั้นเดียว")

if ($stmt->execute()) {
    // --- (A) บันทึก Report หลัก "สำเร็จ" ---
    
    $new_report_id = $stmt->insert_id; // <-- ดึง ID ของ Report ที่เพิ่งสร้าง

    // --- 🚀 (เริ่ม) โค้ดส่วนขยายสำหรับ "หาคู่" และ "สร้าง Noti" ---
    // --- 🚀 (เริ่ม) โค้ดส่วนขยาย (เวอร์ชัน "เช็ค Error") ---
    $found_matches_count = 0; // (ตั้งค่าเริ่มต้น)
    
    // (เราจะหาคู่ "ก็ต่อเมื่อ" User คนนี้เพิ่งแจ้ง "หาย" (Lost))
    if ($report_type == 'lost') {
        
        // (SQL CHECK 1: ตาราง 'pet_reports')
        $match_sql = "SELECT user_id, report_id FROM pet_reports 
                      WHERE report_type = 'found' 
                      AND pet_type = ? 
                      AND breed = ?
                      AND user_id != ?";
                      
        $match_stmt = $mysqli->prepare($match_sql);
        $match_stmt->bind_param("ssi", $pet_type, $breed, $user_id);
        $match_stmt->execute();
        $matches = $match_stmt->get_result();

        // (SQL CHECK 2: ตาราง 'notifications')
        $noti_sql = "INSERT INTO notifications (user_id, noti_message, noti_link) VALUES (?, ?, ?)";
        $noti_stmt = $mysqli->prepare($noti_sql);

        while ($match = $matches->fetch_assoc()) {
            $found_matches_count++;
            
            // 1. แจ้งเตือน "เรา" (คนที่เพิ่งแจ้งหาย)
            $link_to_found_report = "pet_report_detail.html?id=" . $match['report_id'];
            $message_for_owner = "We found a pet report that might match your missing pet! (Type: $pet_type, Breed: $breed)";
            
            // ‼️ (FIX 1) "เช็ค Error" ตอน INSERT ‼️
            $noti_stmt->bind_param("iss", $user_id, $message_for_owner, $link_to_found_report);
            if (!$noti_stmt->execute()) {
                // (ถ้า INSERT พัง -> หยุดทุกอย่าง แล้วส่ง Error นี้กลับไป)
                http_response_code(500); 
                echo json_encode(['success' => false, 'error' => 'Failed to create notification (1)', 'db_error' => $noti_stmt->error]);
                die();
            }

            // 2. แจ้งเตือน "เขา" (คนที่เคยแจ้งพบไว้)
            $link_to_lost_report = "pet_report_detail.html?id=" . $new_report_id;
            $message_for_finder = "Someone just filed a report for a pet that matches the one you found! (Type: $pet_type, Breed: $breed)";
            
            // ‼️ (FIX 2) "เช็ค Error" ตอน INSERT ‼️
            $noti_stmt->bind_param("iss", $match['user_id'], $message_for_finder, $link_to_lost_report);
            if (!$noti_stmt->execute()) {
                // (ถ้า INSERT พัง -> หยุดทุกอย่าง แล้วส่ง Error นี้กลับไป)
                http_response_code(500); 
                echo json_encode(['success' => false, 'error' => 'Failed to create notification (2)', 'db_error' => $noti_stmt->error]);
                die();
            }
        }
        
        $match_stmt->close();
        if (isset($noti_stmt)) $noti_stmt->close();
    }
    // --- 🚀 (จบ) โค้ดส่วนขยาย ---
    // --- 🚀 (จบ) โค้ดส่วนขยาย ---
    

    // (ส่ง JSON "สำเร็จ" กลับไป)
    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Report submitted successfully.',
        'report_id' => $new_report_id,
        'matches_found' => $found_matches_count
    ]);
    
} else {
    // --- (B) บันทึก Report หลัก "ล้มเหลว" ---
    http_response_code(500); 
    echo json_encode([
        'success' => false,
        'error' => 'Database error. Could not save report.',
        'db_error' => $stmt->error
    ]);
}

$stmt->close();
$mysqli->close();

?>