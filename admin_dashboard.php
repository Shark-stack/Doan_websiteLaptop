<?php
session_start();
require_once 'Config/database.php';

// Chỉ admin mới được truy cập
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Lấy thống kê tổng quan
$stats = [];
$stats_stmt = $conn->prepare("
    SELECT 
        (SELECT COUNT(*) FROM users WHERE role = 'customer') as total_users,
        (SELECT COUNT(*) FROM products) as total_products,
        (SELECT COUNT(*) FROM orders) as total_orders,
        (SELECT COUNT(*) FROM orders WHERE status = 'pending') as pending_orders,
        (SELECT COUNT(*) FROM orders WHERE status = 'delivered') as delivered_orders,
        (SELECT SUM(total_amount) FROM orders WHERE status IN ('confirmed', 'delivered')) as total_revenue,
        (SELECT COUNT(*) FROM reviews) as total_reviews
");
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();
$stats_stmt->close();

// Lấy đơn hàng mới nhất
$recent_orders = [];
$orders_stmt = $conn->prepare("
    SELECT o.*, u.username 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();
while ($order = $orders_result->fetch_assoc()) {
    $recent_orders[] = $order;
}
$orders_stmt->close();

// Lấy thống kê báo cáo (PHẦN MỚI)
$report_stats = [];
$report_stmt = $conn->prepare("
    -- Doanh thu theo tháng
    SELECT 
        YEAR(created_at) as year,
        MONTH(created_at) as month,
        SUM(total_amount) as monthly_revenue,
        COUNT(*) as monthly_orders
    FROM orders 
    WHERE status IN ('confirmed', 'delivered')
    GROUP BY YEAR(created_at), MONTH(created_at)
    ORDER BY year DESC, month DESC
    LIMIT 6
");
$report_stmt->execute();
$monthly_revenue = $report_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$report_stmt->close();

// Sản phẩm bán chạy nhất
$best_sellers_stmt = $conn->prepare("
    SELECT 
        p.id,
        p.name,
        p.image_url,
        SUM(oi.quantity) as total_sold,
        p.stock_quantity
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status IN ('confirmed', 'delivered')
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 5
");
$best_sellers_stmt->execute();
$best_sellers = $best_sellers_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$best_sellers_stmt->close();

// Sản phẩm tồn kho nhiều nhất
$high_stock_stmt = $conn->prepare("
    SELECT 
        id,
        name,
        image_url,
        stock_quantity,
        price_discount
    FROM products 
    WHERE stock_quantity > 0
    ORDER BY stock_quantity DESC
    LIMIT 5
");
$high_stock_stmt->execute();
$high_stock_products = $high_stock_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$high_stock_stmt->close();

// Top khách hàng
$top_customers_stmt = $conn->prepare("
    SELECT 
        u.id,
        u.username,
        u.full_name,
        u.email,
        COUNT(o.id) as total_orders,
        SUM(o.total_amount) as total_spent
    FROM users u
    JOIN orders o ON u.id = o.user_id
    WHERE o.status IN ('confirmed', 'delivered')
    GROUP BY u.id
    ORDER BY total_spent DESC
    LIMIT 5
");
$top_customers_stmt->execute();
$top_customers = $top_customers_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$top_customers_stmt->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - FPT Shop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/admin_dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <a href="admin_dashboard.php" class="nav-item active">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <a href="Admin/admin_reports.php" class="nav-item">
                    <i class="fas fa-chart-bar"></i>
                    Báo cáo thống kê
                </a>
                <a href="Admin/admin_products.php" class="nav-item">
                    <i class="fas fa-box"></i>
                    Quản lý sản phẩm
                </a>
                <a href="Admin/admin_brands.php" class="nav-item">
                    <i class="fas fa-tags"></i>
                    Quản lý thương hiệu
                </a>
                <a href="Admin/admin_categories.php" class="nav-item">
                    <i class="fas fa-list"></i>
                    Quản lý danh mục
                </a>
                <a href="Admin/admin_product_images.php" class="nav-item">
                    <i class="fas fa-images"></i>
                    Quản lý ảnh sản phẩm
                </a>
                <a href="Admin/admin_orders.php" class="nav-item">
                    <i class="fas fa-shopping-bag"></i>
                    Quản lý đơn hàng
                </a>
                <a href="Admin/admin_users.php" class="nav-item">
                    <i class="fas fa-users"></i>
                    Quản lý người dùng
                </a>
                <a href="Admin/admin_reviews.php" class="nav-item">
                    <i class="fas fa-star"></i>
                    Quản lý đánh giá
                </a>
                <div class="nav-divider"></div>
                <a href="user_profile.php" class="nav-item">
                    <i class="fas fa-user"></i>
                    User Profile
                </a>
                <a href="index.php" class="nav-item">
                    <i class="fas fa-home"></i>
                    Trang chủ
                </a>
                <a href="BackEnd/logout.php" class="nav-item logout">
                    <i class="fas fa-sign-out-alt"></i>
                    Đăng xuất
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="admin-content">
            <div class="content-header">
                <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
                <p>Chào mừng admin, <?= htmlspecialchars($_SESSION['user']['full_name'] ?? $_SESSION['user']['username']) ?></p>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon users">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $stats['total_users'] ?></h3>
                        <p>Tổng người dùng</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon products">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $stats['total_products'] ?></h3>
                        <p>Tổng sản phẩm</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon orders">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $stats['total_orders'] ?></h3>
                        <p>Tổng đơn hàng</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon revenue">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= number_format($stats['total_revenue'] ?? 0, 0, ',', '.') ?>₫</h3>
                        <p>Doanh thu</p>
                    </div>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="recent-section">
                <div class="section-header">
                    <h2><i class="fas fa-clock"></i> Đơn hàng gần đây</h2>
                    <a href="Admin/admin_orders.php" class="view-all">Xem tất cả</a>
                </div>
                <div class="recent-orders">
                    <?php if (!empty($recent_orders)): ?>
                        <?php foreach ($recent_orders as $order): ?>
                        <div class="order-row">
                            <div class="order-info">
                                <strong><?= $order['order_code'] ?></strong>
                                <span><?= htmlspecialchars($order['customer_name']) ?></span>
                                <span class="order-date"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></span>
                            </div>
                            <div class="order-amount">
                                <?= number_format($order['total_amount'], 0, ',', '.') ?>₫
                            </div>
                            <div class="order-status status-<?= $order['status'] ?>">
                                <?= getStatusText($order['status']) ?>
                            </div>
                            <div class="order-actions">
                                <?php if ($order['status'] == 'pending'): ?>
                                    <a href="Admin/confirm_order.php?id=<?= $order['id'] ?>&action=confirm" 
                                    class="btn-action confirm" 
                                    onclick="return confirm('Xác nhận đơn hàng này?')"
                                    title="Xác nhận đơn hàng">
                                        <i class="fas fa-check"></i>
                                    </a>
                                    <a href="Admin/confirm_order.php?id=<?= $order['id'] ?>&action=cancel" 
                                    class="btn-action cancel" 
                                    onclick="return confirm('Hủy đơn hàng này?')"
                                    title="Hủy đơn hàng">
                                        <i class="fas fa-times"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="Admin/admin_order_detail.php?id=<?= $order['id'] ?>" class="btn-action view">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-shopping-bag"></i>
                            <p>Chưa có đơn hàng nào</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Biểu đồ doanh thu (PHẦN MỚI) -->
            <div class="chart-section">
                <div class="section-header">
                    <h2><i class="fas fa-chart-line"></i> Doanh thu 6 tháng gần nhất</h2>
                </div>
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="action-grid">
                    <a href="Admin/admin_products.php?action=add" class="action-card">
                        <i class="fas fa-plus-circle"></i>
                        <span>Thêm sản phẩm</span>
                        <small>Tạo sản phẩm mới</small>
                    </a>
                    
                    <a href="Admin/admin_orders.php" class="action-card">
                        <i class="fas fa-shopping-bag"></i>
                        <span>Quản lý đơn hàng</span>
                        <small><?= $stats['pending_orders'] ?> đơn chờ xử lý</small>
                    </a>
                    
                    <a href="Admin/admin_users.php" class="action-card">
                        <i class="fas fa-user-plus"></i>
                        <span>Quản lý users</span>
                        <small><?= $stats['total_users'] ?> users</small>
                    </a>
                    
                    <a href="Admin/admin_reports.php" class="action-card">
                        <i class="fas fa-chart-bar"></i>
                        <span>Báo cáo thống kê</span>
                        <small>Xem báo cáo chi tiết</small>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Biểu đồ doanh thu
        const revenueData = <?= json_encode($monthly_revenue) ?>;
        const months = revenueData.map(item => `Tháng ${item.month}/${item.year}`);
        const revenues = revenueData.map(item => item.monthly_revenue);
        const orders = revenueData.map(item => item.monthly_orders);

        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: months.reverse(),
                datasets: [{
                    label: 'Doanh thu (VND)',
                    data: revenues.reverse(),
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Doanh thu theo tháng'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString('vi-VN') + '₫';
                            }
                        }
                    }
                }
            }
        });
    </script>

    <script src="JS/admin_dashboard.js"></script>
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