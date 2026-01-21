<?php
// Database configuration for cPanel
// INSTRUCTIONS FOR cPANEL DEPLOYMENT:
// 1. In cPanel, go to MySQL Databases
// 2. Create a new database (e.g., username_koperasi)
// 3. Create a new MySQL user
// 4. Add the user to the database with ALL PRIVILEGES
// 5. Update the values below with your cPanel credentials

define('DB_HOST', 'localhost'); // Usually 'localhost' on cPanel
define('DB_NAME', 'your_cpanel_username_koperasi_sekolah'); // Format: cpanelusername_dbname
define('DB_USER', 'your_cpanel_username_dbuser'); // Format: cpanelusername_user
define('DB_PASS', 'your_database_password'); // The password you set for the MySQL user

// Enable error display for debugging (DISABLE in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    // Log error to file
    error_log("Database Connection Error: " . $e->getMessage());
    
    // Display user-friendly error
    die("
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; border: 2px solid #d00; border-radius: 5px; background: #fee;'>
        <h2 style='color: #d00;'>Database Connection Error</h2>
        <p><strong>Please check:</strong></p>
        <ol>
            <li>Database credentials in config/database.php</li>
            <li>Database exists in cPanel MySQL Databases</li>
            <li>Database user has been added to the database</li>
            <li>Database has been imported (use database/schema.sql)</li>
        </ol>
        <p><strong>Error Details:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
    </div>
    ");
}

// Function to get database connection
function getDB() {
    global $pdo;
    return $pdo;
}
?>
