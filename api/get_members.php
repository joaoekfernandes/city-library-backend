<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

require '../config.php';

$sql = "SELECT userid, firstName, lastName, phone, BranchID, email, fine FROM member";
$result = $conn->query($sql);

if (!$result) {
    die("SQL ERROR: " . $conn->error);
}

$members = [];

while ($row = $result->fetch_assoc()) {
    $members[] = $row;
}

echo json_encode($members);
?>
