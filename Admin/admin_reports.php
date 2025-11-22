<?php
session_start();
require_once '../Config/database.php';

// Chỉ admin mới được truy cập
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../admin_login.php");
    exit;
}

// Xử lý xuất Excel
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    exportToExcel($conn);
    exit;
}

// Lấy tham số lọc
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month = isset($_GET['month']) ? intval($_GET['month']) : null;

// Doanh thu theo thời gian
$revenue_stats = getRevenueStats($conn, $year, $month);

// Sản phẩm bán chạy
$best_sellers = getBestSellers($conn, $year, $month);

// Sản phẩm tồn kho
$high_stock = getHighStockProducts($conn);

// Top khách hàng
$top_customers = getTopCustomers($conn, $year, $month);

function getRevenueStats($conn, $year, $month = null) {
    $sql = "SELECT 
                DATE(created_at) as date,
                SUM(total_amount) as daily_revenue,
                COUNT(*) as daily_orders
            FROM orders 
            WHERE status IN ('confirmed', 'delivered')
            AND YEAR(created_at) = ?";
    
    $params = [$year];
    
    if ($month) {
        $sql .= " AND MONTH(created_at) = ?";
        $params[] = $month;
    }
    
    $sql .= " GROUP BY DATE(created_at) ORDER BY date DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($params)), ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getBestSellers($conn, $year, $month = null) {
    $sql = "SELECT 
                p.id,
                p.name,
                p.image_url,
                SUM(oi.quantity) as total_sold,
                SUM(oi.product_price * oi.quantity) as total_revenue,
                p.stock_quantity
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            JOIN orders o ON oi.order_id = o.id
            WHERE o.status IN ('confirmed', 'delivered')
            AND YEAR(o.created_at) = ?";
    
    $params = [$year];
    
    if ($month) {
        $sql .= " AND MONTH(o.created_at) = ?";
        $params[] = $month;
    }
    
    $sql .= " GROUP BY p.id ORDER BY total_sold DESC LIMIT 10";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($params)), ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getHighStockProducts($conn) {
    $stmt = $conn->prepare("
        SELECT 
            id,
            name,
            image_url,
            stock_quantity,
            price_discount
        FROM products 
        WHERE stock_quantity > 0
        ORDER BY stock_quantity DESC
        LIMIT 10
    ");
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getTopCustomers($conn, $year, $month = null) {
    $sql = "SELECT 
                u.id,
                u.username,
                u.full_name,
                u.email,
                COUNT(o.id) as total_orders,
                SUM(o.total_amount) as total_spent
            FROM users u
            JOIN orders o ON u.id = o.user_id
            WHERE o.status IN ('confirmed', 'delivered')
            AND YEAR(o.created_at) = ?";
    
    $params = [$year];
    
    if ($month) {
        $sql .= " AND MONTH(o.created_at) = ?";
        $params[] = $month;
    }
    
    $sql .= " GROUP BY u.id ORDER BY total_spent DESC LIMIT 10";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($params)), ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function exportToExcel($conn) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="bao_cao_thong_ke_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    $year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
    $month = isset($_GET['month']) ? intval($_GET['month']) : null;
    
    $revenue_stats = getRevenueStats($conn, $year, $month);
    $best_sellers = getBestSellers($conn, $year, $month);
    $top_customers = getTopCustomers($conn, $year, $month);
    
    echo "<table border='1'>";
    echo "<tr><th colspan='6'>BÁO CÁO THỐNG KÊ FPT SHOP</th></tr>";
    echo "<tr><th colspan='6'>Thời gian: " . ($month ? "Tháng $month/" : "") . "$year</th></tr>";
    
    // Doanh thu
    echo "<tr><th colspan='6'>DOANH THU THEO NGÀY</th></tr>";
    echo "<tr><th>Ngày</th><th>Doanh thu</th><th>Số đơn</th></tr>";
    $total_revenue = 0;
    $total_orders = 0;
    foreach ($revenue_stats as $stat) {
        echo "<tr>";
        echo "<td>" . $stat['date'] . "</td>";
        echo "<td>" . number_format($stat['daily_revenue'], 0, ',', '.') . "₫</td>";
        echo "<td>" . $stat['daily_orders'] . "</td>";
        echo "</tr>";
        $total_revenue += $stat['daily_revenue'];
        $total_orders += $stat['daily_orders'];
    }
    echo "<tr><td><strong>Tổng</strong></td><td><strong>" . number_format($total_revenue, 0, ',', '.') . "₫</strong></td><td><strong>$total_orders</strong></td></tr>";
    
    // Sản phẩm bán chạy
    echo "<tr><th colspan='6'>SẢN PHẨM BÁN CHẠY</th></tr>";
    echo "<tr><th>STT</th><th>Tên sản phẩm</th><th>Số lượng bán</th><th>Doanh thu</th><th>Tồn kho</th></tr>";
    foreach ($best_sellers as $index => $product) {
        echo "<tr>";
        echo "<td>" . ($index + 1) . "</td>";
        echo "<td>" . $product['name'] . "</td>";
        echo "<td>" . $product['total_sold'] . "</td>";
        echo "<td>" . number_format($product['total_revenue'], 0, ',', '.') . "₫</td>";
        echo "<td>" . $product['stock_quantity'] . "</td>";
        echo "</tr>";
    }
    
    // Top khách hàng
    echo "<tr><th colspan='6'>TOP KHÁCH HÀNG</th></tr>";
    echo "<tr><th>STT</th><th>Tên khách hàng</th><th>Email</th><th>Số đơn</th><th>Tổng chi tiêu</th></tr>";
    foreach ($top_customers as $index => $customer) {
        echo "<tr>";
        echo "<td>" . ($index + 1) . "</td>";
        echo "<td>" . ($customer['full_name'] ?: $customer['username']) . "</td>";
        echo "<td>" . $customer['email'] . "</td>";
        echo "<td>" . $customer['total_orders'] . "</td>";
        echo "<td>" . number_format($customer['total_spent'], 0, ',', '.') . "₫</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo thống kê - FPT Shop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_reports.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="admin-dashboard">
        <!-- Sidebar (giống dashboard) -->
        <div class="admin-sidebar">
            <div class="sidebar-header">
                <i class="fas fa-laptop-code"></i>
                <h2>FPT <span>Shop</span></h2>
                <p>Admin Panel</p>
            </div>
            
            <nav class="admin-nav">
                <a href="../admin_dashboard.php" class="nav-item">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <a href="admin_reports.php" class="nav-item active">
                    <i class="fas fa-chart-bar"></i>
                    Báo cáo thống kê
                </a>
                <a href="admin_products.php" class="nav-item">
                    <i class="fas fa-box"></i>
                    Quản lý sản phẩm
                </a>
                <a href="admin_brands.php" class="nav-item">
                    <i class="fas fa-tags"></i>
                    Quản lý thương hiệu
                </a>
                <a href="admin_categories.php" class="nav-item">
                    <i class="fas fa-list"></i>
                    Quản lý danh mục
                </a>
                <a href="admin_orders.php" class="nav-item">
                    <i class="fas fa-shopping-bag"></i>
                    Quản lý đơn hàng
                </a>
                <a href="admin_users.php" class="nav-item">
                    <i class="fas fa-users"></i>
                    Quản lý người dùng
                </a>
                <a href="admin_reviews.php" class="nav-item">
                    <i class="fas fa-star"></i>
                    Quản lý đánh giá
                </a>
                <div class="nav-divider"></div>
                <a href="../user_profile.php" class="nav-item">
                    <i class="fas fa-user"></i>
                    User Profile
                </a>
                <a href="../index.php" class="nav-item">
                    <i class="fas fa-home"></i>
                    Trang chủ
                </a>
                <a href="../BackEnd/logout.php" class="nav-item logout">
                    <i class="fas fa-sign-out-alt"></i>
                    Đăng xuất
                </a>
            </nav>
        </div>

        <!-- Phần HTML cập nhật -->
        <div class="admin-content">
            <div class="content-header">
                <h1><i class="fas fa-chart-bar"></i> Báo cáo thống kê</h1>
                <p>Thống kê chi tiết doanh thu và hiệu suất bán hàng</p>
            </div>

            <!-- Filter Card -->
            <div class="filter-card">
                <div class="filter-header">
                    <h3><i class="fas fa-filter"></i> Lọc dữ liệu</h3>
                </div>
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <label>Năm:</label>
                        <select name="year" class="form-select">
                            <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                                <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Tháng:</label>
                        <select name="month" class="form-select">
                            <option value="">Tất cả các tháng</option>
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>>
                                    Tháng <?= $m ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Áp dụng bộ lọc
                    </button>
                    
                    <a href="?export=excel&year=<?= $year ?>&month=<?= $month ?>" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Xuất báo cáo Excel
                    </a>
                </form>
            </div>

            <!-- Thống kê tổng quan -->
            <div class="stats-grid">
                <?php
                $total_revenue = array_sum(array_column($revenue_stats, 'daily_revenue'));
                $total_orders = array_sum(array_column($revenue_stats, 'daily_orders'));
                $total_products_sold = array_sum(array_column($best_sellers, 'total_sold'));
                $total_customers = count($top_customers);
                ?>
                
                <div class="stat-card">
                    <div class="stat-icon revenue">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= number_format($total_revenue, 0, ',', '.') ?>₫</h3>
                        <p>Tổng doanh thu</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon orders">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_orders ?></h3>
                        <p>Tổng đơn hàng</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon products">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_products_sold ?></h3>
                        <p>Sản phẩm đã bán</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon customers">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_customers ?></h3>
                        <p>Khách hàng tích cực</p>
                    </div>
                </div>
            </div>

            <!-- Doanh thu chi tiết -->
            <div class="report-section">
                <div class="section-header">
                    <h2><i class="fas fa-chart-line"></i> Doanh thu chi tiết</h2>
                    <span class="badge"><?= count($revenue_stats) ?> ngày</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Ngày</th>
                                <th>Doanh thu</th>
                                <th>Số đơn hàng</th>
                                <th>Doanh thu trung bình/đơn</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($revenue_stats)): ?>
                                <?php foreach ($revenue_stats as $stat): ?>
                                <tr>
                                    <td><strong><?= date('d/m/Y', strtotime($stat['date'])) ?></strong></td>
                                    <td class="text-success"><?= number_format($stat['daily_revenue'], 0, ',', '.') ?>₫</td>
                                    <td class="text-primary"><?= $stat['daily_orders'] ?></td>
                                    <td><?= number_format($stat['daily_revenue'] / $stat['daily_orders'], 0, ',', '.') ?>₫</td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="no-data">
                                        <i class="fas fa-chart-line"></i>
                                        <p>Không có dữ liệu doanh thu</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Sản phẩm bán chạy -->
            <div class="report-section">
                <div class="section-header">
                    <h2><i class="fas fa-fire"></i> Sản phẩm bán chạy nhất</h2>
                    <span class="badge">Top 10</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Sản phẩm</th>
                                <th>Số lượng bán</th>
                                <th>Doanh thu</th>
                                <th>Tồn kho</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($best_sellers)): ?>
                                <?php foreach ($best_sellers as $index => $product): ?>
                                <tr>
                                    <td><strong>#<?= $index + 1 ?></strong></td>
                                    <td>
                                        <div class="product-info">
                                            <?php if ($product['image_url']): ?>
                                                <img src="../<?= $product['image_url'] ?>" alt="<?= $product['name'] ?>" class="product-thumb">
                                            <?php else: ?>
                                                <div class="product-thumb" style="background: #f8f9fa; display: flex; align-items: center; justify-content: center;">
                                                    <i class="fas fa-box" style="color: #bdc3c7;"></i>
                                                </div>
                                            <?php endif; ?>
                                            <span><?= $product['name'] ?></span>
                                        </div>
                                    </td>
                                    <td class="text-primary"><?= $product['total_sold'] ?></td>
                                    <td class="text-success"><?= number_format($product['total_revenue'], 0, ',', '.') ?>₫</td>
                                    <td class="<?= $product['stock_quantity'] < 10 ? 'text-danger' : 'text-success' ?>">
                                        <?= $product['stock_quantity'] ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="no-data">
                                        <i class="fas fa-box"></i>
                                        <p>Không có dữ liệu sản phẩm</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Sản phẩm tồn kho nhiều -->
            <div class="report-section">
                <div class="section-header">
                    <h2><i class="fas fa-boxes"></i> Sản phẩm tồn kho nhiều nhất</h2>
                    <span class="badge">Top 10</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Sản phẩm</th>
                                <th>Số lượng tồn</th>
                                <th>Giá bán</th>
                                <th>Tổng giá trị</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($high_stock)): ?>
                                <?php foreach ($high_stock as $index => $product): ?>
                                <tr>
                                    <td><strong>#<?= $index + 1 ?></strong></td>
                                    <td>
                                        <div class="product-info">
                                            <?php if ($product['image_url']): ?>
                                                <img src="../<?= $product['image_url'] ?>" alt="<?= $product['name'] ?>" class="product-thumb">
                                            <?php else: ?>
                                                <div class="product-thumb" style="background: #f8f9fa; display: flex; align-items: center; justify-content: center;">
                                                    <i class="fas fa-box" style="color: #bdc3c7;"></i>
                                                </div>
                                            <?php endif; ?>
                                            <span><?= $product['name'] ?></span>
                                        </div>
                                    </td>
                                    <td class="text-warning"><?= $product['stock_quantity'] ?></td>
                                    <td><?= number_format($product['price_discount'], 0, ',', '.') ?>₫</td>
                                    <td class="text-info"><?= number_format($product['stock_quantity'] * $product['price_discount'], 0, ',', '.') ?>₫</td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="no-data">
                                        <i class="fas fa-warehouse"></i>
                                        <p>Không có dữ liệu tồn kho</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Top khách hàng -->
            <div class="report-section">
                <div class="section-header">
                    <h2><i class="fas fa-crown"></i> Top khách hàng thân thiết</h2>
                    <span class="badge">Top 10</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Khách hàng</th>
                                <th>Email</th>
                                <th>Số đơn hàng</th>
                                <th>Tổng chi tiêu</th>
                                <th>Chi tiêu trung bình</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($top_customers)): ?>
                                <?php foreach ($top_customers as $index => $customer): ?>
                                <tr>
                                    <td><strong>#<?= $index + 1 ?></strong></td>
                                    <td><strong><?= $customer['full_name'] ?: $customer['username'] ?></strong></td>
                                    <td><?= $customer['email'] ?></td>
                                    <td class="text-primary"><?= $customer['total_orders'] ?></td>
                                    <td class="text-success"><?= number_format($customer['total_spent'], 0, ',', '.') ?>₫</td>
                                    <td><?= number_format($customer['total_spent'] / $customer['total_orders'], 0, ',', '.') ?>₫</td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="no-data">
                                        <i class="fas fa-users"></i>
                                        <p>Không có dữ liệu khách hàng</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
</body>
</html>