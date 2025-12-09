<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require '../config.php';

$data = json_decode(file_get_contents("php://input"), true);

$title     = trim($data['title'] ?? '');
$publisher = trim($data['publisher'] ?? '');
$author    = trim($data['author'] ?? '');
$isbn      = $data['isbn'] ?? null;
$numCopies = intval($data['numCopies'] ?? 0);
$branchID  = intval($data['branchID'] ?? 0);

if (!$title || !$publisher || !$author || $numCopies < 1 || !$branchID) {
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO document (Title, Publisher, NumCopies)
    VALUES (?, ?, ?)
");

$stmt->bind_param("ssi", $title, $publisher, $numCopies);

if (!$stmt->execute()) {
    echo json_encode(['error' => $stmt->error]);
    exit;
}

$docID = $stmt->insert_id;

$isbnValue = $isbn ?: ('999-' . $docID);

$stmtBook = $conn->prepare("
    INSERT INTO book (DocID, ISBN, Author)
    VALUES (?, ?, ?)
");

$stmtBook->bind_param("iss", $docID, $isbnValue, $author);

if (!$stmtBook->execute()) {
    echo json_encode(['error' => $stmtBook->error]);
    exit;
}


$stmtCopy = $conn->prepare("
    INSERT INTO copy (DocID, CopyNum, BranchID, Num_copies)
    VALUES (?, ?, ?, ?)
");

for ($i = 1; $i <= $numCopies; $i++) {
    $stmtCopy->bind_param("iiii", $docID, $i, $branchID, $numCopies);

    if (!$stmtCopy->execute()) {
        echo json_encode(['error' => $stmtCopy->error]);
        exit;
    }
}


$cover = fetchCover($title);

$stmtCover = $conn->prepare("
    INSERT INTO book_cover (DocID, coverURL)
    VALUES (?, ?)
    ON DUPLICATE KEY UPDATE coverURL = VALUES(coverURL)
");

$stmtCover->bind_param("is", $docID, $cover);
$stmtCover->execute();


echo json_encode([
    "success"  => true,
    "DocID"    => $docID,
    "coverURL" => $cover
]);

function fetchCover($title)
{
    $title = urlencode($title);

    $url = "https://www.googleapis.com/books/v1/volumes?q=intitle:$title";

    $opts = [
        "http" => [
            "method"  => "GET",
            "timeout" => 3   // seconds
        ]
    ];

    $context = stream_context_create($opts);

    $response = @file_get_contents($url, false, $context);

    if (!$response) {
        return null;
    }

    $data = json_decode($response, true);

    $thumb = $data['items'][0]['volumeInfo']['imageLinks']['thumbnail'] ?? null;

    if ($thumb) {
        $thumb = str_replace('http://','https://',$thumb);
    }

    return $thumb;

}

?>
