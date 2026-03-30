<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->query("SELECT * FROM companies ORDER BY name ASC");
    echo json_encode(["success" => true, "companies" => $stmt->fetchAll()]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));
if ($data && isset($data->action) && $data->action === 'add') {
    // Basic verification - checking role by user ID
    $user_id = $data->user_id;
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if($user && ($user['role'] === 'Admin' || $user['role'] === 'Supervisor')) {
        $name = $data->name;
        $description = $data->description;
        try {
            $stmt = $pdo->prepare("INSERT INTO companies (name, description) VALUES (?, ?)");
            $stmt->execute([$name, $description]);
            echo json_encode(["success" => true, "message" => "تم إضافة الشركة بنجاح"]);
        } catch(PDOException $e) {
            echo json_encode(["success" => false, "message" => "اسم الشركة موجود بالفعل"]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "غير مصرح لك بإضافة شركة"]);
    }
}
?>
