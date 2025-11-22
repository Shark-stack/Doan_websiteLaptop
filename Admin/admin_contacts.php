<?php
session_start();
require_once '../Config/database.php';

// Chỉ admin mới được truy cập
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Xử lý cập nhật trạng thái liên hệ (AJAX)
if (isset($_GET['update_status']) && isset($_GET['status'])) {
    $contact_id = intval($_GET['update_status']);
    $new_status = $_GET['status'];
    
    $valid_statuses = ['new', 'read', 'replied'];
    if (in_array($new_status, $valid_statuses)) {
        $stmt = $conn->prepare("UPDATE contacts SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $contact_id);
        
        if ($stmt->execute()) {
            // Trả về JSON response cho AJAX
            if (isset($_GET['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Cập nhật trạng thái thành công!']);
                exit;
            }
            $success_message = "Cập nhật trạng thái thành công!";
        } else {
            if (isset($_GET['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra khi cập nhật trạng thái!']);
                exit;
            }
            $error_message = "Có lỗi xảy ra khi cập nhật trạng thái!";
        }
        $stmt->close();
    }
}

// Xử lý xóa liên hệ
if (isset($_GET['delete_id'])) {
    $contact_id = intval($_GET['delete_id']);
    
    $delete_stmt = $conn->prepare("DELETE FROM contacts WHERE id = ?");
    $delete_stmt->bind_param("i", $contact_id);
    
    if ($delete_stmt->execute()) {
        $success_message = "Xóa liên hệ thành công!";
    } else {
        $error_message = "Có lỗi xảy ra khi xóa liên hệ!";
    }
    $delete_stmt->close();
}

// Xử lý tìm kiếm và lọc
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Xây dựng query với điều kiện
$where_conditions = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR email LIKE ? OR subject LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'sss';
}

if (!empty($status_filter)) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(created_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(created_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

$where_sql = '';
if (!empty($where_conditions)) {
    $where_sql = "WHERE " . implode(" AND ", $where_conditions);
}

// Lấy danh sách liên hệ với phân trang
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Lấy tổng số liên hệ
$count_sql = "SELECT COUNT(*) as total FROM contacts $where_sql";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_contacts = $count_result->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ceil($total_contacts / $limit);

// Lấy danh sách liên hệ
$contacts = [];
$contacts_sql = "SELECT * FROM contacts $where_sql ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$contacts_stmt = $conn->prepare($contacts_sql);
if (!empty($params)) {
    $contacts_stmt->bind_param($types, ...$params);
}
$contacts_stmt->execute();
$contacts_result = $contacts_stmt->get_result();

while ($contact = $contacts_result->fetch_assoc()) {
    $contacts[] = $contact;
}
$contacts_stmt->close();

// Thống kê
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count,
        SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as read_count,
        SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied_count
    FROM contacts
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
    <title>Quản lý Liên hệ - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="../CSS/admin_contacts.css">
</head>
<body>
    <div class="admin-dashboard">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <div class="sidebar-header">
                <i class="fas fa-laptop-code"></i>
                <h2>FPT <span>Shop</span></h2>
                <p>Laptop Store Admin</p>
            </div>
            
            <nav class="admin-nav">
                <a href="../admin_dashboard.php" class="nav-item">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="admin_products.php" class="nav-item">
                    <i class="fas fa-laptop"></i> Quản lý Laptop
                </a>
                <a href="admin_brands.php" class="nav-item">
                    <i class="fas fa-tags"></i> Quản lý Thương hiệu
                </a>
                <a href="admin_categories.php" class="nav-item">
                    <i class="fas fa-list"></i> Quản lý Danh mục
                </a>
                <a href="admin_orders.php" class="nav-item">
                    <i class="fas fa-shopping-bag"></i> Quản lý Đơn hàng
                </a>
                <a href="admin_users.php" class="nav-item">
                    <i class="fas fa-users"></i> Quản lý Người dùng
                </a>
                <a href="admin_reviews.php" class="nav-item">
                    <i class="fas fa-star"></i> Quản lý Đánh giá
                </a>
                <a href="admin_contacts.php" class="nav-item active">
                    <i class="fas fa-envelope"></i> Quản lý Liên hệ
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
                        <h1><i class="fas fa-envelope"></i> Quản lý Liên hệ</h1>
                        <p>Tổng số liên hệ: <?= $total_contacts ?></p>
                    </div>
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

            <!-- Thống kê -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon total">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $stats['total'] ?></div>
                        <div class="stat-label">Tổng liên hệ</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon new">
                        <i class="fas fa-circle"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $stats['new_count'] ?></div>
                        <div class="stat-label">Mới</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon read">
                        <i class="fas fa-eye"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $stats['read_count'] ?></div>
                        <div class="stat-label">Đã đọc</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon replied">
                        <i class="fas fa-reply"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $stats['replied_count'] ?></div>
                        <div class="stat-label">Đã trả lời</div>
                    </div>
                </div>
            </div>

            <!-- Thanh tìm kiếm và bộ lọc -->
            <form method="GET" class="filter-section">
                <div class="filter-grid">
                    <input type="text" name="search" class="search-box" placeholder="Tìm kiếm theo tên, email, chủ đề..." 
                           value="<?= htmlspecialchars($search) ?>">
                    
                    <select name="status" class="filter-select">
                        <option value="">Tất cả trạng thái</option>
                        <option value="new" <?= $status_filter === 'new' ? 'selected' : '' ?>>Mới</option>
                        <option value="read" <?= $status_filter === 'read' ? 'selected' : '' ?>>Đã đọc</option>
                        <option value="replied" <?= $status_filter === 'replied' ? 'selected' : '' ?>>Đã trả lời</option>
                    </select>
                    
                    <div class="date-filters">
                        <input type="date" name="date_from" class="date-input" 
                               value="<?= htmlspecialchars($date_from) ?>" placeholder="Từ ngày">
                        <input type="date" name="date_to" class="date-input" 
                               value="<?= htmlspecialchars($date_to) ?>" placeholder="Đến ngày">
                    </div>
                    
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-search"></i> Lọc
                    </button>
                    <a href="admin_contacts.php" class="reset-btn">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </form>

            <!-- Danh sách liên hệ -->
            <div class="contacts-table">
                <div class="table-header">
                    <div>Thông tin người gửi</div>
                    <div>Chủ đề</div>
                    <div>Nội dung</div>
                    <div>Ngày gửi</div>
                    <div>Trạng thái</div>
                    <div>Thao tác</div>
                </div>

                <?php if (!empty($contacts)): ?>
                    <?php foreach ($contacts as $contact): ?>
                    <div class="table-row contact-item <?= $contact['status'] === 'new' ? 'unread' : '' ?>">
                        <div class="contact-info">
                            <div class="contact-name">
                                <strong><?= htmlspecialchars($contact['name']) ?></strong>
                            </div>
                            <div class="contact-email">
                                <i class="fas fa-envelope"></i>
                                <?= htmlspecialchars($contact['email']) ?>
                            </div>
                            <?php if (!empty($contact['phone'])): ?>
                                <div class="contact-phone">
                                    <i class="fas fa-phone"></i>
                                    <?= htmlspecialchars($contact['phone']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="contact-subject">
                            <?= htmlspecialchars($contact['subject']) ?>
                        </div>
                        
                        <div class="contact-message">
                            <?= nl2br(htmlspecialchars($contact['message'])) ?>
                        </div>
                        
                        <div class="contact-date">
                            <div class="date"><?= date('d/m/Y', strtotime($contact['created_at'])) ?></div>
                            <div class="time"><?= date('H:i', strtotime($contact['created_at'])) ?></div>
                        </div>
                        
                        <div class="contact-status">
                            <span class="status-badge status-<?= $contact['status'] ?>">
                                <?php 
                                    switch($contact['status']) {
                                        case 'new': echo 'Mới'; break;
                                        case 'read': echo 'Đã đọc'; break;
                                        case 'replied': echo 'Đã trả lời'; break;
                                        default: echo $contact['status'];
                                    }
                                ?>
                            </span>
                        </div>
                        
                        <div class="action-buttons">
                            <div class="status-actions">
                                <a href="admin_contacts.php?update_status=<?= $contact['id'] ?>&status=read" 
                                   class="btn-action btn-read" title="Đánh dấu đã đọc">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="admin_contacts.php?update_status=<?= $contact['id'] ?>&status=replied" 
                                   class="btn-action btn-reply" title="Đánh dấu đã trả lời">
                                    <i class="fas fa-reply"></i>
                                </a>
                            </div>
                            <div class="contact-actions">
                                <a href="mailto:<?= htmlspecialchars($contact['email']) ?>?subject=Re: <?= htmlspecialchars($contact['subject']) ?>" 
                                   class="btn-action btn-email" title="Trả lời email">
                                    <i class="fas fa-paper-plane"></i>
                                </a>
                                <a href="admin_contacts.php?delete_id=<?= $contact['id'] ?>" 
                                   class="btn-action btn-delete" 
                                   onclick="return confirm('Bạn có chắc muốn xóa liên hệ này?')"
                                   title="Xóa">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-envelope-open fa-3x"></i>
                        <p>Không có liên hệ nào</p>
                        <?php if (!empty($search) || !empty($status_filter) || !empty($date_from) || !empty($date_to)): ?>
                            <a href="admin_contacts.php" class="btn-reset">Xóa bộ lọc</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Phân trang -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="admin_contacts.php?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="admin_contacts.php?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                       class="page-link <?= $i == $page ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="admin_contacts.php?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-link">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../JS/admin_contacts.js"></script>
</body>
</html>