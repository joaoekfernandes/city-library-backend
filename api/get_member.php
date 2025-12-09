<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

require '../config.php';

$userid = $_GET['userid'] ?? null;

$stmt = $conn->prepare("SELECT userid, firstname, lastname, phone, profile_image, joinedDate, email FROM member WHERE userid = ?");
$stmt->bind_param("s", $userid);
$stmt->execute();
$result = $stmt->get_result();

echo json_encode($result->fetch_assoc());
?>
