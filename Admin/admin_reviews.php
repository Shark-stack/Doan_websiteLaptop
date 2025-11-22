<?php
session_start();
require_once '../Config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Xử lý duyệt/xóa review
if (isset($_GET['action']) && isset($_GET['id'])) {
    $review_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE reviews SET is_approved = 1 WHERE id = ?");
        $stmt->bind_param("i", $review_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Đã duyệt đánh giá!";
        } else {
            $_SESSION['error_message'] = "Có lỗi xảy ra khi duyệt đánh giá!";
        }
        $stmt->close();
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->bind_param("i", $review_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Đã xóa đánh giá!";
        } else {
            $_SESSION['error_message'] = "Có lỗi xảy ra khi xóa đánh giá!";
        }
        $stmt->close();
    }
    
    header("Location: admin_reviews.php");
    exit;
}

// Lọc và tìm kiếm
$filter_approved = $_GET['approved'] ?? '';
$search = $_GET['search'] ?? '';

$where_conditions = [];
$params = [];
$types = '';

if ($filter_approved !== '') {
    $where_conditions[] = "r.is_approved = ?";
    $params[] = $filter_approved;
    $types .= 'i';
}

if (!empty($search)) {
    $where_conditions[] = "(p.name LIKE ? OR u.username LIKE ? OR r.comment LIKE ?)";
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

// Đếm tổng số review
$count_sql = "SELECT COUNT(*) as total FROM reviews r 
              LEFT JOIN products p ON r.product_id = p.id 
              LEFT JOIN users u ON r.user_id = u.id 
              $where_sql";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_reviews = $count_result->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ceil($total_reviews / $limit);

// Lấy danh sách reviews
$reviews_sql = "
    SELECT r.*, p.name as product_name, p.image_url, u.username, u.email
    FROM reviews r 
    LEFT JOIN products p ON r.product_id = p.id 
    LEFT JOIN users u ON r.user_id = u.id 
    $where_sql
    ORDER BY r.created_at DESC 
    LIMIT ? OFFSET ?
";

$reviews_stmt = $conn->prepare($reviews_sql);
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

if (!empty($params)) {
    $reviews_stmt->bind_param($types, ...$params);
}
$reviews_stmt->execute();
$reviews_result = $reviews_stmt->get_result();
$reviews = $reviews_result->fetch_all(MYSQLI_ASSOC);
$reviews_stmt->close();

// Thống kê
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        COUNT(CASE WHEN is_approved = 1 THEN 1 END) as approved,
        COUNT(CASE WHEN is_approved = 0 THEN 1 END) as pending,
        AVG(rating) as avg_rating
    FROM reviews
");
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();
$stats_stmt->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Đánh giá - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="../CSS/admin_reviews.css">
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
                <a href="admin_reviews.php" class="nav-item active">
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
                        <h1><i class="fas fa-star"></i> Quản lý Đánh giá</h1>
                        <p>Tổng số đánh giá: <?= $total_reviews ?></p>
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

            <!-- Thống kê nhanh -->
            <div class="reviews-stats">
                <div class="stat-card total">
                    <i class="fas fa-star"></i>
                    <div class="stat-info">
                        <h3><?= $stats['total'] ?></h3>
                        <p>Tổng đánh giá</p>
                    </div>
                </div>
                <div class="stat-card approved">
                    <i class="fas fa-check-circle"></i>
                    <div class="stat-info">
                        <h3><?= $stats['approved'] ?></h3>
                        <p>Đã duyệt</p>
                    </div>
                </div>
                <div class="stat-card pending">
                    <i class="fas fa-clock"></i>
                    <div class="stat-info">
                        <h3><?= $stats['pending'] ?></h3>
                        <p>Chờ duyệt</p>
                    </div>
                </div>
                <div class="stat-card rating">
                    <i class="fas fa-chart-line"></i>
                    <div class="stat-info">
                        <h3><?= number_format($stats['avg_rating'], 1) ?></h3>
                        <p>Điểm trung bình</p>
                    </div>
                </div>
            </div>

            <!-- Bộ lọc và tìm kiếm -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Tìm theo sản phẩm, user, nội dung..." 
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="filter-group">
                            <select name="approved">
                                <option value="">Tất cả trạng thái</option>
                                <option value="1" <?= $filter_approved === '1' ? 'selected' : '' ?>>Đã duyệt</option>
                                <option value="0" <?= $filter_approved === '0' ? 'selected' : '' ?>>Chờ duyệt</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <button type="submit" class="btn-filter">
                                <i class="fas fa-search"></i> Lọc
                            </button>
                            <a href="admin_reviews.php" class="btn-reset">Reset</a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Danh sách reviews -->
            <div class="reviews-list">
                <?php if (!empty($reviews)): ?>
                    <?php foreach ($reviews as $review): ?>
                    <div class="review-card <?= $review['is_approved'] ? 'approved' : 'pending' ?>">
                        <div class="review-header">
                            <div class="product-info">
                                <?php if ($review['image_url']): ?>
                                    <img src="../<?= htmlspecialchars($review['image_url']) ?>" alt="<?= htmlspecialchars($review['product_name']) ?>" class="product-image">
                                <?php else: ?>
                                    <div class="product-image placeholder">
                                        <i class="fas fa-box"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="product-details">
                                    <h4><?= htmlspecialchars($review['product_name']) ?></h4>
                                    <div class="rating">
                                        <?= str_repeat('⭐', $review['rating']) ?>
                                        <span class="rating-text"><?= $review['rating'] ?>/5</span>
                                    </div>
                                </div>
                            </div>
                            <div class="review-meta">
                                <div class="user-info">
                                    <strong><?= htmlspecialchars($review['username']) ?></strong>
                                    <span><?= htmlspecialchars($review['email']) ?></span>
                                </div>
                                <div class="review-date">
                                    <?= date('d/m/Y H:i', strtotime($review['created_at'])) ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="review-content">
                            <p><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                        </div>
                        
                        <div class="review-actions">
                            <?php if (!$review['is_approved']): ?>
                                <a href="admin_reviews.php?action=approve&id=<?= $review['id'] ?>" 
                                   class="btn-action approve"
                                   onclick="return confirm('Duyệt đánh giá này?')">
                                    <i class="fas fa-check"></i> Duyệt
                                </a>
                            <?php else: ?>
                                <span class="status-badge approved">
                                    <i class="fas fa-check-circle"></i> Đã duyệt
                                </span>
                            <?php endif; ?>
                            
                            <a href="admin_reviews.php?action=delete&id=<?= $review['id'] ?>" 
                               class="btn-action delete"
                               onclick="return confirm('Xóa đánh giá này?')">
                                <i class="fas fa-trash"></i> Xóa
                            </a>
                            
                            <a href="../product_detail.php?id=<?= $review['product_id'] ?>" 
                               class="btn-action view" target="_blank">
                                <i class="fas fa-external-link-alt"></i> Xem sản phẩm
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-star fa-3x"></i>
                        <p>Không tìm thấy đánh giá nào</p>
                        <?php if (!empty($search) || $filter_approved !== ''): ?>
                            <a href="admin_reviews.php" class="btn-reset">Xem tất cả đánh giá</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Phân trang -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="admin_reviews.php?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="admin_reviews.php?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                       class="page-link <?= $i == $page ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="admin_reviews.php?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-link">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../JS/admin_reviews.js"></script>
</body>
</html>