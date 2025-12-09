<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

require "../config.php";

$term = "%".($_GET['term'] ?? "")."%";

$stmt = $conn->prepare("
    SELECT DocID, Title
    FROM document
    WHERE Title LIKE ?
");

$stmt->bind_param("s", $term);
$stmt->execute();

echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
