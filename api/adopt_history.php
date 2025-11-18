<?php
// (ไฟล์ api/adopt_history.php - ฉบับแก้ไข)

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

// --- 2. ‼️ (SQL CHECK) - ใช้ "ชื่อจริง" ทั้งหมดที่เราเรียนรู้มา ‼️ ---
$sql = "SELECT 
            ar.request_status,
            ar.request_date,
            p.pet_name AS name,     
            s.shelters_name
        FROM adoption_requests ar  
        LEFT JOIN pets p ON ar.pet_id = p.pet_id
        LEFT JOIN shelters s ON ar.shelter_id = s.shelter_id
        WHERE ar.user_id = ?
        ORDER BY ar.request_date DESC";
// --------------------------------------------------
        
$stmt = $mysqli->prepare($sql); // ‼️‼️ (FIX 1) - แก้ $conn -> $mysqli ‼️‼️
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$history_data = []; 

while($row = $result->fetch_assoc()) {
    
    $row['request_date_formatted'] = date("M d, Y", strtotime($row['request_date']));
    
    if ($row['request_status'] == 'Completed') {
        $row['status_text'] = 'Completed';
        $row['status_class'] = 'status-completed';
    } elseif ($row['request_status'] == 'Cancelled' || $row['request_status'] == 'Rejected') {
        $row['status_text'] = $row['request_status'];
        $row['status_class'] = 'status-cancelled';
    } else { 
        $row['status_text'] = 'Pending Approval';
        $row['status_class'] = 'status-pending';
    }
    
    $history_data[] = $row; 
}

ob_clean();
echo json_encode($history_data); 

$stmt->close();
$mysqli->close(); // ‼️‼️ (FIX 2) - แก้ $conn -> $mysqli ‼️‼️
?>
