<?php
require '../config.php';

if (!isset($_POST['borrow_id'])) {
    echo json_encode(['success' => false, 'message' => 'borrow_id missing']);
    exit;
}

$borrow_id = $_POST['borrow_id'];


$stmt = $conn->prepare("
    SELECT userid, BorrowDate
    FROM borrows
    WHERE borrow_id = ?
");
$stmt->bind_param("i", $borrow_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Borrow not found']);
    exit;
}

$row = $result->fetch_assoc();
$userid = $row['userid'];
$borrowDate = new DateTime($row['BorrowDate']);


$dueDate = clone $borrowDate;
$dueDate->modify('+30 days');

$returnDate = new DateTime();
$interval = $dueDate->diff($returnDate);
$lateDays = ($returnDate > $dueDate) ? $interval->days : 0;

$fine = $lateDays * 0.25;


$stmt2 = $conn->prepare("
    UPDATE borrows
    SET ReturnDate = ?
    WHERE borrow_id = ?
");
$returnFormatted = $returnDate->format('Y-m-d');
$stmt2->bind_param("si", $returnFormatted, $borrow_id);
$stmt2->execute();


if ($fine > 0) {
    $stmt3 = $conn->prepare("
        UPDATE member
        SET fine = fine + ?
        WHERE userid = ?
    ");
    $stmt3->bind_param("di", $fine, $userid);
    $stmt3->execute();
}

echo json_encode([
    'success' => true,
    'message' => 'Book returned successfully',
    'fine_added' => $fine
]);
