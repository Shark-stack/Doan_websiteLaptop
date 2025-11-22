<?php
session_start();
require_once '../Config/database.php';

// Chỉ admin mới được upload
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

// Kiểm tra file upload
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['image'];

// Kiểm tra loại file
$allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
if (!in_array($file['type'], $allowed_types)) {
    echo json_encode(['success' => false, 'error' => 'Chỉ chấp nhận file ảnh: JPG, PNG, GIF, WEBP']);
    exit;
}

// Kiểm tra kích thước (max 2MB)
if ($file['size'] > 2 * 1024 * 1024) {
    echo json_encode(['success' => false, 'error' => 'Kích thước file quá lớn (tối đa 2MB)']);
    exit;
}

// Tạo thư mục upload nếu chưa tồn tại
$upload_dir = '../Images/Laptop/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Tạo tên file unique
$file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$file_name = 'product_' . time() . '_' . uniqid() . '.' . $file_extension;
$file_path = $upload_dir . $file_name;

// Di chuyển file
if (move_uploaded_file($file['tmp_name'], $file_path)) {
    // Trả về URL tương đối
    $image_url = 'Images/Laptop/' . $file_name;
    echo json_encode(['success' => true, 'image_url' => $image_url]);
} else {
    echo json_encode(['success' => false, 'error' => 'Không thể lưu file']);
}
?>