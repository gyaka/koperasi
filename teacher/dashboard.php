<?php
session_start();
require_once dirname(__DIR__) . '/includes/functions.php';

// Check if user is logged in and is teacher
if (!is_logged_in() || $_SESSION['user_role'] !== 'teacher') {
    header('Location: ../index.php');
    exit();
}

$pdo = getDB();

// Get teacher's purchase history
$stmt = $pdo->prepare("
    SELECT sr.*, COUNT(si.id) as item_count 
    FROM sales_records sr 
    LEFT JOIN sales_items si ON sr.id = si.sales_record_id 
    WHERE sr.cashier_id = ? 
    GROUP BY sr.id 
    ORDER BY sr.created_at DESC 
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$purchase_history = $stmt->fetchAll();

// Get available products
$stmt = $pdo->query("SELECT * FROM products WHERE status = 'active' AND stock_quantity > 0 ORDER BY name LIMIT 20");
$available_products = $stmt->fetchAll();

// Get teacher's total spending
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_spent FROM sales_records WHERE cashier_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_spent = $stmt->fetch()['total_spent'];

// Get teacher's purchase count
$stmt = $pdo->prepare("SELECT COUNT(*) as purchase_count FROM sales_records WHERE cashier_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$purchase_count = $stmt->fetch()['purchase_count'];

// Get low stock products (for teacher awareness)
$stmt = $pdo->query("SELECT * FROM products WHERE stock_quantity <= min_stock AND status = 'active' ORDER BY stock_quantity ASC LIMIT 5");
$low_stock_products = $stmt->fetchAll();

// Get today's sales summary (read-only for teachers)
$stmt = $pdo->query("SELECT COUNT(*) as today_transactions, COALESCE(SUM(total_amount), 0) as today_revenue FROM sales_records WHERE DATE(created_at) = CURDATE()");
$today_summary = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Koperasi Sekolah</title>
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
                    <li><a href="dashboard.php" class="nav-link active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="products.php" class="nav-link"><i class="fas fa-box"></i> Products</a></li>
                    <li><a href="../admin/reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
                    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">Teacher Dashboard</h1>
                <p class="page-subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
            </div>

            <!-- Teacher Statistics -->
            <div class="grid grid-4">
                <div class="stats-card">
                    <div class="stats-number"><?php echo $purchase_count; ?></div>
                    <div class="stats-label">My Purchases</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo format_currency($total_spent); ?></div>
                    <div class="stats-label">Total Spent</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo $today_summary['today_transactions']; ?></div>
                    <div class="stats-label">Today's Transactions</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo format_currency($today_summary['today_revenue']); ?></div>
                    <div class="stats-label">Today's Revenue</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Quick Actions</h2>
                </div>
                <div class="grid grid-2">
                    <a href="products.php" class="btn btn-primary">
                        <i class="fas fa-box"></i> Manage Products
                    </a>
                    <a href="../admin/reports.php" class="btn btn-info">
                        <i class="fas fa-chart-line"></i> View Reports
                    </a>
                </div>
            </div>

            <!-- Available Products and Low Stock -->
            <div class="grid grid-2">
                <!-- Available Products -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Available Products</h2>
                        <a href="products.php" class="btn btn-secondary">View All</a>
                    </div>
                    <div class="grid grid-2">
                        <?php foreach (array_slice($available_products, 0, 8) as $product): ?>
                        <div class="product-card">
                            <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                            <div class="product-price"><?php echo format_currency($product['price']); ?></div>
                            <div class="product-stock">Stock: <?php echo $product['stock_quantity']; ?></div>
                            <div class="product-category"><?php echo htmlspecialchars($product['category']); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Low Stock Alert -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Low Stock Alert</h2>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Stock</th>
                                    <th>Min Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($low_stock_products as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td>
                                        <span class="text-danger"><?php echo $product['stock_quantity']; ?></span>
                                    </td>
                                    <td><?php echo $product['min_stock']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Purchases -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Recent Purchases</h2>
                    <a href="purchases.php" class="btn btn-secondary">View All</a>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Transaction</th>
                                <th>Amount</th>
                                <th>Items</th>
                                <th>Payment Method</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($purchase_history as $purchase): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($purchase['transaction_number']); ?></td>
                                <td><?php echo format_currency($purchase['total_amount']); ?></td>
                                <td><?php echo $purchase['item_count']; ?> items</td>
                                <td><?php echo ucfirst($purchase['payment_method']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($purchase['created_at'])); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $purchase['status'] === 'completed' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($purchase['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 