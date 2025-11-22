<?php
session_start();

// Nếu đã đăng nhập, chuyển hướng về trang chủ
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header('Location: index.php');
    exit;
}

require_once "PHP/echoHTML.php";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập / Đăng ký</title>

    <!-- Link Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Link CSS -->
    <link rel="stylesheet" href="CSS/user.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/header.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/footer.css?v=<?php echo time(); ?>">

</head>
<body>
    <?php 
    // Truyền kết nối database cho header nếu cần
    global $conn;
    addHeader($conn); 
    ?>
    
    <div class="container">
        <!-- Form container -->
        <div class="user-container">
            <!-- Form Đăng nhập -->
            <form id="loginForm" class="form active">
                <h2>Đăng nhập</h2>
                <div class="message" id="loginMessage"></div>
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Mật khẩu" required>
                <button type="submit">Đăng nhập</button>
                <p>Bạn chưa có tài khoản? <a href="#" id="showRegister">Đăng ký</a></p>
            </form>

            <!-- Form Đăng ký -->
            <form id="registerForm" class="form">
                <h2>Đăng ký</h2>
                <div class="message" id="registerMessage"></div>
                <input type="text" name="username" placeholder="Tên đăng nhập" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Mật khẩu" required>
                <input type="password" name="confirm_password" placeholder="Nhập lại mật khẩu" required>
                <input type="text" name="full_name" placeholder="Họ và tên">
                <input type="text" name="phone" placeholder="Số điện thoại">
                <textarea name="address" placeholder="Địa chỉ"></textarea>
                <button type="submit">Đăng ký</button>
                <p>Bạn đã có tài khoản? <a href="#" id="showLogin">Đăng nhập</a></p>
            </form>
        </div>

         <!-- Cột hình ảnh -->
        <div class="image-box">
            <img src="Images/Promotion/km-lap-4.png" alt="Hình minh họa">
        </div>
    </div>

    <?php addfooter(); ?>

    <!-- Link JS -->
    <script src="JS/product_search.js"></script>
    <script src="JS/user.js"></script>
    <script src="JS/dropdown.js"></script>
    <script src="JS/products.js"></script>
</body>
</html>