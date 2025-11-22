<?php
session_start();
require_once '../Config/database.php';

// Chỉ admin mới được truy cập
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

$action = $_GET['action'] ?? 'add';
$product_id = $_GET['id'] ?? 0;
$product = null;
$colors = [];

// Lấy thông tin sản phẩm nếu là sửa
if ($action === 'edit' && $product_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();

    // Lấy màu sắc của sản phẩm
    $color_stmt = $conn->prepare("SELECT * FROM product_colors WHERE product_id = ?");
    $color_stmt->bind_param("i", $product_id);
    $color_stmt->execute();
    $color_result = $color_stmt->get_result();
    while ($color = $color_result->fetch_assoc()) {
        $colors[] = $color;
    }
    $color_stmt->close();
}

// Lấy danh sách brands và categories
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

// Xử lý form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $brand_id = intval($_POST['brand_id']);
    $category_id = intval($_POST['category_id']);
    $price_vnd = floatval($_POST['price_vnd']);
    $price_discount = floatval($_POST['price_discount']);
    $cpu = trim($_POST['cpu']);
    $vga = trim($_POST['vga']);
    $monitor = trim($_POST['monitor']);
    $ram_rom = trim($_POST['ram_rom']);
    $hdh = trim($_POST['hdh']);
    $hub = trim($_POST['hub']);
    $connect = trim($_POST['connect']);
    $pin = trim($_POST['pin']);
    $weight = trim($_POST['weight']);
    $description = trim($_POST['description']);
    $type = trim($_POST['type']);
    $stock_quantity = intval($_POST['stock_quantity']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Xử lý upload ảnh tránh trùng tên file
    $image_url = $product['image_url'] ?? ''; 
    
    if (isset($_FILES['image_upload']) && $_FILES['image_upload']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../Images/Uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = pathinfo($_FILES['image_upload']['name'], PATHINFO_EXTENSION);
        $file_name = 'product_' . time() . '_' . uniqid() . '.' . $file_extension;
        $file_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['image_upload']['tmp_name'], $file_path)) {
            $image_url = 'Images/Uploads/' . $file_name;
        }
    }
    
    // Validate dữ liệu
    $errors = [];
    if (empty($name)) $errors[] = "Tên sản phẩm không được để trống";
    if ($brand_id <= 0) $errors[] = "Vui lòng chọn thương hiệu";
    if ($price_discount <= 0) $errors[] = "Giá khuyến mãi phải lớn hơn 0";
    if (empty($image_url)) $errors[] = "Vui lòng chọn hình ảnh sản phẩm";

    if (empty($errors)) {
        if ($action === 'add') {
            // Thêm sản phẩm mới
            $stmt = $conn->prepare("INSERT INTO products (name, brand_id, category_id, image_url, price_vnd, price_discount, cpu, vga, monitor, ram_rom, hdh, hub, connect, pin, weight, description, type, stock_quantity, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("siisddsssssssssssii", $name, $brand_id, $category_id, $image_url, $price_vnd, $price_discount, $cpu, $vga, $monitor, $ram_rom, $hdh, $hub, $connect, $pin, $weight, $description, $type, $stock_quantity, $is_active);
            
            if ($stmt->execute()) {
                $new_product_id = $stmt->insert_id;
                
                // Thêm màu sắc
                if (isset($_POST['colors']) && is_array($_POST['colors'])) {
                    foreach ($_POST['colors'] as $color) {
                        if (!empty(trim($color['name']))) {
                            $color_stmt = $conn->prepare("INSERT INTO product_colors (product_id, color_name, color_code) VALUES (?, ?, ?)");
                            $color_stmt->bind_param("iss", $new_product_id, $color['name'], $color['code']);
                            $color_stmt->execute();
                            $color_stmt->close();
                        }
                    }
                }
                
                $_SESSION['success_message'] = "Thêm sản phẩm thành công!";
                header("Location: admin_products.php");
                exit;
            } else {
                $error_message = "Có lỗi xảy ra khi thêm sản phẩm!";
            }
            $stmt->close();
        } else {
            // Cập nhật sản phẩm
            $stmt = $conn->prepare("UPDATE products SET name=?, brand_id=?, category_id=?, image_url=?, price_vnd=?, price_discount=?, cpu=?, vga=?, monitor=?, ram_rom=?, hdh=?, hub=?, connect=?, pin=?, weight=?, description=?, type=?, stock_quantity=?, is_active=?, updated_at=NOW() WHERE id=?");
            $stmt->bind_param("siisddsssssssssssiii", $name, $brand_id, $category_id, $image_url, $price_vnd, $price_discount, $cpu, $vga, $monitor, $ram_rom, $hdh, $hub, $connect, $pin, $weight, $description, $type, $stock_quantity, $is_active, $product_id);
            
            if ($stmt->execute()) {
                // Xóa màu cũ và thêm màu mới
                $delete_colors = $conn->prepare("DELETE FROM product_colors WHERE product_id = ?");
                $delete_colors->bind_param("i", $product_id);
                $delete_colors->execute();
                $delete_colors->close();
                
                // Thêm màu sắc mới
                if (isset($_POST['colors']) && is_array($_POST['colors'])) {
                    foreach ($_POST['colors'] as $color) {
                        if (!empty(trim($color['name']))) {
                            $color_stmt = $conn->prepare("INSERT INTO product_colors (product_id, color_name, color_code) VALUES (?, ?, ?)");
                            $color_stmt->bind_param("iss", $product_id, $color['name'], $color['code']);
                            $color_stmt->execute();
                            $color_stmt->close();
                        }
                    }
                }
                
                $_SESSION['success_message'] = "Cập nhật sản phẩm thành công!";
                header("Location: admin_products.php");
                exit;
            } else {
                $error_message = "Có lỗi xảy ra khi cập nhật sản phẩm!";
            }
            $stmt->close();
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?= $action === 'add' ? 'Thêm' : 'Sửa' ?> sản phẩm - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="../CSS/admin_product_edit.css">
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
                        <h1><i class="fas fa-<?= $action === 'add' ? 'plus' : 'edit' ?>"></i> <?= $action === 'add' ? 'Thêm sản phẩm mới' : 'Sửa sản phẩm' ?></h1>
                        <p><?= $action === 'add' ? 'Thêm sản phẩm mới vào hệ thống' : 'Chỉnh sửa thông tin sản phẩm' ?></p>
                    </div>
                    <a href="admin_products.php" class="btn-back">
                        <i class="fas fa-arrow-left"></i> Quay lại
                    </a>
                </div>
            </div>

            <!-- Thông báo -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= $_SESSION['success_message'] ?>
                    <?php unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= $error_message ?>
                </div>
            <?php endif; ?>

            <!-- Form sản phẩm -->
            <form method="POST" class="product-form" enctype="multipart/form-data">
                <div class="form-grid">
                    <!-- Thông tin cơ bản -->
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> Thông tin cơ bản</h3>
                        
                        <div class="form-group">
                            <label for="name">Tên sản phẩm *</label>
                            <input type="text" id="name" name="name" required 
                                   value="<?= htmlspecialchars($product['name'] ?? '') ?>" 
                                   placeholder="Nhập tên sản phẩm">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="brand_id">Thương hiệu *</label>
                                <select id="brand_id" name="brand_id" required>
                                    <option value="">Chọn thương hiệu</option>
                                    <?php foreach ($brands as $brand): ?>
                                        <option value="<?= $brand['id'] ?>" 
                                                <?= ($product['brand_id'] ?? '') == $brand['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($brand['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="category_id">Danh mục</label>
                                <select id="category_id" name="category_id">
                                    <option value="">Chọn danh mục</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category['id'] ?>" 
                                                <?= ($product['category_id'] ?? '') == $category['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($category['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="type">Dòng sản phẩm</label>
                            <input type="text" id="type" name="type" 
                                   value="<?= htmlspecialchars($product['type'] ?? '') ?>" 
                                   placeholder="Ví dụ: Katana Series, Macbook Air...">
                        </div>

                        <div class="form-group">
                            <label for="description">Mô tả ngắn</label>
                            <textarea id="description" name="description" rows="3" 
                                      placeholder="Mô tả ngắn về sản phẩm"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Giá và hình ảnh -->
                    <div class="form-section">
                        <h3><i class="fas fa-dollar-sign"></i> Giá và hình ảnh</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="price_vnd">Giá gốc (₫)</label>
                                <input type="number" id="price_vnd" name="price_vnd" 
                                       value="<?= $product['price_vnd'] ?? 0 ?>" 
                                       placeholder="0" min="0" step="1000">
                            </div>

                            <div class="form-group">
                                <label for="price_discount">Giá khuyến mãi (₫) *</label>
                                <input type="number" id="price_discount" name="price_discount" required
                                       value="<?= $product['price_discount'] ?? '' ?>" 
                                       placeholder="Nhập giá khuyến mãi" min="0" step="1000">
                            </div>
                        </div>

                        <!-- Upload file -->
                        <div class="form-group">
                            <label for="image_upload">Hình ảnh sản phẩm *</label>
                            <div class="image-upload-container">
                                <!-- Hiển thị ảnh preview -->
                                <div class="image-preview" id="imagePreview">
                                    <?php if (!empty($product['image_url'])): ?>
                                        <img src="../<?= htmlspecialchars($product['image_url']) ?>" alt="Preview" id="previewImage">
                                    <?php else: ?>
                                        <div class="image-placeholder">
                                            <i class="fas fa-camera"></i>
                                            <span>Chưa có hình ảnh</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Upload file -->
                                <input type="file" id="image_upload" name="image_upload" accept="image/*" 
                                    onchange="previewImage(this)" <?= $action === 'add' ? 'required' : '' ?>>
                            </div>
                            <small>Chọn file ảnh. Định dạng: JPG, PNG, GIF. Kích thước tối đa: 2MB</small>
                        </div>

                        <div class="form-group">
                            <label for="stock_quantity">Số lượng tồn kho</label>
                            <input type="number" id="stock_quantity" name="stock_quantity" 
                                   value="<?= $product['stock_quantity'] ?? 0 ?>" 
                                   placeholder="0" min="0">
                        </div>

                        <div class="form-group checkbox-group">
                            <input type="checkbox" id="is_active" name="is_active" value="1" 
                                   <?= ($product['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <label for="is_active">Sản phẩm đang bán</label>
                        </div>
                    </div>
                </div>

                <!-- Thông số kỹ thuật -->
                <div class="form-section full-width">
                    <h3><i class="fas fa-cogs"></i> Thông số kỹ thuật</h3>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="cpu">CPU</label>
                            <input type="text" id="cpu" name="cpu" 
                                   value="<?= htmlspecialchars($product['cpu'] ?? '') ?>" 
                                   placeholder="Ví dụ: Intel Core i7-13620H">
                        </div>

                        <div class="form-group">
                            <label for="vga">Card đồ họa (VGA)</label>
                            <input type="text" id="vga" name="vga" 
                                   value="<?= htmlspecialchars($product['vga'] ?? '') ?>" 
                                   placeholder="Ví dụ: NVIDIA GeForce RTX 3050">
                        </div>

                        <div class="form-group">
                            <label for="monitor">Màn hình</label>
                            <input type="text" id="monitor" name="monitor" 
                                   value="<?= htmlspecialchars($product['monitor'] ?? '') ?>" 
                                   placeholder="Ví dụ: 15.6 inch FHD IPS 144Hz">
                        </div>

                        <div class="form-group">
                            <label for="ram_rom">RAM & Ổ cứng</label>
                            <input type="text" id="ram_rom" name="ram_rom" 
                                   value="<?= htmlspecialchars($product['ram_rom'] ?? '') ?>" 
                                   placeholder="Ví dụ: 16GB DDR5/512GB SSD">
                        </div>

                        <div class="form-group">
                            <label for="hdh">Hệ điều hành</label>
                            <input type="text" id="hdh" name="hdh" 
                                   value="<?= htmlspecialchars($product['hdh'] ?? '') ?>" 
                                   placeholder="Ví dụ: Windows 11 Home">
                        </div>

                        <div class="form-group">
                            <label for="hub">Cổng kết nối</label>
                            <textarea id="hub" name="hub" rows="2" 
                                      placeholder="Mô tả các cổng kết nối"><?= htmlspecialchars($product['hub'] ?? '') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="connect">Kết nối không dây</label>
                            <input type="text" id="connect" name="connect" 
                                   value="<?= htmlspecialchars($product['connect'] ?? '') ?>" 
                                   placeholder="Ví dụ: Wi-Fi 6, Bluetooth 5.2">
                        </div>

                        <div class="form-group">
                            <label for="pin">Pin</label>
                            <input type="text" id="pin" name="pin" 
                                   value="<?= htmlspecialchars($product['pin'] ?? '') ?>" 
                                   placeholder="Ví dụ: 53.5Wh">
                        </div>

                        <div class="form-group">
                            <label for="weight">Trọng lượng</label>
                            <input type="text" id="weight" name="weight" 
                                   value="<?= htmlspecialchars($product['weight'] ?? '') ?>" 
                                   placeholder="Ví dụ: 2.25 kg">
                        </div>
                    </div>
                </div>

                <!-- Màu sắc -->
                <div class="form-section full-width">
                    <h3><i class="fas fa-palette"></i> Màu sắc</h3>
                    <div id="colors-container">
                        <?php if (!empty($colors)): ?>
                            <?php foreach ($colors as $index => $color): ?>
                            <div class="color-row">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Tên màu</label>
                                        <input type="text" name="colors[<?= $index ?>][name]" 
                                               value="<?= htmlspecialchars($color['color_name']) ?>" 
                                               placeholder="Ví dụ: Black">
                                    </div>
                                    <div class="form-group">
                                        <label>Mã màu (HEX)</label>
                                        <input type="color" name="colors[<?= $index ?>][code]" 
                                               value="<?= htmlspecialchars($color['color_code'] ?? '#000000') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <button type="button" class="btn-remove-color" onclick="removeColor(this)">
                                            <i class="fas fa-times"></i> Xóa
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="color-row">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Tên màu</label>
                                        <input type="text" name="colors[0][name]" placeholder="Ví dụ: Black">
                                    </div>
                                    <div class="form-group">
                                        <label>Mã màu (HEX)</label>
                                        <input type="color" name="colors[0][code]" value="#000000">
                                    </div>
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <button type="button" class="btn-remove-color" onclick="removeColor(this)">
                                            <i class="fas fa-times"></i> Xóa
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="btn-add-color" onclick="addColor()">
                        <i class="fas fa-plus"></i> Thêm màu
                    </button>
                </div>

                <!-- Nút submit -->
                <div class="form-actions">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> <?= $action === 'add' ? 'Thêm sản phẩm' : 'Cập nhật sản phẩm' ?>
                    </button>
                    <a href="admin_products.php" class="btn-cancel">Hủy bỏ</a>
                </div>
            </form>
        </div>
    </div>

    <script src="../JS/admin_product_edit.js"></script>
</body>
</html>