<?php
session_start();
require_once __DIR__ . '/../Config/database.php';
header('Content-Type: application/json');

// Kiểm tra đăng nhập
if (!isset($_SESSION['user']['id'])) {
    echo json_encode(["status" => "error", "message" => "Bạn cần đăng nhập!"]);
    exit;
}

$user_id = $_SESSION['user']['id']; // Lấy id user từ session
$action = $_POST['action'] ?? 'add'; // Lấy action từ POST, mặc định là 'add'

// Router xử lý các action khác nhau
switch ($action) {
    case 'add':
        handleAddToCart($conn, $user_id); // Gọi hàm thêm vào giỏ
        break;
    case 'update':
        handleUpdateCart($conn, $user_id); // Gọi hàm cập nhật giỏ
        break;
    case 'remove':
        handleRemoveFromCart($conn, $user_id); // Gọi hàm xóa khỏi giỏ
        break;
    default:
        echo json_encode(["status" => "error", "message" => "Action không hợp lệ!"]);
}

function handleAddToCart($conn, $user_id) {
    $product_id = intval($_POST['product_id'] ?? 0); // Lấy product_id và ép kiểu integer
    $quantity = intval($_POST['quantity'] ?? 1); // Lấy quantity, mặc định là 1 ( đảm bảo số lượng luôn + )
    $selected_color = trim($_POST['selected_color'] ?? '');

    if ($product_id <= 0) { // Kiểm tra product_id có hợp lệ không
        echo json_encode(["status" => "error", "message" => "Sản phẩm không hợp lệ!"]);
        return;
    }

    // Kiểm tra sản phẩm có tồn tại và còn hàng không
    $check = $conn->prepare("SELECT id, stock_quantity FROM products WHERE id = ? AND is_active = TRUE");
    $check->bind_param("i", $product_id); // Bind parameter để tránh SQL injection
    $check->execute();  // Thực thi câu lệnh SQL
    $product = $check->get_result()->fetch_assoc(); // Lấy kết quả dạng associative array

    if (!$product) {
        echo json_encode(["status" => "error", "message" => "Sản phẩm không tồn tại!"]);
        return;
    }

    // Kiểm tra giỏ hàng của user ( đảm bảo mỗi user luôn có giỏ hàng khi mới tạo tài khoản )
    $cart_id = getOrCreateCart($conn, $user_id);

    // Kiểm tra xem sản phẩm đã có trong giỏ chưa (cùng màu sắc)
    $stmt = $conn->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? AND selected_color = ?");
    $stmt->bind_param("iis", $cart_id, $product_id, $selected_color);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        // Nếu đã có, tăng số lượng
        $item = $res->fetch_assoc();
        $new_quantity = $item['quantity'] + $quantity;
        // kiểm tra trong kho còn hàng hay không
        if ($new_quantity > $product['stock_quantity']) {
            echo json_encode(["status" => "error", "message" => "Số lượng vượt quá tồn kho!"]);
            return;
        }
        
        $update = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
        $update->bind_param("ii", $new_quantity, $item['id']);
        $update->execute();
    } else {
        // Nếu chưa có, thêm mới
        if ($quantity > $product['stock_quantity']) {
            echo json_encode(["status" => "error", "message" => "Số lượng vượt quá tồn kho!"]);
            return;
        }
        
        $insert = $conn->prepare("INSERT INTO cart_items (cart_id, product_id, quantity, selected_color) VALUES (?, ?, ?, ?)");
        $insert->bind_param("iiis", $cart_id, $product_id, $quantity, $selected_color);
        $insert->execute();
    }

    echo json_encode(["status" => "success", "cart_count" => getCartCount($conn, $cart_id), "message" => "Đã thêm vào giỏ hàng!"]);
}

function handleUpdateCart($conn, $user_id) {
    $cart_item_id = intval($_POST['cart_item_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);

    if ($cart_item_id <= 0 || $quantity <= 0) {
        echo json_encode(["status" => "error", "message" => "Dữ liệu không hợp lệ!"]);
        return;
    }

    // Lấy cart_id của user
    $cart_id = getCartId($conn, $user_id);
    if (!$cart_id) {
        echo json_encode(["status" => "error", "message" => "Giỏ hàng không tồn tại!"]);
        return;
    }

    // Kiểm tra cart_item thuộc về user này và kiểm tra tồn kho
    $stmt = $conn->prepare("SELECT ci.id, ci.quantity, p.stock_quantity 
                           FROM cart_items ci 
                           JOIN products p ON ci.product_id = p.id 
                           WHERE ci.id = ? AND ci.cart_id = ?");
    $stmt->bind_param("ii", $cart_item_id, $cart_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if (!$result) {
        echo json_encode(["status" => "error", "message" => "Sản phẩm không tồn tại trong giỏ!"]);
        return;
    }

    if ($quantity > $result['stock_quantity']) {
        echo json_encode(["status" => "error", "message" => "Số lượng vượt quá tồn kho!"]);
        return;
    }

    // Cập nhật số lượng
    $update = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
    $update->bind_param("ii", $quantity, $cart_item_id);
    $update->execute();

    echo json_encode(["status" => "success", "cart_count" => getCartCount($conn, $cart_id)]);
}

function handleRemoveFromCart($conn, $user_id) {
    $cart_item_id = intval($_POST['cart_item_id'] ?? 0);

    if ($cart_item_id <= 0) {
        echo json_encode(["status" => "error", "message" => "ID không hợp lệ!"]);
        return;
    }

    // Lấy cart_id của user
    $cart_id = getCartId($conn, $user_id);
    if (!$cart_id) {
        echo json_encode(["status" => "error", "message" => "Giỏ hàng không tồn tại!"]);
        return;
    }

    // Kiểm tra cart_item thuộc về user này
    $stmt = $conn->prepare("SELECT id FROM cart_items WHERE id = ? AND cart_id = ?");
    $stmt->bind_param("ii", $cart_item_id, $cart_id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows === 0) {
        echo json_encode(["status" => "error", "message" => "Sản phẩm không tồn tại trong giỏ!"]);
        return;
    }

    // Xóa sản phẩm
    $delete = $conn->prepare("DELETE FROM cart_items WHERE id = ?");
    $delete->bind_param("i", $cart_item_id);
    $delete->execute();

    echo json_encode(["status" => "success", "cart_count" => getCartCount($conn, $cart_id)]);
}

// Tự động tạo giỏ hàng cho user đăng ký mới 
function getOrCreateCart($conn, $user_id) {
    $cart_check = $conn->prepare("SELECT id FROM carts WHERE user_id = ?");
    $cart_check->bind_param("i", $user_id);
    $cart_check->execute();
    $cart_result = $cart_check->get_result();

    if ($cart_result->num_rows === 0) {
        $create_cart = $conn->prepare("INSERT INTO carts (user_id) VALUES (?)");
        $create_cart->bind_param("i", $user_id);
        $create_cart->execute();
        return $conn->insert_id;
    } else {
        $cart_data = $cart_result->fetch_assoc();
        return $cart_data['id'];
    }
}

function getCartId($conn, $user_id) {
    $stmt = $conn->prepare("SELECT id FROM carts WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result ? $result['id'] : null;
}


// - COALESCE(SUM(quantity),0): trả về 0 nếu giỏ hàng rỗng (SUM trả về NULL) 
// - WHERE cart_id = ?: chỉ đếm sản phẩm trong giỏ của user hiện tại
function getCartCount($conn, $cart_id) {
    $count_query = $conn->prepare("SELECT COALESCE(SUM(quantity),0) AS total FROM cart_items WHERE cart_id = ?"); 
    $count_query->bind_param("i", $cart_id);
    $count_query->execute();
    return $count_query->get_result()->fetch_assoc()['total'];
}
?>