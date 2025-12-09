<?php
header("Content-Type: application/json");
echo json_encode([
    "status" => "backend running",
    "message" => "City Library API is online"
]);
?>
