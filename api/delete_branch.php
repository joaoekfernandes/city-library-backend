<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require '../config.php';

$data = json_decode(file_get_contents("php://input"), true);
$branchId = $data['BranchID'] ?? null;

if (!$branchId) {
    echo json_encode(["success" => false, "message" => "BranchID required"]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM LIB_BRANCH WHERE BranchID = ?");
$stmt->bind_param("i", $branchId);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Branch deleted"]);
} else {
    echo json_encode(["success" => false, "message" => $stmt->error]);
}

$stmt->close();
?>
