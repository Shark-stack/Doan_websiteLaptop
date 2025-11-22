<?php
session_start();
require_once '../Config/database.php';

// Chỉ admin mới được truy cập
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Xử lý thêm thương hiệu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_brand'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $logo_url = trim($_POST['logo_url']);
    
    if (!empty($name)) {
        $stmt = $conn->prepare("INSERT INTO brands (name, logo_url, description) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $logo_url, $description);
        
        if ($stmt->execute()) {
            $success_message = "Thêm thương hiệu thành công!";
        } else {
            $error_message = "Có lỗi xảy ra khi thêm thương hiệu!";
        }
        $stmt->close();
    } else {
        $error_message = "Vui lòng nhập tên thương hiệu!";
    }
}

// Xử lý sửa thương hiệu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_brand'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $logo_url = trim($_POST['logo_url']);
    
    if (!empty($name)) {
        $stmt = $conn->prepare("UPDATE brands SET name = ?, logo_url = ?, description = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $logo_url, $description, $id);
        
        if ($stmt->execute()) {
            $success_message = "Cập nhật thương hiệu thành công!";
        } else {
            $error_message = "Có lỗi xảy ra khi cập nhật thương hiệu!";
        }
        $stmt->close();
    } else {
        $error_message = "Vui lòng nhập tên thương hiệu!";
    }
}

// Xử lý xóa thương hiệu
if (isset($_GET['delete_id'])) {
    $brand_id = intval($_GET['delete_id']);
    
    // Kiểm tra xem thương hiệu có sản phẩm không
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE brand_id = ?");
    $check_stmt->bind_param("i", $brand_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $product_count = $check_result->fetch_assoc()['count'];
    $check_stmt->close();
    
    if ($product_count > 0) {
        $error_message = "Không thể xóa thương hiệu vì đã có sản phẩm!";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM brands WHERE id = ?");
        $delete_stmt->bind_param("i", $brand_id);
        
        if ($delete_stmt->execute()) {
            $success_message = "Xóa thương hiệu thành công!";
        } else {
            $error_message = "Có lỗi xảy ra khi xóa thương hiệu!";
        }
        $delete_stmt->close();
    }
}

// Lấy danh sách thương hiệu
$brands = [];
$brands_stmt = $conn->prepare("SELECT * FROM brands ORDER BY name");
$brands_stmt->execute();
$brands_result = $brands_stmt->get_result();
while ($brand = $brands_result->fetch_assoc()) {
    $brands[] = $brand;
}
$brands_stmt->close();

// Lấy thông tin thương hiệu để sửa
$edit_brand = null;
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $edit_stmt = $conn->prepare("SELECT * FROM brands WHERE id = ?");
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    $edit_brand = $edit_result->fetch_assoc();
    $edit_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Thương hiệu - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="../CSS/admin_brands.css">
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
                <a href="admin_brands.php" class="nav-item active">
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
                <a href="admin_contacts.php" class="nav-item">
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
                        <h1><i class="fas fa-tags"></i> Quản lý Thương hiệu</h1>
                        <p>Tổng số thương hiệu: <?= count($brands) ?></p>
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

            <!-- Form thêm/sửa thương hiệu -->
            <div class="form-section">
                <h3><i class="fas <?= $edit_brand ? 'fa-edit' : 'fa-plus-circle' ?>"></i> 
                    <?= $edit_brand ? 'Sửa Thương hiệu' : 'Thêm Thương hiệu Mới' ?>
                </h3>
                <form method="POST" class="brand-form">
                    <?php if ($edit_brand): ?>
                        <input type="hidden" name="id" value="<?= $edit_brand['id'] ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Tên thương hiệu</label>
                            <input type="text" id="name" name="name" 
                                   value="<?= $edit_brand ? htmlspecialchars($edit_brand['name']) : '' ?>" 
                                   placeholder="Nhập tên thương hiệu..."
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="logo_url">URL Logo</label>
                            <input type="text" id="logo_url" name="logo_url" 
                                   value="<?= $edit_brand ? htmlspecialchars($edit_brand['logo_url']) : '' ?>" 
                                   placeholder="Images/Logo/logo.png">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Mô tả</label>
                        <textarea id="description" name="description" rows="4" 
                                  placeholder="Mô tả chi tiết về thương hiệu này..."><?= $edit_brand ? htmlspecialchars($edit_brand['description']) : '' ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <?php if ($edit_brand): ?>
                            <button type="submit" name="edit_brand" class="btn-primary">
                                <i class="fas fa-save"></i> Cập nhật Thương hiệu
                            </button>
                            <a href="admin_brands.php" class="btn-secondary">
                                <i class="fas fa-times"></i> Hủy bỏ
                            </a>
                        <?php else: ?>
                            <button type="submit" name="add_brand" class="btn-primary">
                                <i class="fas fa-plus"></i> Thêm Thương hiệu
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Danh sách thương hiệu -->
            <div class="brands-table">
                <div class="table-header">
                    <div>Logo</div>
                    <div>Tên thương hiệu</div>
                    <div>Mô tả</div>
                    <div>Ngày tạo</div>
                    <div>Thao tác</div>
                </div>

                <?php if (!empty($brands)): ?>
                    <?php foreach ($brands as $brand): ?>
                    <div class="table-row">
                        <div class="brand-logo">
                            <?php if (!empty($brand['logo_url'])): ?>
                                <img src="../<?= htmlspecialchars($brand['logo_url']) ?>" 
                                     alt="<?= htmlspecialchars($brand['name']) ?>"
                                     onerror="this.src='../Images/default-logo.png'">
                            <?php else: ?>
                                <div class="no-logo">
                                    <i class="fas fa-laptop"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="brand-name"><?= htmlspecialchars($brand['name']) ?></div>
                        <div class="brand-description">
                            <?= !empty($brand['description']) ? htmlspecialchars($brand['description']) : '<em>Không có mô tả</em>' ?>
                        </div>
                        <div class="brand-date">
                            <?= date('d/m/Y', strtotime($brand['created_at'])) ?>
                        </div>
                        <div class="action-buttons">
                            <a href="admin_brands.php?edit_id=<?= $brand['id'] ?>" 
                               class="btn-action btn-edit" title="Sửa">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="admin_brands.php?delete_id=<?= $brand['id'] ?>" 
                               class="btn-action btn-delete" 
                               onclick="return confirm('Bạn có chắc muốn xóa thương hiệu này?')"
                               title="Xóa">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-tags fa-3x"></i>
                        <p>Chưa có thương hiệu nào</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../JS/admin_brands.js"></script>
</body>
</html>