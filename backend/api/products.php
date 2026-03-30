<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $category = $_GET['category'] ?? null;
    $brand = $_GET['brand'] ?? null;
    $query = "SELECT * FROM products WHERE 1=1";
    $params = [];
    if ($category && $category !== 'all') { $query .= " AND category = ?"; $params[] = $category; }
    if ($brand && $brand !== 'all') { $query .= " AND brand = ?"; $params[] = $brand; }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    echo json_encode(["success" => true, "products" => $stmt->fetchAll()]);
    exit();
}

// Handling POST for Add/Delete
$action = $_POST['action'] ?? null;
if ($action === 'add' || $action === 'delete') {
    $user_id = $_POST['user_id'] ?? null;
    if(!$user_id) { echo json_encode(["success"=>false, "message"=>"Unauthorized"]); exit(); }
    
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if(!$user || ($user['role'] !== 'Admin' && $user['role'] !== 'Supervisor')) {
        echo json_encode(["success"=>false, "message"=>"غير مصرح"]); exit();
    }
    
    if ($action === 'delete') {
        if ($user['role'] !== 'Admin') { echo json_encode(["success"=>false, "message"=>"للمدير فقط"]); exit(); }
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(["success"=>true, "message"=>"تم الحذف"]);
        exit();
    }
    
    $name = $_POST['name'];
    $price = $_POST['price'];
    $description = $_POST['description'];
    $category = $_POST['category'];
    $brand = $_POST['brand'];
    
    $imagePath = 'assets/images/default.jpg';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../../uploads/';
        if(!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $filename = time() . '_' . basename($_FILES['image']['name']);
        $targetFile = $uploadDir . $filename;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
            $imagePath = 'uploads/' . $filename;
        }
    }
    
    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO products (name, price, description, category, brand, image) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $price, $description, $category, $brand, $imagePath]);
        echo json_encode(["success"=>true, "message"=>"تم إضافة المنتج بنجاح"]);
    }
} else {
    echo json_encode(["success"=>false, "message"=>"Invalid action"]);
}
?>
