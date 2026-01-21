<?php
session_start();
require_once dirname(__DIR__) . '/includes/functions.php';

// Check if user is logged in and is administrator
if (!is_logged_in() || $_SESSION['user_role'] !== 'administrator') {
    header('Location: ../index.php');
    exit();
}

$pdo = getDB();

// Get statistics
$stats = [];

// Total products
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
$stats['total_products'] = $stmt->fetch()['count'];

// Low stock products
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE stock_quantity <= min_stock AND status = 'active'");
$stats['low_stock_products'] = $stmt->fetch()['count'];

// Today's sales
$stmt = $pdo->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales_records WHERE DATE(created_at) = CURDATE()");
$today_sales = $stmt->fetch();
$stats['today_transactions'] = $today_sales['count'];
$stats['today_revenue'] = $today_sales['total'];

// This month's sales
$stmt = $pdo->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales_records WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
$month_sales = $stmt->fetch();
$stats['month_transactions'] = $month_sales['count'];
$stats['month_revenue'] = $month_sales['total'];

// Recent sales
$stmt = $pdo->query("SELECT sr.*, u.full_name as cashier_name FROM sales_records sr JOIN users u ON sr.cashier_id = u.id ORDER BY sr.created_at DESC LIMIT 10");
$recent_sales = $stmt->fetchAll();

// Low stock products
$stmt = $pdo->query("SELECT * FROM products WHERE stock_quantity <= min_stock AND status = 'active' ORDER BY stock_quantity ASC LIMIT 10");
$low_stock_products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Koperasi Sekolah</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <!-- Navigation -->
        <nav class="navbar">
            <div class="navbar-content">
                <a href="dashboard.php" class="navbar-brand">
                    <i class="fas fa-store"></i>
                    Koperasi Sekolah
                </a>
                <ul class="navbar-nav">
                    <li><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="sales.php" class="nav-link"><i class="fas fa-shopping-cart"></i> Sales</a></li>
                    <li><a href="reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
                    <li><a href="users.php" class="nav-link"><i class="fas fa-users"></i> Users</a></li>
                    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">Administrator Dashboard</h1>
                <p class="page-subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-4">
                <div class="stats-card">
                    <div class="stats-number"><?php echo $stats['total_products']; ?></div>
                    <div class="stats-label">Total Products</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo $stats['low_stock_products']; ?></div>
                    <div class="stats-label">Low Stock Items</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo $stats['today_transactions']; ?></div>
                    <div class="stats-label">Today's Transactions</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo format_currency($stats['today_revenue']); ?></div>
                    <div class="stats-label">Today's Revenue</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Quick Actions</h2>
                </div>
                <div class="grid grid-3">
                    <a href="users.php?action=add" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Add User
                    </a>
                    <a href="sales.php?action=new" class="btn btn-success">
                        <i class="fas fa-cash-register"></i> New Sale
                    </a>
                    <a href="reports.php" class="btn btn-secondary">
                        <i class="fas fa-file-alt"></i> View Reports
                    </a>
                </div>
            </div>

            <!-- Recent Sales and Low Stock -->
            <div class="grid grid-2">
                <!-- Recent Sales -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Recent Sales</h2>
                        <a href="sales.php" class="btn btn-secondary">View All</a>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Transaction</th>
                                    <th>Cashier</th>
                                    <th>Amount</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_sales as $sale): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($sale['transaction_number']); ?></td>
                                    <td><?php echo htmlspecialchars($sale['cashier_name']); ?></td>
                                    <td><?php echo format_currency($sale['total_amount']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Low Stock Products -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Low Stock Products</h2>
                        <a href="products.php?filter=low_stock" class="btn btn-warning">View All</a>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Stock</th>
                                    <th>Min Stock</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($low_stock_products as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo $product['stock_quantity']; ?></td>
                                    <td><?php echo $product['min_stock']; ?></td>
                                    <td>
                                        <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Monthly Summary -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">This Month Summary</h2>
                </div>
                <div class="grid grid-2">
                    <div class="stats-card">
                        <div class="stats-number"><?php echo $stats['month_transactions']; ?></div>
                        <div class="stats-label">Total Transactions</div>
                    </div>
                    <div class="stats-card">
                        <div class="stats-number"><?php echo format_currency($stats['month_revenue']); ?></div>
                        <div class="stats-label">Total Revenue</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
</body>
</html> 