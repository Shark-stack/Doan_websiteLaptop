<?php
session_start(); // CẦN ĐỂ: Duy trì trạng thái đăng nhập, giỏ hàng, thông tin user giữa các trang
require_once '../Config/database.php';
require_once '../models/User.php';
header('Content-Type: application/json'); //  CẦN ĐỂ: Giao tiếp hiệu quả giữa PHP backend và JavaScript frontend

if ($_SERVER['REQUEST_METHOD'] === 'POST') { //  NẾU phương thức request là POST thì thực hiện khối code bên trong
    $email = trim($_POST['email'] ?? ''); // $_POST['email'] - Lấy giá trị email từ form // 
    $password = trim($_POST['password'] ?? ''); // ?? '' - Nếu không có thì gán chuỗi rỗng // trim() - Xóa khoảng trắng thừa 2 đầu

    if (empty($email) || empty($password)) { // empty() - Kiểm tra biến rỗng
        echo json_encode(["status" => "error", "message" => "Vui lòng nhập đầy đủ thông tin!"]); // echo json_encode() - In ra kết quả dạng JSON
        exit;
    }

    // Sử dụng class User với kết nối $conn
    $user = new User($conn); // new User($conn) - Khởi tạo object User với kết nối database
    $user->email = $email; // $user->email - Gán email cho thuộc tính email của object
    $user->username = $email;
    $user->password = $password;

    if ($user->login()) { // gọi phương thức login() của object user
        $_SESSION['user'] = [ // lưu thông tin vào session // $_SESSION['user'] - Tạo mảng chứa thông tin user
            'id' => $user->id, // Mỗi key => value lưu 1 thuộc tính của user
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'full_name' => $user->full_name,
            'phone' => $user->phone,
            'address' => $user->address
        ];
        
        $_SESSION['loggedin'] = true; // đánh dấu đã đăng nhập 
        // thông báo status: trạng thái , message: thông báo cho user, redirect: chuyển hướng
        echo json_encode(["status" => "success", "message" => "Đăng nhập thành công!", "redirect" => "../index.php"]);
    } else { 
        echo json_encode(["status" => "error", "message" => "Email hoặc mật khẩu không đúng!"]);
    }
}
?>