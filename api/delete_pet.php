<?php
session_start();
require_once 'connectdatabase.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') { die(); }

$id = $_POST['pet_id'];
$stmt = $mysqli->prepare("DELETE FROM pets WHERE pet_id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}
?>
