<?php
// Remove any whitespace above this line
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require '../config.php';


$input = file_get_contents("php://input");
$data = json_decode($input, true);

$firstname = $data['firstname'] ?? '';
$lastname  = $data['lastname'] ?? '';
$email     = $data['email'] ?? '';
$phone     = $data['phone'] ?? '';
$password  = $data['password'] ?? '';
$role      = $data['role'] ?? 'member';

if (!$firstname || !$lastname || !$email || !$password) {
    echo json_encode(["error" => "Missing required fields"]);
    exit();
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

try {
    $conn->begin_transaction();

    $stmt1 = $conn->prepare("INSERT INTO users (password, role, address) VALUES (?, ?, NULL)");
    $stmt1->bind_param("ss", $hashedPassword, $role);
    if (!$stmt1->execute()) {
        throw new Exception($stmt1->error);
    }

    $userid = $conn->insert_id;

    $stmt2 = $conn->prepare("INSERT INTO member (userid, firstname, lastname, email, phone) VALUES (?, ?, ?, ?, ?)");
    $stmt2->bind_param("issss", $userid, $firstname, $lastname, $email, $phone);
    if (!$stmt2->execute()) {
        throw new Exception($stmt2->error);
    }

    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "User registered successfully",
        "userid" => $userid,
        "role" => $role
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
}

$stmt1->close();
$stmt2->close();
$conn->close();
