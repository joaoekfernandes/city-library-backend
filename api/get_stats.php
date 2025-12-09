<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

require '../config.php';

$stats = [];

/* ============================
   BRANCHES
============================ */
$branches = $conn->query("SELECT BranchID, Address FROM lib_branch ORDER BY BranchID");
$stats["branches"] = $branches->fetch_all(MYSQLI_ASSOC);

/* ============================
   TOP BORROWERS PER BRANCH (limit 10)
============================ */
$q1 = $conn->query("
    SELECT 
        m.BranchID,
        CONCAT(m.firstName,' ',m.lastName) AS name,
        COUNT(b.borrow_id) AS total_borrowed
    FROM member m
    LEFT JOIN borrows b ON b.userid = m.userid
    GROUP BY m.BranchID, m.userid
    ORDER BY m.BranchID, total_borrowed DESC;
");

$borrowers = [];

while ($row = $q1->fetch_assoc()) {
    $branch = $row["BranchID"];

    // Initialize branch array if missing
    if (!isset($borrowers[$branch])) {
        $borrowers[$branch] = [];
    }

    // Only store up to 10 per branch
    if (count($borrowers[$branch]) < 10) {
        $borrowers[$branch][] = $row;
    }
}

$stats["topBorrowers"] = $borrowers;

/* ============================
   TOP BOOKS PER BRANCH (limit 10)
============================ */
$q2 = $conn->query("
    SELECT
        m.BranchID,
        d.Title,
        COUNT(*) AS borrow_count
    FROM borrows b
    JOIN member m ON m.userid = b.userid
    JOIN document d ON d.DocID = b.DocID
    GROUP BY m.BranchID, d.DocID
    ORDER BY m.BranchID, borrow_count DESC;
");

$books = [];

while ($row = $q2->fetch_assoc()) {
    $branch = $row["BranchID"];

    if (!isset($books[$branch])) {
        $books[$branch] = [];
    }

    if (count($books[$branch]) < 10) {
        $books[$branch][] = $row;
    }
}

$stats["topBooksBranch"] = $books;

/* ============================
   TOP 10 BOOKS OF THE CURRENT YEAR
============================ */
$q3 = $conn->query("
    SELECT 
        d.DocID,
        d.Title,
        COUNT(b.borrow_id) AS borrow_count
    FROM borrows b
    JOIN document d ON d.DocID = b.DocID
    WHERE YEAR(b.BorrowDate) = YEAR(CURDATE())
    GROUP BY d.DocID
    ORDER BY borrow_count DESC
    LIMIT 10;
");
$stats["topBooksYear"] = $q3->fetch_all(MYSQLI_ASSOC);

/* ============================
   AVERAGE FINE
============================ */
$q4 = $conn->query("SELECT AVG(fine) AS avg_fine FROM member");
$stats["averageFine"] = $q4->fetch_assoc()["avg_fine"] ?? 0;

/* ============================
   OUTPUT
============================ */
echo json_encode($stats);
?>
