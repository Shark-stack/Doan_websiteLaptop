<?php
// contact.php
session_start();
require_once 'Config/database.php';
require_once 'models/User.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: user.php");
    exit;
}

// Lấy thông tin user từ session
$user_id = $_SESSION['user']['id'] ?? 0;
$user_email = $_SESSION['user']['email'] ?? '';
$user_full_name = $_SESSION['user']['full_name'] ?? '';
$user_phone = $_SESSION['user']['phone'] ?? '';

require_once "PHP/echoHTML.php";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liên Hệ - Cửa Hàng Laptop</title>

    <!-- Link Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Link CSS -->
    <link rel="stylesheet" href="CSS/header.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/footer.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/contact.css?v=<?php echo time(); ?>">
    
</head>
<body>
    <?php addHeader($conn); ?>
    
    <div class="contact-container">
        <div class="contact-header">
            <h1>Liên Hệ Với Chúng Tôi</h1>
            <p>Chúng tôi luôn sẵn sàng hỗ trợ bạn 24/7</p>
        </div>

        <!-- Container for dynamic alerts -->
        <div id="alert-container"></div>

        <div class="contact-content">
            <div class="contact-info">
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fa-solid fa-phone"></i>
                    </div>
                    <div class="contact-details">
                        <h3>Hotline</h3>
                        <p>1900 1234</p>
                    </div>
                </div>

                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fa-solid fa-envelope"></i>
                    </div>
                    <div class="contact-details">
                        <h3>Email</h3>
                        <p>support@laptopstore.com</p>
                    </div>
                </div>

                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>
                    <div class="contact-details">
                        <h3>Địa chỉ</h3>
                        <p>123 Nguyễn Văn Linh, Quận 7, TP.HCM</p>
                    </div>
                </div>

                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div class="contact-details">
                        <h3>Giờ làm việc</h3>
                        <p>Thứ 2 - Chủ nhật: 8:00 - 22:00</p>
                    </div>
                </div>

                <!-- Hiển thị thông tin user đã đăng nhập -->
                <div class="user-info-card">
                    <h3><i class="fa-solid fa-user-check"></i> Thông tin tài khoản</h3>
                    <p><strong>Email đăng nhập:</strong> <?php echo htmlspecialchars($user_email); ?></p>
                    <p><strong>Trạng thái:</strong> <span class="status-verified">Đã xác thực</span></p>
                    <div class="security-notice">
                        <i class="fa-solid fa-info-circle"></i>
                        <span>Vui lòng nhập đầy đủ thông tin liên hệ bên dưới</span>
                    </div>
                </div>
            </div>

            <div class="contact-form">
                <div class="form-header">
                    <h3><i class="fa-solid fa-paper-plane"></i> Gửi liên hệ</h3>
                </div>

                <form id="contactForm" method="POST">
                    <div class="form-group">
                        <label for="name">Họ và tên *</label>
                        <input type="text" id="name" name="name" 
                               placeholder="Nhập họ và tên của bạn" required>
                        <small class="field-note">Vui lòng nhập họ tên đầy đủ</small>
                    </div>

                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($user_email); ?>" 
                               required readonly
                               style="background-color: #f8f9fa; cursor: not-allowed;">
                        <small class="field-note">Email tài khoản (không thể thay đổi)</small>
                    </div>

                    <div class="form-group">
                        <label for="phone">Số điện thoại *</label>
                        <input type="tel" id="phone" name="phone" 
                               placeholder="Nhập số điện thoại của bạn" required
                               pattern="[0-9]{10,11}" 
                               title="Số điện thoại phải có 10-11 chữ số"
                               maxlength="11">
                        <small class="field-note">Số điện thoại để chúng tôi liên hệ lại</small>
                    </div>

                    <div class="form-group">
                        <label for="subject">Tiêu đề *</label>
                        <input type="text" id="subject" name="subject" 
                               placeholder="Nhập tiêu đề liên hệ" required>
                        <small class="field-note">Ví dụ: Hỗ trợ sản phẩm, Tư vấn mua hàng, Bảo hành...</small>
                    </div>

                    <div class="form-group">
                        <label for="message">Nội dung *</label>
                        <textarea id="message" name="message" 
                                  placeholder="Nhập nội dung chi tiết liên hệ của bạn..." 
                                  required
                                  rows="5"></textarea>
                        <small class="field-note">Mô tả chi tiết vấn đề bạn cần hỗ trợ</small>
                    </div>

                    <button type="submit" class="submit-btn" id="submitBtn">
                        <i class="fa-solid fa-paper-plane"></i> Gửi liên hệ
                    </button>
                </form>
            </div>
        </div>

        <div class="map-container">
            <iframe 
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3919.395355072486!2d106.70583731533437!3d10.782837061948122!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752f40a3b49e59%3A0xa1bd14e495a39227!2zMTIzIE5ndXnhu4VuIFbEg24gTGluaCwgVMOibiBQaMO6LCBRdeG6rW4gNywgSOG7kyBDaMOtIE1pbmgsIFZp4buHdCBOYW0!5e0!3m2!1svi!2s!4v1640000000000!5m2!1svi!2s" 
                width="100%" 
                height="400" 
                style="border:0;" 
                allowfullscreen="" 
                loading="lazy">
            </iframe>
        </div>
    </div>

    <!-- Nút liên hệ floating -->
    <div class="contact-floating-btn">
        <a href="contact.php" class="contact-btn">
            <i class="fa-solid fa-phone"></i>
        </a>
    </div>

    <?php addFooter(); ?>

    <!-- Link JS -->
    <script src="JS/dropdown.js"></script>
    <script src="JS/products.js"></script>
    <script src="JS/contact.js"></script>
    
</body>
</html>