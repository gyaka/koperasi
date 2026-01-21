<?php
session_start();
require_once dirname(__DIR__) . '/includes/functions.php';

// Check if user is logged in and is student
if (!is_logged_in() || $_SESSION['user_role'] !== 'student') {
    header('Location: ../index.php');
    exit();
}

$pdo = getDB();

// Get student's purchase history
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

// Get student's total spending
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_spent FROM sales_records WHERE cashier_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_spent = $stmt->fetch()['total_spent'];

// Get student's purchase count
$stmt = $pdo->prepare("SELECT COUNT(*) as purchase_count FROM sales_records WHERE cashier_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$purchase_count = $stmt->fetch()['purchase_count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Koperasi Sekolah</title>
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
                    <li><a href="../admin/sales.php" class="nav-link"><i class="fas fa-shopping-cart"></i> Sales</a></li>
                    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">Student Dashboard</h1>
                <p class="page-subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
            </div>

            <!-- Student Statistics -->
            <div class="grid grid-3">
                <div class="stats-card">
                    <div class="stats-number"><?php echo $purchase_count; ?></div>
                    <div class="stats-label">Total Purchases</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo format_currency($total_spent); ?></div>
                    <div class="stats-label">Total Sales</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo count($available_products); ?></div>
                    <div class="stats-label">Available Products</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Quick Actions</h2>
                </div>
                <div class="grid grid-1">
                    <a href="../admin/sales.php" class="btn btn-success">
                        <i class="fas fa-cash-register"></i> Go to Sales Counter
                    </a>
                </div>
            </div>

            <!-- Available Products -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Available Products</h2>
                    <a href="products.php" class="btn btn-secondary">View All</a>
                </div>
                <div class="grid grid-4">
                    <?php foreach ($available_products as $product): ?>
                    <div class="product-card">
                        <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                        <div class="product-price"><?php echo format_currency($product['price']); ?></div>
                        <div class="product-stock">Stock: <?php echo $product['stock_quantity']; ?></div>
                        <div class="product-category"><?php echo htmlspecialchars($product['category']); ?></div>
                    </div>
                    <?php endforeach; ?>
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