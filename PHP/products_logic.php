<?php
require_once __DIR__ . '/../Config/database.php';
require_once "echoHTML.php";
require_once "products_data.php";
require_once "product_search.php";

// Lấy brand và type từ URL, mặc định brand = 'msi'
$brand = isset($_GET['brand']) ? strtolower($_GET['brand']) : 'msi';
$typeFilter = $_GET['type'] ?? '';
$searchKeyword = trim($_GET['search'] ?? '');

// DEBUG
error_log("=== PRODUCTS.PHP START ===");
error_log("Brand: " . $brand);
error_log("Search: " . $searchKeyword);

// LẤY DATA THỰC TẾ TỪ DATABASE CHO SEARCH
$brands = getAllActiveBrands($conn);
$productLines = getProductLinesFromDatabase($conn);

// Chuyển đổi brands thành mảng tên
$brandNames = [];
foreach ($brands as $brandItem) {
    $brandNames[] = strtolower($brandItem);
}

// QUAN TRỌNG: Xử lý tìm kiếm thông minh - CÓ THỂ CHUYỂN HƯỚNG
handleGlobalSearch($conn, $brand);

// Nếu vẫn còn ở lại trang này (không bị chuyển hướng), tiếp tục xử lý
error_log("NO REDIRECT - Processing products for brand: " . $brand);

// Lấy sản phẩm theo brand
$dbProducts = getProductsByBrand($conn, $brand);

// Format sản phẩm và lấy màu
$products = [];
foreach ($dbProducts as $dbProduct) {
    $colorsData = getProductColors($conn, $dbProduct['id']);
    $products[] = formatProductData($dbProduct, getColorNames($colorsData));
}

// Áp dụng filter theo type
if ($typeFilter) {
    $products = array_filter($products, fn($p) => $p['type'] == $typeFilter);
}

// Áp dụng search - TÌM KIẾM TRONG BRAND HIỆN TẠI (sau khi không bị chuyển hướng)
if ($searchKeyword) {
    $originalCount = count($products);
    $filteredProducts = array_filter($products, fn($p) =>
        stripos($p['name'], $searchKeyword) !== false ||
        stripos($p['description'], $searchKeyword) !== false ||
        stripos($p['type'], $searchKeyword) !== false ||
        stripos($p['cpu'], $searchKeyword) !== false ||
        stripos($p['vga'], $searchKeyword) !== false
    );
    $products = $filteredProducts;
    error_log("Search filtered: " . $originalCount . " -> " . count($products) . " products");
}

// Lấy danh sách type cho quick-tag
$typeList = getProductTypesByBrand($conn, $brand);

$brandTitle = strtoupper($brand);

// Hàm hiển thị màu sắc với màu thực tế từ database
function renderColors(array $colorsData): string {
    if (empty($colorsData)) return '';
    $html = '<div class="color-options">';
    foreach ($colorsData as $color) {
        $colorStyle = '';
        if (isset($color['color_code']) && !empty($color['color_code'])) {
            $colorStyle = 'style="background-color: ' . $color['color_code'] . '"';
        }
        $html .= '<span class="color-dot" ' . $colorStyle . ' title="' . htmlspecialchars($color['color_name']) . '"></span>';
    }
    $html .= '</div>';
    return $html;
}

// Hàm tính phần trăm giảm giá
function calculateDiscount($originalPrice, $discountPrice) {
    if ($originalPrice == 0 || $originalPrice <= $discountPrice) return 0;
    return round(($originalPrice - $discountPrice) / $originalPrice * 100);
}

?>