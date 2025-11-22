-- Tạo database
CREATE DATABASE IF NOT EXISTS laptop_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE laptop_store;

-- 1. Bảng brands (Thương hiệu)
CREATE TABLE brands (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE,
    logo_url VARCHAR(255),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Bảng categories (Dòng sản phẩm)
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    brand_id INT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Bảng products (Sản phẩm)
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    brand_id INT,
    category_id INT,
    name VARCHAR(255) NOT NULL,
    image_url VARCHAR(255),
    price_vnd DECIMAL(15,2),
    price_discount DECIMAL(15,2),
    cpu TEXT,
    vga TEXT,
    monitor TEXT,
    ram_rom TEXT,
    hdh VARCHAR(100),
    hub TEXT,
    connect TEXT,
    pin TEXT,
    weight VARCHAR(50),
    description TEXT,
    type VARCHAR(100),
    stock_quantity INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- 4. Bảng product_colors (Màu sắc sản phẩm)
CREATE TABLE product_colors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT,
    color_name VARCHAR(50) NOT NULL,
    color_code VARCHAR(7),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. Bảng users (Người dùng)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 6. Bảng carts (Giỏ hàng)
CREATE TABLE carts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 7. Bảng cart_items (Sản phẩm trong giỏ hàng)
CREATE TABLE cart_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cart_id INT,
    product_id INT,
    quantity INT DEFAULT 1,
    selected_color VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- 8. Bảng orders (Đơn hàng)
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    order_code VARCHAR(20) UNIQUE NOT NULL,
    total_amount DECIMAL(15,2),
    status ENUM('pending', 'confirmed', 'shipping', 'delivered', 'cancelled') DEFAULT 'pending',
    customer_name VARCHAR(100),
    customer_phone VARCHAR(20),
    customer_address TEXT,
    payment_method VARCHAR(50),
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- 9. Bảng order_items (Chi tiết đơn hàng)
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT,
    product_id INT,
    product_name VARCHAR(255),
    product_price DECIMAL(15,2),
    quantity INT,
    selected_color VARCHAR(50),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- 10. Bảng promotions (Khuyến mãi)
CREATE TABLE promotions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    image_url VARCHAR(255),
    start_date DATE,
    end_date DATE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 11. Bảng reviews (Đánh giá sản phẩm)
CREATE TABLE reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT,
    user_id INT,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    is_approved BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 12. Bảng contacts (Liên hệ)
CREATE TABLE contacts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(255),
    message TEXT,
    status ENUM('new', 'read', 'replied') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============ INSERT DỮ LIỆU MẪU ============

-- Insert brands
INSERT INTO brands (name, logo_url, description) VALUES
('MSI', 'Images/Logo/msi_logo.png', 'MSI - Gaming Laptops'),
('Macbook', 'Images/Logo/apple_logo.png', 'Apple Macbook'),
('Acer', 'Images/Logo/acer_logo.png', 'Acer Laptops'),
('Asus', 'Images/Logo/asus_logo.png', 'Asus Laptops'),
('Dell', 'Images/Logo/dell_logo.png', 'Dell Laptops'),
('Lenovo', 'Images/Logo/lenovo_logo.png', 'Lenovo Laptops'),
('HP', 'Images/Logo/hp_logo.png', 'HP Laptops');

-- Insert categories
INSERT INTO categories (brand_id, name, description) VALUES
(1, 'Katana Series', 'Dòng laptop gaming MSI Katana'),
(1, 'Cyborg Series', 'Dòng laptop gaming MSI Cyborg'),
(2, 'Macbook Air', 'Macbook Air series'),
(2, 'Macbook Pro', 'Macbook Pro series'),
(3, 'Aspire Series', 'Acer Aspire series'),
(3, 'Nitro Series', 'Acer Nitro gaming series'),
(4, 'Rog Series', 'Asus Rog gaming series'),
(4, 'Vivobook Series', 'Asus Vivobook series'),
(5, 'Gaming Series', 'Dell Gaming series'),
(5, 'Inspiron Series', 'Dell Inspiron series'),
(6, 'Legion Series', 'Lenovo Legion gaming series'),
(6, 'ThinkBook Series', 'Lenovo ThinkBook series'),
(7, 'Envy Series', 'HP Envy series'),
(7, 'Victus Series', 'HP Victus gaming series');

-- Insert products MSI
INSERT INTO products (brand_id, category_id, name, image_url, price_vnd, price_discount, cpu, vga, monitor, ram_rom, hdh, hub, connect, pin, weight, description, type, stock_quantity) VALUES
(1, 1, 'MSI Katana 15 B13UDXK-2411VN', 'Images/Laptop/MSI/Katana/MSI Katana 15 B13UDXK-2411VN/msi-katana-15.png', 23590000, 22590000, 'Intel Core i7-13620H (10 nhân / 16 luồng) - 4.90 GHz', 'NVIDIA GeForce RTX 3050 6GB GDDR6', '15.6 inch FHD (1920x1080), IPS, 144 Hz, ~45% NTSC, chống chói', '16GB DDR5 5200MHz (Hỗ trợ tối đa 64GB)/ 512GB SSD PCIe Gen4 (2 khe)', 'Window 11 Home', '1 x USB Type-C (USB 3.2 Gen1, hỗ trợ DisplayPort) - 2 x USB Type-A (USB 3.2 Gen1) - 1 x USB Type-A (USB 2.0) - 1 x HDMI 2.1 - 1 x RJ45 LAN - 1 x jack tai nghe/mic combo', 'Wi-Fi 6 + Bluetooth 5.2', '3 cell, 53.5 Wh', '~2.25 kg', 'i7 13620H/16GB/512GB/15.6 inch FHD/RTX 3050 6GB', 'Katana Series', 10),
(1, 1, 'MSI Katana 15 B13VFK-676VN', 'Images/Laptop/MSI/Katana/MSI Katana 15 B13VFK-676VN/msi-katana-15.png', 0, 28490000, 'Intel Core i7-13620H (10 nhân / 16 luồng) - 4.90 GHz', 'NVIDIA GeForce RTX 4060, GDDR6 8GB', '15.6 inch FHD (1920x1080), IPS, 144 Hz, ~45% NTSC, chống chói', '16GB DDR5 5200MHz (Hỗ trợ tối đa 64GB)/ 1TB SSD PCIe Gen4 (2 khe)', 'Window 11 Home', '1 x USB Type-C (USB 3.2 Gen1, hỗ trợ DisplayPort) - 2 x USB Type-A (USB 3.2 Gen1) - 1 x USB Type-A (USB 2.0) - 1 x HDMI 2.1 - 1 x RJ45 LAN - 1 x jack tai nghe/mic combo', 'Wi-Fi 6 + Bluetooth 5.2', '3 cell, 53.5 Wh', '~2.2 kg', 'i7 13620H/16GB/1TB/15.6 inch FHD/Geforce RTX 4060 8GB', 'Katana Series', 8),
(1, 2, 'MSI Cyborg 14 A13UDX-099VN', 'Images/Laptop/MSI/Cyborg/MSI Cyborg 14 A13UDX-099VN/msi-cyborg-14.png', 25390000, 23390000, 'Intel Core i7‑13620H (10 nhân / 16 luồng) - 4.9GHz', 'NVIDIA GeForce RTX 3050 6GB GDDR6', '14 inch FHD+ (1920x1200), IPS, 144Hz, 100% sRGB', '16GB DDR5 5200MHz (Hỗ trợ tối đa 64GB)/ 512GB NVMe PCIe Gen4', 'Window 11 Home', '1 x USB Type-C (USB 3.2 Gen1, hỗ trợ DisplayPort) - 2 x USB Type-A (USB 3.2 Gen1) - 1 x USB Type-A (USB 2.0) - 1 x HDMI 2.1 - 1 x RJ45 LAN - 1 x jack tai nghe/mic combo', 'Wi-Fi 6 + Bluetooth 5.3', '3 cell, 53.5Wh', '~1.6 kg', 'i7-13620H/16GB/512GB/14 inch FHD/RTX 3050 6GB', 'Cyborg Series', 12);

-- Insert products Macbook
INSERT INTO products (brand_id, category_id, name, image_url, price_vnd, price_discount, cpu, vga, monitor, ram_rom, hdh, hub, connect, pin, weight, description, type, stock_quantity) VALUES
(2, 3, 'Macbook Air 13 M2 2024', 'Images/Laptop/Apple/Air/Macbook Air 13 M2 2024/macbook-air-m2-2024.png', 27990000, 26990000, 'Apple M2 (8 nhân CPU)', '8 nhân GPU', '13.6 inch (2560 x 1664) Liquid Retina, độ sáng 500 nit, 1 tỷ màu, P3', '8GB - 16GB (tùy cấu hình) / 256GB - 512GB - 1TB - 2TB (tùy chọn)', 'MacOS', '1 x MagSafe 3 - 2 x Thunderbolt 4 / USB-C - 1 x jack tai nghe 3.5mm', 'Wi-Fi 6E + Bluetooth 5.3', '~53.6 Wh, sạc nhanh', '~1.24 kg', 'M2 8CPU/8GPU/16GB/256GB/13.6 inch 2560 x 1664 pixels', 'Macbook Air', 15),
(2, 4, 'MacBook Pro 14 M4', 'Images/Laptop/Apple/Pro/MacBook Pro 14 M4/macbook-pro14-m4.png', 39190000, 38190000, 'Apple M4 (10 nhân)', '8 nhân GPU (có tùy chọn 10 GPU)', 'Liquid Retina XDR 14,2 inch (3024 × 1964), ProMotion up to 120Hz, dải màu P3', '16GB (tùy chọn 24GB) / 512GB - 1TB (tùy chọn)', 'MacOS', '3 × Thunderbolt 5 - HDMI - Khe thẻ SDXC - Jack tai nghe - MagSafe 3', 'Wi-Fi 6E + Bluetooth 5.3', '~72,4 Wh, sạc nhanh', '~1.55 kg', 'M4 10CPU/10GPU/16GB/512GB/14.2 inch 3024 x 1964 pixels', 'Macbook Pro', 6);

-- Insert products Acer
INSERT INTO products (brand_id, category_id, name, image_url, price_vnd, price_discount, cpu, vga, monitor, ram_rom, hdh, hub, connect, pin, weight, description, type, stock_quantity) VALUES
(3, 5, 'Acer Aspire 7 Ryzen 5 5500U GTX 1650', 'Images/Laptop/Acer/Aspire/Acer aspire 7 gaming/acer-aspire-7-gaming-5.png', 22590000, 17990000, 'AMD Ryzen 5 5500U (6 nhân / 12 luồng, 2.1-4.0 GHz, 8MB Cache)', 'NVIDIA GeForce GTX 1650 4GB GDDR6', '15.6" FHD (1920×1080) IPS, 60 Hz, Acer ComfyView - Anti-Glare', '8GB DDR4 3200MHz (1 khe, tối đa 32GB) / 256GB SSD NVMe (hỗ trợ HDD/SSD nâng tối đa 1TB)', 'Windows 11 Home', '1 × USB-C (USB 3.2 Gen1), 2 × USB-A (USB 3.2), 1 × USB-A (USB 2.0), HDMI, Ethernet RJ-45, Audio combo jack', 'Wi-Fi 6 (802.11ax) + Bluetooth 5.1', '48 Wh (3-cell)', '2.1 kg', 'Ryzen 5 5500U / GTX 1650 4GB / 8GB / 256GB SSD / 15.6" FHD IPS / Win 11', 'Aspire Series', 20),
(3, 6, 'Acer Nitro V 15 ProPanel ANV15-41-R7AP', 'Images/Laptop/Acer/Nitro/Nitro 5/laptop-acer-gaming-nitro-v.png', 24490000, 23490000, 'AMD Ryzen 5 7535HS (6 nhân / 12 luồng, 3.3-4.5 GHz)', 'NVIDIA GeForce RTX 4050 6GB GDDR6 (Ada Lovelace) + AMD Radeon Graphics', '15.6" FHD (1920×1080) IPS, 144 Hz', '16GB DDR5 (2 khe, nâng cấp được) / 512GB SSD NVMe (hỗ trợ nâng cấp)', 'Windows 11 Home (hỗ trợ AI Copilot)', '1 × USB-C (full-featured), 2 × USB-A (USB 3.2 Gen2), 1 × USB-A (USB 2.0), HDMI 2.1, Audio combo jack', 'Wi-Fi 6 + Bluetooth', '90 Wh (4-cell)', '2.1 kg', 'Ryzen 5 7535HS / RTX 4050 6GB / 16GB DDR5 / 512GB SSD / 15.6" FHD IPS 144Hz / Windows 11', 'Nitro Series', 8);

-- Insert products Asus
INSERT INTO products (brand_id, category_id, name, image_url, price_vnd, price_discount, cpu, vga, monitor, ram_rom, hdh, hub, connect, pin, weight, description, type, stock_quantity) VALUES
(4, 7, 'Asus Rog Strix G16 G615', 'Images/Laptop/Asus/Rog/Rog Strix G16 G615/asus_rog_strix_g16_615.png', 29990000, 28990000, 'Intel Core i5-13450HX (10 nhân / 16 luồng, tối đa 4.6 GHz)', 'NVIDIA GeForce RTX 4050 6GB GDDR6', '16" FHD+ (1920×1200) IPS, 165 Hz, 100% sRGB, 300 nits', '16GB DDR5 4800MHz (2 khe, tối đa 32GB) / 512GB SSD PCIe 4.0 NVMe', 'Windows 11 Home', '2 × USB-C (1 × PD / DisplayPort 1.4), 2 × USB-A, HDMI 2.1, Ethernet RJ-45, Audio combo jack', 'Wi-Fi 6E + Bluetooth 5.2', '90 Wh (4-cell, sạc nhanh)', '2.1 kg', 'Core i5-13450HX / RTX 4050 6GB / 16GB DDR5 / 512GB SSD / 16" FHD+ IPS 165Hz / Windows 11', 'Rog Series', 7),
(4, 8, 'Asus Vivobook S3607VA', 'Images/Laptop/Asus/Vivobook/Vivobook S3607VA/asus-vivobook-s3607va.png', 21490000, 19490000, 'Intel Core i7-13620H (10 nhân / 16 luồng, tối đa 4.9 GHz, Raptor Lake)', 'Intel Iris Xe Graphics (tích hợp)', '16" WUXGA (1920×1200) 16:10, IPS/OLED, chống chói', '16GB LPDDR5 (onboard) / 512GB SSD NVMe PCIe Gen4', 'Windows 11 Home', '1 × USB-C (PD / DisplayPort), 1 × USB-A (USB 3.2 Gen1), HDMI, Audio combo jack', 'Wi-Fi 6E + Bluetooth 5.x', '70 Wh', '1.8 kg', 'Core i7-13620H / Iris Xe Graphics / 16GB LPDDR5 / 512GB SSD / 16" WUXGA 16:10 / Windows 11', 'Vivobook Series', 15);

-- Insert products Dell
INSERT INTO products (brand_id, category_id, name, image_url, price_vnd, price_discount, cpu, vga, monitor, ram_rom, hdh, hub, connect, pin, weight, description, type, stock_quantity) VALUES
(5, 9, 'Dell Gaming G15 5530', 'Images/Laptop/Dell/Gaming/Dell Gaming G15 5530/dell-gaming-g15-5530.png', 36990000, 34990000, 'Intel Core i7-13650HX (14 nhân / 20 luồng, tối đa 4.90 GHz, 24MB cache)', 'NVIDIA GeForce RTX 3050 6GB GDDR6 (Ray Tracing, DLSS)', '15.6" FHD (1920×1080) WVA/IPS, 120-165 Hz, 250-300 nits', '16GB DDR5 4800MHz (2 khe, tối đa 32GB) / 512GB SSD PCIe NVMe (có khe mở rộng)', 'Windows 11 Home + Office Home & Student 2024', '1 × USB-C (DisplayPort), 3 × USB-A (USB 3.2 Gen1), HDMI, Ethernet RJ-45, Audio combo jack', 'Wi-Fi 6 + Bluetooth', '86 Wh (6-cell)', '2.65 kg', 'Core i7-13650HX / RTX 3050 6GB / 16GB DDR5 / 512GB SSD / 15.6" FHD 120-165Hz / Windows 11 + Office', 'Gaming Series', 9),
(5, 10, 'Dell Inspiron 14', 'Images/Laptop/Dell/Inspiron/Dell Inspiron 14/dell_inspiron_14.png', 18990000, 16990000, 'Qualcomm Snapdragon X Plus X1P-64-100 (ARM, tích hợp NPU AI)', 'Adreno Graphics (tích hợp)', '14" FHD+ (1920×1200) 16:10', '16GB LPDDR5X (onboard) / 512GB SSD NVMe PCIe', 'Windows 11 ARM Edition + Office Home & Student 2024', 'USB-C, USB-A, HDMI, Audio combo jack', 'Wi-Fi 6E + Bluetooth 5.x', 'Dung lượng tiêu chuẩn (tối ưu ARM)', '1.4 kg', 'Snapdragon X Plus / NPU AI / 16GB LPDDR5X / 512GB SSD / 14" FHD+ 16:10 / Windows 11 ARM', 'Inspiron Series', 11);

-- Insert products Lenovo
INSERT INTO products (brand_id, category_id, name, image_url, price_vnd, price_discount, cpu, vga, monitor, ram_rom, hdh, hub, connect, pin, weight, description, type, stock_quantity) VALUES
(6, 11, 'Lenovo Legion 5 15AHP10 83M0002YVN', 'Images/Laptop/Lenovo/Legion/Legion 5 15AHP10 83M0002YVN/lenovo-legion-5.png', 33990000, 30990000, 'AMD Ryzen 7 7600HX (8 nhân / 16 luồng, tối đa 5.1 GHz)', 'NVIDIA GeForce RTX 5050 8GB GDDR7', '15.1" WQXGA OLED, 165 Hz, 100% DCI-P3, 500 nits, Dolby Vision, HDR True Black 600', '16GB DDR5 5600MHz (hỗ trợ tối đa 64GB) / 512GB SSD PCIe Gen4', 'Windows 11 Home', '1 × USB-C (USB4), 1 × USB-C (USB 3.2 Gen2), 3 × USB-A (USB 3.2 Gen1), HDMI 2.1, Ethernet RJ-45, Audio combo jack, E-camera switch', 'Wi-Fi 7 + Bluetooth 5.4', '80 Wh (4-cell, sạc nhanh 245W)', '1.9 kg', 'Ryzen 7 7600HX / RTX 5050 8GB / 16GB DDR5 / 512GB SSD / 15.1" WQXGA OLED 165Hz / Windows 11', 'Legion Series', 6),
(6, 12, 'Lenovo ThinkBook 14 G8 IRL 21SG007RVN', 'Images/Laptop/Lenovo/Thinkbook/Lenovo ThinkBook 14 G8 IRL 21SG007RVN/lenovo-thinkbook-14.png', 15990000, 14990000, 'Intel Core i5-210H (8 nhân / 12 luồng, 2.2-4.8 GHz)', 'Intel Integrated Graphics', '14.0" WUXGA (1920×1200) IPS, 300 nits, chống chói, 45% NTSC, 60Hz', '16GB DDR5 5600MHz (1 khe, tối đa 64GB) / 1TB SSD PCIe 4.0 NVMe', 'Windows 11 Home', '1 × Thunderbolt 4 / USB4, 1 × USB-C (DisplayPort 1.4), 2 × USB-A (USB 3.2 Gen1), HDMI 2.1, Ethernet RJ-45, SD card reader, Audio combo jack', 'Wi-Fi 6E + Bluetooth 5.3', '45 Wh', '1.36 kg', 'Core i5-210H / Intel Graphics / 16GB DDR5 / 1TB SSD / 14" WUXGA IPS / Windows 11', 'ThinkBook Series', 18);

-- Insert products HP
INSERT INTO products (brand_id, category_id, name, image_url, price_vnd, price_discount, cpu, vga, monitor, ram_rom, hdh, hub, connect, pin, weight, description, type, stock_quantity) VALUES
(7, 13, 'Hp Envy 13', 'Images/Laptop/Hp/Envy/Hp Envy 13/envy-13.png', 20990000, 17990000, 'Intel Core i5-1335U (10 nhân / 12 luồng, tối đa 4.6 GHz)', 'Intel Iris Xe Graphics (tích hợp)', '14.0" FHD (1920×1080) IPS, cảm ứng đa điểm, 60 Hz, 250 nits', '16GB LPDDR4x / 512GB SSD NVMe PCIe', 'Windows 11 Home', '1 × USB-C, 2 × USB-A, HDMI 2.1, SD card reader, Audio combo jack', 'Wi-Fi 6E + Bluetooth 5.3', '45 Wh (4-cell)', '1.52 kg', 'Core i5-1335U / Iris Xe / 16GB LPDDR4x / 512GB SSD / 14" FHD Touch / Windows 11', 'Envy Series', 14),
(7, 14, 'Hp Victus 15 FA1139TX 8Y6W3PA', 'Images/Laptop/Hp/Victus/Hp Gaming Victus 15 FA1139TX 8Y6W3PA/hp_gaming_victus_15.png', 20990000, 19990000, 'Intel Core i5-12450H (8 nhân / 12 luồng, tối đa 4.4 GHz, 12MB cache)', 'NVIDIA GeForce RTX 2050 4GB GDDR6', '15.6" FHD (1920×1080) IPS, 144 Hz, chống chói', '16GB DDR4 3200MHz (2 khe) / 512GB SSD PCIe NVMe', 'Windows 11 Home', '1 × USB-C, 2 × USB-A, HDMI 2.1, SD card reader, Audio combo jack', 'Wi-Fi 6 + Bluetooth 5.2', '70 Wh (4-cell)', '2.3 kg', 'Core i5-12450H / RTX 2050 4GB / 16GB DDR4 / 512GB SSD / 15.6" FHD 144Hz IPS / Windows 11', 'Victus Series', 10);

-- Insert product colors
INSERT INTO product_colors (product_id, color_name, color_code) VALUES
(1, 'Black', '#000000'),
(2, 'Black', '#000000'),
(3, 'Black', '#000000'),
(4, 'Silver', '#C0C0C0'),
(4, 'Yellow', '#FFFF00'),
(5, 'Black', '#000000'),
(5, 'Silver', '#C0C0C0'),
(6, 'Charcoal Black', '#36454F'),
(7, 'Obsidian Black', '#000000'),
(8, 'Black', '#000000'),
(9, 'Dark Shadow Grey', '#2F4F4F'),
(10, 'Black', '#000000'),
(10, 'Blue', '#0000FF'),
(11, 'Eclipse Black', '#000000'),
(12, 'Arctic Grey', '#D3D3D3'),
(13, 'Silver', '#C0C0C0'),
(14, 'Shadow Black', '#000000');

-- Insert admin user (password: admin123)
INSERT INTO users (username, email, password_hash, full_name, role) VALUES
('admin', 'admin@fptshop.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');

-- Insert sample customer (password: customer123)
INSERT INTO users (username, email, password_hash, full_name, phone, address, role) VALUES
('customer1', 'customer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nguyen Van A', '0123456789', '123 Đường ABC, Quận 1, TP.HCM', 'customer');

-- Insert promotions
INSERT INTO promotions (title, description, image_url, start_date, end_date, is_active) VALUES
('Khuyến mãi đặc biệt tháng 12', 'Giảm giá lên đến 50% cho các dòng laptop gaming', 'Images/Promotion/khuyen-mai-5.gif', '2024-12-01', '2024-12-31', TRUE),
('Trả góp 0% lãi suất', 'Trả góp 0% lãi suất qua thẻ tín dụng', 'Images/Promotion/km-lap-1.png', '2024-12-01', '2024-12-31', TRUE),
('Sinh viên giảm thêm 5%', 'Ưu đãi đặc biệt dành cho sinh viên', 'Images/Promotion/lap.png', '2024-12-01', '2024-12-31', TRUE);

-- Insert sample reviews
INSERT INTO reviews (product_id, user_id, rating, comment, is_approved) VALUES
(1, 2, 5, 'Sản phẩm rất tốt, chạy mượt, thiết kế đẹp', TRUE),
(1, 2, 4, 'Màn hình đẹp, cấu hình ổn định', TRUE),
(4, 2, 5, 'Macbook chất lượng tốt, pin trâu', TRUE);

-- Insert sample contacts
INSERT INTO contacts (name, email, phone, subject, message) VALUES
('Nguyen Van B', 'nguyenvanb@example.com', '0987654321', 'Hỏi về chính sách bảo hành', 'Tôi muốn hỏi về chính sách bảo hành sản phẩm'),
('Tran Thi C', 'tranthic@example.com', '0912345678', 'Tư vấn mua laptop', 'Cần tư vấn mua laptop cho sinh viên IT');

-- Tạo cart cho customer
INSERT INTO carts (user_id) VALUES (2);

-- Insert sample cart items
INSERT INTO cart_items (cart_id, product_id, quantity, selected_color) VALUES
(1, 1, 1, 'Black'),
(1, 4, 1, 'Silver');

-- Insert sample order
INSERT INTO orders (user_id, order_code, total_amount, status, customer_name, customer_phone, customer_address, payment_method, payment_status) VALUES
(2, 'DH001', 44580000, 'delivered', 'Nguyen Van A', '0123456789', '123 Đường ABC, Quận 1, TP.HCM', 'Credit Card', 'paid');

-- Insert sample order items
INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, selected_color) VALUES
(1, 1, 'MSI Katana 15 B13UDXK-2411VN', 22590000, 1, 'Black'),
(1, 4, 'Macbook Air 13 M2 2024', 26990000, 1, 'Silver');

-- Tạo indexes để tối ưu hiệu suất
CREATE INDEX idx_products_brand_id ON products(brand_id);
CREATE INDEX idx_products_category_id ON products(category_id);
CREATE INDEX idx_products_type ON products(type);
CREATE INDEX idx_products_price ON products(price_discount);
CREATE INDEX idx_orders_user_id ON orders(user_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_cart_items_cart_id ON cart_items(cart_id);
CREATE INDEX idx_reviews_product_id ON reviews(product_id);

-- Hiển thị thông báo thành công
SELECT 'Database laptop_store đã được tạo thành công!' as message;