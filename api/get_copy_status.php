<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

require "../config.php";

$docId = $_GET['docId'] ?? 0;

$stmt = $conn->prepare("
    SELECT 
        c.CopyNum,
        CASE 
           WHEN b.ReturnDate IS NULL AND b.BorrowDate IS NOT NULL
                THEN 'Borrowed'
           ELSE 'Available'
        END AS status,
        CONCAT(m.firstName, ' ', m.lastName, ' (', m.userid, ')') AS borrower,
        b.BorrowDate
    FROM copy c
    LEFT JOIN (
        SELECT *
        FROM borrows
        WHERE ReturnDate IS NULL
    ) b
      ON b.DocID = c.DocID 
     AND b.CopyNum = c.CopyNum
    LEFT JOIN member m
      ON m.userid = b.userid
    WHERE c.DocID = ?
    GROUP BY c.CopyNum
    ORDER BY c.CopyNum
");


$stmt->bind_param("i", $docId);
$stmt->execute();

echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
