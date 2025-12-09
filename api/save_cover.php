<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

require "../config.php";

$docID = intval($_GET['docID']);
$title = urlencode($_GET['title']);

$url = "https://www.googleapis.com/books/v1/volumes?q=intitle:$title";

$data = json_decode(file_get_contents($url), true);

$thumbnail = $data['items'][0]['volumeInfo']['imageLinks']['thumbnail'] ?? null;

if ($thumbnail) {
    $thumbnail = str_replace("http://", "https://", $thumbnail);

    $stmt = $conn->prepare("
        INSERT INTO book_cover (DocID, coverURL)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE coverURL = VALUES(coverURL)
    ");
    $stmt->bind_param("is", $docID, $thumbnail);
    $stmt->execute();

    echo json_encode(["cover" => $thumbnail]);
} else {
    echo json_encode(["cover" => null]);
}
