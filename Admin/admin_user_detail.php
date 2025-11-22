<?php
session_start();
require_once '../Config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

$user_id = $_GET['id'] ?? 0;

// Lấy thông tin user
$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();
$user_stmt->close();

if (!$user) {
    header("Location: admin_users.php");
    exit;
}

// Thống kê user
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(o.id) as total_orders,
        SUM(o.total_amount) as total_spent,
        COUNT(r.id) as total_reviews,
        MAX(o.created_at) as last_order_date
    FROM users u 
    LEFT JOIN orders o ON u.id = o.user_id 
    LEFT JOIN reviews r ON u.id = r.user_id 
    WHERE u.id = ?
    GROUP BY u.id
");
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc() ?? ['total_orders' => 0, 'total_spent' => 0, 'total_reviews' => 0];
$stats_stmt->close();

// Lấy đơn hàng gần đây
$orders_stmt = $conn->prepare("
    SELECT * FROM orders 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$orders_stmt->bind_param("i", $user_id);
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();
$recent_orders = $orders_result->fetch_all(MYSQLI_ASSOC);
$orders_stmt->close();

// Lấy đánh giá gần đây
$reviews_stmt = $conn->prepare("
    SELECT r.*, p.name as product_name 
    FROM reviews r 
    LEFT JOIN products p ON r.product_id = p.id 
    WHERE r.user_id = ? 
    ORDER BY r.created_at DESC 
    LIMIT 5
");
$reviews_stmt->bind_param("i", $user_id);
$reviews_stmt->execute();
$reviews_result = $reviews_stmt->get_result();
$recent_reviews = $reviews_result->fetch_all(MYSQLI_ASSOC);
$reviews_stmt->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết người dùng <?= $user['username'] ?> - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="../CSS/admin_user_detail.css">

</head>
<body>
    <div class="admin-dashboard">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <div class="sidebar-header">
                <i class="fas fa-laptop-code"></i>
                <h2>FPT <span>Shop</span></h2>
                <p>Admin Panel</p>
            </div>
            
            <nav class="admin-nav">
                <a href="../admin_dashboard.php" class="nav-item">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="admin_products.php" class="nav-item">
                    <i class="fas fa-box"></i> Quản lý sản phẩm
                </a>
                <a href="admin_orders.php" class="nav-item">
                    <i class="fas fa-shopping-bag"></i> Quản lý đơn hàng
                </a>
                <a href="admin_users.php" class="nav-item active">
                    <i class="fas fa-users"></i> Quản lý người dùng
                </a>
                <a href="admin_reviews.php" class="nav-item">
                    <i class="fas fa-star"></i> Quản lý đánh giá
                </a>
                <div class="nav-divider"></div>
                <a href="../user_profile.php" class="nav-item">
                    <i class="fas fa-user"></i> User Profile
                </a>
                <a href="../index.php" class="nav-item">
                    <i class="fas fa-home"></i> Trang chủ
                </a>
                <a href="../BackEnd/logout.php" class="nav-item logout">
                    <i class="fas fa-sign-out-alt"></i> Đăng xuất
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="admin-content">
            <div class="content-header">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h1><i class="fas fa-user"></i> Chi tiết người dùng</h1>
                        <p>Thông tin chi tiết và lịch sử hoạt động</p>
                    </div>
                    <a href="admin_users.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Quay lại
                    </a>
                </div>
            </div>

            <div class="user-detail-admin">
                <!-- User Header -->
                <div class="user-header-admin">
                    <div class="user-profile">
                        <div class="user-avatar-large">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="user-info-main">
                            <h2><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></h2>
                            <p class="user-email"><?= htmlspecialchars($user['email']) ?></p>
                            <span class="role-badge role-<?= $user['role'] ?>">
                                <?= $user['role'] == 'admin' ? 'Quản trị viên' : 'Khách hàng' ?>
                            </span>
                        </div>
                    </div>
                    <div class="user-stats-grid">
                        <div class="stat-card-admin">
                            <div class="stat-value"><?= $stats['total_orders'] ?></div>
                            <div class="stat-label">Đơn hàng</div>
                        </div>
                        <div class="stat-card-admin">
                            <div class="stat-value"><?= number_format($stats['total_spent'] ?? 0, 0, ',', '.') ?>₫</div>
                            <div class="stat-label">Tổng chi tiêu</div>
                        </div>
                        <div class="stat-card-admin">
                            <div class="stat-value"><?= $stats['total_reviews'] ?></div>
                            <div class="stat-label">Đánh giá</div>
                        </div>
                        <div class="stat-card-admin">
                            <div class="stat-value">
                                <?= $stats['last_order_date'] ? date('d/m/Y', strtotime($stats['last_order_date'])) : 'N/A' ?>
                            </div>
                            <div class="stat-label">Mua gần nhất</div>
                        </div>
                    </div>
                </div>

                <div class="detail-grid-user">
                    <!-- User Information -->
                    <div class="user-info-card">
                        <div class="info-section">
                            <h3><i class="fas fa-info-circle"></i> Thông tin cá nhân</h3>
                            <div class="detail-grid">
                                <div class="info-item">
                                    <span class="info-label">Username:</span>
                                    <span class="info-value"><?= htmlspecialchars($user['username']) ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Email:</span>
                                    <span class="info-value"><?= htmlspecialchars($user['email']) ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Họ tên:</span>
                                    <span class="info-value"><?= htmlspecialchars($user['full_name'] ?? 'Chưa cập nhật') ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Điện thoại:</span>
                                    <span class="info-value"><?= htmlspecialchars($user['phone'] ?? 'Chưa cập nhật') ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Vai trò:</span>
                                    <span class="info-value role-badge role-<?= $user['role'] ?>">
                                        <?= $user['role'] == 'admin' ? 'Quản trị viên' : 'Khách hàng' ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="info-section">
                            <h3><i class="fas fa-map-marker-alt"></i> Địa chỉ</h3>
                            <div class="detail-grid">
                                <div class="info-item">
                                    <span class="info-label">Địa chỉ:</span>
                                    <span class="info-value"><?= htmlspecialchars($user['address'] ?? 'Chưa cập nhật') ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="info-section">
                            <h3><i class="fas fa-calendar-alt"></i> Thông tin tài khoản</h3>
                            <div class="detail-grid">
                                <div class="info-item">
                                    <span class="info-label">Ngày tạo:</span>
                                    <span class="info-value"><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Cập nhật:</span>
                                    <span class="info-value"><?= date('d/m/Y H:i', strtotime($user['updated_at'])) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- User Activity -->
                    <div class="user-info-card">
                        <div class="info-section">
                            <h3><i class="fas fa-shopping-bag"></i> Đơn hàng gần đây</h3>
                            <div class="activity-list">
                                <?php if (!empty($recent_orders)): ?>
                                    <?php foreach ($recent_orders as $order): ?>
                                    <div class="activity-item">
                                        <div class="activity-info">
                                            <div class="activity-title"><?= htmlspecialchars($order['order_code']) ?></div>
                                            <div class="activity-meta">
                                                <?= date('d/m/Y', strtotime($order['created_at'])) ?> • 
                                                <?= number_format($order['total_amount'], 0, ',', '.') ?>₫
                                            </div>
                                        </div>
                                        <span class="activity-status status-badge status-<?= $order['status'] ?>">
                                            <?= getStatusText($order['status']) ?>
                                        </span>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="no-data">
                                        <i class="fas fa-shopping-bag fa-2x"></i>
                                        <p>Chưa có đơn hàng nào</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="info-section">
                            <h3><i class="fas fa-star"></i> Đánh giá gần đây</h3>
                            <div class="activity-list">
                                <?php if (!empty($recent_reviews)): ?>
                                    <?php foreach ($recent_reviews as $review): ?>
                                    <div class="review-item">
                                        <div class="review-header">
                                            <div class="review-product"><?= htmlspecialchars($review['product_name']) ?></div>
                                            <div class="review-rating"><?= str_repeat('⭐', $review['rating']) ?></div>
                                        </div>
                                        <div class="review-comment">
                                            <?= nl2br(htmlspecialchars($review['comment'])) ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="no-data">
                                        <i class="fas fa-star fa-2x"></i>
                                        <p>Chưa có đánh giá nào</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons-user">
                    <?php if ($user['role'] == 'customer' && $user['id'] != $_SESSION['user']['id']): ?>
                        <a href="admin_users.php?action=delete&id=<?= $user['id'] ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('Xóa người dùng này? Tất cả dữ liệu liên quan sẽ bị ảnh hưởng.')">
                            <i class="fas fa-trash"></i> Xóa người dùng
                        </a>
                    <?php endif; ?>
                    <a href="mailto:<?= htmlspecialchars($user['email']) ?>" class="btn btn-info">
                        <i class="fas fa-envelope"></i> Gửi email
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

<?php
function getStatusText($status) {
    $statuses = [
        'pending' => 'Đang chờ',
        'confirmed' => 'Đã xác nhận', 
        'shipping' => 'Đang giao',
        'delivered' => 'Đã giao',
        'cancelled' => 'Đã hủy'
    ];
    return $statuses[$status] ?? $status;
}
?>