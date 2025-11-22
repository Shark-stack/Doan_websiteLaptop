<?php

require_once __DIR__ . '/../Config/database.php';
require_once __DIR__ . '/products_data.php';

function addHeader($db_connection = null) {
    global $conn;
    
    if ($db_connection === null) {
        $db_connection = $conn;
    }
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $isLoggedIn = isset($_SESSION['user']) && !empty($_SESSION['user']);
    $username = $isLoggedIn ? ($_SESSION['user']['username'] ?? '') : '';

    // User icon HTML
    if ($isLoggedIn) {
        $userIconHtml = '
            <div class="user-icon">
                <a href="user_profile.php" title="Tài khoản của tôi">
                    <i class="fa-solid fa-user"></i>
                </a>
            </div>';
    } else {
        $userIconHtml = '
            <div class="user-icon">
                <a href="user.php" title="Đăng nhập / Đăng ký">
                    <i class="fa-solid fa-user"></i>
                </a>
            </div>';
    }

    // Lấy danh sách brands từ database
    $brands = [];
    $brandResult = $db_connection->query("SELECT * FROM brands ORDER BY name");
    if ($brandResult) {
        $brands = $brandResult->fetch_all(MYSQLI_ASSOC);
    }

    // Lấy sản phẩm theo từng brand từ database
    $brandsData = [];
    foreach ($brands as $brand) {
        $brandKey = strtolower($brand['name']);
        $brandsData[$brandKey] = [
            'name' => $brand['name'],
            'products' => []
        ];
        
        // Lấy các type (dòng sản phẩm) của brand này
        $typeQuery = "SELECT DISTINCT type FROM products WHERE brand_id = ? AND type IS NOT NULL AND type != ''";
        $typeStmt = $db_connection->prepare($typeQuery);
        $typeStmt->bind_param("i", $brand['id']);
        $typeStmt->execute();
        $typeResult = $typeStmt->get_result();
        
        $types = [];
        while ($typeRow = $typeResult->fetch_assoc()) {
            $types[] = $typeRow['type'];
        }
        $typeStmt->close();
        
        // Lấy sản phẩm cho mỗi type (CÓ ID)
        foreach ($types as $type) {
            $productQuery = "SELECT id, name FROM products WHERE brand_id = ? AND type = ? AND is_active = 1 LIMIT 5";
            $productStmt = $db_connection->prepare($productQuery);
            $productStmt->bind_param("is", $brand['id'], $type);
            $productStmt->execute();
            $productResult = $productStmt->get_result();
            
            $products = [];
            while ($productRow = $productResult->fetch_assoc()) {
                $products[] = [
                    'id' => $productRow['id'],
                    'name' => $productRow['name']
                ];
            }
            $productStmt->close();
            
            if (!empty($products)) {
                $brandsData[$brandKey]['products'][$type] = $products;
            }
        }
        
        // Nếu không có type, lấy 8 sản phẩm mới nhất (CÓ ID)
        if (empty($brandsData[$brandKey]['products'])) {
            $fallbackQuery = "SELECT id, name FROM products WHERE brand_id = ? AND is_active = 1 ORDER BY created_at DESC LIMIT 8";
            $fallbackStmt = $db_connection->prepare($fallbackQuery);
            $fallbackStmt->bind_param("i", $brand['id']);
            $fallbackStmt->execute();
            $fallbackResult = $fallbackStmt->get_result();
            
            $fallbackProducts = [];
            while ($fallbackRow = $fallbackResult->fetch_assoc()) {
                $fallbackProducts[] = [
                    'id' => $fallbackRow['id'],
                    'name' => $fallbackRow['name']
                ];
            }
            $fallbackStmt->close();
            
            if (!empty($fallbackProducts)) {
                $brandsData[$brandKey]['products']['Sản phẩm nổi bật'] = $fallbackProducts;
            }
        }
    }

    $searchValue = isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '';

    // Lấy danh sách brands an toàn
    $brands = [];
    if ($conn) {
        $brands = getAllActiveBrands($conn);
    }

    // Xác định brand đầu tiên để hiển thị
    $firstBrandKey = !empty($brandsData) ? array_key_first($brandsData) : '';
    $firstBrandName = !empty($brandsData) ? $brandsData[$firstBrandKey]['name'] : '';

    echo '
    <header>
        <!-- Logo -->
        <div class="logo">
            <a href="index.php">
                <img src="Images/fpt_logo.png" alt="FPTShop">
            </a>
        </div>

        <!-- Nút Danh mục -->
        <div class="menu-btn" id="menuBtn">
            <i class="fas fa-bars"></i>
            <span>Danh mục</span>
            
            <!-- Dropdown Menu -->
            <div class="category-dropdown" id="categoryDropdown">
                <div class="dropdown-content">
                    <div class="dropdown-columns">
                        <!-- Cột 1: Các hãng -->
                        <div class="dropdown-column brand-column">
                            <h4>HÃNG LAPTOP</h4>
                            <ul class="brand-list">';
    
    // Hiển thị danh sách brands
    $firstBrand = true;
    foreach ($brandsData as $brandKey => $brandData) {
        $activeClass = $firstBrand ? 'active' : '';
        echo '<li class="brand-item ' . $activeClass . '" data-brand="' . $brandKey . '">
                <div class="brand-content">
                    <span class="brand-name">' . $brandData['name'] . '</span>
                </div>
              </li>';
        $firstBrand = false;
    }
    
    echo '                  </ul>
                        </div>

                        <!-- Cột 2: Sản phẩm theo hãng -->
                        <div class="dropdown-column product-column">
                            <div class="product-column-header">
                                <h4 id="currentBrandTitle">SẢN PHẨM ' . $firstBrandName . '</h4>
                            </div>
                            <div class="product-lists-container">';
    
    // Hiển thị sản phẩm cho từng brand (CÓ LINK CHI TIẾT)
    $firstBrand = true;
    foreach ($brandsData as $brandKey => $brandData) {
        $activeClass = $firstBrand ? 'active' : '';
        
        echo '<div class="product-list ' . $activeClass . '" id="' . $brandKey . '-products">';
        
        if (!empty($brandData['products'])) {
            foreach ($brandData['products'] as $lineName => $products) {
                echo '<div class="product-category">
                        <h5 class="category-title">' . $lineName . '</h5>
                        <ul class="product-items">';
                
                foreach ($products as $product) {
                    echo '<li class="product-item">
                            <a href="product_detail.php?brand=' . $brandKey . '&id=' . $product['id'] . '" class="product-link">' . htmlspecialchars($product['name']) . '</a>
                          </li>';
                }
                
                echo '</ul></div>';
            }
        } else {
            echo '<div class="no-products">
                    <p>Chưa có sản phẩm</p>
                  </div>';
        }
        
        echo '</div>';
        $firstBrand = false;
    }
    
    echo '               </div>
                        </div>

                        <!-- Cột 3: Banner quảng cáo - Chỉ hiển thị hình ảnh -->
                        <div class="dropdown-column banner-column">
                            <div class="promo-banner">
                                <img src="Images/quangcao_2.png" alt="Khuyến mãi" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="search-bar">
            <form action="products.php" method="GET" class="search-form" id="global-search-form">
                <input type="text" name="search" placeholder="Tìm kiếm thương hiệu, dòng sản phẩm..." value="' . $searchValue . '" id="global-search-input" autocomplete="off">
                <button type="submit">
                    <i class="fas fa-search"></i>
                </button>
                <div class="search-suggestions" id="search-suggestions"></div>
            </form>
        </div>

        ' . $userIconHtml . '

        <!-- Icon giỏ hàng -->
        <a href="cart.php" class="cart-icon" title="Giỏ hàng">
            <i class="img_cart">
                <img src="Images/shopping.gif" alt="Giỏ hàng" style="width: 32px; height: 32px;">
            </i>
            <span id="cart-count" class="cart-count">';
                if (isset($_SESSION["user_id"])) {
                    $res = $conn->query("SELECT SUM(quantity) AS total FROM cart WHERE user_id = " . $_SESSION["user_id"]);
                    $count = $res && $res->num_rows > 0 ? ($res->fetch_assoc()["total"] ?? 0) : 0;
                    echo $count;
                } else {
                    echo "0";
                }
        echo '
            </span>
        </a>
    </header>';
}

function addBody() {
    global $conn;
    
    // Lấy khuyến mãi từ database
    $promotions = [];
    $promoResult = $conn->query("SELECT * FROM promotions WHERE is_active = 1 AND end_date >= CURDATE() ORDER BY created_at DESC LIMIT 4");
    if ($promoResult) {
        $promotions = $promoResult->fetch_all(MYSQLI_ASSOC);
    }

    // Lấy sản phẩm nổi bật từ database
    $featured_products = getFeaturedProducts($conn, 8);

    echo '
    <!-- Main Banner -->
    <section class="banner">
        <div class="container">
            <a href="products.php?brand=msi" class="banner-link">
                <img src="Images/Promotion/macbanner1.png" class="banner-img" alt="Macbook Banner">
            </a>
        </div>
    </section>

    <!-- Banner Khuyến Mãi -->
    <section class="promo-banner">
        <div class="container">
            <div class="slider-container">
                <div class="promo-wrapper">';
        
        // Lấy khuyến mãi từ database
        $promoResult = $conn->query("
            SELECT * FROM promotions 
            WHERE is_active = 1 
            AND start_date <= CURDATE() 
            AND end_date >= CURDATE() 
            ORDER BY created_at DESC
        ");
        
        $promotions = [];
        if ($promoResult && $promoResult->num_rows > 0) {
            while ($promo = $promoResult->fetch_assoc()) {
                $promotions[] = $promo;
            }
        }

        // Hiển thị khuyến mãi từ database
        if (!empty($promotions)) {
            foreach ($promotions as $promo) {
                echo '<div class="promo-slide">
                        <a href="#">
                            <img src="' . $promo['image_url'] . '" alt="' . htmlspecialchars($promo['title']) . '">
                        </a>
                    </div>';
            }
        } // else {
        //     // Fallback nếu không có khuyến mãi
        //     echo '<div class="promo-slide">
        //             <a href="products.php">
        //                 <img src="Images/Promotion/km-lap-1.png" alt="Promotion">
        //             </a>
        //           </div>
        //           <div class="promo-slide">
        //             <a href="products.php">
        //                 <img src="Images/Promotion/km-lap-2.png" alt="Promotion">
        //             </a>
        //           </div>
        //           <div class="promo-slide">
        //             <a href="products.php">
        //                 <img src="Images/Promotion/km-lap-3.png" alt="Promotion">
        //             </a>
        //           </div>
        //           <div class="promo-slide">
        //             <a href="products.php">
        //                 <img src="Images/Promotion/km-lap-4.png" alt="Promotion">
        //             </a>
        //           </div>';
        // }
        
        echo '      </div>
                    <button class="prev-btn">❮</button>
                    <button class="next-btn">❯</button>
                </div>
            </div>
    </section>

    <!-- Gian hàng ưu đãi -->
    <section class="special-offers">
        <div class="container">
            <h1>Gian hàng ưu đãi</h1>
            <div class="offers-wrapper">
                <!-- Offer 1 -->
                <div class="offer-card">
                    <a href="products.php?brand=msi">
                        <img src="Images/Promotion/msi.png" alt="MSI Laptops">
                    </a>
                </div>

                <!-- Offer 2 -->
                <div class="offer-card">
                    <a href="products.php?brand=dell">
                        <img src="Images/Promotion/lap.png" alt="Macbook">
                    </a>
                </div>

                <!-- Offer 3 -->
                <div class="offer-card">
                    <a href="products.php?brand=lenovo">
                        <img src="Images/Promotion/asus2.png" alt="Asus Laptops">
                    </a>
                </div>

                <!-- Offer 4 -->
                <div class="offer-card">
                    <a href="products.php?brand=asus">
                        <img src="Images/Promotion/asus.png" alt="Acer Laptops">
                    </a>
                </div>
            </div>
        </div>
    </section>';

    // Hiển thị sản phẩm nổi bật
    echo '<section class="products">
        <div class="container">
            <h1>Sản phẩm nổi bật</h1>
            <div class="product-wrapper">';

    if (!empty($featured_products)) {
        // Hiển thị 2 hàng sản phẩm, mỗi hàng 4 cái
        for ($row = 0; $row < 2; $row++) {
            echo '<div class="product-row">';
            for ($i = $row * 4; $i < ($row + 1) * 4; $i++) {
                if (isset($featured_products[$i])) {
                    $p = $featured_products[$i];
                    $brand_name = strtolower($p['brand'] ?? '');
                    echo '<div class="product-card">
                            <a href="product_detail.php?brand=' . $brand_name . '&id=' . $p['id'] . '">
                                <img src="' . htmlspecialchars($p['image']) . '" alt="' . htmlspecialchars($p['name']) . '">
                            </a>
                            <h3>' . htmlspecialchars($p['name']) . '</h3>
                            <div class="price-box">';
                    
                    echo '      </div>
                          </div>';
                } else {
                    echo '<div class="product-card empty">
                            <p>Chưa có sản phẩm</p>
                          </div>';
                }
            }
            echo '</div>';
        }
    } else {
        echo '<div class="no-products">
                <p>Không có sản phẩm nổi bật</p>
              </div>';
    }

    echo '   </div>
        </div>
    </section>';
}

function addfooter(){
    echo'
        <footer>
        <div class="khung">
            <div class="khungtren">
                <p class="nd1">KẾT NỐI VỚI PPT SHOP</p>
                <p class="nd2">Hệ thống FPT Shop trên toàn quốc</p>
            </div>
            
            <div class="khunggiua">
                <div class="khunggiuatrai">
                    <p class="section-title">TỔNG ĐÀI MIỄN PHÍ</p>
                    <div class="contact-info">
                        <p>Tư vấn mua hàng (Miễn phí)</p>
                        <p class="phone">1800.6601 (Nhánh 1)</p>
                        
                        <p>Hỗ trợ kỹ thuật</p>
                        <p class="phone">1800.6601 (Nhánh 2)</p>
                        
                        <p>Góp ý, khiếu nại và tiếp nhận cảnh báo vi phạm</p>
                        <p class="phone">1800.6616 (8h00 - 22h00)</p>
                    </div>
                </div>
                
                <div class="khunggiuagiua">
                    <p class="section-title">VỀ CHÚNG TÔI</p>
                    <ul>
                        <li><a href="#">Giới thiệu về công ty</a></li>
                        <li><a href="#">Quy chế hoạt động</a></li>
                        <li><a href="#">Dự án Doanh nghiệp</a></li>
                        <li><a href="#">Tin tức khuyến mại</a></li>
                        <li><a href="#">Giới thiệu máy đổi trả</a></li>
                        <li><a href="#">Hướng dẫn mua hàng & thanh toán online</a></li>
                        <li><a href="#">Đại lý ủy quyền và TTĐH ủy quyền của Apple</a></li>
                        <li><a href="#">Tra cứu hóa đơn điện tử</a></li>
                        <li><a href="#">Tra cứu bảo hành</a></li>
                        <li><a href="#">Câu hỏi thường gặp</a></li>
                    </ul>
                </div>
                
                <div class="khunggiuaphai">
                    <p class="section-title">CHÍNH SÁCH</p>
                    <ul>
                        <li><a href="#">Chính sách bảo hành</a></li>
                        <li><a href="#">Chính sách đổi trả</a></li>
                        <li><a href="#">Chính sách bảo mật</a></li>
                        <li><a href="#">Chính sách trả góp</a></li>
                        <li><a href="#">Chính sách khui hộp sản phẩm</a></li>
                        <li><a href="#">Chính sách giao hàng & lắp đặt</a></li>
                        <li><a href="#">Chính sách mạng di động PPT</a></li>
                        <li><a href="#">Chính sách thu thập & xử lý dữ liệu cá nhân</a></li>
                        <li><a href="#">Quy định về hỗ trợ kỹ thuật & sao lưu dữ liệu</a></li>
                        <li><a href="#">Chính sách giao hàng & lắp đặt Điện máy, Gia dụng</a></li>
                        <li><a href="#">Chính sách chương trình khách hàng thân thiết</a></li>
                    </ul>
                </div>
                
                <div class="khunggiuacuoi">
                    <p class="section-title" style="margin-top: 30px;">CHỨNG NHẬN</p>
                    <div class="certificates">
                        <div class="certificate">
                            <img src="Images/Logo/chungnhan1.svg" alt="Chứng nhận 1">
                        </div>
                        <div class="certificate">
                            <img src="Images/Logo/chungnhan2.svg" alt="Chứng nhận 2">
                        </div>
                        <div class="certificate">
                            <img src="Images/Logo/chungnhan3.svg" alt="Chứng nhận 3">
                        </div>
                        <div class="certificate">
                            <img src="Images/Logo/chungnhan4.svg" alt="Chứng nhận 4">
                        </div>
                        <div class="certificate">
                            <img src="Images/Logo/chungnhan5.svg" alt="Chứng nhận 5">
                        </div>
                    </div>
                </div>

            </div>
            
            <div class="khungduoi">
                <p class="section-title">WEBSITE CÙNG PPT RETAIL</p>
                <div class="websites">
                    <div class="website-item">
                        <p>Cửa hàng ủy quyền bởi Apple:</p>
                        <p><strong>F.Studio</strong></p>
                    </div>
                    <div class="website-item">
                        <p>Trung tâm bảo hành ủy quyền Apple:</p>
                        <p><strong>F.Care</strong></p>
                    </div>
                    <div class="website-item">
                        <p>Chuỗi nhà thuốc:</p>
                        <p><strong>LONG CHÂU</strong></p>
                    </div>
                </div>
                
                <div class="copyright">
                    <p>© 2007 - 2024 Công Ty Cổ Phần Bán Lẻ Kỹ Thuật Số FPT • Địa chỉ: 261 - 263 Khánh Hội, P. Vĩnh Hội, TP. Hồ Chí Minh</p>
                    <p>GPĐKKD số 0311609355 do Sở KHĐT TP.HCM cấp ngày 08/03/2012.</p>
                    <p>GP số 47/GP-TTĐT do sở TTTT TP HCM cấp ngày 02/07/2018</p>
                    <p>Điện thoại: (028) 7302 3456 Email: fptshop@fpt.com Chịu trách nhiệm nội dung: Nguyễn Trịnh Nhật Linh.</p>
                </div>
            </div>
        </div>
    </footer>';
    
}

function addBody_Bot(){
    $cards = [
        ["ten" => "RTX 3060 12GB","gia" => "6.890.000đ","data" => "INNO3D","icon"=>"Images/Quang_Cao/sim_card.png"],
        ["ten" => "RTX 4060 8GB","gia" => "7.500.000đ","data" => "ASUS","icon"=>"Images/Quang_Cao/sim_card.png"],
        ["ten" => "RTX 5060 8GB","gia" => "10.699.000đ","data" => "MSI","icon"=>"Images/Quang_Cao/sim_card.png"],
        ["ten" => "RTX 5060ti 16GB","gia" => "14.750.000đ","data" => "COLORFUL","icon"=>"Images/Quang_Cao/sim_card.png"],
        ["ten" => "RTX 5070 12GB","gia" => "18.999.000đ","data" => "ZOTAC","icon"=>"Images/Quang_Cao/sim_card.png"],
        ["ten" => "RTX 5080 16GB","gia" => "42.999.000đ","data" => "GIGABYTE","icon"=>"Images/Quang_Cao/sim_card.png"],
        ["ten" => "RTX 5090 32GB","gia" => "94.999.000đ","data" => "ASUS","icon"=>"Images/Quang_Cao/sim_card.png"]
    ];

    $CCards = "";
    foreach($cards as $card){
        $CCards .= "
        <div class='sim-card'>
            <div class='sim-content'>
                <div class='sim-info'>
                    <span class='sim-brand'>FPT</span>
                    <h3>{$card['ten']}</h3>
                    <div class='price'>{$card['gia']}</div>
                    <p>{$card['data']}</p>
                </div>
                <div class='sim-icon'>
                    <img src='{$card['icon']}'alt='Sim icon' A>
                </div>
            </div>
        </div>";
    }

    // Xuất nội dung tổng thể
    echo '
    <section class="section-sumhop">
        <h2 class="section-title-home">Gia đình sum họp, trăng thêm sáng</h2>
        <div class="grid-sumhop">
            <div class="left">
                <div class="item small">
                    <img src="Images/Quang_Cao/noichien.png" alt="Nồi chiên">
                    <div class="caption">
                        <h3>Tự tay làm bánh</h3>
                        <p>Trao vị yêu thương</p>
                        <a href="#">Sắm ngay</a>
                    </div>
                </div>
                <div class="item small">
                    <img src="Images/Quang_Cao/loa.png" alt="Loa">
                    <div class="caption">
                        <h3>Âm nhạc rộn ràng</h3>
                        <p>Niềm vui ngập tràn</p>
                        <a href="#">Sắm ngay</a>
                    </div>
                </div>
            </div>
            <div class="middle">
                <div class="item big">
                    <img src="Images/Quang_Cao/tv.png" alt="TV">
                    <div class="caption">
                        <h3>Deal sáng hơn trăng</h3>
                        <p>TV LG mua 1 tặng 1</p>
                        <a href="#">Khám phá ngay</a>
                    </div>
                </div>
            </div>
            <div class="right">
                <div class="item small">
                    <img src="Images/Quang_Cao/longden.png" alt="Đèn lồng">
                    <div class="caption">
                        <h3>Có đồng hồ định vị</h3>
                        <p>Ba mẹ an tâm</p>
                        <a href="#">Xem ngay</a>
                    </div>
                </div>
                <div class="item small">
                    <img src="Images/Quang_Cao/noichien2.png" alt="Nồi chiên 2">
                    <div class="caption">
                        <h3>Nhà sạch bong</h3>
                        <p>Đón trăng tròn</p>
                        <a href="#">Chọn ngay</a>
                    </div>
                </div>
                <div class="item small">
                    <img src="Images/Quang_Cao/poket3.png" alt="Pocket 3">
                    <div class="caption">
                        <h3>Nhà sum vầy</h3>
                        <p>Giữ trọn kỷ niệm</p>
                        <a href="#">Mua ngay</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ SIM ============ -->
    <section class="farem">
        <div class="banner_sim">
            <img class="a1" src="Images/Quang_Cao/sim.png" alt="Sim banner">
        </div>
        <div class="fivenet sim-title">VGA MẠNH CHIẾN GAME MƯỢT</div>
        <div class="sim-slider">
            <button class="sim-btn prev" aria-label="Previous">&#10094;</button>
            <div class="sim-container" id="simContainer">'.
                 $CCards.'
            </div>
            <button class="sim-btn next" aria-label="Next">&#10095;</button>
        </div>
    </section>

    <!-- ============ CAM KẾT ============ -->
    <section class="ck-container">
        <div class="ck-item">
            <img src="Images/Logo/policy3.svg" alt="Thương hiệu đảm bảo">
            <h3>Thương hiệu đảm bảo</h3>
            <p>Nhập khẩu, bảo hành chính hãng</p>
        </div>
        <div class="ck-item">
            <img src="Images/Logo/policy4.svg" alt="Đổi trả dễ dàng">
            <h3>Đổi trả dễ dàng</h3>
            <p>Theo chính sách đổi trả tại FPT Shop</p>
        </div>
        <div class="ck-item">
            <img src="Images/Logo/policy1.svg" alt="Giao hàng tận nơi">
            <h3>Giao hàng tận nơi</h3>
            <p>Trên toàn quốc</p>
        </div>
        <div class="ck-item">
            <img src="Images/Logo/policy2.svg" alt="Sản phẩm chất lượng">
            <h3>Sản phẩm chất lượng</h3>
            <p>Đảm bảo tương thích và độ bền cao</p>
        </div>
    </section>

    <!-- Nút liên hệ góc phải -->
    <div class="contact-floating-btn">
        <a href="contact.php" class="contact-btn">
            <i class="fa-solid fa-phone"></i>
        </a>
    </div>

    <!-- Nút Back to Top góc trái -->
    <div class="back-to-top-btn">
        <button id="backToTop" class="top-btn" title="Lên đầu trang">
            <i class="fa-solid fa-arrow-up"></i>
        </button>
    </div>

    <script src="JS/body_bot.js"></script>
    <script src="JS/back_to_top.js"></script>
    ';
}
?>




