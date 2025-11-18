<?php
session_start();
require_once 'connectdatabase.php';
header('Content-Type: application/json');

// --- เช็ค Login และ Role ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access Denied. Administrator privilege required.']);
    die();
}

// --- รองรับ JSON input จาก fetch() ---
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

// อ่านค่าจาก JSON หรือ POST ธรรมดา
$request_id = intval($data['request_id'] ?? ($_POST['request_id'] ?? 0));
$action     = $data['action'] ?? ($_POST['action'] ?? '');

if ($request_id <= 0 || !in_array($action, ['Approved', 'Rejected'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid Request ID or Action.']);
    die();
}

// --- Update Status ---
$sql = "UPDATE adoption_requests SET request_status = ? WHERE request_id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("si", $action, $request_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Request status updated to ' . $action . '.']);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Request not found or no change in status.']);
    }
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error.', 'db_error' => $stmt->error]);
}

$stmt->close();
$mysqli->close();
?>
