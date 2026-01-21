-- Koperasi Sekolah Database Schema

-- Create database
CREATE DATABASE IF NOT EXISTS synergy1_yihang_koperasi;
USE synergy1_yihang_koperasi;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('administrator', 'teacher', 'student') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    barcode VARCHAR(20) UNIQUE NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock_quantity INT NOT NULL DEFAULT 0,
    min_stock INT DEFAULT 10,
    category VARCHAR(50),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Sales records table
CREATE TABLE sales_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_number VARCHAR(20) UNIQUE NOT NULL,
    cashier_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'transfer') DEFAULT 'cash',
    payment_amount DECIMAL(10,2) NOT NULL,
    change_amount DECIMAL(10,2) DEFAULT 0,
    status ENUM('completed', 'cancelled') DEFAULT 'completed',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cashier_id) REFERENCES users(id)
);

-- Sales items table
CREATE TABLE sales_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sales_record_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sales_record_id) REFERENCES sales_records(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Stock movements table
CREATE TABLE stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    movement_type ENUM('in', 'out', 'adjustment') NOT NULL,
    quantity INT NOT NULL,
    previous_stock INT NOT NULL,
    new_stock INT NOT NULL,
    reference_number VARCHAR(50),
    notes TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Activity logs table
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert default administrator user
INSERT INTO users (username, password, full_name, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@koperasi.com', 'administrator');

-- Insert sample products
INSERT INTO products (name, description, barcode, price, stock_quantity, category) VALUES 
('Buku Tulis A4', 'Buku tulis ukuran A4 60 lembar', 'KP000001', 5.00, 100, 'Stationery'),
('Pulpen Biru', 'Pulpen biru standar', 'KP000002', 3.00, 150, 'Stationery'),
('Pensil 2B', 'Pensil 2B untuk ujian', 'KP000003', 2.00, 200, 'Stationery'),
('Penghapus', 'Penghapus putih', 'KP000004', 1.50, 100, 'Stationery'),
('Rautan Pensil', 'Rautan pensil manual', 'KP000005', 2.50, 80, 'Stationery'),
('Snack Ringan', 'Snack ringan berbagai rasa', 'KP000006', 2.00, 50, 'Food'),
('Minuman Botol', 'Minuman botol 500ml', 'KP000007', 3.00, 75, 'Beverage'),
('Tissue', 'Tissue wajah 1 pack', 'KP000008', 5.00, 60, 'Hygiene'),
('Masker', 'Masker sekali pakai', 'KP000009', 1.00, 200, 'Hygiene'),
('Hand Sanitizer', 'Hand sanitizer 100ml', 'KP000010', 8.00, 40, 'Hygiene');

-- Create indexes for better performance
CREATE INDEX idx_products_barcode ON products(barcode);
CREATE INDEX idx_products_category ON products(category);
CREATE INDEX idx_sales_records_date ON sales_records(created_at);
CREATE INDEX idx_sales_records_cashier ON sales_records(cashier_id);
CREATE INDEX idx_stock_movements_product ON stock_movements(product_id);
CREATE INDEX idx_stock_movements_date ON stock_movements(created_at);
CREATE INDEX idx_activity_logs_user ON activity_logs(user_id);
CREATE INDEX idx_activity_logs_date ON activity_logs(created_at); 