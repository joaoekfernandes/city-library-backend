<?php
// Debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

require '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data['address'])) {
    http_response_code(400);
    echo json_encode(["success"=>false, "error"=>"Missing address"]);
    exit;
}

$address = $data['address'];

$sql = "
INSERT INTO LIB_BRANCH 
(Address) 
VALUES (?)
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(["success"=>false, "error"=>$conn->error]);
    exit;
}

$stmt->bind_param("s", $address);

if ($stmt->execute()) {
    echo json_encode(["success"=>true, "BranchID"=>$stmt->insert_id]);
} else {
    echo json_encode(["success"=>false, "error"=>$stmt->error]);
}
?>
