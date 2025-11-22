<?php
session_start();
require_once '../Config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$order_id = $input['order_id'] ?? 0;
$user_id = $_SESSION['user']['id'];

if ($order_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID đơn hàng không hợp lệ']);
    exit;
}

// Kiểm tra đơn hàng thuộc về user
$check_stmt = $conn->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ? AND status = 'pending'");
$check_stmt->bind_param("ii", $order_id, $user_id);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Không tìm thấy đơn hàng hoặc không thể hủy']);
    exit;
}

// Cập nhật trạng thái đơn hàng
$update_stmt = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
$update_stmt->bind_param("i", $order_id);

if ($update_stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Hủy đơn hàng thành công']);
} else {
    echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra khi hủy đơn hàng']);
}

$update_stmt->close();
?>