<?php
session_start();
require_once 'connectdatabase.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') { die(); }

$id = $_POST['shelter_id'] ?? '';
$name = $_POST['shelter_name'];
$contact = $_POST['shelter_contact'];
$address = $_POST['shelter_address'];

if ($id) {
    $stmt = $mysqli->prepare("UPDATE shelters SET shelter_name=?, shelter_contact=?, shelter_address=? WHERE shelter_id=?");
    $stmt->bind_param("sssi", $name, $contact, $address, $id);
} else {
    $stmt = $mysqli->prepare("INSERT INTO shelters (shelter_name, shelter_contact, shelter_address) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $contact, $address);
}

if ($stmt->execute()) echo json_encode(['success' => true]);
else echo json_encode(['success' => false, 'error' => $stmt->error]);
?>
