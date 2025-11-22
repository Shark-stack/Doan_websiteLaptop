<?php
session_start();
require_once __DIR__ . '/Config/database.php';
require_once "PHP/echoHTML.php";

$user_id = $_SESSION['user']['id'] ?? null;
$cart_items = [];
$total = 0;

if ($user_id) {
    $sql = "SELECT ci.id as cart_item_id, ci.product_id, ci.quantity, ci.selected_color,
                   p.name, p.image_url, p.price_discount, p.stock_quantity,
                   b.name as brand_name
            FROM carts c
            JOIN cart_items ci ON c.id = ci.cart_id
            JOIN products p ON ci.product_id = p.id
            JOIN brands b ON p.brand_id = b.id
            WHERE c.user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $row['subtotal'] = $row['price_discount'] * $row['quantity'];
        $total += $row['subtotal'];
        $cart_items[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giỏ hàng - Laptop Store</title>

    <!-- Link CSS -->
    <link rel="stylesheet" href="CSS/user.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/header.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="CSS/footer.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="CSS/cart.css?v=<?= time(); ?>">
    
     <!-- Link Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>
<body>
    <?php addHeader($conn); ?>
    <main class="cart-page">
        <?php if (!empty($cart_items)): ?>
            <h2 class="cart-title">🛒 Giỏ hàng của bạn</h2>
            <div class="cart-container">
                <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item" data-cart-item-id="<?= $item['cart_item_id']; ?>">
                        <img src="<?= htmlspecialchars($item['image_url']); ?>" alt="<?= htmlspecialchars($item['name']); ?>">
                        <div class="cart-info">
                            <h3><?= htmlspecialchars($item['name']); ?></h3>
                            <p class="brand">Thương hiệu: <?= htmlspecialchars($item['brand_name']); ?></p>
                            <p class="price">Giá: <?= number_format($item['price_discount'], 0, ',', '.'); ?> ₫</p>
                            <p class="color">Màu sắc: <?= htmlspecialchars($item['selected_color']); ?></p>
                            
                            <div class="quantity-control">
                                <label>Số lượng:</label>
                                <button type="button" class="qty-btn" onclick="updateQuantity(<?= $item['cart_item_id']; ?>, -1)">-</button>
                                <span class="quantity"><?= $item['quantity']; ?></span>
                                <button type="button" class="qty-btn" onclick="updateQuantity(<?= $item['cart_item_id']; ?>, 1)">+</button>
                            </div>
                            
                            <p class="subtotal">Tạm tính: <strong><?= number_format($item['subtotal'], 0, ',', '.'); ?> ₫</strong></p>
                            
                            <?php if ($item['stock_quantity'] < $item['quantity']): ?>
                                <p class="stock-warning">⚠️ Chỉ còn <?= $item['stock_quantity']; ?> sản phẩm</p>
                            <?php endif; ?>
                            
                            <button class="remove-btn" onclick="removeFromCart(<?= $item['cart_item_id']; ?>)">🗑️ Xóa</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <h3>Tổng cộng: <span class="total-amount"><?= number_format($total, 0, ',', '.'); ?></span> ₫</h3>
                <form action="check_out.php" method="POST">
                    <button type="submit" class="btn-buy">💳 Thanh toán</button>
                </form>
                <a href="products.php" class="btn-continue">🛒 Tiếp tục mua hàng</a>
            </div>
        <?php else: ?>
            <div class="empty-cart-box">
                <h2>🛒 Chưa có sản phẩm nào trong giỏ hàng</h2>
                <p>Hãy khám phá các sản phẩm tuyệt vời của chúng tôi!</p>
                <a href="index.php" class="btn-buy">🛍️ Mua hàng ngay</a>
            </div>
        <?php endif; ?>
    </main>
    <?php addFooter(); ?>
    <script src="JS/product_search.js"></script>
    <script src="JS/cart.js"></script>
    <script src="JS/dropdown.js"></script>
</body>
</html>