<?php
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

require '../config.php';

$userid = $_GET['userid'] ?? '';

if (!$userid) {
    http_response_code(400);
    echo json_encode(["error" => "Missing userid"]);
    exit;
}

$out = [];

$stmt = $conn->prepare("
    SELECT userid, fine, firstName, lastName, email, phone, created_at
    FROM member
    WHERE userid = ?
");

if(!$stmt){
    echo json_encode(["error"=>$conn->error]);
    exit;
}

$stmt->bind_param("i", $userid);
$stmt->execute();

$res = $stmt->get_result();

if ($res->num_rows === 0) {
    http_response_code(404);
    echo json_encode(["error" => "Member not found"]);
    exit;
}

$out = $res->fetch_assoc();


$stmt = $conn->prepare("
    SELECT COUNT(*) AS active
    FROM borrows
    WHERE userid = ? AND ReturnDate IS NULL
");

$stmt->bind_param("i", $userid);
$stmt->execute();

$out['active_loans'] = $stmt->get_result()->fetch_assoc()['active'];


$days = 30;

$stmt = $conn->prepare("
    SELECT 
        d.Title,
        b.BorrowDate,
        b.ReturnDate,
        DATE_ADD(b.BorrowDate, INTERVAL ? DAY) AS DueDate
    FROM borrows b
    JOIN document d ON d.DocID = b.DocID
    WHERE b.userid = ?
    ORDER BY b.BorrowDate DESC
");

$stmt->bind_param("ii", $days, $userid);
$stmt->execute();

$loans = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$out['total_loans'] = count($loans);
$out['recent_loans'] = array_slice($loans, 0, 5);


echo json_encode($out);
