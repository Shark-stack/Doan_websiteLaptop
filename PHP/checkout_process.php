<?php
session_start();
require_once __DIR__ . '/../Config/database.php';

if (!isset($_SESSION['user']['id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Lấy thông tin giỏ hàng
$cart_sql = "SELECT c.id as cart_id FROM carts c WHERE c.user_id = ?";
$cart_stmt = $conn->prepare($cart_sql);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();

if ($cart_result->num_rows === 0) {
    echo "<script>alert('Giỏ hàng trống!'); window.location='../cart.php';</script>";
    exit;
}

$cart_data = $cart_result->fetch_assoc();
$cart_id = $cart_data['cart_id'];

// Lấy sản phẩm trong giỏ hàng
$items_sql = "SELECT ci.product_id, ci.quantity, ci.selected_color, p.name, p.price_discount 
              FROM cart_items ci 
              JOIN products p ON ci.product_id = p.id 
              WHERE ci.cart_id = ?";
$items_stmt = $conn->prepare($items_sql);
$items_stmt->bind_param("i", $cart_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();

if ($items_result->num_rows === 0) {
    echo "<script>alert('Giỏ hàng trống!'); window.location='../cart.php';</script>";
    exit;
}

// Tính tổng tiền và kiểm tra tồn kho
$total_amount = 0;
$order_items = [];

while ($item = $items_result->fetch_assoc()) {
    $subtotal = $item['price_discount'] * $item['quantity'];
    $total_amount += $subtotal;
    $order_items[] = $item;
    
    // Kiểm tra tồn kho
    $stock_check = $conn->prepare("SELECT stock_quantity FROM products WHERE id = ?");
    $stock_check->bind_param("i", $item['product_id']);
    $stock_check->execute();
    $stock = $stock_check->get_result()->fetch_assoc();
    
    if ($stock['stock_quantity'] < $item['quantity']) {
        echo "<script>alert('Sản phẩm {$item['name']} không đủ tồn kho!'); window.location='../cart.php';</script>";
        exit;
    }
}

// Lấy thông tin user
$user_sql = "SELECT full_name, phone, address FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_info = $user_stmt->get_result()->fetch_assoc();

// Tạo mã đơn hàng
$order_code = 'DH' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

// Bắt đầu transaction
$conn->begin_transaction();

try {
    // 1️⃣ Tạo đơn hàng
    $order_sql = "INSERT INTO orders (user_id, order_code, total_amount, status, customer_name, customer_phone, customer_address, payment_method, payment_status) 
                  VALUES (?, ?, ?, 'pending', ?, ?, ?, 'COD', 'pending')";
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param("isdsss", $user_id, $order_code, $total_amount, $user_info['full_name'], $user_info['phone'], $user_info['address']);
    $order_stmt->execute();
    $order_id = $conn->insert_id;

    // 2️⃣ Lưu chi tiết đơn hàng
    $detail_sql = "INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, selected_color) 
                   VALUES (?, ?, ?, ?, ?, ?)";
    $detail_stmt = $conn->prepare($detail_sql);
    
    foreach ($order_items as $item) {
        $detail_stmt->bind_param("iisdis", $order_id, $item['product_id'], $item['name'], $item['price_discount'], $item['quantity'], $item['selected_color']);
        $detail_stmt->execute();
        
        // Cập nhật tồn kho
        $update_stock = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
        $update_stock->bind_param("ii", $item['quantity'], $item['product_id']);
        $update_stock->execute();
    }

    // 3️⃣ Xóa giỏ hàng
    $delete_cart = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ?");
    $delete_cart->bind_param("i", $cart_id);
    $delete_cart->execute();

    // Xác nhận tất cả thay đổi trong transaction
    $conn->commit();

    echo "<script>alert('Thanh toán thành công! Mã đơn hàng: {$order_code}'); window.location='../index.php';</script>";

} catch (Exception $e) {
    // Rollback transaction nếu có lỗi
    $conn->rollback();
    echo "<script>alert('Có lỗi xảy ra: " . $e->getMessage() . "'); window.location='../cart.php';</script>";
}
?>