<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json");

require '../config.php';

if (!isset($_POST['userid']) || !isset($_POST['branch_id'])) {
    echo json_encode(["error" => "Missing userid or branch_id"]);
    exit;
}

$userid = intval($_POST['userid']);
$branch_id = intval($_POST['branch_id']);

$stmt = $conn->prepare("UPDATE member SET BranchID = ? WHERE userid = ?");
$stmt->bind_param("ii", $branch_id, $userid);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["error" => "Failed to update branch"]);
}

$stmt->close();
$conn->close();
