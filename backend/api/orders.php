<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"));

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = $_GET['user_id'] ?? null;
    $action = $_GET['action'] ?? null;
    if ($action === 'history' && $user_id) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$user_id]);
        $orders = $stmt->fetchAll();
        
        foreach($orders as &$order) {
            $stmt = $pdo->prepare("SELECT oi.quantity, oi.price, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
            $stmt->execute([$order['id']]);
            $order['items'] = $stmt->fetchAll();
        }
        echo json_encode(["success" => true, "orders" => $orders]);
    }
    exit();
}

if ($data && isset($data->action) && $data->action === 'checkout') {
    $user_id = isset($data->user_id) && $data->user_id !== null ? $data->user_id : null;
    $guest_id = $data->guest_id ?? null;
    
    $guest_name = $data->name ?? null;
    $guest_email = $data->email ?? null;
    $guest_phone = $data->phone ?? null;
    $guest_address = $data->address ?? null;
    
    // Ensure one user logic
    if (!$user_id && !$guest_id) { echo json_encode(["success" => false, "message" => "سلة فارغة"]); exit(); }

    $query = "SELECT c.quantity, p.price, p.id as product_id, p.name FROM cart c JOIN products p ON c.product_id = p.id WHERE ";
    $params = [];
    if ($user_id) { $query .= "c.user_id = ?"; $params[] = $user_id; }
    else { $query .= "c.guest_id = ?"; $params[] = $guest_id; }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
    
    if (count($items) === 0) {
        echo json_encode(["success" => false, "message" => "السلة فارغة"]); exit();
    }
    
    $total = 0;
    foreach($items as $i) { $total += ($i['price'] * $i['quantity']); }
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, guest_name, guest_email, guest_phone, guest_address, total_amount) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $guest_name, $guest_email, $guest_phone, $guest_address, $total]);
        $order_id = $pdo->lastInsertId();
        
        foreach($items as $i) {
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $i['product_id'], $i['quantity'], $i['price']]);
        }
        
        // Clear cart
        if ($user_id) {
            $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$user_id]);
        } else {
            $pdo->prepare("DELETE FROM cart WHERE guest_id = ?")->execute([$guest_id]);
        }
        
        $pdo->commit();
        echo json_encode(["success" => true, "message" => "تم إرسال الطلب بنجاح", "order_id" => $order_id]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(["success" => false, "message" => "حدث خطأ أثناء معالجة الطلب"]);
    }
}
?>
