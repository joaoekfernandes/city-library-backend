<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");


require '../config.php';

$data = json_decode(file_get_contents("php://input"), true);
$email = $data['email'] ?? '';
$password = $data['password'] ?? '';

if (!$email || !$password) {
    echo json_encode(["error" => "Missing email or password"]);
    exit;
}

$stmt = $conn->prepare("
    SELECT m.userid, u.password, u.role
    FROM member m
    JOIN users u ON m.userid = u.userid
    WHERE m.email = ?
");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 1) {
    $row = $res->fetch_assoc();

    if (!password_verify($password, $row['password'])) {
        echo json_encode(["error" => "Invalid password"]);
        exit;
    }

    echo json_encode([
        "userid" => $row['userid'],
        "role" => "member"
    ]);
    exit;
}
$stmt = $conn->prepare("
    SELECT l.userid, u.password, u.role
    FROM librarian l
    JOIN users u ON l.userid = u.userid
    WHERE l.email = ?
");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 1) {
    $row = $res->fetch_assoc();

    if (!password_verify($password, $row['password'])) {
        echo json_encode(["error" => "Invalid password"]);
        exit;
    }

    echo json_encode([
        "userid" => $row['userid'],
        "role" => "librarian"
    ]);
    exit;
}


?>
