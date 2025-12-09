<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");


require '../config.php';

$sql = "
    SELECT 
        d.DocID,
        d.Title,
        d.Publisher,
        d.NumCopies,
        COALESCE(b.Author,'Unknown Author') AS Author,

        COALESCE(bc.coverURL, NULL) AS coverURL,

        (
            SELECT COUNT(*) FROM copy WHERE DocID = d.DocID
        ) -
        (
            SELECT COUNT(*) FROM borrows 
            WHERE DocID = d.DocID
              AND ReturnDate IS NULL
        ) AS available
    FROM document d
    LEFT JOIN book b ON d.DocID = b.DocID
    LEFT JOIN book_cover bc ON d.DocID = bc.DocID
    ORDER BY d.DocID DESC
";

$result = $conn->query($sql);

$docs = [];
while ($row = $result->fetch_assoc()) {
    $docs[] = $row;
}

echo json_encode($docs);
?>
