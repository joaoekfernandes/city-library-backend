<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

require '../config.php';

$sql = "
    SELECT d.DocID, d.Title, d.Publisher, d.NumCopies, COALESCE(b.Author, 'Unknown Author') AS Author
    FROM document d
    LEFT JOIN book b ON d.DocID = b.DocID
    ORDER BY d.DocID DESC
";

$result = $conn->query($sql);

$docs = [];
while ($row = $result->fetch_assoc()) {
    $docs[] = $row;
}

echo json_encode($docs);
?>
