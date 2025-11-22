<?php
session_start();
require_once '../Config/database.php';

// Xử lý hiển thị thông báo thành công
if (isset($_GET['success'])) {
    $success_message = "Thao tác thành công!";
}

// Chỉ admin mới được truy cập
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Xử lý xóa sản phẩm
if (isset($_GET['delete_id'])) {
    $product_id = intval($_GET['delete_id']);
    
    $delete_stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $delete_stmt->bind_param("i", $product_id);
    
    if ($delete_stmt->execute()) {
        $success_message = "Xóa sản phẩm thành công!";
    } else {
        $error_message = "Có lỗi xảy ra khi xóa sản phẩm!";
    }
    $delete_stmt->close();
}

// Xử lý tìm kiếm và lọc
$search = $_GET['search'] ?? '';
$brand_filter = $_GET['brand'] ?? '';
$category_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Xây dựng query với điều kiện
$where_conditions = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where_conditions[] = "p.name LIKE ?";
    $params[] = "%$search%";
    $types .= 's';
}

if (!empty($brand_filter)) {
    $where_conditions[] = "p.brand_id = ?";
    $params[] = $brand_filter;
    $types .= 'i';
}

if (!empty($category_filter)) {
    $where_conditions[] = "p.category_id = ?";
    $params[] = $category_filter;
    $types .= 'i';
}

if (!empty($status_filter)) {
    $where_conditions[] = "p.is_active = ?";
    $params[] = ($status_filter === 'active') ? 1 : 0;
    $types .= 'i';
}

$where_sql = '';
if (!empty($where_conditions)) {
    $where_sql = "WHERE " . implode(" AND ", $where_conditions);
}

// Lấy danh sách sản phẩm với phân trang
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Lấy tổng số sản phẩm
$count_sql = "SELECT COUNT(*) as total FROM products p $where_sql";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_products = $count_result->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ceil($total_products / $limit);

// Lấy danh sách sản phẩm
$products = [];
$products_sql = "
    SELECT p.*, b.name as brand_name, c.name as category_name 
    FROM products p 
    LEFT JOIN brands b ON p.brand_id = b.id 
    LEFT JOIN categories c ON p.category_id = c.id 
    $where_sql
    ORDER BY p.created_at DESC 
    LIMIT ? OFFSET ?
";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$products_stmt = $conn->prepare($products_sql);
if (!empty($params)) {
    $products_stmt->bind_param($types, ...$params);
}
$products_stmt->execute();
$products_result = $products_stmt->get_result();

while ($product = $products_result->fetch_assoc()) {
    $products[] = $product;
}
$products_stmt->close();

// Lấy danh sách brands và categories cho filter
$brands = [];
$brands_stmt = $conn->prepare("SELECT * FROM brands ORDER BY name");
$brands_stmt->execute();
$brands_result = $brands_stmt->get_result();
while ($brand = $brands_result->fetch_assoc()) {
    $brands[] = $brand;
}
$brands_stmt->close();

$categories = [];
$categories_stmt = $conn->prepare("SELECT * FROM categories ORDER BY name");
$categories_stmt->execute();
$categories_result = $categories_stmt->get_result();
while ($category = $categories_result->fetch_assoc()) {
    $categories[] = $category;
}
$categories_stmt->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý sản phẩm - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="../CSS/admin_products.css">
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
                <a href="admin_products.php" class="nav-item active">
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
                <a href="admin_contacts.php" class="nav-item">
                    <i class="fas fa-star"></i> Quản lý liên hệ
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
                        <h1><i class="fas fa-box"></i> Quản lý sản phẩm</h1>
                        <p>Tổng số sản phẩm: <?= $total_products ?></p>
                    </div>
                    <a href="admin_product_edit.php?action=add" class="add-product-btn">
                        <i class="fas fa-plus"></i> Thêm sản phẩm
                    </a>
                </div>
            </div>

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

            <!-- Thanh tìm kiếm và bộ lọc -->
            <form method="GET" class="filter-section">
                <div class="filter-grid">
                    <input type="text" name="search" class="search-box" placeholder="Tìm kiếm sản phẩm..." 
                           value="<?= htmlspecialchars($search) ?>">
                    
                    <select name="brand" class="filter-select">
                        <option value="">Tất cả thương hiệu</option>
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?= $brand['id'] ?>" <?= $brand_filter == $brand['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($brand['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="category" class="filter-select">
                        <option value="">Tất cả danh mục</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>" <?= $category_filter == $category['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="status" class="filter-select">
                        <option value="">Tất cả trạng thái</option>
                        <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Đang bán</option>
                        <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Ngừng bán</option>
                    </select>
                    
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-search"></i> Lọc
                    </button>
                    <a href="admin_products.php" class="reset-btn">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </form>

            <!-- Danh sách sản phẩm -->
            <div class="products-table">
                <div class="table-header">
                    <div>Hình ảnh</div>
                    <div>Tên sản phẩm</div>
                    <div>Giá gốc</div>
                    <div>Giá KM</div>
                    <div>Tồn kho</div>
                    <div>Thương hiệu</div>
                    <div>Trạng thái</div>
                    <div>Thao tác</div>
                </div>

                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $product): 
                        $stock_class = '';
                        if ($product['stock_quantity'] == 0) {
                            $stock_class = 'stock-out';
                        } elseif ($product['stock_quantity'] < 5) {
                            $stock_class = 'stock-low';
                        } else {
                            $stock_class = 'stock-in';
                        }
                    ?>
                    <div class="table-row">
                        <div class="product-image">
                            <img src="../<?= htmlspecialchars($product['image_url']) ?>" 
                                 alt="<?= htmlspecialchars($product['name']) ?>"
                                 onerror="this.src='../Images/default-laptop.jpg'">
                        </div>
                        <div>
                            <div class="product-name"><?= htmlspecialchars($product['name']) ?></div>
                            <div class="product-brand"><?= htmlspecialchars($product['type']) ?></div>
                        </div>
                        <div class="price-original">
                            <?= $product['price_vnd'] > 0 ? number_format($product['price_vnd'], 0, ',', '.') . '₫' : '-' ?>
                        </div>
                        <div class="price-discount">
                            <?= number_format($product['price_discount'], 0, ',', '.') ?>₫
                        </div>
                        <div>
                            <span class="stock-badge <?= $stock_class ?>">
                                <?= $product['stock_quantity'] ?> cái
                            </span>
                        </div>
                        <div><?= htmlspecialchars($product['brand_name']) ?></div>
                        <div>
                            <span class="status-badge status-<?= $product['is_active'] ? 'active' : 'inactive' ?>">
                                <?= $product['is_active'] ? 'Đang bán' : 'Ngừng bán' ?>
                            </span>
                        </div>
                        <div class="action-buttons">
                            <a href="../product_detail.php?brand=<?= strtolower($product['brand_name']) ?>&id=<?= $product['id'] ?>" 
                               class="btn-action btn-view" target="_blank">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="admin_product_edit.php?action=edit&id=<?= $product['id'] ?>" 
                               class="btn-action btn-edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="admin_products.php?delete_id=<?= $product['id'] ?>" 
                               class="btn-action btn-delete" 
                               onclick="return confirm('Bạn có chắc muốn xóa sản phẩm này?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-box-open fa-3x"></i>
                        <p>Không tìm thấy sản phẩm nào</p>
                        <?php if (!empty($search) || !empty($brand_filter) || !empty($category_filter)): ?>
                            <a href="admin_products.php" class="btn-reset">Xóa bộ lọc</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Phân trang -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="admin_products.php?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="admin_products.php?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                       class="page-link <?= $i == $page ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="admin_products.php?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-link">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../JS/admin_products.js"></script>
</body>
</html>