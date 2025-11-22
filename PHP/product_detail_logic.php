<?php
// Lấy brand và id từ URL
$brand = strtolower($_GET['brand'] ?? '');
$product_id = intval($_GET['id'] ?? 0);

if ($product_id <= 0) {
    header("Location: index.php");
    exit;
}

// Lấy sản phẩm từ database
$dbProduct = getProductById($conn, $product_id);
if (!$dbProduct) {
    echo "Không tìm thấy sản phẩm!";
    exit;
}

// Lấy màu sắc
$colorsData = getProductColors($conn, $product_id);
$product = formatProductData($dbProduct, getColorNames($colorsData));

// Redirect nếu brand URL không khớp với brand thực tế
$actualBrand = strtolower($dbProduct['brand_name'] ?? '');
if ($actualBrand !== $brand) {
    header("Location: product_detail.php?brand=" . $actualBrand . "&id=" . $product_id);
    exit;
}

// Lấy sản phẩm cùng brand để hiển thị sản phẩm liên quan
$relatedProducts = getProductsByBrand($conn, $dbProduct['brand_name']);
$relatedProducts = array_slice($relatedProducts, 0, 4);

// Format related products
$formattedRelatedProducts = [];
foreach ($relatedProducts as $relatedProduct) {
    if ($relatedProduct['id'] != $product_id) {
        $relatedColors = getProductColors($conn, $relatedProduct['id']);
        $formattedRelatedProducts[] = formatProductData($relatedProduct, getColorNames($relatedColors));
    }
}

// Hàm hiển thị màu sắc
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

// Lấy đánh giá từ database
function getProductReviews($product_id) {
    global $conn;
    
    $reviews = [];
    $query = "SELECT r.*, u.username, u.full_name 
              FROM reviews r 
              JOIN users u ON r.user_id = u.id 
              WHERE r.product_id = ? AND r.is_approved = 1 
              ORDER BY r.created_at DESC";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        return $reviews;
    }
    
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $reviews[] = $row;
    }
    
    $stmt->close();
    return $reviews;
}

// Lấy thống kê đánh giá
function getReviewStats($product_id) {
    global $conn;
    
    $stats = [
        'average' => 0,
        'count' => 0,
        'distribution' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0]
    ];
    
    $query = "SELECT rating, COUNT(*) as count 
              FROM reviews 
              WHERE product_id = ? AND is_approved = 1 
              GROUP BY rating";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        return $stats;
    }
    
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $totalRating = 0;
    $totalReviews = 0;
    
    while ($row = $result->fetch_assoc()) {
        $rating = $row['rating'];
        $count = $row['count'];
        
        $stats['distribution'][$rating] = $count;
        $totalRating += $rating * $count;
        $totalReviews += $count;
    }
    
    if ($totalReviews > 0) {
        $stats['average'] = round($totalRating / $totalReviews, 1);
        $stats['count'] = $totalReviews;
    }
    
    $stmt->close();
    return $stats;
}

// Lấy dữ liệu đánh giá cho sản phẩm hiện tại
$reviews = getProductReviews($product_id);
$reviewStats = getReviewStats($product_id);

// Lấy đánh giá của user hiện tại cho sản phẩm này
function getUserReview($product_id, $user_id) {
    global $conn;
    
    $query = "SELECT * FROM reviews WHERE product_id = ? AND user_id = ? LIMIT 1";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        return null;
    }
    
    $stmt->bind_param("ii", $product_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $review = $result->fetch_assoc();
    
    $stmt->close();
    return $review;
}

// Lấy dữ liệu đánh giá của user hiện tại (nếu có)
$userReview = null;
if (isset($_SESSION['user'])) {
    $userReview = getUserReview($product_id, $_SESSION['user']['id']);
}

?>