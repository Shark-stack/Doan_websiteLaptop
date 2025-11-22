<?php
require_once __DIR__ . '/../Config/database.php';

class Product {
    private $conn;
    private $table_name = "products";

    public $id;
    public $brand_id;
    public $category_id;
    public $name;
    public $image_url;
    public $price_vnd;
    public $price_discount;
    public $cpu;
    public $vga;
    public $monitor;
    public $ram_rom;
    public $hdh;
    public $hub;
    public $connect;
    public $pin;
    public $weight;
    public $description;
    public $type;
    public $stock_quantity;
    public $created_at;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Lấy tất cả sản phẩm đang active
    public function read() {
        $sql = "SELECT p.*, b.name AS brand_name, c.name AS category_name 
                FROM {$this->table_name} p
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.is_active = 1
                ORDER BY p.created_at DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy sản phẩm theo brand
    public function readByBrand($brand) {
        $sql = "SELECT p.*, b.name AS brand_name 
                FROM {$this->table_name} p
                LEFT JOIN brands b ON p.brand_id = b.id
                WHERE b.name = ? AND p.is_active = 1
                ORDER BY p.created_at DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$brand]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy chi tiết 1 sản phẩm theo ID
    public function readOne() {
        $sql = "SELECT p.*, b.name AS brand_name, c.name AS category_name 
                FROM {$this->table_name} p
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.id = ? LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$this->id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            foreach ($row as $key => $val) {
                $this->$key = $val;
            }
        }
    }

    // Lấy màu sản phẩm theo product_id
    public function getColors() {
        $sql = "SELECT color_name, color_code FROM product_colors WHERE product_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$this->id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
