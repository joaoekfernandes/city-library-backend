<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$title = urlencode($_GET['title']);

$url = "https://www.googleapis.com/books/v1/volumes?q=intitle:$title";

$response = file_get_contents($url);
$data = json_decode($response, true);

if (!$data || empty($data['items'])) {
    echo json_encode(["cover" => null]);
    exit;
}

$thumbnail = $data['items'][0]['volumeInfo']['imageLinks']['thumbnail'] ?? null;

if ($thumbnail) {
    $thumbnail = str_replace("http://", "https://", $thumbnail);
}


echo json_encode(["cover" => $thumbnail]);
?>
