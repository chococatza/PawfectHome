<?php
session_start();
require_once 'connectdatabase.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') { die(); }

$id = $_POST['shelter_id'];
// เช็คก่อนว่ามีสัตว์อยู่ในนี้ไหม (Optional)
$stmt = $mysqli->prepare("DELETE FROM shelters WHERE shelter_id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) echo json_encode(['success' => true]);
else echo json_encode(['success' => false, 'error' => $stmt->error]);
?>