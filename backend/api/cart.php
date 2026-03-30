<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = $_GET['user_id'] ?? null;
    $guest_id = $_GET['guest_id'] ?? null;
    
    if (!$user_id && !$guest_id) {
        echo json_encode(["success" => false]); exit();
    }

    $query = "SELECT c.id as cart_id, c.quantity, p.* FROM cart c JOIN products p ON c.product_id = p.id WHERE ";
    $params = [];
    if ($user_id) {
        $query .= "c.user_id = ?";
        $params[] = $user_id;
    } else {
        $query .= "c.guest_id = ?";
        $params[] = $guest_id;
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    echo json_encode(["success" => true, "cart" => $stmt->fetchAll()]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));
if ($data && isset($data->action)) {
    $user_id = isset($data->user_id) && $data->user_id !== null ? $data->user_id : null;
    $guest_id = $data->guest_id ?? null;
    
    if($data->action === 'add') {
        $product_id = $data->product_id;
        
        $query = "SELECT * FROM cart WHERE product_id = ? AND ";
        $params = [$product_id];
        if ($user_id) { $query .= "user_id = ?"; $params[] = $user_id; }
        else { $query .= "guest_id = ?"; $params[] = $guest_id; }
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $item = $stmt->fetch();
        
        if ($item) {
            $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ?");
            $stmt->execute([$item['id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO cart (user_id, guest_id, product_id) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $guest_id, $product_id]);
        }
        echo json_encode(["success" => true, "message" => "تم إضافة المنتج للسلة"]);
    } 
    else if ($data->action === 'remove') {
        $cart_id = $data->cart_id;
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
        $stmt->execute([$cart_id]);
        echo json_encode(["success" => true]);
    }
    else if ($data->action === 'update_qty') {
        $cart_id = $data->cart_id;
        $qty = $data->quantity;
        if($qty <= 0) {
            $pdo->prepare("DELETE FROM cart WHERE id = ?")->execute([$cart_id]);
        } else {
            $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?")->execute([$qty, $cart_id]);
        }
        echo json_encode(["success" => true]);
    }
    else if ($data->action === 'sync') {
        // Sync guest cart to user cart after login
        if ($user_id && $guest_id) {
            $pdo->prepare("UPDATE cart SET user_id = ?, guest_id = NULL WHERE guest_id = ?")->execute([$user_id, $guest_id]);
            echo json_encode(["success" => true]);
        }
    }
}
?>
