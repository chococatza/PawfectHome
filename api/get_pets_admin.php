<?php
session_start();
require_once 'connectdatabase.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    http_response_code(403); die();
}

// ดึงทั้งหมด ไม่สนว่า Available หรือไม่
$sql = "SELECT * FROM pets ORDER BY pet_id DESC";
$result = $mysqli->query($sql);

$pets = [];
while ($row = $result->fetch_assoc()) {
    $pets[] = $row;
}
echo json_encode($pets);
$mysqli->close();
?>