<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

/**
 * A helper function to standardize sending JSON responses.
 *
 * @param mixed $data The data to encode as JSON.
 * @param int $statusCode The HTTP status code to send.
 */
function send_json_response($data, $statusCode = 200) {
    http_response_code($statusCode);
    header("Content-Type: application/json");
    echo json_encode($data);
    exit;
}

header("Access-Control-Allow-Origin: *"); 
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require '../config.php';

if (!$conn || $conn->connect_error) {
    send_json_response(["error" => "Database connection failed: " . ($conn->connect_error ?? 'Unknown Error')], 500);
}

$data = json_decode(file_get_contents("php://input"), true);
$userid = filter_var($data['userid'] ?? null, FILTER_VALIDATE_INT);
$docid = filter_var($data['docid'] ?? null, FILTER_VALIDATE_INT);
$branchid = filter_var($data['branchid'] ?? 1, FILTER_VALIDATE_INT);

if (!$userid || !$docid) {
    send_json_response(["error" => "Invalid or missing userid or docid"], 400);
}

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare("SELECT NumBorrowed FROM member_numborrowed WHERE userid = ? FOR UPDATE");
    if (!$stmt) throw new Exception("Server Error: Could not prepare statement to check member borrow count.");
    $stmt->bind_param("i", $userid);
    $stmt->execute();
    $result = $stmt->get_result();

    $numBorrowed = 0;
    if ($result->num_rows > 0) {
        $numBorrowed = $result->fetch_assoc()['NumBorrowed'];
    } else {
        $stmtInsert = $conn->prepare("INSERT INTO member_numborrowed (userid, NumBorrowed) VALUES (?, 0)");
        $stmtInsert->bind_param("i", $userid);
        $stmtInsert->execute();
    }

    if ($numBorrowed >= 5) {
        throw new Exception("You cannot borrow more than 5 books at once.");
    }

    $sql = "
        SELECT c.CopyNum
        FROM COPY c
        WHERE c.DocID = ? AND c.BranchID = ? AND NOT EXISTS (
            SELECT 1 FROM BORROWS b 
            WHERE b.DocID = c.DocID AND b.CopyNum = c.CopyNum AND b.BranchID = c.BranchID AND b.ReturnDate IS NULL
        )
        LIMIT 1 FOR UPDATE;
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $docid, $branchid);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("No copies available for this document at the specified branch.");
    }

    $targetCopyNum = $result->fetch_assoc()['CopyNum'];

    $borrowDate = date('Y-m-d');
    $stmt = $conn->prepare("INSERT INTO BORROWS (userid, DocID, CopyNum, BranchID, BorrowDate, ReturnDate) VALUES (?, ?, ?, ?, ?, NULL)");
    $stmt->bind_param("iiiss", $userid, $docid, $targetCopyNum, $branchid, $borrowDate);
    $stmt->execute();

    $stmt = $conn->prepare("UPDATE member_numborrowed SET NumBorrowed = NumBorrowed + 1 WHERE userid = ?");
    $stmt->bind_param("i", $userid);
    $stmt->execute();

    $conn->commit();

    send_json_response([
        "success" => true,
        "message" => "Book borrowed successfully!",
        "BorrowDate" => $borrowDate,
        "DueDate" => date('Y-m-d', strtotime('+20 days', strtotime($borrowDate))),
        "DocID" => $docid,
        "CopyNum" => $targetCopyNum,
        "BranchID" => $branchid
    ]);

} catch (Exception $e) {
    $conn->rollback();
    send_json_response(["error" => $e->getMessage()], 422);
}
?>