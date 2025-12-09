<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header("Access-Control-Allow-Origin: *"); 
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

require '../config.php';


$userid = filter_input(INPUT_GET, 'userid', FILTER_VALIDATE_INT);

if (!$userid) {
    http_response_code(400);
    echo json_encode(["error" => "Missing or invalid userid"]);
    exit;
}


$sql = "
SELECT 
    br.DocID,
    br.CopyNum,
    br.BranchID,
    d.Title,
    b.Author,
    br.BorrowDate,
    DATE_ADD(br.BorrowDate, INTERVAL 30 DAY) AS DueDate
FROM BORROWS br
JOIN DOCUMENT d ON br.DocID = d.DocID
JOIN BOOK b ON d.DocID = b.DocID
WHERE br.userid = ? AND br.ReturnDate IS NULL
ORDER BY DueDate ASC;
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userid);
$stmt->execute();
$result = $stmt->get_result();
$loans = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode($loans);
?>

