<?php
session_start();
require_once dirname(__DIR__) . '/includes/functions.php';

// Check if user is logged in and is teacher
if (!is_logged_in() || $_SESSION['user_role'] !== 'teacher') {
    header('Location: ../index.php');
    exit();
}

$pdo = getDB();

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query for purchase history
$where_conditions = ["sr.cashier_id = ?"];
$params = [$_SESSION['user_id']];

if (!empty($search)) {
    $where_conditions[] = "(sr.transaction_number LIKE ? OR sr.notes LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(sr.created_at) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(sr.created_at) <= ?";
    $params[] = $date_to;
}

$where_clause = implode(' AND ', $where_conditions);
$sql = "
    SELECT sr.*, COUNT(si.id) as item_count 
    FROM sales_records sr 
    LEFT JOIN sales_items si ON sr.id = si.sales_record_id 
    WHERE $where_clause 
    GROUP BY sr.id 
    ORDER BY sr.created_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$purchases = $stmt->fetchAll();

// Get purchase details for modal
$purchase_details = null;
if (isset($_GET['view']) && !empty($_GET['view'])) {
    $transaction_id = intval($_GET['view']);
    $stmt = $pdo->prepare("
        SELECT si.*, p.name as product_name, p.barcode 
        FROM sales_items si 
        JOIN products p ON si.product_id = p.id 
        WHERE si.sales_record_id = ?
    ");
    $stmt->execute([$transaction_id]);
    $purchase_details = $stmt->fetchAll();
}

// Calculate totals
$total_spent = 0;
$total_transactions = count($purchases);
foreach ($purchases as $purchase) {
    $total_spent += $purchase['total_amount'];
}

// Get payment method breakdown
$payment_methods = [];
foreach ($purchases as $purchase) {
    $method = $purchase['payment_method'];
    if (!isset($payment_methods[$method])) {
        $payment_methods[$method] = ['count' => 0, 'total' => 0];
    }
    $payment_methods[$method]['count']++;
    $payment_methods[$method]['total'] += $purchase['total_amount'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Purchases - Koperasi Sekolah</title>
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
                    <li><a href="products.php" class="nav-link"><i class="fas fa-box"></i> Products</a></li>
                    <li><a href="purchases.php" class="nav-link active"><i class="fas fa-shopping-bag"></i> My Purchases</a></li>
                    <li><a href="reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
                    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">My Purchase History</h1>
                <p class="page-subtitle">View your transaction history and details</p>
            </div>

            <!-- Purchase Summary -->
            <div class="grid grid-4">
                <div class="stats-card">
                    <div class="stats-number"><?php echo $total_transactions; ?></div>
                    <div class="stats-label">Total Transactions</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo format_currency($total_spent); ?></div>
                    <div class="stats-label">Total Spent</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo $total_transactions > 0 ? format_currency($total_spent / $total_transactions) : 'MYR 0.00'; ?></div>
                    <div class="stats-label">Average Transaction</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo count($payment_methods); ?></div>
                    <div class="stats-label">Payment Methods Used</div>
                </div>
            </div>

            <!-- Payment Method Breakdown -->
            <?php if (!empty($payment_methods)): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Payment Method Breakdown</h2>
                </div>
                <div class="grid grid-3">
                    <?php foreach ($payment_methods as $method => $data): ?>
                    <div class="stats-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <div class="stats-number"><?php echo format_currency($data['total']); ?></div>
                        <div class="stats-label"><?php echo ucfirst($method); ?> (<?php echo $data['count']; ?> transactions)</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Search and Filter -->
            <div class="card">
                <div class="search-filter">
                    <div class="search-box">
                        <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <input type="text" name="search" placeholder="Search transactions..." value="<?php echo htmlspecialchars($search); ?>">
                            <input type="date" name="date_from" placeholder="From Date" value="<?php echo htmlspecialchars($date_from); ?>">
                            <input type="date" name="date_to" placeholder="To Date" value="<?php echo htmlspecialchars($date_to); ?>">
                            <button type="submit" class="btn btn-primary">Search</button>
                        </form>
                    </div>
                    <a href="purchases.php" class="btn btn-secondary">Clear Filters</a>
                </div>
            </div>

            <!-- Purchases Table -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Purchase History</h2>
                    <span>Total: <?php echo count($purchases); ?> transactions</span>
                </div>
                
                <?php if (empty($purchases)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-shopping-bag" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.5;"></i>
                    <p>No purchase history found.</p>
                </div>
                <?php else: ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Transaction</th>
                                <th>Date & Time</th>
                                <th>Amount</th>
                                <th>Items</th>
                                <th>Payment Method</th>
                                <th>Payment Amount</th>
                                <th>Change</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($purchases as $purchase): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($purchase['transaction_number']); ?></strong>
                                    <?php if ($purchase['notes']): ?>
                                        <br><small><?php echo htmlspecialchars($purchase['notes']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($purchase['created_at'])); ?></td>
                                <td>
                                    <strong><?php echo format_currency($purchase['total_amount']); ?></strong>
                                </td>
                                <td><?php echo $purchase['item_count']; ?> items</td>
                                <td>
                                    <span class="badge badge-<?php echo $purchase['payment_method'] === 'cash' ? 'success' : ($purchase['payment_method'] === 'card' ? 'primary' : 'warning'); ?>">
                                        <?php echo ucfirst($purchase['payment_method']); ?>
                                    </span>
                                </td>
                                <td><?php echo format_currency($purchase['payment_amount']); ?></td>
                                <td>
                                    <?php if ($purchase['change_amount'] > 0): ?>
                                        <span class="text-success"><?php echo format_currency($purchase['change_amount']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $purchase['status'] === 'completed' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($purchase['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <button onclick="viewDetails(<?php echo $purchase['id']; ?>)" class="btn btn-info btn-sm">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Purchase Details Modal -->
    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Purchase Details</h3>
                <button class="modal-close" onclick="closeDetailsModal()">&times;</button>
            </div>
            <div id="purchaseDetails">
                <!-- Details will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        function viewDetails(purchaseId) {
            // Show loading
            document.getElementById('purchaseDetails').innerHTML = '<p>Loading...</p>';
            document.getElementById('detailsModal').classList.add('show');
            
            // Fetch purchase details
            fetch(`purchases.php?view=${purchaseId}`)
                .then(response => response.text())
                .then(html => {
                    // Extract the table from the response
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const detailsTable = doc.querySelector('.purchase-details-table');
                    
                    if (detailsTable) {
                        document.getElementById('purchaseDetails').innerHTML = detailsTable.outerHTML;
                    } else {
                        document.getElementById('purchaseDetails').innerHTML = '<p>No details available.</p>';
                    }
                })
                .catch(error => {
                    document.getElementById('purchaseDetails').innerHTML = '<p>Error loading details.</p>';
                });
        }
        
        function closeDetailsModal() {
            document.getElementById('detailsModal').classList.remove('show');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('detailsModal');
            if (event.target === modal) {
                closeDetailsModal();
            }
        }
    </script>

    <?php if ($purchase_details): ?>
    <div class="purchase-details-table" style="display: none;">
        <table class="table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Barcode</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($purchase_details as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo htmlspecialchars($item['barcode']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo format_currency($item['unit_price']); ?></td>
                    <td><?php echo format_currency($item['total_price']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</body>
</html> 