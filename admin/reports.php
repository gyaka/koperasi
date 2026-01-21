<?php
session_start();
require_once dirname(__DIR__) . '/includes/functions.php';

// Check if user is logged in and is administrator
if (!is_logged_in() || !in_array($_SESSION['user_role'], ['teacher', 'administrator'])) {
    header('Location: ../index.php');
    exit();
}

$pdo = getDB();

// Get filter parameters
$report_type = $_GET['type'] ?? 'daily';
$date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$category_filter = $_GET['category'] ?? '';
$payment_method = $_GET['payment_method'] ?? '';

// Handle export request
if (isset($_GET['export']) && $_GET['export'] === 'true') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sales_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV headers
    fputcsv($output, ['Date', 'Transaction Number', 'Cashier', 'Items', 'Total Amount', 'Payment Method', 'Payment Amount', 'Change Amount', 'Status']);
    
    // Get sales data for export
    $where_conditions = ["DATE(sr.created_at) BETWEEN ? AND ?"];
    $params = [$date_from, $date_to];
    
    if (!empty($payment_method)) {
        $where_conditions[] = "sr.payment_method = ?";
        $params[] = $payment_method;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    $sql = "
        SELECT sr.*, u.full_name as cashier_name, COUNT(si.id) as item_count
        FROM sales_records sr 
        JOIN users u ON sr.cashier_id = u.id
        LEFT JOIN sales_items si ON sr.id = si.sales_record_id
        WHERE $where_clause 
        GROUP BY sr.id 
        ORDER BY sr.created_at DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $sales_data = $stmt->fetchAll();
    
    foreach ($sales_data as $sale) {
        fputcsv($output, [
            date('Y-m-d H:i', strtotime($sale['created_at'])),
            $sale['transaction_number'],
            $sale['cashier_name'],
            $sale['item_count'],
            $sale['total_amount'],
            $sale['payment_method'],
            $sale['payment_amount'],
            $sale['change_amount'],
            $sale['status']
        ]);
    }
    
    fclose($output);
    exit();
}

// Get sales summary data
$where_conditions = ["DATE(sr.created_at) BETWEEN ? AND ?"];
$params = [$date_from, $date_to];

if (!empty($payment_method)) {
    $where_conditions[] = "sr.payment_method = ?";
    $params[] = $payment_method;
}

$where_clause = implode(' AND ', $where_conditions);

// Get daily sales summary
$sql = "
    SELECT 
        DATE(sr.created_at) as sale_date,
        COUNT(*) as total_transactions,
        SUM(sr.total_amount) as total_sales,
        SUM(sr.payment_amount) as total_payments,
        AVG(sr.total_amount) as avg_transaction
    FROM sales_records sr 
    WHERE $where_clause 
    GROUP BY DATE(sr.created_at)
    ORDER BY sale_date DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daily_sales = $stmt->fetchAll();

// Get payment method breakdown
$sql = "
    SELECT 
        payment_method,
        COUNT(*) as transaction_count,
        SUM(total_amount) as total_amount
    FROM sales_records sr 
    WHERE $where_clause 
    GROUP BY payment_method
    ORDER BY total_amount DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payment_breakdown = $stmt->fetchAll();

// Get top selling products
$sql = "
    SELECT 
        p.name as product_name,
        p.category,
        SUM(si.quantity) as total_quantity,
        SUM(si.total_price) as total_revenue,
        COUNT(DISTINCT sr.id) as transaction_count
    FROM sales_items si 
    JOIN products p ON si.product_id = p.id
    JOIN sales_records sr ON si.sales_record_id = sr.id
    WHERE $where_clause
    GROUP BY p.id, p.name, p.category
    ORDER BY total_quantity DESC
    LIMIT 10
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$top_products = $stmt->fetchAll();

// Get low stock products
$sql = "SELECT * FROM products WHERE stock_quantity <= min_stock AND status = 'active' ORDER BY stock_quantity ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$low_stock_products = $stmt->fetchAll();

// Get recent sales
$sql = "
    SELECT sr.*, u.full_name as cashier_name, COUNT(si.id) as item_count
    FROM sales_records sr 
    JOIN users u ON sr.cashier_id = u.id
    LEFT JOIN sales_items si ON sr.id = si.sales_record_id
    WHERE $where_clause 
    GROUP BY sr.id 
    ORDER BY sr.created_at DESC
    LIMIT 20
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$recent_sales = $stmt->fetchAll();

// Calculate totals
$total_revenue = 0;
$total_transactions = 0;
$avg_transaction = 0;

foreach ($daily_sales as $day) {
    $total_revenue += $day['total_sales'];
    $total_transactions += $day['total_transactions'];
}

if ($total_transactions > 0) {
    $avg_transaction = $total_revenue / $total_transactions;
}

// Get categories for filter
$sql = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Reports - Koperasi Sekolah</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .reports-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .report-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin: 20px 0;
        }
        
        .filter-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        
        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .export-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-left: 10px;
        }
        
        .export-btn:hover {
            background: #218838;
        }
        
        .low-stock-alert {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        
        .product-category {
            background: #e9ecef;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            color: #495057;
        }
    </style>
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
<?php if ($_SESSION['user_role'] === 'administrator'): ?>
    <li><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
    <li><a href="sales.php" class="nav-link"><i class="fas fa-shopping-cart"></i> Sales</a></li>
    <li><a href="reports.php" class="nav-link active"><i class="fas fa-chart-bar"></i> Reports</a></li>
    <li><a href="users.php" class="nav-link"><i class="fas fa-users"></i> Users</a></li>
    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
<?php elseif ($_SESSION['user_role'] === 'teacher'): ?>
    <li><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
    <li><a href="products.php" class="nav-link"><i class="fas fa-box"></i> Products</a></li>
    <li><a href="reports.php" class="nav-link active"><i class="fas fa-chart-bar"></i> Reports</a></li>
    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
<?php elseif ($_SESSION['user_role'] === 'student'): ?>
    <li><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
    <li><a href="sales.php" class="nav-link"><i class="fas fa-shopping-cart"></i> Sales</a></li>
    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
<?php endif; ?>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">Financial Reports</h1>
                <p class="page-subtitle">Sales analytics and financial insights</p>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-row">
                        <div class="form-group">
                            <label for="date_from">Date From</label>
                            <input type="date" name="date_from" id="date_from" value="<?php echo htmlspecialchars($date_from); ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="date_to">Date To</label>
                            <input type="date" name="date_to" id="date_to" value="<?php echo htmlspecialchars($date_to); ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="payment_method">Payment Method</label>
                            <select name="payment_method" id="payment_method" class="form-control">
                                <option value="">All Methods</option>
                                <option value="cash" <?php echo $payment_method === 'cash' ? 'selected' : ''; ?>>Cash</option>
                                <option value="card" <?php echo $payment_method === 'card' ? 'selected' : ''; ?>>Card</option>
                                <option value="transfer" <?php echo $payment_method === 'transfer' ? 'selected' : ''; ?>>Transfer</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Apply Filters
                            </button>
                            <a href="?export=true&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&payment_method=<?php echo urlencode($payment_method); ?>" class="export-btn">
                                <i class="fas fa-download"></i> Export CSV
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo format_currency($total_revenue); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo number_format($total_transactions); ?></div>
                    <div class="stat-label">Total Transactions</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo format_currency($avg_transaction); ?></div>
                    <div class="stat-label">Average Transaction</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo count($low_stock_products); ?></div>
                    <div class="stat-label">Low Stock Items</div>
                </div>
            </div>

            <!-- Charts and Reports -->
            <div class="reports-container">
                <!-- Daily Sales Chart -->
                <div class="report-card">
                    <h3><i class="fas fa-chart-line"></i> Daily Sales Trend</h3>
                    <div class="chart-container">
                        <canvas id="dailySalesChart"></canvas>
                    </div>
                </div>

                <!-- Payment Method Breakdown -->
                <div class="report-card">
                    <h3><i class="fas fa-chart-pie"></i> Payment Method Breakdown</h3>
                    <div class="chart-container">
                        <canvas id="paymentChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Top Selling Products -->
            <div class="report-card">
                <h3><i class="fas fa-trophy"></i> Top Selling Products</h3>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Quantity Sold</th>
                                <th>Revenue</th>
                                <th>Transactions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_products as $product): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                <td><span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span></td>
                                <td><?php echo number_format($product['total_quantity']); ?></td>
                                <td><?php echo format_currency($product['total_revenue']); ?></td>
                                <td><?php echo number_format($product['transaction_count']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Low Stock Alerts -->
            <?php if (!empty($low_stock_products)): ?>
            <div class="report-card">
                <h3><i class="fas fa-exclamation-triangle"></i> Low Stock Alerts</h3>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Current Stock</th>
                                <th>Minimum Stock</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($low_stock_products as $product): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span></td>
                                <td><?php echo number_format($product['stock_quantity']); ?></td>
                                <td><?php echo number_format($product['min_stock']); ?></td>
                                <td>
                                    <?php if ($product['stock_quantity'] == 0): ?>
                                        <span class="badge badge-danger">Out of Stock</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Low Stock</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent Sales -->
            <div class="report-card">
                <h3><i class="fas fa-clock"></i> Recent Sales</h3>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Transaction</th>
                                <th>Cashier</th>
                                <th>Items</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_sales as $sale): ?>
                            <tr>
                                <td><?php echo date('Y-m-d H:i', strtotime($sale['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($sale['transaction_number']); ?></td>
                                <td><?php echo htmlspecialchars($sale['cashier_name']); ?></td>
                                <td><?php echo number_format($sale['item_count']); ?></td>
                                <td><?php echo format_currency($sale['total_amount']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $sale['payment_method'] === 'cash' ? 'success' : ($sale['payment_method'] === 'card' ? 'info' : 'warning'); ?>">
                                        <?php echo ucfirst($sale['payment_method']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $sale['status'] === 'completed' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($sale['status']); ?>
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

    <script>
        // Chart.js configuration
        const dailySalesData = <?php echo json_encode($daily_sales); ?>;
        const paymentData = <?php echo json_encode($payment_breakdown); ?>;

        // Daily Sales Chart
        const dailySalesCtx = document.getElementById('dailySalesChart').getContext('2d');
        new Chart(dailySalesCtx, {
            type: 'line',
            data: {
                labels: dailySalesData.map(item => item.sale_date),
                datasets: [{
                    label: 'Daily Revenue',
                    data: dailySalesData.map(item => item.total_sales),
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'Transactions',
                    data: dailySalesData.map(item => item.total_transactions),
                    borderColor: '#764ba2',
                    backgroundColor: 'rgba(118, 75, 162, 0.1)',
                    tension: 0.4,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Revenue (MYR)'
                        }
                    },
                    y1: {
                        beginAtZero: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Transactions'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });

        // Payment Method Chart
        const paymentCtx = document.getElementById('paymentChart').getContext('2d');
        new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: paymentData.map(item => item.payment_method.charAt(0).toUpperCase() + item.payment_method.slice(1)),
                datasets: [{
                    data: paymentData.map(item => item.total_amount),
                    backgroundColor: [
                        '#28a745',
                        '#17a2b8',
                        '#ffc107'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `${label}: MYR ${value.toLocaleString('en-MY', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                })} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html> 