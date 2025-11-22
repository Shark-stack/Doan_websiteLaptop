<?php
session_start();
require_once '../Config/database.php';

// Chỉ admin mới được truy cập
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Xử lý thêm danh mục
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $brand_id = intval($_POST['brand_id']);
    $description = trim($_POST['description']);
    
    if (!empty($name) && !empty($brand_id)) {
        $stmt = $conn->prepare("INSERT INTO categories (name, brand_id, description) VALUES (?, ?, ?)");
        $stmt->bind_param("sis", $name, $brand_id, $description);
        
        if ($stmt->execute()) {
            $success_message = "Thêm danh mục thành công!";
        } else {
            $error_message = "Có lỗi xảy ra khi thêm danh mục!";
        }
        $stmt->close();
    } else {
        $error_message = "Vui lòng điền đầy đủ thông tin!";
    }
}

// Xử lý sửa danh mục
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_category'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $brand_id = intval($_POST['brand_id']);
    $description = trim($_POST['description']);
    
    if (!empty($name) && !empty($brand_id)) {
        $stmt = $conn->prepare("UPDATE categories SET name = ?, brand_id = ?, description = ? WHERE id = ?");
        $stmt->bind_param("sisi", $name, $brand_id, $description, $id);
        
        if ($stmt->execute()) {
            $success_message = "Cập nhật danh mục thành công!";
        } else {
            $error_message = "Có lỗi xảy ra khi cập nhật danh mục!";
        }
        $stmt->close();
    } else {
        $error_message = "Vui lòng điền đầy đủ thông tin!";
    }
}

// Xử lý xóa danh mục
if (isset($_GET['delete_id'])) {
    $category_id = intval($_GET['delete_id']);
    
    // Kiểm tra xem danh mục có sản phẩm không
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
    $check_stmt->bind_param("i", $category_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $product_count = $check_result->fetch_assoc()['count'];
    $check_stmt->close();
    
    if ($product_count > 0) {
        $error_message = "Không thể xóa danh mục vì đã có sản phẩm!";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $delete_stmt->bind_param("i", $category_id);
        
        if ($delete_stmt->execute()) {
            $success_message = "Xóa danh mục thành công!";
        } else {
            $error_message = "Có lỗi xảy ra khi xóa danh mục!";
        }
        $delete_stmt->close();
    }
}

// Lấy danh sách danh mục với thông tin brand
$categories = [];
$categories_stmt = $conn->prepare("
    SELECT c.*, b.name as brand_name 
    FROM categories c 
    LEFT JOIN brands b ON c.brand_id = b.id 
    ORDER BY b.name, c.name
");
$categories_stmt->execute();
$categories_result = $categories_stmt->get_result();
while ($category = $categories_result->fetch_assoc()) {
    $categories[] = $category;
}
$categories_stmt->close();

// Lấy danh sách brands
$brands = [];
$brands_stmt = $conn->prepare("SELECT * FROM brands ORDER BY name");
$brands_stmt->execute();
$brands_result = $brands_stmt->get_result();
while ($brand = $brands_result->fetch_assoc()) {
    $brands[] = $brand;
}
$brands_stmt->close();

// Lấy thông tin danh mục để sửa
$edit_category = null;
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $edit_stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    $edit_category = $edit_result->fetch_assoc();
    $edit_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Danh mục - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="../CSS/admin_categories.css">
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
                <a href="admin_categories.php" class="nav-item active">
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
                        <h1><i class="fas fa-list"></i> Quản lý Danh mục</h1>
                        <p>Tổng số danh mục: <?= count($categories) ?></p>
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

            <!-- Form thêm/sửa danh mục -->
            <div class="form-section">
                <h3><i class="fas <?= $edit_category ? 'fa-edit' : 'fa-plus-circle' ?>"></i> 
                    <?= $edit_category ? 'Sửa Danh mục' : 'Thêm Danh mục Mới' ?>
                </h3>
                <form method="POST" class="category-form">
                    <?php if ($edit_category): ?>
                        <input type="hidden" name="id" value="<?= $edit_category['id'] ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Tên danh mục</label>
                            <input type="text" id="name" name="name" 
                                   value="<?= $edit_category ? htmlspecialchars($edit_category['name']) : '' ?>" 
                                   placeholder="Nhập tên danh mục..."
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="brand_id">Thương hiệu</label>
                            <select id="brand_id" name="brand_id" required>
                                <option value="">-- Chọn thương hiệu --</option>
                                <?php foreach ($brands as $brand): ?>
                                    <option value="<?= $brand['id'] ?>" 
                                        <?= $edit_category && $edit_category['brand_id'] == $brand['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($brand['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Mô tả</label>
                        <textarea id="description" name="description" rows="4" 
                                  placeholder="Mô tả chi tiết về danh mục này..."><?= $edit_category ? htmlspecialchars($edit_category['description']) : '' ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <?php if ($edit_category): ?>
                            <button type="submit" name="edit_category" class="btn-primary">
                                <i class="fas fa-save"></i> Cập nhật Danh mục
                            </button>
                            <a href="admin_categories.php" class="btn-secondary">
                                <i class="fas fa-times"></i> Hủy bỏ
                            </a>
                        <?php else: ?>
                            <button type="submit" name="add_category" class="btn-primary">
                                <i class="fas fa-plus"></i> Thêm Danh mục
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Danh sách danh mục -->
            <div class="categories-table">
                <div class="table-header">
                    <div>Tên danh mục</div>
                    <div>Thương hiệu</div>
                    <div>Mô tả</div>
                    <div>Ngày tạo</div>
                    <div>Thao tác</div>
                </div>

                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $category): ?>
                    <div class="table-row">
                        <div class="category-name"><?= htmlspecialchars($category['name']) ?></div>
                        <div class="category-brand"><?= htmlspecialchars($category['brand_name']) ?></div>
                        <div class="category-description">
                            <?= !empty($category['description']) ? htmlspecialchars($category['description']) : '<em>Không có mô tả</em>' ?>
                        </div>
                        <div class="category-date">
                            <?= date('d/m/Y', strtotime($category['created_at'])) ?>
                        </div>
                        <div class="action-buttons">
                            <a href="admin_categories.php?edit_id=<?= $category['id'] ?>" 
                               class="btn-action btn-edit" title="Sửa">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="admin_categories.php?delete_id=<?= $category['id'] ?>" 
                               class="btn-action btn-delete" 
                               onclick="return confirm('Bạn có chắc muốn xóa danh mục này?')"
                               title="Xóa">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-list fa-3x"></i>
                        <p>Chưa có danh mục nào</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../JS/admin_categories.js"></script>
</body>
</html>