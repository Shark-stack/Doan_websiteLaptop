<?php
session_start();
require_once '../Config/database.php';

// Chỉ admin mới được truy cập
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

if (isset($_GET['id']) && isset($_GET['action'])) {
    $order_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action === 'confirm') {
        $new_status = 'confirmed';
        $message = "Đã xác nhận đơn hàng!";
    } elseif ($action === 'cancel') {
        $new_status = 'cancelled';
        $message = "Đã hủy đơn hàng!";
    } else {
        $_SESSION['error_message'] = "Hành động không hợp lệ!";
        header("Location: ../admin_dashboard.php");
        exit;
    }
    
    $stmt = $conn->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $new_status, $order_id);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = $message;
    } else {
        $_SESSION['error_message'] = "Có lỗi xảy ra khi cập nhật đơn hàng!";
    }
    $stmt->close();
}

header("Location: ../admin_dashboard.php");
exit;
?>