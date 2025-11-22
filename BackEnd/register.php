<?php
session_start();
error_reporting(E_ALL); // error_reporting(E_ALL) - Hiển thị tất cả lỗi
ini_set('display_errors', 1); // ini_set('display_errors', 1) - Bật hiển thị lỗi
header('Content-Type: application/json'); // header() - Set kiểu JSON
require_once '../Config/database.php';
require_once '../models/User.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? ''); // LẤY tất cả dữ liệu từ form đăng ký
    $email = trim($_POST["email"] ?? '');
    $password = trim($_POST["password"] ?? '');
    $confirm_password = trim($_POST["confirm_password"] ?? '');
    $full_name = trim($_POST["full_name"] ?? '');
    $phone = trim($_POST["phone"] ?? '');
    $address = trim($_POST["address"] ?? '');

    // KIỂM TRA các trường bắt buộc không được rỗng
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        echo json_encode(["status" => "error", "message" => "Vui lòng nhập đầy đủ thông tin!"]);
        exit;
    }
    // SO SÁNH password và confirm_password có khớp không
    if ($password !== $confirm_password) {
        echo json_encode(["status" => "error", "message" => "Mật khẩu nhập lại không khớp!"]);
        exit;
    }
    //  KIỂM TRA định dạng email bằng filter_var
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["status" => "error", "message" => "Email không hợp lệ!"]);
        exit;
    }
    //  KIỂM TRA độ dài mật khẩu tối thiểu 6 ký tự
    if (strlen($password) < 6) {
        echo json_encode(["status" => "error", "message" => "Mật khẩu phải có ít nhất 6 ký tự!"]);
        exit;
    }

    // Sử dụng class User với kết nối $conn
    $user = new User($conn);

    // Kiểm tra trùng username
    $user->username = $username;
    if ($user->usernameExists()) {
        echo json_encode(["status" => "error", "message" => "Tên đăng nhập đã tồn tại!"]);
        exit;
    }

    // Kiểm tra trùng email
    $user->email = $email;
    if ($user->emailExists()) {
        echo json_encode(["status" => "error", "message" => "Email đã tồn tại!"]);
        exit;
    }

    // GÁN tất cả giá trị cho object User 
    $user->username = $username;
    $user->email = $email;
    $user->password = $password;
    $user->full_name = $full_name;
    $user->phone = $phone;
    $user->address = $address;

    // GỌI phương thức register() để lưu vào database
    if ($user->register()) {
        echo json_encode(["status" => "success", "message" => "Đăng ký thành công! Vui lòng đăng nhập.", "redirect" => "login.php"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Lỗi máy chủ, vui lòng thử lại!"]);
    }
}
?>