<?php
// PHP/review.php
session_start();
require_once '../Config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kiểm tra đăng nhập
    if (!isset($_SESSION['user'])) {
        echo json_encode(["status" => "error", "message" => "Vui lòng đăng nhập để đánh giá!"]);
        exit;
    }

    $product_id = intval($_POST['product_id'] ?? 0);
    $rating = intval($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    $action = $_POST['action'] ?? 'create'; // create or update
    $review_id = intval($_POST['review_id'] ?? 0);

    // Validate dữ liệu
    if ($product_id <= 0) {
        echo json_encode(["status" => "error", "message" => "Sản phẩm không hợp lệ!"]);
        exit;
    }

    if ($rating < 1 || $rating > 5) {
        echo json_encode(["status" => "error", "message" => "Vui lòng chọn số sao từ 1 đến 5!"]);
        exit;
    }

    if (empty($comment)) {
        echo json_encode(["status" => "error", "message" => "Vui lòng nhập nội dung đánh giá!"]);
        exit;
    }

    if (strlen($comment) < 5) {
        echo json_encode(["status" => "error", "message" => "Nội dung đánh giá phải có ít nhất 5 ký tự!"]);
        exit;
    }

    $user_id = $_SESSION['user']['id'];

    try {
        if ($action === 'update' && $review_id > 0) {
            // CẬP NHẬT đánh giá
            $checkQuery = "SELECT id FROM reviews WHERE id = ? AND user_id = ? AND product_id = ?";
            $checkStmt = $conn->prepare($checkQuery);
            $checkStmt->bind_param("iii", $review_id, $user_id, $product_id);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows === 0) {
                echo json_encode(["status" => "error", "message" => "Không tìm thấy đánh giá để cập nhật!"]);
                exit;
            }
            $checkStmt->close();

            // Cập nhật đánh giá
            $updateQuery = "UPDATE reviews SET rating = ?, comment = ?, created_at = NOW() WHERE id = ?";
            $updateStmt = $conn->prepare($updateQuery);
            
            if (!$updateStmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            $updateStmt->bind_param("isi", $rating, $comment, $review_id);
            
            if ($updateStmt->execute()) {
                echo json_encode([
                    "status" => "success", 
                    "message" => "Đánh giá của bạn đã được cập nhật thành công!",
                    "review_id" => $review_id
                ]);
            } else {
                throw new Exception("Execute failed: " . $updateStmt->error);
            }
            
            $updateStmt->close();
            
        } else {
            // TẠO MỚI đánh giá
            // Kiểm tra xem user đã đánh giá sản phẩm này chưa
            $checkQuery = "SELECT id FROM reviews WHERE product_id = ? AND user_id = ?";
            $checkStmt = $conn->prepare($checkQuery);
            $checkStmt->bind_param("ii", $product_id, $user_id);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                echo json_encode([
                    "status" => "error", 
                    "message" => "Bạn đã đánh giá sản phẩm này rồi!",
                    "review_id" => $row['id']
                ]);
                exit;
            }
            $checkStmt->close();

            // Thêm đánh giá mới
            $insertQuery = "INSERT INTO reviews (product_id, user_id, rating, comment, is_approved, created_at) 
                           VALUES (?, ?, ?, ?, 1, NOW())";
            $insertStmt = $conn->prepare($insertQuery);
            
            if (!$insertStmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            $insertStmt->bind_param("iiis", $product_id, $user_id, $rating, $comment);
            
            if ($insertStmt->execute()) {
                echo json_encode([
                    "status" => "success", 
                    "message" => "Đánh giá của bạn đã được gửi thành công!",
                    "review_id" => $insertStmt->insert_id
                ]);
            } else {
                throw new Exception("Execute failed: " . $insertStmt->error);
            }
            
            $insertStmt->close();
        }
        
    } catch (Exception $e) {
        error_log("Review error: " . $e->getMessage());
        echo json_encode(["status" => "error", "message" => "Có lỗi xảy ra: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Phương thức không hợp lệ!"]);
}
?>