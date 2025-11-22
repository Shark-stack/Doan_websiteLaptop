<?php
require_once __DIR__ . '/../Config/database.php'; 
require_once __DIR__ . '/products_data.php'; 

// Truy vấn dữ liệu sản phẩm nổi bật
$featured_products = getFeaturedProducts($conn, 8);

// Truy vấn dữ liệu khuyến mãi từ database
$promotions = [];
$promo_sql = "SELECT id, image_url, title, description 
              FROM promotions 
              WHERE is_active = 1 AND end_date >= CURDATE() 
              ORDER BY created_at DESC 
              LIMIT 4";
              
$promo_result = $conn->query($promo_sql);
if ($promo_result && $promo_result->num_rows > 0) {
    while ($row = $promo_result->fetch_assoc()) {
        $promotions[] = $row;
    }
} else {
    // Fallback nếu không có khuyến mãi trong database
    $promotions = [
        ['id' => 1, 'image_url' => 'Images/Promotion/km-lap-1.png', 'title' => 'Khuyến mãi 1'],
        ['id' => 2, 'image_url' => 'Images/Promotion/km-lap-2.png', 'title' => 'Khuyến mãi 2'],
        ['id' => 3, 'image_url' => 'Images/Promotion/km-lap-3.png', 'title' => 'Khuyến mãi 3'],
        ['id' => 4, 'image_url' => 'Images/Promotion/km-lap-4.png', 'title' => 'Khuyến mãi 4']
    ];
}

// Khởi tạo session nếu chưa có
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>