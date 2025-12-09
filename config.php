<?php
$host = "localhost";
$user = "root";   // XAMPP default MySQL username
$pass = "";       // XAMPP default MySQL password is empty
$db   = "city_library";  // your database name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode([
        "success" => false,
        "message" => "DB connection failed: " . $conn->connect_error
    ]));
}
?>
