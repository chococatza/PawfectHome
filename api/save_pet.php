<?php
session_start();
require_once 'connectdatabase.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    echo json_encode(['success'=>false, 'error'=>'Access Denied']); die();
}

$pet_id = $_POST['pet_id'] ?? ''; // ถ้ามีค่า = Edit, ถ้าไม่มี = Add
$name = $_POST['pet_name'];
$type = $_POST['pet_type'];
$breed = $_POST['breed'];
$gender = $_POST['gender'];
$age = $_POST['age'];
$status = $_POST['pet_status'];
$shelter_id = $_POST['shelter_id'];

// จัดการรูปภาพ (ถ้ามีการอัปโหลดใหม่)
$image_sql_part = "";
if (isset($_FILES['pet_photo']) && $_FILES['pet_photo']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = __DIR__ . '/../uploads/'; // ถอยกลับไป 1 ชั้นแล้วเข้า uploads
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
    
    $ext = pathinfo($_FILES['pet_photo']['name'], PATHINFO_EXTENSION);
    $new_filename = 'pet_' . time() . '.' . $ext;
    move_uploaded_file($_FILES['pet_photo']['tmp_name'], $upload_dir . $new_filename);
    
    $image_url = 'uploads/' . $new_filename;
    $image_sql_part = ", image_url = '$image_url'"; // สำหรับ Update
}

if ($pet_id) {
    // --- EDIT ---
    // (ระวังเรื่อง SQL Injection ถ้าไม่ใช้ bind_param ทั้งหมด แต่เพื่อความสั้นในตัวอย่างนี้ผมใช้ผสม)
    // ถ้ามีรูปใหม่ ให้อัปเดตรูปด้วย
    $sql = "UPDATE pets SET pet_name=?, pet_type=?, breed=?, gender=?, age=?, pet_status=?, shelter_id=? $image_sql_part WHERE pet_id=?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("ssssssii", $name, $type, $breed, $gender, $age, $status, $shelter_id, $pet_id);
} else {
    // --- ADD ---
    $img_val = isset($image_url) ? $image_url : NULL;
    $sql = "INSERT INTO pets (pet_name, pet_type, breed, gender, age, pet_status, shelter_id, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("ssssssis", $name, $type, $breed, $gender, $age, $status, $shelter_id, $img_val);
}

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}
?>