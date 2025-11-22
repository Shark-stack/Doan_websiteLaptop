<?php
session_start();
require_once '../Config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Xử lý khóa/mở khóa user
if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action === 'toggle_active') {
        // Ở đây bạn có thể thêm trường is_active vào bảng users nếu muốn
        $_SESSION['success_message'] = "Tính năng đang phát triển";
    } elseif ($action === 'delete' && $user_id != $_SESSION['user']['id']) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'customer'");
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Xóa người dùng thành công!";
        } else {
            $_SESSION['error_message'] = "Có lỗi xảy ra khi xóa người dùng!";
        }
        $stmt->close();
    }
    
    header("Location: admin_users.php");
    exit;
}

// Tìm kiếm và lọc
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';

$where_conditions = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where_conditions[] = "(username LIKE ? OR email LIKE ? OR full_name LIKE ? OR phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%"; 
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ssss';
}

if (!empty($role_filter)) {
    $where_conditions[] = "role = ?";
    $params[] = $role_filter;
    $types .= 's';
}

$where_sql = '';
if (!empty($where_conditions)) {
    $where_sql = "WHERE " . implode(" AND ", $where_conditions);
}

// Phân trang
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Đếm tổng số user
$count_sql = "SELECT COUNT(*) as total FROM users $where_sql";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_users = $count_result->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ceil($total_users / $limit);

// Lấy danh sách users
$users_sql = "SELECT * FROM users $where_sql ORDER BY created_at DESC LIMIT ? OFFSET ?";
$users_stmt = $conn->prepare($users_sql);
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

if (!empty($params)) {
    $users_stmt->bind_param($types, ...$params);
}
$users_stmt->execute();
$users_result = $users_stmt->get_result();
$users = $users_result->fetch_all(MYSQLI_ASSOC);
$users_stmt->close();

// Thống kê
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        COUNT(CASE WHEN role = 'customer' THEN 1 END) as customers,
        COUNT(CASE WHEN role = 'admin' THEN 1 END) as admins
    FROM users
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
    <title>Quản lý Người dùng - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="../CSS/admin_users.css">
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
                        <h1><i class="fas fa-users"></i> Quản lý Người dùng</h1>
                        <p>Tổng số người dùng: <?= $total_users ?></p>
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
            <div class="users-stats">
                <div class="stat-card total">
                    <i class="fas fa-users"></i>
                    <div class="stat-info">
                        <h3><?= $stats['total'] ?></h3>
                        <p>Tổng users</p>
                    </div>
                </div>
                <div class="stat-card customers">
                    <i class="fas fa-user-friends"></i>
                    <div class="stat-info">
                        <h3><?= $stats['customers'] ?></h3>
                        <p>Khách hàng</p>
                    </div>
                </div>
                <div class="stat-card admins">
                    <i class="fas fa-user-shield"></i>
                    <div class="stat-info">
                        <h3><?= $stats['admins'] ?></h3>
                        <p>Quản trị viên</p>
                    </div>
                </div>
            </div>

            <!-- Bộ lọc và tìm kiếm -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Tìm theo username, email, tên..." 
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="filter-group">
                            <select name="role">
                                <option value="">Tất cả vai trò</option>
                                <option value="customer" <?= $role_filter == 'customer' ? 'selected' : '' ?>>Khách hàng</option>
                                <option value="admin" <?= $role_filter == 'admin' ? 'selected' : '' ?>>Quản trị viên</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <button type="submit" class="btn-filter">
                                <i class="fas fa-search"></i> Tìm kiếm
                            </button>
                            <a href="admin_users.php" class="btn-reset">Reset</a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Danh sách users -->
            <div class="users-table">
                <div class="table-header">
                    <div>User</div>
                    <div>Thông tin</div>
                    <div>Vai trò</div>
                    <div>Ngày tạo</div>
                    <div>Trạng thái</div>
                    <div>Thao tác</div>
                </div>

                <?php if (!empty($users)): ?>
                    <?php foreach ($users as $user): ?>
                    <div class="table-row">
                        <div class="user-avatar">
                            <div class="avatar-placeholder">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="user-info">
                                <div class="username"><?= htmlspecialchars($user['username']) ?></div>
                                <div class="email"><?= htmlspecialchars($user['email']) ?></div>
                            </div>
                        </div>
                        <div class="user-details">
                            <div class="full-name"><?= htmlspecialchars($user['full_name'] ?? 'Chưa cập nhật') ?></div>
                            <div class="phone"><?= htmlspecialchars($user['phone'] ?? 'Chưa cập nhật') ?></div>
                            <div class="address"><?= htmlspecialchars(substr($user['address'] ?? 'Chưa cập nhật', 0, 50)) ?>...</div>
                        </div>
                        <div>
                            <span class="role-badge role-<?= $user['role'] ?>">
                                <?= $user['role'] == 'admin' ? 'Quản trị viên' : 'Khách hàng' ?>
                            </span>
                        </div>
                        <div class="user-date">
                            <?= date('d/m/Y', strtotime($user['created_at'])) ?>
                        </div>
                        <div>
                            <span class="status-badge status-active">
                                Đang hoạt động
                            </span>
                        </div>
                        <div class="action-buttons">
                            <a href="admin_user_detail.php?id=<?= $user['id'] ?>" class="btn-action view" title="Xem chi tiết">
                                <i class="fas fa-eye"></i>
                            </a>
                            
                            <?php if ($user['role'] == 'customer' && $user['id'] != $_SESSION['user']['id']): ?>
                                <a href="admin_users.php?action=delete&id=<?= $user['id'] ?>" 
                                   class="btn-action delete" 
                                   onclick="return confirm('Xóa người dùng này? Dữ liệu đơn hàng sẽ bị ảnh hưởng.')"
                                   title="Xóa user">
                                    <i class="fas fa-trash"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-users fa-3x"></i>
                        <p>Không tìm thấy người dùng nào</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Phân trang -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="admin_users.php?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="admin_users.php?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                       class="page-link <?= $i == $page ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="admin_users.php?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-link">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../JS/admin_users.js"></script>
</body>
</html>