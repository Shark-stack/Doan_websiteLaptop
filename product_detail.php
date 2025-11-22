<?php
session_start();
require_once "Config/database.php"; 
require_once "PHP/products_data.php"; 
require_once "PHP/echoHTML.php";
require_once "PHP/product_detail_logic.php";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($product['name']); ?> - Chi tiết sản phẩm</title>
    <link rel="stylesheet" href="CSS/header.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="CSS/footer.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="CSS/product_detail.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <?php addHeader(); ?>

    <main class="detail-page">
        <div class="container">
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <a href="index.php">Trang chủ</a> 
                <a href="products.php?brand=<?= $brand; ?>"><?= strtoupper($brand); ?></a>
                <span><?= htmlspecialchars($product['name']); ?></span>
            </div>

            <!-- Main Product Section -->
            <div class="detail-container">
                <!-- Product Image Gallery -->
                <div class="product-gallery">
                    <!-- Main Image -->
                    <div class="product-image-main">
                        <img id="main-image" src="<?= $product['image']; ?>" alt="<?= htmlspecialchars($product['name']); ?>">
                        <button class="zoom-btn" onclick="openLightbox()">
                            <i class="fas fa-search-plus"></i>
                        </button>
                    </div>

                    <!-- Thumbnail Images -->
                    <div class="thumbnail-gallery">
                        <?php
                        // Lấy tất cả ảnh của sản phẩm từ database
                        $product_images = [];
                        $image_stmt = $conn->prepare("
                            SELECT image_url FROM product_images 
                            WHERE product_id = ? 
                            ORDER BY display_order ASC
                        ");
                        $image_stmt->bind_param("i", $product_id);
                        $image_stmt->execute();
                        $image_result = $image_stmt->get_result();
                        
                        while ($image = $image_result->fetch_assoc()) {
                            $product_images[] = $image['image_url'];
                        }
                        $image_stmt->close();
                        
                        // Nếu không có ảnh phụ, sử dụng ảnh mặc định và tạo ảnh demo
                        if (empty($product_images)) {
                            $product_images = [$product['image']];
                            // Thêm ảnh demo (trong thực tế sẽ lấy từ database)
                            for ($i = 1; $i <= 3; $i++) {
                                $product_images[] = $product['image']; // Thay bằng ảnh thực tế khi có
                            }
                        }
                        
                        foreach ($product_images as $index => $image_url):
                        ?>
                        <div class="thumbnail-item <?= $index === 0 ? 'active' : '' ?>" 
                            onclick="changeMainImage('<?= $image_url ?>', this)">
                            <img src="<?= $image_url ?>" alt="<?= htmlspecialchars($product['name']) ?> - Ảnh <?= $index + 1 ?>">
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Image Navigation -->
                    <div class="image-navigation">
                        <button class="nav-btn prev-btn" onclick="navigateImages(-1)">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="nav-btn next-btn" onclick="navigateImages(1)">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>

                <!-- Lightbox Modal -->
                <div id="image-lightbox" class="lightbox">
                    <div class="lightbox-content">
                        <span class="close-btn" onclick="closeLightbox()">&times;</span>
                        <div class="lightbox-main">
                            <img id="lightbox-image" src="<?= $product['image']; ?>" alt="<?= htmlspecialchars($product['name']); ?>">
                        </div>
                        <div class="lightbox-thumbnails">
                            <?php foreach ($product_images as $index => $image_url): ?>
                            <div class="lightbox-thumb <?= $index === 0 ? 'active' : '' ?>" 
                                onclick="changeLightboxImage('<?= $image_url ?>', this)">
                                <img src="<?= $image_url ?>" alt="<?= htmlspecialchars($product['name']) ?> - Ảnh <?= $index + 1 ?>">
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="lightbox-navigation">
                            <button class="lightbox-nav prev" onclick="navigateLightbox(-1)">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <button class="lightbox-nav next" onclick="navigateLightbox(1)">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>

                    <!-- Product Info -->
                    <div class="product-info">
                        <div class="product-header">
                            <h1><?= htmlspecialchars($product['name']); ?></h1>
                            <div class="product-code">Mã: <?= strtoupper($brand) . '-' . $product['id']; ?></div>
                        </div>

                        <div class="price-section">
                            <?php if ($product["price_vnd"] == 0 || $product["price_vnd"] == $product["price_discount"]): ?>
                                <span class="current-price"><?= number_format($product["price_discount"], 0, ',', '.'); ?>₫</span>
                            <?php else: ?>
                                <span class="current-price"><?= number_format($product["price_discount"], 0, ',', '.'); ?>₫</span>
                                <span class="original-price"><?= number_format($product["price_vnd"], 0, ',', '.'); ?>₫</span>
                                <span class="discount-badge">-<?= calculateDiscount($product["price_vnd"], $product["price_discount"]); ?>%</span>
                            <?php endif; ?>
                        </div>

                        <div class="highlights-grid">
                            <div class="highlight-item"><i class="fas fa-shield-alt"></i> Bảo hành 24 tháng</div>
                            <div class="highlight-item"><i class="fas fa-sync-alt"></i> Đổi trả 30 ngày</div>
                            <div class="highlight-item"><i class="fas fa-shipping-fast"></i> Giao hàng miễn phí</div>
                            <div class="highlight-item"><i class="fas fa-gift"></i> Quà tặng hấp dẫn</div>
                        </div>

                        <div class="quick-specs">
                            <div class="spec-item">
                                <strong><i class="fas fa-microchip"></i> CPU</strong>
                                <span><?= $product['cpu']; ?></span>
                            </div>
                            <div class="spec-item">
                                <strong><i class="fas fa-gamepad"></i> Card đồ họa</strong>
                                <span><?= $product['vga']; ?></span>
                            </div>
                            <div class="spec-item">
                                <strong><i class="fas fa-desktop"></i> Màn hình</strong>
                                <span><?= $product['monitor']; ?></span>
                            </div>
                            <div class="spec-item">
                                <strong><i class="fas fa-memory"></i> RAM/SSD</strong>
                                <span><?= $product['ram_rom']; ?></span>
                            </div>
                        </div>

                        <div class="promo-box">
                            <h3><i class="fas fa-gift"></i> KHUYẾN MÃI ĐẶC BIỆT</h3>
                            <ul class="promo-list">
                                <li><i class="fas fa-check"></i> Trả góp 0% lãi suất</li>
                                <li><i class="fas fa-check"></i> Bảo hành chính hãng 24 tháng</li>
                                <li><i class="fas fa-check"></i> 1 đổi 1 trong 30 ngày</li>
                                <li><i class="fas fa-check"></i> Miễn phí giao hàng toàn quốc</li>
                                <li><i class="fas fa-check"></i> Hỗ trợ cài đặt miễn phí</li>
                            </ul>
                        </div>

                        <div class="buy-section">
                            <div class="quantity-selector">
                                <label for="quantity">Số lượng:</label>
                                <div class="quantity-controls">
                                    <button type="button" class="quantity-btn" onclick="decreaseQuantity()">-</button>
                                    <input type="number" id="quantity" name="quantity" value="1" min="1" max="10">
                                    <button type="button" class="quantity-btn" onclick="increaseQuantity()">+</button>
                                </div>
                            </div>

                            <div class="buy-buttons">
                                <button class="btn-buy-now" onclick="addToCart(<?= $product['id']; ?>, 1, true)">
                                    <i class="fas fa-bolt"></i> MUA NGAY
                                </button>
                                <button class="btn-add-cart" onclick="addToCart(<?= $product['id']; ?>, document.getElementById('quantity').value, false)">
                                    <i class="fas fa-cart-plus"></i> THÊM VÀO GIỎ
                                </button>
                            </div>
                        </div>

                        <div class="delivery-info">
                            <div class="delivery-item">
                                <i class="fas fa-truck"></i>
                                <div>
                                    <strong>Giao hàng miễn phí</strong>
                                    <p>Giao hàng toàn quốc trong 2-4 ngày</p>
                                </div>
                            </div>
                            <div class="delivery-item">
                                <i class="fas fa-undo-alt"></i>
                                <div>
                                    <strong>Đổi trả dễ dàng</strong>
                                    <p>Đổi trả trong 30 ngày nếu có lỗi</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <!-- Product Details Tabs -->
            <section class="product-tabs">
                <div class="tabs-header">
                    <button class="tab-btn active" data-tab="specs">Thông số kỹ thuật</button>
                    <button class="tab-btn" data-tab="description">Mô tả sản phẩm</button>
                    <button class="tab-btn" data-tab="reviews">Đánh giá</button>
                </div>

                <div class="tab-content">
                    <div id="specs" class="tab-pane active">
                        <h2><i class="fas fa-cogs"></i> THÔNG SỐ KỸ THUẬT CHI TIẾT</h2>
                        <table class="specs-table">
                            <tr><th>Thông số</th><th>Chi tiết</th></tr>
                            <tr><td><i class="fas fa-laptop"></i> Tên sản phẩm</td><td><?= $product['name']; ?></td></tr>
                            <tr><td><i class="fas fa-layer-group"></i> Dòng máy</td><td><?= $product['type']; ?></td></tr>
                            <tr><td><i class="fas fa-microchip"></i> Bộ vi xử lý</td><td><?= $product['cpu']; ?></td></tr>
                            <tr><td><i class="fas fa-gamepad"></i> Card đồ họa</td><td><?= $product['vga']; ?></td></tr>
                            <tr><td><i class="fas fa-desktop"></i> Màn hình</td><td><?= $product['monitor']; ?></td></tr>
                            <tr><td><i class="fas fa-memory"></i> RAM & Ổ cứng</td><td><?= $product['ram_rom']; ?></td></tr>
                            <tr><td><i class="fas fa-desktop"></i> Hệ điều hành</td><td><?= $product['hdh']; ?></td></tr>
                            <tr><td><i class="fas fa-plug"></i> Cổng kết nối</td><td><?= $product['hub']; ?></td></tr>
                            <tr><td><i class="fas fa-wifi"></i> Kết nối không dây</td><td><?= $product['connect']; ?></td></tr>
                            <tr><td><i class="fas fa-battery-full"></i> Pin</td><td><?= $product['pin']; ?></td></tr>
                            <tr><td><i class="fas fa-weight"></i> Trọng lượng</td><td><?= $product['weight']; ?></td></tr>
                        </table>
                    </div>

                    <div id="description" class="tab-pane">
                        <h2><i class="fas fa-info-circle"></i> MÔ TẢ SẢN PHẨM</h2>
                        <div class="product-description">
                            <p><?= nl2br(htmlspecialchars($product['description'])); ?></p>
                            <div class="features-list">
                                <h3>Đặc điểm nổi bật:</h3>
                                <ul>
                                    <li>Thiết kế hiện đại, sang trọng</li>
                                    <li>Hiệu năng mạnh mẽ cho công việc và giải trí</li>
                                    <li>Màn hình chất lượng cao, màu sắc chân thực</li>
                                    <li>Thời lượng pin ấn tượng</li>
                                    <li>Hỗ trợ đầy đủ các kết nối hiện đại</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div id="reviews" class="tab-pane">
                        <h2><i class="fas fa-star"></i> ĐÁNH GIÁ SẢN PHẨM</h2>
                        <div class="reviews-section">
                            <!-- Thống kê đánh giá -->
                            <div class="reviews-summary">
                                <div class="average-rating">
                                    <div class="rating-score"><?= $reviewStats['average'] ?>/5</div>
                                    <div class="rating-stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($i <= floor($reviewStats['average'])): ?>
                                                <i class="fas fa-star"></i>
                                            <?php elseif ($i == ceil($reviewStats['average']) && fmod($reviewStats['average'], 1) > 0): ?>
                                                <i class="fas fa-star-half-alt"></i>
                                            <?php else: ?>
                                                <i class="far fa-star"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>
                                    <p><?= $reviewStats['count'] ?> đánh giá</p>
                                </div>
                                
                                <!-- Phân phối sao -->
                                <div class="rating-distribution">
                                    <?php for ($i = 5; $i >= 1; $i--): 
                                        $percentage = $reviewStats['count'] > 0 ? ($reviewStats['distribution'][$i] / $reviewStats['count']) * 100 : 0;
                                    ?>
                                    <div class="rating-bar">
                                        <span class="star-label"><?= $i ?> <i class="fas fa-star"></i></span>
                                        <div class="bar-container">
                                            <div class="bar-fill" style="width: <?= $percentage ?>%"></div>
                                        </div>
                                        <span class="count-label"><?= $reviewStats['distribution'][$i] ?></span>
                                    </div>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <!-- Form đánh giá -->
                            <?php if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'customer'): ?>
                            <div class="review-form-container">
                                <h3><i class="fas fa-edit"></i> 
                                    <?= $userReview ? 'CHỈNH SỬA ĐÁNH GIÁ CỦA BẠN' : 'VIẾT ĐÁNH GIÁ CỦA BẠN' ?>
                                </h3>
                                <form id="reviewForm" class="review-form">
                                    <input type="hidden" name="product_id" value="<?= $product_id ?>">
                                    <input type="hidden" name="action" id="formAction" value="<?= $userReview ? 'update' : 'create' ?>">
                                    <input type="hidden" name="review_id" id="reviewId" value="<?= $userReview ? $userReview['id'] : '' ?>">
                                    
                                    <div class="form-group">
                                        <label>Đánh giá của bạn:</label>
                                        <div class="star-rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php 
                                                $isFilled = $userReview && $i <= $userReview['rating'];
                                                $class = $isFilled ? 'fas fa-star' : 'far fa-star';
                                                ?>
                                                <i class="<?= $class ?>" data-rating="<?= $i ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <input type="hidden" name="rating" id="rating" 
                                            value="<?= $userReview ? $userReview['rating'] : '' ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="comment">Nhận xét:</label>
                                        <textarea name="comment" id="comment" rows="5" 
                                                placeholder="Chia sẻ cảm nhận của bạn về sản phẩm..." 
                                                required><?= $userReview ? htmlspecialchars($userReview['comment']) : '' ?></textarea>
                                    </div>
                                    
                                    <div class="form-actions">
                                        <button type="submit" class="btn-submit-review">
                                            <i class="fas fa-paper-plane"></i> 
                                            <?= $userReview ? 'CẬP NHẬT ĐÁNH GIÁ' : 'GỬI ĐÁNH GIÁ' ?>
                                        </button>
                                        
                                        <?php if ($userReview): ?>
                                        <button type="button" class="btn-cancel-edit" onclick="cancelEdit()">
                                            <i class="fas fa-times"></i> HỦY CHỈNH SỬA
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </form>
                                
                                <?php if ($userReview): ?>
                                <div class="current-review-info">
                                    <p><i class="fas fa-info-circle"></i> Bạn đang chỉnh sửa đánh giá đã gửi vào 
                                    <?= date('d/m/Y H:i', strtotime($userReview['created_at'])) ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <div class="login-prompt">
                                <p><i class="fas fa-info-circle"></i> Vui lòng <a href="user.php">đăng nhập</a> để viết đánh giá.</p>
                            </div>
                            <?php endif; ?>

                            <!-- Trong phần reviews-list -->
                            <div class="reviews-list">
                                <?php if (!empty($reviews)): ?>
                                    <?php foreach ($reviews as $review): 
                                        $isCurrentUserReview = isset($_SESSION['user']) && $review['user_id'] == $_SESSION['user']['id'];
                                    ?>
                                    <div class="review-item <?= $isCurrentUserReview ? 'user-review' : '' ?>">
                                        <div class="review-header">
                                            <div class="reviewer-info">
                                                <strong>
                                                    <?= htmlspecialchars($review['full_name'] ?: $review['username']) ?>
                                                    <?php if ($isCurrentUserReview): ?>
                                                        <span style="color: #28a745; font-size: 0.8em;">(Bạn)</span>
                                                    <?php endif; ?>
                                                </strong>
                                                <div class="review-stars">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <?php if ($i <= $review['rating']): ?>
                                                            <i class="fas fa-star"></i>
                                                        <?php else: ?>
                                                            <i class="far fa-star"></i>
                                                        <?php endif; ?>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <span class="review-date"><?= date('d/m/Y H:i', strtotime($review['created_at'])) ?></span>
                                        </div>
                                        <div class="review-content">
                                            <p><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                                        </div>
                                        
                                        <?php if ($isCurrentUserReview): ?>
                                        <div class="review-actions">
                                            <button type="button" class="btn-edit-review" onclick="editMyReview()">
                                                <i class="fas fa-edit"></i> Chỉnh sửa đánh giá
                                            </button>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="no-reviews">
                                        <p><i class="fas fa-comment-slash"></i> Chưa có đánh giá nào. Hãy là người đầu tiên đánh giá sản phẩm này!</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Related Products -->
            <?php if (!empty($formattedRelatedProducts)): ?>
            <section class="related-products">
                <h2><i class="fas fa-laptop"></i> SẢN PHẨM LIÊN QUAN</h2>
                <div class="related-grid">
                    <?php foreach ($formattedRelatedProducts as $relatedProduct): 
                        $relatedBrand = strtolower($relatedProduct['brand']);
                    ?>
                    <div class="related-card">
                        <a href="product_detail.php?brand=<?= $relatedBrand; ?>&id=<?= $relatedProduct['id']; ?>" class="related-image">
                            <img src="<?= $relatedProduct['image']; ?>" alt="<?= htmlspecialchars($relatedProduct['name']); ?>">
                        </a>
                        <div class="related-info">
                            <h4>
                                <a href="product_detail.php?brand=<?= $relatedBrand; ?>&id=<?= $relatedProduct['id']; ?>">
                                    <?= htmlspecialchars($relatedProduct['name']); ?>
                                </a>
                            </h4>
                            <span class="price">
                                <?= number_format($relatedProduct["price_discount"], 0, ',', '.'); ?>₫
                            </span>
                            <a href="product_detail.php?brand=<?= $relatedBrand; ?>&id=<?= $relatedProduct['id']; ?>" class="btn-view">
                                Xem chi tiết
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </main>

    <?php addFooter(); ?>
    <script src="JS/product_gallery.js"></script>
    <script src="JS/product_search.js"></script>
    <script src="JS/product_detail.js"></script>
    <script src="JS/user.js"></script>
    <script src="JS/products.js"></script>
    <script src="JS/dropdown.js"></script>
</body>
</html>