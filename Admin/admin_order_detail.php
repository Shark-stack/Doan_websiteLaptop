<?php
session_start();
require_once '../Config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

$order_id = $_GET['id'] ?? 0;

// Lấy thông tin đơn hàng
$order_stmt = $conn->prepare("
    SELECT o.*, u.username, u.email, u.phone as user_phone 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?
");
$order_stmt->bind_param("i", $order_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();
$order = $order_result->fetch_assoc();
$order_stmt->close();

if (!$order) {
    header("Location: admin_orders.php");
    exit;
}

// Lấy chi tiết đơn hàng
$items_stmt = $conn->prepare("
    SELECT oi.*, p.name as product_name, p.image_url, p.brand_id, b.name as brand_name
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE oi.order_id = ?
");
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
$order_items = [];
$subtotal = 0;
while ($item = $items_result->fetch_assoc()) {
    $order_items[] = $item;
    $subtotal += $item['product_price'] * $item['quantity'];
}
$items_stmt->close();

// Xử lý cập nhật trạng thái
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $notes = $_POST['admin_notes'] ?? '';
    
    $update_stmt = $conn->prepare("UPDATE orders SET status = ?, notes = ?, updated_at = NOW() WHERE id = ?");
    $update_stmt->bind_param("ssi", $new_status, $notes, $order_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_message'] = "Cập nhật trạng thái đơn hàng thành công!";
        header("Location: admin_order_detail.php?id=$order_id");
        exit;
    } else {
        $error_message = "Có lỗi xảy ra khi cập nhật đơn hàng!";
    }
    $update_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết đơn hàng #<?= $order['order_code'] ?> - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="../CSS/admin_order_detail.css">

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
                <a href="admin_users.php" class="nav-item">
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
                        <h1><i class="fas fa-receipt"></i> Chi tiết đơn hàng #<?= $order['order_code'] ?></h1>
                        <p>Quản lý và cập nhật trạng thái đơn hàng</p>
                    </div>
                    <a href="admin_orders.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Quay lại
                    </a>
                </div>
            </div>

            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= $_SESSION['success_message'] ?>
                    <?php unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>

            <div class="order-detail-admin">
                <!-- Order Header -->
                <div class="order-header-admin">
                    <div class="order-header-content">
                        <div class="order-title">
                            <h1><i class="fas fa-receipt"></i> Đơn hàng #<?= $order['order_code'] ?></h1>
                            <p>Đơn hàng được tạo vào <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></p>
                        </div>
                        <div class="order-meta-grid">
                            <div class="meta-card">
                                <div class="meta-label">Trạng thái</div>
                                <div class="meta-value status-badge status-<?= $order['status'] ?>">
                                    <?= getStatusText($order['status']) ?>
                                </div>
                            </div>
                            <div class="meta-card">
                                <div class="meta-label">Tổng tiền</div>
                                <div class="meta-value"><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</div>
                            </div>
                            <div class="meta-card">
                                <div class="meta-label">Thanh toán</div>
                                <div class="meta-value">
                                    <?= $order['payment_status'] == 'paid' ? 'Đã thanh toán' : 'Chờ thanh toán' ?>
                                </div>
                            </div>
                            <div class="meta-card">
                                <div class="meta-label">Số sản phẩm</div>
                                <div class="meta-value"><?= count($order_items) ?> sản phẩm</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="detail-grid-admin">
                    <!-- Customer Information -->
                    <div class="info-card">
                        <h3><i class="fas fa-user"></i> Thông tin khách hàng</h3>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>Họ tên:</label>
                                <span><?= htmlspecialchars($order['customer_name']) ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Điện thoại:</label>
                                <span><?= htmlspecialchars($order['customer_phone']) ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Email:</label>
                                <span><?= htmlspecialchars($order['email'] ?? 'N/A') ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Username:</label>
                                <span><?= htmlspecialchars($order['username'] ?? 'Khách vãng lai') ?></span>
                            </div>
                        </div>
                        <div class="customer-actions">
                            <a href="tel:<?= htmlspecialchars($order['customer_phone']) ?>" class="btn-call">
                                <i class="fas fa-phone"></i> Gọi điện
                            </a>
                            <?php if ($order['email']): ?>
                            <a href="mailto:<?= htmlspecialchars($order['email']) ?>" class="btn-email">
                                <i class="fas fa-envelope"></i> Gửi email
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Shipping Information -->
                    <div class="info-card">
                        <h3><i class="fas fa-truck"></i> Thông tin giao hàng</h3>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>Người nhận:</label>
                                <span><?= htmlspecialchars($order['customer_name']) ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Điện thoại:</label>
                                <span><?= htmlspecialchars($order['customer_phone']) ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Địa chỉ:</label>
                                <span><?= htmlspecialchars($order['customer_address']) ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Phương thức:</label>
                                <span><?= htmlspecialchars($order['payment_method'] ?? 'COD') ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status Update Form -->
                <div class="info-card">
                    <h3><i class="fas fa-sync-alt"></i> Cập nhật trạng thái</h3>
                    <form method="POST" class="status-form">
                        <div class="form-group">
                            <label for="status">Trạng thái đơn hàng:</label>
                            <select id="status" name="status" required>
                                <option value="pending" <?= $order['status'] == 'pending' ? 'selected' : '' ?>>Đang chờ xử lý</option>
                                <option value="confirmed" <?= $order['status'] == 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                                <option value="shipping" <?= $order['status'] == 'shipping' ? 'selected' : '' ?>>Đang giao hàng</option>
                                <option value="delivered" <?= $order['status'] == 'delivered' ? 'selected' : '' ?>>Đã giao hàng</option>
                                <option value="cancelled" <?= $order['status'] == 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="admin_notes">Ghi chú nội bộ:</label>
                            <textarea id="admin_notes" name="admin_notes" rows="3" placeholder="Ghi chú cho đơn hàng này..."><?= htmlspecialchars($order['notes'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" name="update_status" class="btn-update">
                            <i class="fas fa-save"></i> Cập nhật trạng thái
                        </button>
                    </form>
                </div>

                <!-- Order Items -->
                <div class="info-card">
                    <h3><i class="fas fa-boxes"></i> Chi tiết sản phẩm</h3>
                    <div class="items-table">
                        <div class="table-header">
                            <div>Ảnh</div>
                            <div>Sản phẩm</div>
                            <div>Đơn giá</div>
                            <div>Số lượng</div>
                            <div>Màu sắc</div>
                            <div>Thành tiền</div>
                        </div>
                        <?php foreach ($order_items as $item): ?>
                        <div class="table-row">
                            <div>
                                <img src="../<?= htmlspecialchars($item['image_url']) ?>" 
                                     alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                     class="product-image"
                                     onerror="this.src='../Images/placeholder.jpg'">
                            </div>
                            <div class="product-info">
                                <div class="product-name"><?= htmlspecialchars($item['product_name']) ?></div>
                                <div class="product-brand"><?= htmlspecialchars($item['brand_name'] ?? '') ?></div>
                            </div>
                            <div class="price"><?= number_format($item['product_price'], 0, ',', '.') ?>₫</div>
                            <div><?= $item['quantity'] ?></div>
                            <div><?= htmlspecialchars($item['selected_color'] ?? 'N/A') ?></div>
                            <div class="price"><?= number_format($item['product_price'] * $item['quantity'], 0, ',', '.') ?>₫</div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="summary-card">
                    <h3><i class="fas fa-file-invoice-dollar"></i> Tổng kết thanh toán</h3>
                    <div class="detail-grid">
                        <div class="summary-row">
                            <span>Tổng tiền hàng:</span>
                            <span><?= number_format($subtotal, 0, ',', '.') ?>₫</span>
                        </div>
                        <div class="summary-row">
                            <span>Phí vận chuyển:</span>
                            <span>0₫</span>
                        </div>
                        <div class="summary-row">
                            <span>Giảm giá:</span>
                            <span>0₫</span>
                        </div>
                        <div class="summary-row total">
                            <span>Tổng thanh toán:</span>
                            <span><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</span>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons-admin">
                    <a href="javascript:window.print()" class="btn-print">
                        <i class="fas fa-print"></i> In hóa đơn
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
        'pending' => 'Đang chờ xử lý',
        'confirmed' => 'Đã xác nhận', 
        'shipping' => 'Đang giao hàng',
        'delivered' => 'Đã giao hàng',
        'cancelled' => 'Đã hủy'
    ];
    return $statuses[$status] ?? $status;
}
?>