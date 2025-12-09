<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

require '../config.php';

if (!$conn) {
    die("DB CONNECTION FAILED: " . mysqli_connect_error());
}

$sql = "
SELECT 
    borrows.borrow_id,
    borrows.userid AS userid,
    borrows.DocID,
    borrows.CopyNum,
    borrows.BranchID,
    borrows.BorrowDate,
    borrows.ReturnDate,
    member.firstName,
    member.lastName,
    member.email,
    member.phone,
    member.BranchID,
    document.Title AS documentTitle
FROM borrows
JOIN member ON borrows.userid = member.userid
JOIN document ON borrows.DocID = document.DocID

";

$result = $conn->query($sql);

if (!$result) {
    die("SQL ERROR: " . $conn->error);
}

$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

echo json_encode($rows);
?>
