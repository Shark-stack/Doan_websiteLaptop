<?php
session_start();
require_once __DIR__ . '/Config/database.php';
require_once "PHP/echoHTML.php";

if (!isset($_SESSION['user']['id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Lấy thông tin giỏ hàng
$sql = "SELECT ci.product_id, p.name, p.image_url, p.price_discount, ci.quantity, ci.selected_color,
               (p.price_discount * ci.quantity) as subtotal
        FROM carts c 
        JOIN cart_items ci ON c.id = ci.cart_id
        JOIN products p ON ci.product_id = p.id 
        WHERE c.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$total = 0;
$cart_items = [];

while ($row = $result->fetch_assoc()) {
    $total += $row['subtotal'];
    $cart_items[] = $row;
}

if (empty($cart_items)) {
    header("Location: cart.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh toán - FPT Laptop Store</title>
    <link rel="stylesheet" href="CSS/header.css">
    <link rel="stylesheet" href="CSS/footer.css">
    <link rel="stylesheet" href="CSS/check_out.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <?php addHeader($conn); ?>
    
    <main class="checkout-container">
        <div class="checkout-header-section">
            <a href="cart.php" class="back-to-cart">
                <i class="fas fa-arrow-left"></i>
                Quay lại giỏ hàng
            </a>
            <div class="checkout-header-content">
                <div class="checkout-header">
                    <h2><i class="fas fa-credit-card"></i> Thanh toán đơn hàng</h2>
                    <p>Hoàn tất đơn hàng của bạn một cách an toàn</p>
                </div>
            </div>
            <div style="width: 120px;"></div> 
        </div>

        <div class="checkout-content">
            <div class="order-summary">
                <h3><i class="fas fa-shopping-bag"></i> Đơn hàng của bạn</h3>
                
                <table class="summary-table">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th>Màu sắc</th>
                            <th>Đơn giá</th>
                            <th>SL</th>
                            <th>Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                        <tr>
                            <td class="product-name">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <img src="<?= htmlspecialchars($item['image_url']); ?>" alt="<?= htmlspecialchars($item['name']); ?>" style="width: 40px; height: 40px; border-radius: 4px; border: 1px solid #e9ecef;">
                                    <?= htmlspecialchars($item['name']); ?>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($item['selected_color']); ?></td>
                            <td class="product-price"><?= number_format($item['price_discount'], 0, ',', '.'); ?> ₫</td>
                            <td class="product-quantity"><?= $item['quantity']; ?></td>
                            <td class="product-total"><?= number_format($item['subtotal'], 0, ',', '.'); ?> ₫</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="total-section">
                    <div class="total-label">Tổng cộng</div>
                    <div class="total-amount"><?= number_format($total, 0, ',', '.'); ?> ₫</div>
                </div>

                <div class="fpt-features">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                        <div class="feature-title">Bảo mật</div>
                        <div class="feature-desc">Thanh toán an toàn</div>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-shipping-fast"></i></div>
                        <div class="feature-title">Giao hàng</div>
                        <div class="feature-desc">Miễn phí toàn quốc</div>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-undo-alt"></i></div>
                        <div class="feature-title">Đổi trả</div>
                        <div class="feature-desc">30 ngày</div>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-headset"></i></div>
                        <div class="feature-title">Hỗ trợ</div>
                        <div class="feature-desc">24/7</div>
                    </div>
                </div>
            </div>

            <div class="payment-section">
                <div class="payment-methods">
                    <h3><i class="fas fa-wallet"></i> Phương thức thanh toán</h3>
                    
                    <div class="payment-options">
                        <div class="payment-option selected">
                            <div class="payment-content">
                                <div class="payment-icon"><i class="fas fa-money-bill-wave"></i></div>
                                <div class="payment-info">
                                    <div class="payment-name">Thanh toán khi nhận hàng</div>
                                    <div class="payment-desc">(COD)</div>
                                </div>
                            </div>
                        </div>
                        <div class="payment-option">
                            <div class="payment-content">
                                <div class="payment-icon"><i class="fas fa-credit-card"></i></div>
                                <div class="payment-info">
                                    <div class="payment-name">Thẻ ATM nội địa</div>
                                    <div class="payment-desc">(Internet Banking)</div>
                                </div>
                            </div>
                        </div>
                        <div class="payment-option">
                            <div class="payment-content">
                                <div class="payment-icon"><i class="fab fa-cc-visa"></i></div>
                                <div class="payment-info">
                                    <div class="payment-name">Thẻ quốc tế</div>
                                    <div class="payment-desc">(Visa/Mastercard)</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="confirm-section">
                    <form action="PHP/checkout_process.php" method="POST">
                        <input type="hidden" name="total" value="<?= $total ?>">
                        <button type="submit" class="btn-confirm">
                            <i class="fas fa-lock"></i> Xác nhận thanh toán
                        </button>
                    </form>
                    <p class="security-note">
                        <i class="fas fa-lock"></i> Thông tin của bạn được bảo mật an toàn
                    </p>
                </div>
            </div>
        </div>
    </main>
    
    <?php addFooter(); ?>
    <script src="JS/product_search.js"></script>
    <script src="JS/check_out.js"></script>
    <script src="JS/dropdown.js"></script>
</body>
</html>