<?php
session_start();
require_once "products_data.php";

/**
 * Xử lý tìm kiếm toàn cục từ $_GET['search'] với chức năng chuyển hướng thông minh
 */
function handleGlobalSearch($conn, $currentBrand = '') {
    if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
        $searchKeyword = trim($_GET['search']);
        
        error_log("=== HANDLE GLOBAL SEARCH ===");
        error_log("Current Brand: " . $currentBrand);
        error_log("Search Keyword: " . $searchKeyword);
        
        // Phân tích keyword
        $searchAnalysis = searchProductsAdvanced($conn, $searchKeyword);
        $detectedBrand = $searchAnalysis['brand'];
        $productKeyword = $searchAnalysis['product_keyword'];
        
        error_log("Detected Brand: " . ($detectedBrand ?: 'null'));
        error_log("Product Keyword: " . $productKeyword);
        
        // Nếu detect được brand và KHÔNG đang ở brand đó -> chuyển hướng
        if ($detectedBrand && strtolower($currentBrand) !== strtolower($detectedBrand)) {
            // Chuyển hướng đến trang brand với search keyword
            $redirectUrl = "products.php?brand=" . urlencode(strtolower($detectedBrand));
            if (!empty($productKeyword)) {
                $redirectUrl .= "&search=" . urlencode($productKeyword);
            }
            error_log("REDIRECTING to: " . $redirectUrl);
            header("Location: " . $redirectUrl);
            exit();
        }
        
        error_log("NO REDIRECT - Staying on current brand");
        
        // Nếu đang ở đúng brand hoặc không detect được brand, tiếp tục xử lý search
        $searchResults = [];
        if ($currentBrand) {
            $searchResults = searchProducts($conn, $searchKeyword, $currentBrand);
        } else {
            $searchResults = searchProducts($conn, $searchKeyword);
        }

        if (!empty($searchResults)) {
            $_SESSION['search_results'] = $searchResults;
            $_SESSION['search_keyword'] = $searchKeyword;
        } else {
            unset($_SESSION['search_results'], $_SESSION['search_keyword']);
        }
    }
}

/**
 * Phân tích từ khóa tìm kiếm nâng cao - LUÔN chuyển hướng đến brand đúng
 */
function analyzeSearchKeyword($keyword, $conn) {
    $keyword = trim($keyword);
    $keywordLower = strtolower($keyword);
    
    // Lấy danh sách brands từ database
    $brands = getAllActiveBrands($conn);
    $brandsLower = array_map('strtolower', $brands);
    
    // Lấy danh sách product lines
    $productLines = getProductLinesFromDatabase($conn);
    
    $detectedBrand = null;
    $productKeyword = $keyword;
    
    // 1. Kiểm tra brand chính xác
    foreach ($brandsLower as $index => $brand) {
        if ($brand === $keywordLower) {
            $detectedBrand = $brands[$index]; // Lấy tên gốc
            $productKeyword = '';
            break;
        }
    }
    
    // 2. Kiểm tra brand trong từ khóa
    if (!$detectedBrand) {
        foreach ($brandsLower as $index => $brand) {
            if (strpos($keywordLower, $brand) !== false) {
                $detectedBrand = $brands[$index];
                $productKeyword = trim(str_ireplace($brand, '', $keyword));
                break;
            }
        }
    }
    
    // 3. QUAN TRỌNG: Kiểm tra product lines và LUÔN chuyển đến brand đúng
    if (!$detectedBrand) {
        foreach ($productLines as $line) {
            $lineLower = strtolower($line);
            
            // Kiểm tra khớp product line
            if ($lineLower === $keywordLower || 
                strpos($keywordLower, $lineLower) !== false || 
                strpos($lineLower, $keywordLower) !== false) {
                
                // Map product line đến brand - LUÔN trả về brand thực tế
                $detectedBrand = mapProductLineToBrand($line);
                if ($detectedBrand) {
                    $productKeyword = $line; // Giữ nguyên product line để search
                    break;
                }
            }
        }
    }
    
    // DEBUG: Ghi log để theo dõi
    error_log("Search Analysis - Keyword: $keyword, Detected Brand: " . ($detectedBrand ?: 'null') . ", Product Keyword: $productKeyword");
    
    return [
        'brand' => $detectedBrand,
        'product_keyword' => $productKeyword ?: $keyword,
        'original_keyword' => $keyword
    ];
}

/**
 * Xử lý tìm kiếm trên trang sản phẩm với chức năng chuyển hướng thông minh
 */
function handleProductPageSearch($conn, $currentBrand) {
    $searchKeyword = trim($_GET['search'] ?? '');
    
    if (!empty($searchKeyword)) {
        // Phân tích keyword
        $searchAnalysis = searchProductsAdvanced($conn, $searchKeyword);
        $detectedBrand = $searchAnalysis['brand'];
        $productKeyword = $searchAnalysis['product_keyword'];
        
        // Nếu detect được brand KHÁC với brand hiện tại -> chuyển hướng
        if ($detectedBrand && strtolower($currentBrand) !== strtolower($detectedBrand)) {
            header("Location: products.php?brand=" . strtolower($detectedBrand) . "&search=" . urlencode($productKeyword));
            exit();
        }
        
        // Nếu đang ở đúng brand, tìm kiếm trong brand hiện tại
        return handleSearchAndFormat($conn, $searchKeyword, $currentBrand);
    }
    
    // Nếu không có search, lấy tất cả sản phẩm của brand
    $dbProducts = getProductsByBrand($conn, $currentBrand);
    $products = [];
    foreach ($dbProducts as $dbProduct) {
        $colorsData = getProductColors($conn, $dbProduct['id']);
        $products[] = formatProductData($dbProduct, getColorNames($colorsData));
    }
    
    return $products;
}

/**
 * Xử lý tìm kiếm và trả về kết quả đã format
 */
function handleSearchAndFormat($conn, $searchKeyword, $brand = null) {
    $searchResults = searchProducts($conn, $searchKeyword, $brand);
    
    $formattedResults = [];
    foreach ($searchResults as $product) {
        $colorsData = getProductColors($conn, $product['id']);
        $formattedResults[] = formatProductData($product, getColorNames($colorsData));
    }
    
    return $formattedResults;
}

/**
 * Hiển thị kết quả tìm kiếm
 */
function displaySearchResults($products, $searchKeyword) {
    if (empty($products)) {
        echo '<div class="no-results">
                <h3>Không tìm thấy kết quả cho "' . htmlspecialchars($searchKeyword) . '"</h3>
                <p>Vui lòng thử lại với từ khóa khác.</p>
              </div>';
        return;
    }
    
    echo '<div class="search-results-header">
            <h3>Tìm thấy ' . count($products) . ' kết quả cho "' . htmlspecialchars($searchKeyword) . '"</h3>
          </div>';
    
    echo '<div class="products-grid">';
    foreach ($products as $product) {
        echo '<div class="product-card">
                <a href="product_detail.php?brand=' . strtolower($product['brand']) . '&id=' . $product['id'] . '" class="product-image">
                    <img src="' . $product['image'] . '" alt="' . htmlspecialchars($product['name']) . '">
                </a>
                <div class="product-info">
                    <h3 class="product-name">
                        <a href="product_detail.php?brand=' . strtolower($product['brand']) . '&id=' . $product['id'] . '">'
                        . htmlspecialchars($product['name']) . '</a>
                    </h3>
                    <p class="product-specs">' . htmlspecialchars($product['description']) . '</p>
                    <div class="price-box">';
        
        if ($product["price_vnd"] == 0 || $product["price_vnd"] == $product["price_discount"]) {
            echo '<span class="price-single">' . number_format($product["price_discount"], 0, ',', '.') . '₫</span>';
        } else {
            echo '<span class="price-discount">' . number_format($product["price_discount"], 0, ',', '.') . '₫</span>
                  <span class="price-original">' . number_format($product["price_vnd"], 0, ',', '.') . '₫</span>';
        }
        
        echo '      </div>
                    <a href="product_detail.php?brand=' . strtolower($product['brand']) . '&id=' . $product['id'] . '" class="btn-buy-now">Mua ngay</a>
                </div>
              </div>';
    }
    echo '</div>';
}
?>

<script src="../JS/product_search.js"></script>