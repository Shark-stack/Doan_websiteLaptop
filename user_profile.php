<?php
session_start();
require_once 'Config/database.php';

if (!isset($_SESSION['user'])) {
    header("Location: user.php");
    exit;
}

$user = $_SESSION['user'];

// Lấy thông tin đơn hàng
$orders = [];
$order_stmt = $conn->prepare("
    SELECT o.*, COUNT(oi.id) as item_count, SUM(oi.product_price * oi.quantity) as total 
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    WHERE o.user_id = ? 
    GROUP BY o.id 
    ORDER BY o.created_at DESC
");
$order_stmt->bind_param("i", $user['id']);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

while ($order = $order_result->fetch_assoc()) {
    $orders[] = $order;
}
$order_stmt->close();

// Xử lý cập nhật thông tin user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        
        $update_stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
        $update_stmt->bind_param("sssi", $full_name, $phone, $address, $user['id']);
        
        if ($update_stmt->execute()) {
            // Cập nhật session
            $_SESSION['user']['full_name'] = $full_name;
            $_SESSION['user']['phone'] = $phone;
            $_SESSION['user']['address'] = $address;
            $user = $_SESSION['user'];
            
            $success_message = "Cập nhật thông tin thành công!";
        } else {
            $error_message = "Có lỗi xảy ra khi cập nhật thông tin!";
        }
        $update_stmt->close();
    }
    
    // Xử lý đổi mật khẩu (PHẦN MỚI)
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Kiểm tra mật khẩu hiện tại
        $check_stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
        $check_stmt->bind_param("i", $user['id']);
        $check_stmt->execute();
        $check_stmt->bind_result($current_hash);
        $check_stmt->fetch();
        $check_stmt->close();
        
        if (password_verify($current_password, $current_hash)) {
            // Kiểm tra mật khẩu mới và xác nhận mật khẩu
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $update_pass_stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                    $update_pass_stmt->bind_param("si", $new_password_hash, $user['id']);
                    
                    if ($update_pass_stmt->execute()) {
                        $success_message = "Đổi mật khẩu thành công!";
                    } else {
                        $error_message = "Có lỗi xảy ra khi đổi mật khẩu!";
                    }
                    $update_pass_stmt->close();
                } else {
                    $error_message = "Mật khẩu mới phải có ít nhất 6 ký tự!";
                }
            } else {
                $error_message = "Mật khẩu mới và xác nhận mật khẩu không khớp!";
            }
        } else {
            $error_message = "Mật khẩu hiện tại không đúng!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thông tin tài khoản - FPT Shop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/user_profile.css">
</head>
<body>
    <!-- Header -->
    <div class="profile-header">
        <div class="header-content">
            <div class="logo-section">
                <i class="fas fa-laptop-code"></i>
                <h1>FPT <span>Shop</span></h1>
            </div>
            <div class="header-actions">
                <a href="index.php" class="btn btn-home">
                    <i class="fas fa-home"></i> Trang chủ
                </a>
                <div class="user-welcome">
                    <span>Xin chào, <strong><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></strong></span>
                </div>
                <a href="BackEnd/logout.php" class="btn btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Đăng xuất
                </a>
            </div>
        </div>
    </div>

    <!-- Main Profile Content -->
    <div class="profile-main">
        <div class="profile-sidebar">
            <div class="user-avatar">
                <div class="avatar-circle">
                    <i class="fas fa-user"></i>
                </div>
                <h3><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></h3>
                <p class="user-role"><?= $user['role'] === 'admin' ? 'Quản trị viên' : 'Thành viên' ?></p>
            </div>
            
            <nav class="profile-nav">
                <a href="#personal-info" class="nav-item active" onclick="showSection('personal-info')">
                    <i class="fas fa-user-circle"></i>
                    Thông tin cá nhân
                </a>
                <a href="#orders" class="nav-item" onclick="showSection('orders')">
                    <i class="fas fa-shopping-bag"></i>
                    Đơn hàng của tôi
                </a>
                <a href="#edit-profile" class="nav-item" onclick="showSection('edit-profile')">
                    <i class="fas fa-edit"></i>
                    Chỉnh sửa thông tin
                </a>
                <!-- THÊM PHẦN ĐỔI MẬT KHẨU VÀO MENU -->
                <a href="#change-password" class="nav-item" onclick="showSection('change-password')">
                    <i class="fas fa-key"></i>
                    Đổi mật khẩu
                </a>
            </nav>
        </div>

        <div class="profile-content">
            <!-- Thông báo -->
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= $success_message ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= $error_message ?>
                </div>
            <?php endif; ?>

            <!-- Section: Thông tin cá nhân -->
            <div id="personal-info" class="content-section active">
                <div class="content-header">
                    <h2><i class="fas fa-id-card"></i> Thông tin tài khoản</h2>
                    <p>Quản lý thông tin cá nhân và tài khoản của bạn</p>
                </div>

                <div class="info-cards">
                    <div class="info-card">
                        <div class="card-header">
                            <i class="fas fa-user-tie"></i>
                            <h3>Thông tin cá nhân</h3>
                        </div>
                        <div class="card-body">
                            <div class="info-item">
                                <label><i class="fas fa-signature"></i> Họ và tên:</label>
                                <span><?= htmlspecialchars($user['full_name'] ?? 'Chưa cập nhật') ?></span>
                            </div>
                            <div class="info-item">
                                <label><i class="fas fa-envelope"></i> Email:</label>
                                <span><?= htmlspecialchars($user['email']) ?></span>
                            </div>
                            <div class="info-item">
                                <label><i class="fas fa-phone"></i> Số điện thoại:</label>
                                <span><?= htmlspecialchars($user['phone'] ?? 'Chưa cập nhật') ?></span>
                            </div>
                            <div class="info-item">
                                <label><i class="fas fa-map-marker-alt"></i> Địa chỉ:</label>
                                <span><?= htmlspecialchars($user['address'] ?? 'Chưa cập nhật') ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="info-card">
                        <div class="card-header">
                            <i class="fas fa-shield-alt"></i>
                            <h3>Thông tin tài khoản</h3>
                        </div>
                        <div class="card-body">
                            <div class="info-item">
                                <label><i class="fas fa-user"></i> Tên đăng nhập:</label>
                                <span><?= htmlspecialchars($user['username']) ?></span>
                            </div>
                            <div class="info-item">
                                <label><i class="fas fa-user-tag"></i> Vai trò:</label>
                                <span class="role-badge <?= $user['role'] ?>">
                                    <?= $user['role'] === 'admin' ? 'Quản trị viên' : 'Khách hàng' ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <label><i class="fas fa-calendar-alt"></i> Ngày tham gia:</label>
                                <span><?= date('d/m/Y', strtotime($user['created_at'] ?? 'now')) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section: Đơn hàng -->
            <div id="orders" class="content-section">
                <div class="content-header">
                    <h2><i class="fas fa-shopping-bag"></i> Đơn hàng của tôi</h2>
                    <p>Quản lý và theo dõi đơn hàng của bạn</p>
                </div>

                <div class="orders-container">
                    <?php if (!empty($orders)): ?>
                        <?php foreach ($orders as $order): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div class="order-info">
                                    <h3>Mã đơn hàng: <?= $order['order_code'] ?></h3>
                                    <span class="order-date"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></span>
                                </div>
                                <div class="order-status status-<?= $order['status'] ?>">
                                    <?= getStatusText($order['status']) ?>
                                </div>
                            </div>
                            
                            <div class="order-details">
                                <div class="order-meta">
                                    <span><i class="fas fa-box"></i> <?= $order['item_count'] ?> sản phẩm</span>
                                    <span><i class="fas fa-dollar-sign"></i> <?= number_format($order['total'], 0, ',', '.') ?>₫</span>
                                    <span><i class="fas fa-user"></i> <?= htmlspecialchars($order['customer_name']) ?></span>
                                </div>
                                
                                <div class="order-actions">
                                    <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye"></i> Xem chi tiết
                                    </a>
                                    <?php if ($order['status'] == 'pending'): ?>
                                        <button class="btn btn-danger btn-sm" onclick="cancelOrder(<?= $order['id'] ?>)">
                                            <i class="fas fa-times"></i> Hủy đơn
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-orders">
                            <i class="fas fa-shopping-bag fa-3x"></i>
                            <h3>Chưa có đơn hàng nào</h3>
                            <p>Hãy mua sắm và trải nghiệm những sản phẩm tuyệt vời từ FPT Shop</p>
                            <a href="products.php" class="btn btn-primary">
                                <i class="fas fa-shopping-cart"></i> Mua sắm ngay
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section: Chỉnh sửa thông tin-->
            <div id="edit-profile" class="content-section">
                <div class="content-header">
                    <h2><i class="fas fa-edit"></i> Chỉnh sửa thông tin</h2>
                    <p>Cập nhật thông tin cá nhân của bạn</p>
                </div>

                <form method="POST" class="edit-form">
                    <input type="hidden" name="update_profile" value="1">
                    
                    <div class="form-group">
                        <label for="full_name"><i class="fas fa-signature"></i> Họ và tên</label>
                        <input type="text" id="full_name" name="full_name" 
                               value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" 
                               placeholder="Nhập họ và tên của bạn">
                    </div>

                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" id="email" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                        <small class="form-text">Email không thể thay đổi</small>
                    </div>

                    <div class="form-group">
                        <label for="phone"><i class="fas fa-phone"></i> Số điện thoại</label>
                        <input type="tel" id="phone" name="phone" 
                               value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
                               placeholder="Nhập số điện thoại của bạn">
                    </div>

                    <div class="form-group">
                        <label for="address"><i class="fas fa-map-marker-alt"></i> Địa chỉ</label>
                        <textarea id="address" name="address" rows="3" 
                                  placeholder="Nhập địa chỉ của bạn"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Cập nhật thông tin
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="showSection('personal-info')">
                            <i class="fas fa-times"></i> Hủy
                        </button>
                    </div>
                </form>
            </div>

            <!-- Section: Đổi mật khẩu-->
            <div id="change-password" class="content-section">
                <div class="content-header">
                    <h2><i class="fas fa-key"></i> Đổi mật khẩu</h2>
                    <p>Thay đổi mật khẩu đăng nhập của bạn</p>
                </div>

                <form method="POST" class="edit-form" id="password-form">
                    <input type="hidden" name="change_password" value="1">
                    
                    <div class="form-group">
                        <label for="current_password"><i class="fas fa-lock"></i> Mật khẩu hiện tại</label>
                        <input type="password" id="current_password" name="current_password" 
                               placeholder="Nhập mật khẩu hiện tại" required>
                    </div>

                    <div class="form-group">
                        <label for="new_password"><i class="fas fa-lock"></i> Mật khẩu mới</label>
                        <input type="password" id="new_password" name="new_password" 
                               placeholder="Nhập mật khẩu mới (ít nhất 6 ký tự)" 
                               minlength="6" required>
                        <small class="form-text">Mật khẩu phải có ít nhất 6 ký tự</small>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password"><i class="fas fa-lock"></i> Xác nhận mật khẩu mới</label>
                        <input type="password" id="confirm_password" name="confirm_password" 
                               placeholder="Nhập lại mật khẩu mới" required>
                    </div>

                    <div class="password-strength">
                        <div class="strength-bar">
                            <div class="strength-fill" id="strength-fill"></div>
                        </div>
                        <span class="strength-text" id="strength-text">Độ mạnh mật khẩu</span>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-key"></i> Đổi mật khẩu
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="showSection('personal-info')">
                            <i class="fas fa-times"></i> Hủy
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="quick-stats">
        <div class="stat-item">
            <div class="stat-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-info">
                <span class="stat-number"><?= count($orders) ?></span>
                <span class="stat-label">Đơn hàng</span>
            </div>
        </div>
        <div class="stat-item">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <span class="stat-number"><?= count(array_filter($orders, fn($o) => $o['status'] == 'pending')) ?></span>
                <span class="stat-label">Đang chờ</span>
            </div>
        </div>
        <div class="stat-item">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <span class="stat-number"><?= count(array_filter($orders, fn($o) => $o['status'] == 'delivered')) ?></span>
                <span class="stat-label">Đã giao</span>
            </div>
        </div>
    </div>

    <script src="JS/user_profile.js"></script>
    <script>
        // Kiểm tra độ mạnh mật khẩu
        document.getElementById('new_password').addEventListener('input', function() {
            const password = this.value;
            const strengthFill = document.getElementById('strength-fill');
            const strengthText = document.getElementById('strength-text');
            
            let strength = 0;
            let text = 'Độ mạnh mật khẩu';
            let color = '#e74c3c';
            
            if (password.length >= 6) strength += 25;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 25;
            if (password.match(/\d/)) strength += 25;
            if (password.match(/[^a-zA-Z\d]/)) strength += 25;
            
            strengthFill.style.width = strength + '%';
            
            if (strength >= 75) {
                color = '#2ecc71';
                text = 'Mật khẩu mạnh';
            } else if (strength >= 50) {
                color = '#f39c12';
                text = 'Mật khẩu trung bình';
            } else if (strength >= 25) {
                color = '#e67e22';
                text = 'Mật khẩu yếu';
            } else {
                color = '#e74c3c';
                text = 'Mật khẩu rất yếu';
            }
            
            strengthFill.style.backgroundColor = color;
            strengthText.textContent = text;
            strengthText.style.color = color;
        });

        // Kiểm tra xác nhận mật khẩu 
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && newPassword !== confirmPassword) {
                this.style.borderColor = '#e74c3c';
            } else {
                this.style.borderColor = '#2ecc71';
            }
        });

        // Xác thực form đổi mật khẩu 
        document.getElementById('password-form').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Mật khẩu mới và xác nhận mật khẩu không khớp!');
                return false;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                alert('Mật khẩu mới phải có ít nhất 6 ký tự!');
                return false;
            }
        });
    </script>
</body>
</html>

<?php
function getStatusText($status) {
    $statuses = [
        'pending' => 'Đang chờ xử lý',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao hàng',
        'delivered' => 'Đã giao hàng',
        'cancelled' => 'Đã hủy'
    ];
    return $statuses[$status] ?? $status;
}
?>