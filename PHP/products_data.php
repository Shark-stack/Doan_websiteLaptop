<?php
require_once __DIR__ . '/../Config/database.php';

/**
 * Lấy tất cả sản phẩm theo brand
 */
function getProductsByBrand($conn, $brand) {
    $sql = "SELECT p.*, b.name AS brand_name, c.name AS category_name
            FROM products p
            LEFT JOIN brands b ON p.brand_id = b.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE LOWER(b.name) = LOWER(?) AND p.is_active = 1
            ORDER BY p.created_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $brand);
    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $products;
}

/**
 * Lấy chi tiết 1 sản phẩm theo ID
 */
function getProductById($conn, $id) {
    $sql = "SELECT p.*, b.name AS brand_name, c.name AS category_name
            FROM products p
            LEFT JOIN brands b ON p.brand_id = b.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();
    return $product;
}

/**
 * Lấy màu sản phẩm
 */
function getProductColors($conn, $product_id) {
    $sql = "SELECT color_name, color_code FROM product_colors WHERE product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $colors = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $colors;
}

/**
 * Lấy các loại type sản phẩm theo brand
 */
function getProductTypesByBrand($conn, $brand) {
    $sql = "SELECT DISTINCT type
            FROM products p
            LEFT JOIN brands b ON p.brand_id = b.id
            WHERE b.name = ? AND p.is_active = 1 AND type IS NOT NULL AND type != ''";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $brand);
    $stmt->execute();
    $result = $stmt->get_result();
    $types = [];
    while ($row = $result->fetch_assoc()) {
        $types[] = $row['type'];
    }
    sort($types);
    $stmt->close();
    return $types;
}

/**
 * Search sản phẩm theo keyword và optional brand
 */
function searchProducts($conn, $keyword, $brand = null) {
    $sql = "SELECT p.*, b.name AS brand_name
            FROM products p
            LEFT JOIN brands b ON p.brand_id = b.id
            WHERE p.is_active = 1
              AND (p.name LIKE ? OR p.description LIKE ? OR p.type LIKE ?)";

    $params = ["%$keyword%", "%$keyword%", "%$keyword%"];
    $types = "sss";

    if ($brand) {
        $sql .= " AND b.name = ?";
        $params[] = $brand;
        $types .= "s";
    }

    $sql .= " ORDER BY p.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $products;
}

/**
 * Lấy tất cả sản phẩm nổi bật (có thể lấy sản phẩm mới nhất hoặc có discount)
 */
function getFeaturedProducts($conn, $limit = 8) {
    $sql = "SELECT p.*, b.name AS brand_name
            FROM products p
            LEFT JOIN brands b ON p.brand_id = b.id
            WHERE p.is_active = 1
            ORDER BY 
                CASE 
                    WHEN p.price_vnd > p.price_discount THEN 1
                    ELSE 0 
                END DESC,
                p.created_at DESC
            LIMIT ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Format sản phẩm
    $formattedProducts = [];
    foreach ($products as $product) {
        $colorsData = getProductColors($conn, $product['id']);
        $formattedProducts[] = formatProductData($product, getColorNames($colorsData));
    }
    
    return $formattedProducts;
}

/**
 * Format product data cho frontend
 */
function formatProductData($dbProduct, $colors = []) {
    return [
        'id' => $dbProduct['id'] ?? 0,
        'name' => $dbProduct['name'] ?? '',
        'brand' => $dbProduct['brand_name'] ?? '',
        'type' => $dbProduct['type'] ?? '',
        'image' => $dbProduct['image_url'] ?? '',
        'price_vnd' => $dbProduct['price_vnd'] ?? 0,
        'price_discount' => $dbProduct['price_discount'] ?? 0,
        'cpu' => $dbProduct['cpu'] ?? '',
        'vga' => $dbProduct['vga'] ?? '',
        'monitor' => $dbProduct['monitor'] ?? '',
        'ram_rom' => $dbProduct['ram_rom'] ?? '',
        'hdh' => $dbProduct['hdh'] ?? '',
        'hub' => $dbProduct['hub'] ?? '',
        'connect' => $dbProduct['connect'] ?? '',
        'pin' => $dbProduct['pin'] ?? '',
        'weight' => $dbProduct['weight'] ?? '',
        'description' => $dbProduct['description'] ?? '',
        'colors' => $colors,
    ];
}

/**
 * Lấy tên màu từ mảng colors
 */
function getColorNames($colorsData) {
    $colorNames = [];
    foreach ($colorsData as $color) {
        $colorNames[] = $color['color_name'];
    }
    return $colorNames;
}

/**
 * Tìm kiếm sản phẩm nâng cao - hỗ trợ tìm theo brand và chuyển hướng
 */
function searchProductsAdvanced($conn, $keyword) {
    // Chuẩn hóa keyword
    $keyword = trim($keyword);
    $keywordLower = strtolower($keyword);
    
    // DEBUG
    error_log("=== SEARCH ANALYSIS START ===");
    error_log("Search Keyword: " . $keyword);
    
    // 1. Kiểm tra brand trực tiếp từ mapping
    $brandMapping = [
        'msi' => 'msi', 'macbook' => 'macbook', 'apple' => 'macbook',
        'acer' => 'acer', 'asus' => 'asus', 'dell' => 'dell', 
        'lenovo' => 'lenovo', 'hp' => 'hp'
    ];
    
    // Kiểm tra brand chính xác
    foreach ($brandMapping as $brandKey => $brandValue) {
        if ($keywordLower === $brandKey) {
            error_log("Exact brand match: " . $brandValue);
            return [
                'brand' => $brandValue,
                'product_keyword' => '',
                'original_keyword' => $keyword
            ];
        }
    }
    
    // Kiểm tra brand trong từ khóa
    foreach ($brandMapping as $brandKey => $brandValue) {
        if (strpos($keywordLower, $brandKey) !== false) {
            error_log("Contains brand match: " . $brandValue);
            $productKeyword = trim(str_ireplace($brandKey, '', $keyword));
            return [
                'brand' => $brandValue,
                'product_keyword' => $productKeyword,
                'original_keyword' => $keyword
            ];
        }
    }
    
    // 2. Kiểm tra product lines - SỬ DỤNG MAPPING TRỰC TIẾP
    $productLineMapping = [
        // MSI
        'katana' => 'msi', 'cyborg' => 'msi', 'prestige' => 'msi', 'summit' => 'msi',
        // Macbook
        'macbook air' => 'macbook', 'macbook pro' => 'macbook',
        // Acer
        'aspire' => 'acer', 'nitro' => 'acer', 'predator' => 'acer', 'swift' => 'acer',
        // Asus
        'rog' => 'asus', 'vivobook' => 'asus', 'zenbook' => 'asus', 'tuf' => 'asus',
        // Dell
        'gaming' => 'dell', 'inspiron' => 'dell', 'xps' => 'dell', 'alienware' => 'dell',
        // Lenovo
        'legion' => 'lenovo', 'thinkbook' => 'lenovo', 'thinkpad' => 'lenovo', 'yoga' => 'lenovo',
        // HP
        'envy' => 'hp', 'victus' => 'hp', 'pavilion' => 'hp', 'omen' => 'hp'
    ];
    
    // Kiểm tra product line chính xác
    foreach ($productLineMapping as $line => $brand) {
        if ($keywordLower === strtolower($line)) {
            error_log("Exact product line match: " . $line . " -> " . $brand);
            return [
                'brand' => $brand,
                'product_keyword' => $line,
                'original_keyword' => $keyword
            ];
        }
    }
    
    // Kiểm tra product line trong từ khóa
    foreach ($productLineMapping as $line => $brand) {
        $lineLower = strtolower($line);
        if (strpos($keywordLower, $lineLower) !== false) {
            error_log("Contains product line match: " . $line . " -> " . $brand);
            return [
                'brand' => $brand,
                'product_keyword' => $line,
                'original_keyword' => $keyword
            ];
        }
    }
    
    // 3. Nếu không tìm thấy brand nào
    error_log("No brand detected, using global search");
    return [
        'brand' => null,
        'product_keyword' => $keyword,
        'original_keyword' => $keyword
    ];
}

/**
 * Lấy tất cả brands active từ database
 */
function getAllActiveBrands($conn) {
    $brands = [];
    $sql = "SELECT name FROM brands ORDER BY name";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $brands[] = $row['name'];
        }
    }
    return $brands;
}

/**
 * Extract product lines từ tên sản phẩm
 */
function extractProductLines($productName) {
    $commonLines = [
        'katana', 'cyborg', 'macbook air', 'macbook pro', 
        'aspire', 'nitro', 'rog', 'vivobook', 'gaming', 
        'inspiron', 'legion', 'thinkbook', 'envy', 'victus'
    ];
    
    $foundLines = [];
    $nameLower = strtolower($productName);
    
    foreach ($commonLines as $line) {
        if (strpos($nameLower, $line) !== false) {
            $foundLines[] = $line;
        }
    }
    
    return $foundLines;
}


/**
 * Lấy tất cả product lines từ database
 */
function getProductLinesFromDatabase($conn) {
    $productLines = [];
    
    // Lấy các type từ database
    $sql = "SELECT DISTINCT type FROM products WHERE type IS NOT NULL AND type != ''";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['type'])) {
                $productLines[] = $row['type'];
            }
        }
    }
    
    return array_unique($productLines);
}

/**
 * Lấy brand từ product line dựa trên data thực tế trong database
 */
function getBrandFromProductLine($conn, $productLine) {
    $sql = "SELECT DISTINCT LOWER(brand) as brand FROM products 
            WHERE LOWER(name) LIKE ? 
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $searchTerm = "%" . $productLine . "%";
    $stmt->bind_param("s", $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $row = $result->fetch_assoc()) {
        return $row['brand'];
    }
    return null;
}
?>