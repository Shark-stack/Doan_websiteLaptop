<?php
session_start();
require_once '../Config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Xử lý thay đổi trạng thái đơn hàng
if (isset($_GET['action']) && isset($_GET['id'])) {
    $order_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    $status_map = [
        'confirm' => 'confirmed',
        'shipping' => 'shipping', 
        'deliver' => 'delivered',
        'cancel' => 'cancelled'
    ];
    
    if (isset($status_map[$action])) {
        $new_status = $status_map[$action];
        $stmt = $conn->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $new_status, $order_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Cập nhật trạng thái đơn hàng thành công!";
        } else {
            $_SESSION['error_message'] = "Có lỗi xảy ra khi cập nhật đơn hàng!";
        }
        $stmt->close();
    }
    
    header("Location: admin_orders.php");
    exit;
}

// Lọc và tìm kiếm
$filter_status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Xây dựng query
$where_conditions = [];
$params = [];
$types = '';

if (!empty($filter_status)) {
    $where_conditions[] = "o.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

if (!empty($search)) {
    $where_conditions[] = "(o.order_code LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'sss';
}

$where_sql = '';
if (!empty($where_conditions)) {
    $where_sql = "WHERE " . implode(" AND ", $where_conditions);
}

// Phân trang
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Đếm tổng số đơn hàng
$count_sql = "SELECT COUNT(*) as total FROM orders o $where_sql";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_orders = $count_result->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ceil($total_orders / $limit);

// Lấy danh sách đơn hàng
$orders_sql = "
    SELECT o.*, u.username, u.email,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    $where_sql
    ORDER BY o.created_at DESC 
    LIMIT ? OFFSET ?
";

$orders_stmt = $conn->prepare($orders_sql);
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

if (!empty($params)) {
    $orders_stmt->bind_param($types, ...$params);
}
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();
$orders = $orders_result->fetch_all(MYSQLI_ASSOC);
$orders_stmt->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Đơn hàng - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="../CSS/admin_orders.css">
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
                <a href="admin_orders.php" class="nav-item active">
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
                        <h1><i class="fas fa-shopping-bag"></i> Quản lý Đơn hàng</h1>
                        <p>Tổng số đơn hàng: <?= $total_orders ?></p>
                    </div>
                </div>
            </div>

            <!-- Thông báo -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= $_SESSION['success_message'] ?>
                    <?php unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['error_message'] ?>
                    <?php unset($_SESSION['error_message']); ?>
                </div>
            <?php endif; ?>

            <!-- Bộ lọc và tìm kiếm -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Tìm theo mã đơn, tên, SĐT..." 
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="filter-group">
                            <select name="status">
                                <option value="">Tất cả trạng thái</option>
                                <option value="pending" <?= $filter_status == 'pending' ? 'selected' : '' ?>>Đang chờ</option>
                                <option value="confirmed" <?= $filter_status == 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                                <option value="shipping" <?= $filter_status == 'shipping' ? 'selected' : '' ?>>Đang giao</option>
                                <option value="delivered" <?= $filter_status == 'delivered' ? 'selected' : '' ?>>Đã giao</option>
                                <option value="cancelled" <?= $filter_status == 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <button type="submit" class="btn-filter">
                                <i class="fas fa-search"></i> Lọc
                            </button>
                            <a href="admin_orders.php" class="btn-reset">Reset</a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Thống kê nhanh -->
            <div class="orders-stats">
                <div class="stat-badge pending">
                    <i class="fas fa-clock"></i>
                    <span><?= getOrderCountByStatus($conn, 'pending') ?> Đang chờ</span>
                </div>
                <div class="stat-badge confirmed">
                    <i class="fas fa-check"></i>
                    <span><?= getOrderCountByStatus($conn, 'confirmed') ?> Đã xác nhận</span>
                </div>
                <div class="stat-badge shipping">
                    <i class="fas fa-shipping-fast"></i>
                    <span><?= getOrderCountByStatus($conn, 'shipping') ?> Đang giao</span>
                </div>
                <div class="stat-badge delivered">
                    <i class="fas fa-box-open"></i>
                    <span><?= getOrderCountByStatus($conn, 'delivered') ?> Đã giao</span>
                </div>
            </div>

            <!-- Danh sách đơn hàng -->
            <div class="orders-table">
                <div class="table-header">
                    <div>Mã đơn</div>
                    <div>Khách hàng</div>
                    <div>Số lượng</div>
                    <div>Tổng tiền</div>
                    <div>Trạng thái</div>
                    <div>Ngày đặt</div>
                    <div>Thao tác</div>
                </div>

                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $order): ?>
                    <div class="table-row">
                        <div class="order-code">
                            <strong><?= $order['order_code'] ?></strong>
                            <?php if ($order['payment_status'] == 'paid'): ?>
                                <span class="payment-badge paid">Đã thanh toán</span>
                            <?php endif; ?>
                        </div>
                        <div class="customer-info">
                            <div class="customer-name"><?= htmlspecialchars($order['customer_name']) ?></div>
                            <div class="customer-phone"><?= htmlspecialchars($order['customer_phone']) ?></div>
                            <?php if ($order['username']): ?>
                                <div class="customer-username">@<?= htmlspecialchars($order['username']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="item-count">
                            <?= $order['item_count'] ?> sản phẩm
                        </div>
                        <div class="order-amount">
                            <?= number_format($order['total_amount'], 0, ',', '.') ?>₫
                        </div>
                        <div>
                            <span class="status-badge status-<?= $order['status'] ?>">
                                <?= getStatusText($order['status']) ?>
                            </span>
                        </div>
                        <div class="order-date">
                            <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                        </div>
                        <div class="action-buttons">
                            <?php if ($order['status'] == 'pending'): ?>
                                <a href="admin_orders.php?action=confirm&id=<?= $order['id'] ?>" 
                                   class="btn-action confirm" 
                                   onclick="return confirm('Xác nhận đơn hàng này?')"
                                   title="Xác nhận">
                                    <i class="fas fa-check"></i>
                                </a>
                            <?php elseif ($order['status'] == 'confirmed'): ?>
                                <a href="admin_orders.php?action=shipping&id=<?= $order['id'] ?>" 
                                   class="btn-action shipping"
                                   onclick="return confirm('Chuyển sang trạng thái đang giao?')"
                                   title="Đang giao">
                                    <i class="fas fa-shipping-fast"></i>
                                </a>
                            <?php elseif ($order['status'] == 'shipping'): ?>
                                <a href="admin_orders.php?action=deliver&id=<?= $order['id'] ?>" 
                                   class="btn-action deliver"
                                   onclick="return confirm('Xác nhận đã giao hàng?')"
                                   title="Đã giao">
                                    <i class="fas fa-box-open"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (in_array($order['status'], ['pending', 'confirmed', 'shipping'])): ?>
                                <a href="admin_orders.php?action=cancel&id=<?= $order['id'] ?>" 
                                   class="btn-action cancel" 
                                   onclick="return confirm('Hủy đơn hàng này?')"
                                   title="Hủy đơn">
                                    <i class="fas fa-times"></i>
                                </a>
                            <?php endif; ?>

                            <a href="admin_order_edit.php?id=<?= $order['id'] ?>" class="btn-action edit" title="Chỉnh sửa">
                                <i class="fas fa-edit"></i>
                            </a>
                            
                            <a href="admin_order_detail.php?id=<?= $order['id'] ?>" class="btn-action view" title="Xem chi tiết">
                                <i class="fas fa-eye"></i>
                            </a>
                            
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-shopping-bag fa-3x"></i>
                        <p>Không tìm thấy đơn hàng nào</p>
                        <?php if (!empty($search) || !empty($filter_status)): ?>
                            <a href="admin_orders.php" class="btn-reset">Xem tất cả đơn hàng</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Phân trang -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="admin_orders.php?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="admin_orders.php?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                       class="page-link <?= $i == $page ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="admin_orders.php?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-link">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../JS/admin_orders.js"></script>
</body>
</html>

<?php
function getOrderCountByStatus($conn, $status) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE status = ?");
    $stmt->bind_param("s", $status);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    return $count;
}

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