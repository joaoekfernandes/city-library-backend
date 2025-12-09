<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require '../config.php';

$branchId = $_GET['branchId'] ?? null;

if (!$branchId) {
    echo json_encode(["error" => "Branch ID is required"]);
    exit;
}

$stmt = $conn->prepare("
    SELECT userid, firstName, lastName, email, phone 
    FROM librarian 
    WHERE BranchID = ?
");
$stmt->bind_param("i", $branchId);
$stmt->execute();
$librarians_result = $stmt->get_result();

$librarians = [];
while ($row = $librarians_result->fetch_assoc()) {
    $librarians[] = $row;
}
$stmt->close();

$stmt = $conn->prepare("
    SELECT userid, firstName, lastName, email, phone 
    FROM MEMBER 
    WHERE BranchID = ?
");
$stmt->bind_param("i", $branchId);
$stmt->execute();
$members_result = $stmt->get_result();

$members = [];
while ($row = $members_result->fetch_assoc()) {
    $members[] = $row;
}
$stmt->close();

echo json_encode([
    "librarians" => $librarians,
    "members" => $members
]);
?>
