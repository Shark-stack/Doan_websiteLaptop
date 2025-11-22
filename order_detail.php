<?php
session_start();
require_once 'Config/database.php';

if (!isset($_SESSION['user'])) {
    header("Location: user.php");
    exit;
}

$order_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user']['id'];

// Lấy thông tin đơn hàng
$order_stmt = $conn->prepare("
    SELECT o.*, u.username, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ? AND o.user_id = ?
");
$order_stmt->bind_param("ii", $order_id, $user_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();
$order = $order_result->fetch_assoc();
$order_stmt->close();

if (!$order) {
    header("Location: user_profile.php");
    exit;
}

// Lấy chi tiết đơn hàng
$items_stmt = $conn->prepare("
    SELECT oi.*, p.name as product_name, p.image_url 
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
$order_items = [];
while ($item = $items_result->fetch_assoc()) {
    $order_items[] = $item;
}
$items_stmt->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết đơn hàng - FPT Shop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/order_detail.css">
</head>
<body>
    <div class="profile-header">
        <div class="header-content">
            <div class="logo-section">
                <i class="fas fa-laptop-code"></i>
                <h1>FPT <span>Shop</span></h1>
            </div>
            <a href="user_profile.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Quay lại
            </a>
        </div>
    </div>

    <div class="profile-main">
        <div class="order-detail-container">
            <!-- Order Header -->
            <div class="order-header">
                <div class="order-header-content">
                    <div class="order-title">
                        <h1><i class="fas fa-receipt"></i> Đơn hàng #<?= $order['order_code'] ?></h1>
                        <p>Cảm ơn bạn đã mua hàng tại FPT Shop</p>
                    </div>
                    <div class="order-meta">
                        <div class="meta-item">
                            <span class="meta-label">Ngày đặt</span>
                            <span class="meta-value"><?= date('d/m/Y', strtotime($order['created_at'])) ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Tổng tiền</span>
                            <span class="meta-value price"><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Trạng thái</span>
                            <span class="status-badge status-<?= $order['status'] ?>">
                                <?= getStatusText($order['status']) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Timeline -->
            <div class="order-timeline">
                <h3 class="timeline-title"><i class="fas fa-history"></i> Tiến trình đơn hàng</h3>
                <div class="timeline-steps">
                    <div class="timeline-step <?= getTimelineStepClass($order['status'], 'pending') ?>">
                        <div class="step-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <span class="step-label">Đặt hàng</span>
                    </div>
                    <div class="timeline-step <?= getTimelineStepClass($order['status'], 'confirmed') ?>">
                        <div class="step-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <span class="step-label">Xác nhận</span>
                    </div>
                    <div class="timeline-step <?= getTimelineStepClass($order['status'], 'shipping') ?>">
                        <div class="step-icon">
                            <i class="fas fa-shipping-fast"></i>
                        </div>
                        <span class="step-label">Vận chuyển</span>
                    </div>
                    <div class="timeline-step <?= getTimelineStepClass($order['status'], 'delivered') ?>">
                        <div class="step-icon">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <span class="step-label">Hoàn thành</span>
                    </div>
                </div>
            </div>

            <!-- Order Information Cards -->
            <div class="order-cards">
                <div class="detail-card">
                    <h3><i class="fas fa-info-circle"></i> Thông tin đơn hàng</h3>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Mã đơn hàng:</label>
                            <span><strong>#<?= $order['order_code'] ?></strong></span>
                        </div>
                        <div class="detail-item">
                            <label>Ngày đặt:</label>
                            <span><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Phương thức:</label>
                            <span><?= htmlspecialchars($order['payment_method'] ?? 'Thanh toán khi nhận hàng') ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Thanh toán:</label>
                            <span class="status-badge <?= $order['payment_status'] == 'paid' ? 'status-delivered' : 'status-pending' ?>">
                                <?= $order['payment_status'] == 'paid' ? 'Đã thanh toán' : 'Chờ thanh toán' ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="detail-card">
                    <h3><i class="fas fa-truck"></i> Thông tin giao hàng</h3>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Người nhận:</label>
                            <span><strong><?= htmlspecialchars($order['customer_name']) ?></strong></span>
                        </div>
                        <div class="detail-item">
                            <label>Điện thoại:</label>
                            <span><?= htmlspecialchars($order['customer_phone']) ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Địa chỉ:</label>
                            <span><?= htmlspecialchars($order['customer_address']) ?></span>
                        </div>
                        <?php if ($order['notes']): ?>
                        <div class="detail-item">
                            <label>Ghi chú:</label>
                            <span><?= htmlspecialchars($order['notes']) ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="order-items-card">
                <h3><i class="fas fa-boxes"></i> Sản phẩm đã đặt</h3>
                <div class="order-items">
                    <?php foreach ($order_items as $item): ?>
                    <div class="order-item">
                        <img src="<?= $item['image_url'] ? htmlspecialchars($item['image_url']) : 'Images/placeholder.jpg' ?>" 
                             alt="<?= htmlspecialchars($item['product_name']) ?>" 
                             class="item-image"
                             onerror="this.src='Images/placeholder.jpg'">
                        <div class="item-info">
                            <h4><?= htmlspecialchars($item['product_name']) ?></h4>
                            <p class="item-color">Màu sắc: <?= htmlspecialchars($item['selected_color'] ?? 'Không xác định') ?></p>
                        </div>
                        <div class="item-price">
                            <span class="price"><?= number_format($item['product_price'], 0, ',', '.') ?>₫</span>
                            <span class="quantity">Số lượng: <?= $item['quantity'] ?></span>
                        </div>
                        <div class="item-total">
                            <?= number_format($item['product_price'] * $item['quantity'], 0, ',', '.') ?>₫
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="order-summary">
                <h3><i class="fas fa-calculator"></i> Tổng kết đơn hàng</h3>
                <div class="detail-grid">
                    <div class="summary-row">
                        <span>Tổng tiền hàng:</span>
                        <span><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</span>
                    </div>
                    <div class="summary-row">
                        <span>Phí vận chuyển:</span>
                        <span>Miễn phí</span>
                    </div>
                    <div class="summary-row">
                        <span>Giảm giá:</span>
                        <span>0₫</span>
                    </div>
                    <div class="summary-row total">
                        <span>Tổng thanh toán:</span>
                        <span class="price"><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="javascript:window.print()" class="btn-print">
                    <i class="fas fa-print"></i> In hóa đơn
                </a>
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

function getTimelineStepClass($currentStatus, $step) {
    $steps = ['pending', 'confirmed', 'shipping', 'delivered'];
    $currentIndex = array_search($currentStatus, $steps);
    $stepIndex = array_search($step, $steps);
    
    if ($currentIndex === false || $stepIndex === false) {
        return '';
    }
    
    if ($stepIndex < $currentIndex) {
        return 'step-completed';
    } elseif ($stepIndex === $currentIndex) {
        return 'step-active';
    }
    
    return '';
}
?>