<?php
session_start();
require_once '../Config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Lấy thông tin đơn hàng
$order_stmt = $conn->prepare("
    SELECT o.*, u.username, u.email 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?
");
$order_stmt->bind_param("i", $order_id);
$order_stmt->execute();
$order = $order_stmt->get_result()->fetch_assoc();
$order_stmt->close();

if (!$order) {
    $_SESSION['error_message'] = "Đơn hàng không tồn tại!";
    header("Location: admin_orders.php");
    exit;
}

// Lấy danh sách sản phẩm trong đơn hàng
$items_stmt = $conn->prepare("
    SELECT oi.*, p.name as product_name, p.image_url, p.stock_quantity
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$order_items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$items_stmt->close();

// Lấy danh sách sản phẩm có sẵn (chỉ những sản phẩm còn tồn kho)
$products_stmt = $conn->prepare("
    SELECT id, name, price_discount, stock_quantity, image_url 
    FROM products 
    WHERE is_active = 1 AND stock_quantity > 0
    ORDER BY name
");
$products_stmt->execute();
$available_products = $products_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$products_stmt->close();

// Xử lý cập nhật đơn hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = trim($_POST['customer_name']);
    $customer_phone = trim($_POST['customer_phone']);
    $customer_address = trim($_POST['customer_address']);
    $payment_method = $_POST['payment_method'];
    $payment_status = $_POST['payment_status'];
    $status = $_POST['status'];
    $notes = trim($_POST['notes']);
    
    // Validate dữ liệu
    if (empty($customer_name) || empty($customer_phone) || empty($customer_address)) {
        $_SESSION['error_message'] = "Vui lòng điền đầy đủ thông tin khách hàng!";
    } else {
        // Cập nhật thông tin đơn hàng
        $update_stmt = $conn->prepare("
            UPDATE orders 
            SET customer_name = ?, customer_phone = ?, customer_address = ?, 
                payment_method = ?, payment_status = ?, status = ?, notes = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $update_stmt->bind_param("sssssssi", 
            $customer_name, $customer_phone, $customer_address,
            $payment_method, $payment_status, $status, $notes, $order_id
        );
        
        if ($update_stmt->execute()) {
            $_SESSION['success_message'] = "Cập nhật đơn hàng thành công!";
            header("Location: admin_order_edit.php?id=" . $order_id);
            exit;
        } else {
            $_SESSION['error_message'] = "Có lỗi xảy ra khi cập nhật đơn hàng!";
        }
        $update_stmt->close();
    }
}

// Xử lý thêm sản phẩm mới
if (isset($_POST['add_product'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    $selected_color = trim($_POST['selected_color']);
    
    if ($product_id > 0 && $quantity > 0) {
        // Lấy thông tin sản phẩm và kiểm tra tồn kho
        $product_stmt = $conn->prepare("SELECT name, price_discount, stock_quantity FROM products WHERE id = ?");
        $product_stmt->bind_param("i", $product_id);
        $product_stmt->execute();
        $product = $product_stmt->get_result()->fetch_assoc();
        $product_stmt->close();
        
        if ($product) {
            // Kiểm tra tồn kho
            if ($quantity > $product['stock_quantity']) {
                $_SESSION['error_message'] = "Số lượng vượt quá tồn kho! Tồn kho hiện tại: " . $product['stock_quantity'];
            } else {
                // Kiểm tra xem sản phẩm đã có trong đơn hàng chưa
                $existing_item_stmt = $conn->prepare("SELECT id, quantity FROM order_items WHERE order_id = ? AND product_id = ?");
                $existing_item_stmt->bind_param("ii", $order_id, $product_id);
                $existing_item_stmt->execute();
                $existing_item = $existing_item_stmt->get_result()->fetch_assoc();
                $existing_item_stmt->close();
                
                if ($existing_item) {
                    // Cập nhật số lượng nếu sản phẩm đã tồn tại
                    $new_quantity = $existing_item['quantity'] + $quantity;
                    if ($new_quantity > $product['stock_quantity']) {
                        $_SESSION['error_message'] = "Tổng số lượng vượt quá tồn kho! Tồn kho hiện tại: " . $product['stock_quantity'];
                    } else {
                        $update_stmt = $conn->prepare("UPDATE order_items SET quantity = ? WHERE id = ?");
                        $update_stmt->bind_param("ii", $new_quantity, $existing_item['id']);
                        
                        if ($update_stmt->execute()) {
                            $_SESSION['success_message'] = "Cập nhật số lượng sản phẩm thành công!";
                            updateOrderTotal($conn, $order_id);
                        } else {
                            $_SESSION['error_message'] = "Có lỗi xảy ra khi cập nhật sản phẩm!";
                        }
                        $update_stmt->close();
                    }
                } else {
                    // Thêm sản phẩm mới vào đơn hàng
                    $insert_stmt = $conn->prepare("
                        INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, selected_color)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $insert_stmt->bind_param("iisdis", 
                        $order_id, $product_id, $product['name'], $product['price_discount'], $quantity, $selected_color
                    );
                    
                    if ($insert_stmt->execute()) {
                        $_SESSION['success_message'] = "Thêm sản phẩm vào đơn hàng thành công!";
                        // Cập nhật lại tổng tiền
                        updateOrderTotal($conn, $order_id);
                    } else {
                        $_SESSION['error_message'] = "Có lỗi xảy ra khi thêm sản phẩm!";
                    }
                    $insert_stmt->close();
                }
            }
        } else {
            $_SESSION['error_message'] = "Sản phẩm không tồn tại!";
        }
        
        header("Location: admin_order_edit.php?id=" . $order_id);
        exit;
    } else {
        $_SESSION['error_message'] = "Vui lòng chọn sản phẩm và số lượng hợp lệ!";
        header("Location: admin_order_edit.php?id=" . $order_id);
        exit;
    }
}

// Xử lý xóa sản phẩm
if (isset($_GET['delete_item'])) {
    $item_id = intval($_GET['delete_item']);
    
    $delete_stmt = $conn->prepare("DELETE FROM order_items WHERE id = ? AND order_id = ?");
    $delete_stmt->bind_param("ii", $item_id, $order_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_message'] = "Xóa sản phẩm khỏi đơn hàng thành công!";
        // Cập nhật lại tổng tiền
        updateOrderTotal($conn, $order_id);
    } else {
        $_SESSION['error_message'] = "Có lỗi xảy ra khi xóa sản phẩm!";
    }
    $delete_stmt->close();
    
    header("Location: admin_order_edit.php?id=" . $order_id);
    exit;
}

// Xử lý cập nhật số lượng
if (isset($_POST['update_quantity'])) {
    $item_id = intval($_POST['item_id']);
    $quantity = intval($_POST['quantity']);
    
    if ($quantity > 0) {
        // Lấy thông tin sản phẩm để kiểm tra tồn kho
        $item_stmt = $conn->prepare("
            SELECT oi.product_id, p.stock_quantity 
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.id = ?
        ");
        $item_stmt->bind_param("i", $item_id);
        $item_stmt->execute();
        $item_info = $item_stmt->get_result()->fetch_assoc();
        $item_stmt->close();
        
        if ($item_info && $quantity <= $item_info['stock_quantity']) {
            $update_stmt = $conn->prepare("UPDATE order_items SET quantity = ? WHERE id = ? AND order_id = ?");
            $update_stmt->bind_param("iii", $quantity, $item_id, $order_id);
            
            if ($update_stmt->execute()) {
                $_SESSION['success_message'] = "Cập nhật số lượng thành công!";
                // Cập nhật lại tổng tiền
                updateOrderTotal($conn, $order_id);
            } else {
                $_SESSION['error_message'] = "Có lỗi xảy ra khi cập nhật số lượng!";
            }
            $update_stmt->close();
        } else {
            $_SESSION['error_message'] = "Số lượng vượt quá tồn kho! Tồn kho hiện tại: " . ($item_info['stock_quantity'] ?? 0);
        }
    } else {
        $_SESSION['error_message'] = "Số lượng phải lớn hơn 0!";
    }
    
    header("Location: admin_order_edit.php?id=" . $order_id);
    exit;
}

// Hàm cập nhật tổng tiền đơn hàng
function updateOrderTotal($conn, $order_id) {
    $total_stmt = $conn->prepare("
        SELECT SUM(product_price * quantity) as new_total 
        FROM order_items 
        WHERE order_id = ?
    ");
    $total_stmt->bind_param("i", $order_id);
    $total_stmt->execute();
    $result = $total_stmt->get_result()->fetch_assoc();
    $total_stmt->close();
    
    $new_total = $result['new_total'] ?? 0;
    
    $update_total_stmt = $conn->prepare("UPDATE orders SET total_amount = ? WHERE id = ?");
    $update_total_stmt->bind_param("di", $new_total, $order_id);
    $update_total_stmt->execute();
    $update_total_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chỉnh sửa Đơn hàng - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="../CSS/admin_order_edit.css">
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
                <a href="admin_orders.php" class="nav-item active">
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
                        <h1><i class="fas fa-edit"></i> Chỉnh sửa Đơn hàng</h1>
                        <p>Mã đơn: <strong><?= $order['order_code'] ?></strong></p>
                    </div>
                    <div>
                        <a href="admin_orders.php" class="btn-back">
                            <i class="fas fa-arrow-left"></i> Quay lại
                        </a>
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
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['error_message'] ?>
                    <?php unset($_SESSION['error_message']); ?>
                </div>
            <?php endif; ?>

            <div class="order-edit-container">
                <!-- Form chỉnh sửa thông tin đơn hàng -->
                <form method="POST" class="order-info-form">
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> Thông tin đơn hàng</h3>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="customer_name">Họ tên khách hàng *</label>
                                <input type="text" id="customer_name" name="customer_name" 
                                       value="<?= htmlspecialchars($order['customer_name']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="customer_phone">Số điện thoại *</label>
                                <input type="text" id="customer_phone" name="customer_phone" 
                                       value="<?= htmlspecialchars($order['customer_phone']) ?>" required>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="customer_address">Địa chỉ giao hàng *</label>
                                <textarea id="customer_address" name="customer_address" rows="3" required><?= htmlspecialchars($order['customer_address']) ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="payment_method">Phương thức thanh toán</label>
                                <select id="payment_method" name="payment_method">
                                    <option value="COD" <?= $order['payment_method'] == 'COD' ? 'selected' : '' ?>>COD</option>
                                    <option value="Banking" <?= $order['payment_method'] == 'Banking' ? 'selected' : '' ?>>Chuyển khoản</option>
                                    <option value="Credit Card" <?= $order['payment_method'] == 'Credit Card' ? 'selected' : '' ?>>Thẻ tín dụng</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="payment_status">Trạng thái thanh toán</label>
                                <select id="payment_status" name="payment_status">
                                    <option value="pending" <?= $order['payment_status'] == 'pending' ? 'selected' : '' ?>>Chờ thanh toán</option>
                                    <option value="paid" <?= $order['payment_status'] == 'paid' ? 'selected' : '' ?>>Đã thanh toán</option>
                                    <option value="failed" <?= $order['payment_status'] == 'failed' ? 'selected' : '' ?>>Thanh toán thất bại</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="status">Trạng thái đơn hàng</label>
                                <select id="status" name="status">
                                    <option value="pending" <?= $order['status'] == 'pending' ? 'selected' : '' ?>>Đang chờ</option>
                                    <option value="confirmed" <?= $order['status'] == 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                                    <option value="shipping" <?= $order['status'] == 'shipping' ? 'selected' : '' ?>>Đang giao</option>
                                    <option value="delivered" <?= $order['status'] == 'delivered' ? 'selected' : '' ?>>Đã giao</option>
                                    <option value="cancelled" <?= $order['status'] == 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                                </select>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="notes">Ghi chú</label>
                                <textarea id="notes" name="notes" rows="3"><?= htmlspecialchars($order['notes'] ?? '') ?></textarea>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-save">
                                <i class="fas fa-save"></i> Lưu thay đổi
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Quản lý sản phẩm trong đơn hàng -->
                <div class="products-section">
                    <div class="section-header">
                        <h3><i class="fas fa-boxes"></i> Sản phẩm trong đơn hàng</h3>
                        <div class="order-total">
                            Tổng tiền: <strong><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</strong>
                        </div>
                    </div>

                    <!-- Form thêm sản phẩm mới -->
                    <form method="POST" class="add-product-form">
                        <div class="add-product-grid">
                            <div class="form-group">
                                <label for="product_id">Chọn sản phẩm</label>
                                <select id="product_id" name="product_id" required>
                                    <option value="">-- Chọn sản phẩm --</option>
                                    <?php foreach ($available_products as $product): ?>
                                        <option value="<?= $product['id'] ?>" 
                                                data-price="<?= $product['price_discount'] ?>"
                                                data-stock="<?= $product['stock_quantity'] ?>">
                                            <?= htmlspecialchars($product['name']) ?> - <?= number_format($product['price_discount'], 0, ',', '.') ?>₫
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="quantity">Số lượng</label>
                                <input type="number" id="quantity" name="quantity" value="1" min="1" max="10" required 
                                    class="quantity-input">
                                <small class="stock-info">Tồn kho: <span id="stock-display" class="stock-available">0</span></small>
                                <div class="quantity-error" id="quantity-error"></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="selected_color">Màu sắc</label>
                                <input type="text" id="selected_color" name="selected_color" placeholder="Màu sắc (nếu có)">
                            </div>
                            
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" name="add_product" class="btn-add">
                                    <i class="fas fa-plus"></i> Thêm sản phẩm
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Danh sách sản phẩm trong đơn -->
                    <div class="order-items-list">
                        <?php if (!empty($order_items)): ?>
                            <?php foreach ($order_items as $item): ?>
                            <div class="order-item">
                                <div class="item-image">
                                    <?php if ($item['image_url']): ?>
                                        <img src="../<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>">
                                    <?php else: ?>
                                        <div class="no-image">No Image</div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="item-details">
                                    <h4><?= htmlspecialchars($item['product_name']) ?></h4>
                                    <div class="item-price">
                                        <?= number_format($item['product_price'], 0, ',', '.') ?>₫
                                    </div>
                                    <?php if ($item['selected_color']): ?>
                                        <div class="item-color">
                                            Màu: <?= htmlspecialchars($item['selected_color']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="item-quantity">
                                    <form method="POST" class="quantity-form">
                                        <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                        <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" max="10" 
                                               onchange="this.form.submit()">
                                        <button type="submit" name="update_quantity" style="display:none">Cập nhật</button>
                                    </form>
                                </div>
                                
                                <div class="item-total">
                                    <?= number_format($item['product_price'] * $item['quantity'], 0, ',', '.') ?>₫
                                </div>
                                
                                <div class="item-actions">
                                    <a href="admin_order_edit.php?id=<?= $order_id ?>&delete_item=<?= $item['id'] ?>" 
                                       class="btn-delete" 
                                       onclick="return confirm('Xóa sản phẩm này khỏi đơn hàng?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-items">
                                <i class="fas fa-box-open"></i>
                                <p>Chưa có sản phẩm nào trong đơn hàng</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Cập nhật thông tin tồn kho khi chọn sản phẩm
        document.getElementById('product_id').addEventListener('change', function() {
            updateStockInfo();
        });

        // Cập nhật thông tin tồn kho
        function updateStockInfo() {
            const productSelect = document.getElementById('product_id');
            const selectedOption = productSelect.options[productSelect.selectedIndex];
            const stock = selectedOption.getAttribute('data-stock');
            const price = selectedOption.getAttribute('data-price');
            
            const stockDisplay = document.getElementById('stock-display');
            const quantityInput = document.getElementById('quantity');
            
            if (stock) {
                stockDisplay.textContent = stock;
                stockDisplay.className = 'stock-available';
                quantityInput.max = parseInt(stock);
                
                // Đảm bảo số lượng không vượt quá tồn kho
                if (parseInt(quantityInput.value) > parseInt(stock)) {
                    quantityInput.value = stock;
                }
            } else {
                stockDisplay.textContent = '0';
                stockDisplay.className = 'stock-out';
                quantityInput.max = 1;
            }
        }

        // Khởi tạo thông tin tồn kho ban đầu
        document.addEventListener('DOMContentLoaded', function() {
            updateStockInfo();
            
            // Cập nhật khi số lượng thay đổi
            document.getElementById('quantity').addEventListener('change', function() {
                const maxStock = parseInt(this.max);
                const currentValue = parseInt(this.value);
                
                if (currentValue > maxStock) {
                    this.value = maxStock;
                    alert('Số lượng không được vượt quá tồn kho: ' + maxStock);
                }
            });
        });
    </script>
</body>
</html>