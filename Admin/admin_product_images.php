<?php
session_start();
require_once '../Config/database.php';

// Chỉ admin mới được truy cập
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

$message = '';
$message_type = '';

// Xử lý thêm ảnh mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_image'])) {
    $product_id = intval($_POST['product_id']);
    $display_order = intval($_POST['display_order']);
    
    // Xử lý upload ảnh
    if (isset($_FILES['image_url']) && $_FILES['image_url']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../Images/Uploads/';
        $file_extension = pathinfo($_FILES['image_url']['name'], PATHINFO_EXTENSION);
        $file_name = 'product_image_' . time() . '_' . uniqid() . '.' . $file_extension;
        $file_path = $upload_dir . $file_name;
        
        // Kiểm tra định dạng file
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array(strtolower($file_extension), $allowed_extensions)) {
            if (move_uploaded_file($_FILES['image_url']['tmp_name'], $file_path)) {
                $image_url = 'Images/Uploads/' . $file_name;
                
                $stmt = $conn->prepare("INSERT INTO product_images (product_id, image_url, display_order) VALUES (?, ?, ?)");
                $stmt->bind_param("isi", $product_id, $image_url, $display_order);
                
                if ($stmt->execute()) {
                    $message = "Thêm ảnh thành công!";
                    $message_type = "success";
                } else {
                    $message = "Lỗi khi thêm ảnh: " . $stmt->error;
                    $message_type = "error";
                }
                $stmt->close();
            } else {
                $message = "Lỗi khi upload file!";
                $message_type = "error";
            }
        } else {
            $message = "Chỉ chấp nhận file ảnh (JPG, JPEG, PNG, GIF, WEBP)!";
            $message_type = "error";
        }
    } else {
        $message = "Vui lòng chọn file ảnh!";
        $message_type = "error";
    }
}

// Xử lý xóa ảnh
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // Lấy thông tin ảnh để xóa file
    $stmt = $conn->prepare("SELECT image_url FROM product_images WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $image = $result->fetch_assoc();
    $stmt->close();
    
    // Xóa từ database
    $stmt = $conn->prepare("DELETE FROM product_images WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    
    if ($stmt->execute()) {
        // Xóa file ảnh
        if ($image && file_exists('../' . $image['image_url'])) {
            unlink('../' . $image['image_url']);
        }
        $message = "Xóa ảnh thành công!";
        $message_type = "success";
    } else {
        $message = "Lỗi khi xóa ảnh: " . $stmt->error;
        $message_type = "error";
    }
    $stmt->close();
}

// Lấy danh sách sản phẩm cho dropdown
$products = [];
$products_stmt = $conn->prepare("SELECT id, name FROM products ORDER BY name");
$products_stmt->execute();
$products_result = $products_stmt->get_result();
while ($product = $products_result->fetch_assoc()) {
    $products[] = $product;
}
$products_stmt->close();

// Lấy danh sách ảnh với thông tin sản phẩm
$images = [];
$images_stmt = $conn->prepare("
    SELECT pi.*, p.name as product_name, p.image_url as main_image 
    FROM product_images pi 
    JOIN products p ON pi.product_id = p.id 
    ORDER BY pi.product_id, pi.display_order
");
$images_stmt->execute();
$images_result = $images_stmt->get_result();
while ($image = $images_result->fetch_assoc()) {
    $images[] = $image;
}
$images_stmt->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Ảnh Sản phẩm - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_style.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
</head>
<body>
    <div class="admin-container">
        <!-- Header -->
        <div class="admin-header">
            <h1><i class="fas fa-images"></i> Quản lý Ảnh Sản phẩm</h1>
            <div class="header-actions">
                <a href="../admin_dashboard.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Quay lại Dashboard
                </a>
            </div>
        </div>

        <!-- Message -->
        <?php if ($message): ?>
        <div class="message <?= $message_type ?>">
            <i class="fas fa-<?= $message_type === 'success' ? 'check' : 'exclamation' ?>-circle"></i>
            <?= $message ?>
        </div>
        <?php endif; ?>

        <!-- Form thêm ảnh -->
        <div class="form-section">
            <h2><i class="fas fa-plus-circle"></i> Thêm Ảnh Mới</h2>
            <form method="POST" enctype="multipart/form-data" class="image-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="product_id">Sản phẩm:</label>
                        <select name="product_id" id="product_id" required>
                            <option value="">-- Chọn sản phẩm --</option>
                            <?php foreach ($products as $product): ?>
                            <option value="<?= $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="display_order">Thứ tự hiển thị:</label>
                        <input type="number" name="display_order" id="display_order" value="0" min="0" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="image_url">Chọn ảnh:</label>
                    <input type="file" name="image_url" id="image_url" accept="image/*" required>
                    <small>Chấp nhận: JPG, JPEG, PNG, GIF, WEBP (Tối đa 5MB)</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="add_image" class="btn-primary">
                        <i class="fas fa-upload"></i> Thêm Ảnh
                    </button>
                </div>
            </form>
        </div>

        <!-- Danh sách ảnh -->
        <div class="list-section">
            <h2><i class="fas fa-list"></i> Danh sách Ảnh Sản phẩm</h2>
            
            <?php if (empty($images)): ?>
            <div class="no-data">
                <i class="fas fa-images"></i>
                <p>Chưa có ảnh nào được thêm</p>
            </div>
            <?php else: ?>
            <div class="images-grid">
                <?php foreach ($images as $image): ?>
                <div class="image-card">
                    <div class="image-preview">
                        <img src="../<?= $image['image_url'] ?>" alt="<?= htmlspecialchars($image['product_name']) ?>">
                    </div>
                    <div class="image-info">
                        <h4><?= htmlspecialchars($image['product_name']) ?></h4>
                        <p><strong>Thứ tự:</strong> <?= $image['display_order'] ?></p>
                        <p><strong>Đường dẫn:</strong> <?= $image['image_url'] ?></p>
                        <p><strong>ID:</strong> <?= $image['id'] ?></p>
                    </div>
                    <div class="image-actions">
                        <a href="../<?= $image['image_url'] ?>" target="_blank" class="btn-action view" title="Xem ảnh">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="?delete_id=<?= $image['id'] ?>" class="btn-action delete" 
                           onclick="return confirm('Bạn có chắc muốn xóa ảnh này?')" title="Xóa ảnh">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Preview ảnh trước khi upload
        document.getElementById('image_url').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Có thể thêm preview ở đây nếu cần
                    console.log('File selected:', file.name);
                }
                reader.readAsDataURL(file);
            }
        });

        // Xác nhận xóa
        document.querySelectorAll('.btn-action.delete').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!confirm('Bạn có chắc muốn xóa ảnh này?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>