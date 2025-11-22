<?php
require_once "Config/database.php";
require_once "PHP/echoHTML.php";
require_once "PHP/products_logic.php";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?= $brandTitle ?> - Danh Sách Sản Phẩm</title>
    <link rel="stylesheet" href="CSS/header.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="CSS/footer.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="CSS/products.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<!-- Thêm dữ liệu search vào hidden fields -->
<input type="hidden" id="brandsData" value='<?= json_encode($brandNames) ?>'>
<input type="hidden" id="productLinesData" value='<?= json_encode($productLines) ?>'>

<?php addHeader($conn); ?>

<main class="product-page">
    <div class="container main-content-filter">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php">Trang chủ</a> 
            <i class="fas fa-chevron-right"></i>
            <span><?= $brandTitle ?></span>
        </div>

        <!-- Header -->
        <section class="filter-header">
            <h1><?= $brandTitle ?></h1>
            <p class="subtitle">Tìm sản phẩm theo nhu cầu 
                <?php if ($typeFilter || $searchKeyword): ?>
                    <a href="products.php?brand=<?= $brand ?>" class="btn-clear-filter">
                        <i class="fas fa-times"></i> Xóa bộ lọc
                    </a>
                <?php endif; ?>
            </p>
            
            <?php if ($searchKeyword): ?>
                <div class="search-results-info">
                    <p>Kết quả tìm kiếm cho: "<strong><?= htmlspecialchars($searchKeyword) ?></strong>" trong <?= $brandTitle ?></p>
                </div>
            <?php endif; ?>

            <div class="quick-tags">
                <a href="products.php?brand=<?= $brand ?>" class="tag <?= ($typeFilter=='' && empty($searchKeyword))?'active':''; ?>">
                    Tất cả <span class="tag-count">(<?= count($dbProducts) ?>)</span>
                </a>
                <?php foreach($typeList as $type): 
                    $typeProducts = array_filter($dbProducts, fn($p) => $p['type'] == $type);
                ?>
                    <a href="products.php?brand=<?= $brand ?>&type=<?= urlencode($type); ?>" class="tag <?= ($typeFilter==$type)?'active':''; ?>">
                        <?= $type ?> <span class="tag-count">(<?= count($typeProducts) ?>)</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Banner -->
        <section class="promo-banner-large">
            <?php
            // Map brand với promotion ID cố định
            $brand_promos = [
                'asus' => 1,    // ID của khuyến mãi Asus
                'acer' => 1,    // ID của khuyến mãi Dell
                'msi' => 3,      // ID của khuyến mãi HP
                'macbook' => 4   // ID của khuyến mãi Lenovo
            ];
            
            $promo_id = $brand_promos[$_GET['brand'] ?? ''] ?? 0;
            
            if ($promo_id) {
                $sql = "SELECT * FROM promotions 
                        WHERE id = $promo_id 
                        AND is_active = 1 
                        AND start_date <= CURDATE() 
                        AND end_date >= CURDATE()";
            } else {
                $sql = "SELECT * FROM promotions 
                        WHERE is_active = 1 
                        AND start_date <= CURDATE() 
                        AND end_date >= CURDATE() 
                        LIMIT 1";
            }
            
            $promoResult = $conn->query($sql);
            
            if ($promoResult && $promoResult->num_rows > 0) {
                $promo = $promoResult->fetch_assoc();
                echo '<img src="' . $promo['image_url'] . '" alt="' . $promo['title'] . '">';
            } else {
                echo '<img src="Images/Promotion/khuyen-mai-5.gif" alt="Khuyến mãi">';
            }
            ?>
        </section>

        <div class="main-filter-area">
            <!-- Sidebar Filter -->
            <aside class="sidebar-filter">
                <div class="filter-section">
                    <h3><i class="fas fa-filter"></i> Bộ lọc tìm kiếm</h3>
                    
                    <!-- Filter by Price -->
                    <div class="filter-group">
                        <h4>Mức giá</h4>
                        <div class="price-filters">
                            <label class="price-option">
                                <input type="radio" name="price" value="all" checked> Tất cả
                            </label>
                            <label class="price-option">
                                <input type="radio" name="price" value="0-15000000"> Dưới 15 triệu
                            </label>
                            <label class="price-option">
                                <input type="radio" name="price" value="15000000-25000000"> 15 - 25 triệu
                            </label>
                            <label class="price-option">
                                <input type="radio" name="price" value="25000000-35000000"> 25 - 35 triệu
                            </label>
                            <label class="price-option">
                                <input type="radio" name="price" value="35000000-999999999"> Trên 35 triệu
                            </label>
                        </div>
                    </div>

                    <!-- Promo Filters -->
                    <div class="filter-group">
                        <h4>Khuyến mãi</h4>
                        <div class="promo-filters">
                            <label class="promo-option">
                                <input type="checkbox" name="promo" value="discount"> Đang giảm giá
                            </label>
                            <label class="promo-option">
                                <input type="checkbox" name="promo" value="installment"> Trả góp 0%
                            </label>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Product list -->
            <main class="product-list-area">
                <div class="product-count-sort">
                    <p>Tìm thấy <span class="product-count"><?= count($products); ?></span> sản phẩm</p>
                </div>

                <div class="products-grid" id="products-grid">
                    <?php if(!empty($products)): ?>
                        <?php foreach ($products as $product): 
                            $discountPercent = calculateDiscount($product["price_vnd"], $product["price_discount"]);
                        ?>
                        <div class="product-card" data-price="<?= $product['price_discount'] ?>" data-name="<?= strtolower($product['name']) ?>">
                            <a href="product_detail.php?brand=<?= strtolower($brand) ?>&id=<?= $product['id']; ?>" class="product-image-link">
                                <img src="<?= $product["image"]; ?>" alt="<?= htmlspecialchars($product["name"]); ?>">
                                <?php if ($discountPercent > 0): ?>
                                    <span class="discount-badge">-<?= $discountPercent ?>%</span>
                                <?php endif; ?>
                                <?php if ($product["price_vnd"] == 0): ?>
                                    <span class="new-badge">MỚI</span>
                                <?php endif; ?>
                            </a>
                            <div class="product-info">
                                <h3 class="product-name">
                                    <a href="product_detail.php?brand=<?= strtolower($brand) ?>&id=<?= $product['id']; ?>">
                                        <?= htmlspecialchars($product["name"]); ?>
                                    </a>
                                </h3>
                                <p class="product-specs"><?= htmlspecialchars($product["description"]); ?></p>
                                
                                
                                <div class="price-box">
                                    <?php if ($product["price_vnd"] == 0 || $product["price_vnd"] == $product["price_discount"]): ?>
                                        <span class="price-single"><?= number_format($product["price_discount"], 0, ',', '.'); ?>₫</span>
                                    <?php else: ?>
                                        <span class="price-discount"><?= number_format($product["price_discount"], 0, ',', '.'); ?>₫</span>
                                        <span class="price-original"><?= number_format($product["price_vnd"], 0, ',', '.'); ?>₫</span>
                                    <?php endif; ?>
                                </div>

                                <div class="product-promo">
                                    <span class="promo-tag"><i class="fas fa-percentage"></i> Trả góp 0%</span>
                                    <span class="promo-tag"><i class="fas fa-gift"></i> Quà tặng 500K</span>
                                </div>

                                <div class="product-actions">
                                    <a href="product_detail.php?brand=<?= strtolower($brand) ?>&id=<?= $product['id']; ?>" class="btn-buy-now">
                                        <i class="fas fa-shopping-cart"></i> Mua ngay
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-products">
                            <i class="fas fa-search fa-3x"></i>
                            <h3>Không tìm thấy sản phẩm phù hợp</h3>
                            <p>Vui lòng thử lại với bộ lọc khác hoặc từ khóa tìm kiếm khác.</p>
                            <a href="products.php?brand=<?= $brand ?>" class="btn-clear-all">Xóa tất cả bộ lọc</a>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
</main>

    <?php addFooter(); ?>
    <script src="JS/product_search.js"></script>
    <script src="JS/user.js"></script>
    <script src="JS/dropdown.js"></script>
    <script src="JS/products.js"></script>
</body>
</html>