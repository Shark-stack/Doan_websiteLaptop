<?php
// API/contact.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../Config/database.php';

session_start();

// Xử lý preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Kiểm tra đăng nhập
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập']);
    exit;
}

$user_email = $_SESSION['user']['email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nhận dữ liệu JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ']);
        exit;
    }
    
    $name = trim($input['name'] ?? '');
    $email = trim($input['email'] ?? '');
    $phone = trim($input['phone'] ?? '');
    $subject = trim($input['subject'] ?? '');
    $message = trim($input['message'] ?? '');
    
    // Validation
    if ($email !== $user_email) {
        echo json_encode(['success' => false, 'message' => 'Email liên hệ phải khớp với email tài khoản của bạn!']);
        exit;
    }
    
    if (empty($name) || empty($email) || empty($phone) || empty($subject) || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng điền đầy đủ tất cả thông tin bắt buộc!']);
        exit;
    }
    
    if (!preg_match('/^[0-9]{10,11}$/', $phone)) {
        echo json_encode(['success' => false, 'message' => 'Số điện thoại phải có 10-11 chữ số!']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Email không hợp lệ!']);
        exit;
    }
    
    // Lưu vào database
    try {
        $stmt = $conn->prepare("INSERT INTO contacts (name, email, phone, subject, message, status, created_at) VALUES (?, ?, ?, ?, ?, 'new', NOW())");
        $stmt->bind_param("sssss", $name, $email, $phone, $subject, $message);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true, 
                'message' => 'Gửi liên hệ thành công! Chúng tôi sẽ phản hồi sớm nhất.'
            ]);
        } else {
            throw new Exception('Lỗi database: ' . $stmt->error);
        }
        $stmt->close();
    } catch (Exception $e) {
        error_log('Contact API Error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra! Vui lòng thử lại.']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

$conn->close();
?>