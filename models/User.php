<?php
require_once __DIR__ . '/../Config/database.php';


class User {
    private $conn; // private $conn - Biến kết nối database (chỉ dùng trong class)
    private $table_name = "users"; // private $table_name - Tên bảng trong database

    // KHAI BÁO thuộc tính có thể truy cập từ bên ngoài class
    public $id;
    public $username;
    public $email;
    public $password;
    public $full_name;
    public $phone;
    public $address;
    public $role;
    public $created_at;

    public function __construct($db) { // Nhận tham số $db (kết nối database)
        $this->conn = $db; // CẦN ĐỂ: Truy cập thuộc tính và phương thức của chính object đó
    }

    // 🔹 Đăng ký user mới
    public function register() {
        $query = "INSERT INTO " . $this->table_name . " 
                  (username, email, password_hash, full_name, phone, address, role, created_at)
                  VALUES (?, ?, ?, ?, ?, ?, 'customer', NOW())"; // ? - Placeholder cho prepared statement // 'customer' - Role mặc định // NOW() - Thời gian hiện tại
        
        $stmt = $this->conn->prepare($query); // TẠO statement từ kết nối database

        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return false;
        }

        // Làm sạch dữ liệu
        $this->username = htmlspecialchars(strip_tags($this->username)); // strip_tags() - Xóa thẻ HTML // htmlspecialchars() - Chuyển ký tự đặc biệt thành entity
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->full_name = htmlspecialchars(strip_tags($this->full_name));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->address = htmlspecialchars(strip_tags($this->address));

        // Hash mật khẩu
        $password_hash = password_hash($this->password, PASSWORD_BCRYPT); // MÃ HÓA mật khẩu bằng bcrypt

        // GÁN giá trị vào placeholder:
        $stmt->bind_param("ssssss",  // "ssssss" - 6 tham số kiểu string Theo thứ tự trong câu SQL
            $this->username, 
            $this->email, 
            $password_hash, 
            $this->full_name, 
            $this->phone, 
            $this->address
        );

        // CẦN ĐỂ: Debug dễ dàng, biết chính xác vấn đề
        if ($stmt->execute()) { // THỬ chạy câu lệnh SQL
            $stmt->close(); // ĐÓNG statement để giải phóng bộ nhớ
            return true;
        } else {
            error_log("Execute error: " . $stmt->error); // GHI lỗi vào file log
            $stmt->close();
            return false;
        }
    }

    // 🔹 Đăng nhập TÌM user bằng email HOẶC username
    public function login() {
        $query = "SELECT id, username, email, password_hash, full_name, phone, address, role, created_at
                  FROM " . $this->table_name . " 
                  WHERE (email = ? OR username = ?) 
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("ss", $this->email, $this->username); // GÁN 2 tham số string vào 2 placeholder
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) { // num_rows == 1 - Có đúng 1 user được tìm thấy
            $row = $result->fetch_assoc();
            
            if (password_verify($this->password, $row['password_hash'])) { // password_verify() - So sánh mật khẩu nhập với hash trong database
                // GÁN thông tin từ database vào object User
                $this->id = $row['id'];
                $this->username = $row['username'];
                $this->email = $row['email'];
                $this->full_name = $row['full_name'];
                $this->phone = $row['phone'];
                $this->address = $row['address'];
                $this->role = $row['role'];
                $this->created_at = $row['created_at'];
                
                $stmt->close();
                return true;
            }
        }
        
        $stmt->close();
        return false;
    }

    // 🔹 Kiểm tra email tồn tại
    public function emailExists() {
        $query = "SELECT id, username, password_hash, role 
                  FROM " . $this->table_name . " 
                  WHERE email = ? LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $this->email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $this->id = $row['id'];
            $this->username = $row['username'];
            $this->password = $row['password_hash'];
            $this->role = $row['role'];
            $stmt->close();
            return true;
        }
        
        $stmt->close();
        return false;
    }

    // 🔹 Kiểm tra username tồn tại
    public function usernameExists() {
        $query = "SELECT id FROM " . $this->table_name . " WHERE username = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $this->username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $exists = $result->num_rows > 0;
        $stmt->close();
        
        return $exists;
    }

    // 🔹 Lấy thông tin user bằng ID
    public function getUserById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $stmt->close();
            return $user;
        }
        
        $stmt->close();
        return false;
    }
}
?>