<?php
// Database Setup Script for Koperasi Sekolah
// Run this file once to set up your database

echo "<h1>Koperasi Sekolah Database Setup</h1>";

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '123456';
$database_name = 'koperasi_sekolah';

try {
    // Create connection without database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✓ Connected to MySQL server successfully</p>";
    
    // Create database if not exists
    $sql = "CREATE DATABASE IF NOT EXISTS $database_name";
    $pdo->exec($sql);
    echo "<p>✓ Database '$database_name' created successfully</p>";
    
    // Select the database
    $pdo->exec("USE $database_name");
    echo "<p>✓ Database selected successfully</p>";
    
    // Create tables
    $tables = [
        // Users table
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(100),
            role ENUM('administrator', 'teacher', 'student') NOT NULL,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",
        
        // Products table
        "CREATE TABLE IF NOT EXISTS products (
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
        )",
        
        // Sales records table
        "CREATE TABLE IF NOT EXISTS sales_records (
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
        )",
        
        // Sales items table
        "CREATE TABLE IF NOT EXISTS sales_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sales_record_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            total_price DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (sales_record_id) REFERENCES sales_records(id),
            FOREIGN KEY (product_id) REFERENCES products(id)
        )",
        
        // Stock movements table
        "CREATE TABLE IF NOT EXISTS stock_movements (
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
        )",
        
        // Activity logs table
        "CREATE TABLE IF NOT EXISTS activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            action VARCHAR(100) NOT NULL,
            details TEXT,
            ip_address VARCHAR(45),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )"
    ];
    
    // Execute table creation
    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }
    echo "<p>✓ All tables created successfully</p>";
    
    // Create indexes for better performance (with error handling for existing indexes)
    $indexes = [
        "idx_products_barcode" => "CREATE INDEX idx_products_barcode ON products(barcode)",
        "idx_products_category" => "CREATE INDEX idx_products_category ON products(category)",
        "idx_sales_records_date" => "CREATE INDEX idx_sales_records_date ON sales_records(created_at)",
        "idx_sales_records_cashier" => "CREATE INDEX idx_sales_records_cashier ON sales_records(cashier_id)",
        "idx_stock_movements_product" => "CREATE INDEX idx_stock_movements_product ON stock_movements(product_id)",
        "idx_stock_movements_date" => "CREATE INDEX idx_stock_movements_date ON stock_movements(created_at)",
        "idx_activity_logs_user" => "CREATE INDEX idx_activity_logs_user ON activity_logs(user_id)",
        "idx_activity_logs_date" => "CREATE INDEX idx_activity_logs_date ON activity_logs(created_at)"
    ];
    
    foreach ($indexes as $index_name => $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            // Index might already exist, continue
            if (strpos($e->getMessage(), 'Duplicate key name') === false) {
                throw $e;
            }
        }
    }
    echo "<p>✓ All indexes created successfully</p>";
    
    // Check if default admin user exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin_exists = $stmt->fetchColumn();
    
    if (!$admin_exists) {
        // Insert default administrator user (password: password)
        $hashed_password = password_hash('password', PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['admin', $hashed_password, 'System Administrator', 'admin@koperasi.com', 'administrator']);
        echo "<p>✓ Default administrator user created</p>";
        echo "<p><strong>Username:</strong> admin</p>";
        echo "<p><strong>Password:</strong> password</p>";
    } else {
        echo "<p>✓ Administrator user already exists</p>";
    }
    
    // Check if sample products exist
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products");
    $stmt->execute();
    $products_count = $stmt->fetchColumn();
    
    if ($products_count == 0) {
        // Insert sample products
        $sample_products = [
            ['Buku Tulis A4', 'Buku tulis ukuran A4 60 lembar', 'KP000001', 5.00, 100, 'Stationery'],
            ['Pulpen Biru', 'Pulpen biru standar', 'KP000002', 3.00, 150, 'Stationery'],
            ['Pensil 2B', 'Pensil 2B untuk ujian', 'KP000003', 2.00, 200, 'Stationery'],
            ['Penghapus', 'Penghapus putih', 'KP000004', 1.50, 100, 'Stationery'],
            ['Rautan Pensil', 'Rautan pensil manual', 'KP000005', 2.50, 80, 'Stationery'],
            ['Snack Ringan', 'Snack ringan berbagai rasa', 'KP000006', 2.00, 50, 'Food'],
            ['Minuman Botol', 'Minuman botol 500ml', 'KP000007', 3.00, 75, 'Beverage'],
            ['Tissue', 'Tissue wajah 1 pack', 'KP000008', 5.00, 60, 'Hygiene'],
            ['Masker', 'Masker sekali pakai', 'KP000009', 1.00, 200, 'Hygiene'],
            ['Hand Sanitizer', 'Hand sanitizer 100ml', 'KP000010', 8.00, 40, 'Hygiene']
        ];
        
        $sql = "INSERT INTO products (name, description, barcode, price, stock_quantity, category) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        
        foreach ($sample_products as $product) {
            $stmt->execute($product);
        }
        echo "<p>✓ Sample products inserted successfully</p>";
    } else {
        echo "<p>✓ Products already exist in database</p>";
    }
    
    // Create config file if it doesn't exist
    $config_content = '<?php
// Database configuration
define("DB_HOST", "' . $host . '");
define("DB_NAME", "' . $database_name . '");
define("DB_USER", "' . $username . '");
define("DB_PASS", "' . $password . '");

// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Function to get database connection
function getDB() {
    global $pdo;
    return $pdo;
}
?>';
    
    if (!file_exists('config/database.php')) {
        // Create config directory if it doesn't exist
        if (!is_dir('config')) {
            mkdir('config', 0755, true);
        }
        
        file_put_contents('config/database.php', $config_content);
        echo "<p>✓ Configuration file created successfully</p>";
    } else {
        echo "<p>✓ Configuration file already exists</p>";
    }
    
    echo "<h2>🎉 Database setup completed successfully!</h2>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ol>";
    echo "<li>Delete this setup file for security</li>";
    echo "<li>Go to <a href='index.php'>index.php</a> to access the system</li>";
    echo "<li>Login with username: <strong>admin</strong> and password: <strong>password</strong></li>";
    echo "<li>Change the default password after first login</li>";
    echo "</ol>";
    
    echo "<h3>System Features:</h3>";
    echo "<ul>";
    echo "<li>✅ User authentication (Administrator/Teacher/Student)</li>";
    echo "<li>✅ Product management (Add/Edit/Delete/View)</li>";
    echo "<li>✅ Barcode scanning for sales</li>";
    echo "<li>✅ Sales recording with automatic calculations</li>";
    echo "<li>✅ Financial reports (Daily/Monthly)</li>";
    echo "<li>✅ Stock management and alerts</li>";
    echo "<li>✅ Activity logging</li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>Please check your MySQL connection settings and try again.</p>";
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
    background: #f5f5f5;
}

h1 {
    color: #333;
    text-align: center;
    margin-bottom: 30px;
}

h2 {
    color: #28a745;
    text-align: center;
    margin-top: 30px;
}

p {
    background: white;
    padding: 10px;
    border-radius: 5px;
    margin: 5px 0;
    border-left: 4px solid #28a745;
}

ol, ul {
    background: white;
    padding: 20px;
    border-radius: 5px;
    margin: 10px 0;
}

li {
    margin: 5px 0;
}

a {
    color: #007bff;
    text-decoration: none;
}

a:hover {
    text-decoration: underline;
}

strong {
    color: #333;
}
</style> 