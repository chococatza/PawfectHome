<?php
require_once 'connectdatabase.php';
header('Content-Type: application/json');
// (Admin ดูได้ทุกคนอยู่แล้ว)
$result = $mysqli->query("SELECT * FROM shelters ORDER BY shelter_id DESC");
$data = [];
while ($row = $result->fetch_assoc()) $data[] = $row;
echo json_encode($data);
?>