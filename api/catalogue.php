<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header("Access-Control-Allow-Origin: *"); 
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

require '../config.php';

$search = $_GET['search'] ?? '';

$sql = "
SELECT 
    d.DocID,
    d.Title,
    b.Author,
    d.Publisher,
    d.NumCopies,
    COALESCE(bc.coverURL, NULL) AS coverURL,
    (d.NumCopies - COUNT(br.DocID)) AS available
FROM document d
JOIN book b ON d.DocID = b.DocID
LEFT JOIN book_cover bc ON bc.DocID = d.DocID
LEFT JOIN borrows br 
    ON d.DocID = br.DocID 
    AND br.ReturnDate IS NULL
";

$params = [];
if (!empty($search)) {
    $sql .= " WHERE d.Title LIKE ? OR b.Author LIKE ? OR d.Publisher LIKE ?";
    $likeSearch = "%$search%";
    $params = [$likeSearch, $likeSearch, $likeSearch];
}

$sql .= " GROUP BY d.DocID, d.Title, b.Author, d.Publisher ORDER BY d.Title ASC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param("sss", ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$books = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode($books);
?>
