<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

require '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

$userid = $data['userid'];
$firstName = $data['firstName'];
$lastName = $data['lastName'];
$phone = $data['phone'];
$profile_image = $data['profile_image'];

if (!$userid || !$firstName || !$lastName) {
    echo json_encode(["error" => "Missing fields"]);
    exit;
}

$stmt = $conn->prepare("
    UPDATE member 
    SET firstname = ?, lastname = ?, phone = ?, profile_image = ?
    WHERE userid = ?
");
$stmt->bind_param("sssss", $firstName, $lastName, $phone, $profile_image, $userid);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["error" => "Database update failed"]);
}
?>
