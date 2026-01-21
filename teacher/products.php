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
$category_filter = $_GET['category'] ?? '';

// Build query
$where_conditions = ["status = 'active'"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR description LIKE ? OR category LIKE ?)";
    $search_param = "%$search%";
    $params = [$search_param, $search_param, $search_param];
}

if (!empty($category_filter)) {
    $where_conditions[] = "category = ?";
    $params[] = $category_filter;
}

$where_clause = implode(' AND ', $where_conditions);
$sql = "SELECT * FROM products WHERE $where_clause ORDER BY name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get unique categories for filter
$stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE status = 'active' ORDER BY category");
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Koperasi Sekolah</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .product-card {
            background: white;
            border: 1px solid #e1e5e9;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }
        
        .product-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }
        
        .product-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 15px;
            line-height: 1.4;
        }
        
        .product-price {
            font-size: 1.3rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .product-stock {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 10px;
        }
        
        .product-category {
            background: #f8f9fa;
            color: #495057;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            display: inline-block;
        }
        
        .stock-status {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .stock-available {
            background: #d4edda;
            color: #155724;
        }
        
        .stock-low {
            background: #fff3cd;
            color: #856404;
        }
        
        .stock-out {
            background: #f8d7da;
            color: #721c24;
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
                    <li><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="products.php" class="nav-link active"><i class="fas fa-box"></i> Products</a></li>
                    <li><a href="../admin/reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
                    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">Available Products</h1>
                <p class="page-subtitle">Browse and view cooperative products</p>
            </div>

            <!-- Search and Filter -->
            <div class="card">
                <div class="search-filter">
                    <div class="search-box">
                        <form method="GET" style="display: flex; gap: 10px;">
                            <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                            <select name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo $category_filter === $cat['category'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['category']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary">Search</button>
                        </form>
                    </div>
                    <a href="products.php" class="btn btn-secondary">Clear Filters</a>
                </div>
            </div>

            <!-- Products Grid -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Products List</h2>
                    <span>Total: <?php echo count($products); ?> products</span>
                    <a href="../admin/products.php?action=add" class="btn btn-success" style="float: right; margin-left: 10px;">
                        <i class="fas fa-plus"></i> Add Product
                    </a>
                </div>
                
                <?php if (empty($products)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-box-open" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.5;"></i>
                    <p>No products found matching your criteria.</p>
                </div>
                <?php else: ?>
                <div class="product-grid">
                    <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                        
                        <?php if ($product['description']): ?>
                        <div class="product-description"><?php echo htmlspecialchars($product['description']); ?></div>
                        <?php endif; ?>
                        
                        <div class="product-price"><?php echo format_currency($product['price']); ?></div>
                        
                        <div class="product-stock">
                            Stock: <?php echo $product['stock_quantity']; ?>
                            <?php if ($product['stock_quantity'] <= 0): ?>
                                <span class="stock-status stock-out">Out of Stock</span>
                            <?php elseif ($product['stock_quantity'] <= $product['min_stock']): ?>
                                <span class="stock-status stock-low">Low Stock</span>
                            <?php else: ?>
                                <span class="stock-status stock-available">Available</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-category"><?php echo htmlspecialchars($product['category']); ?></div>
                        
                        <div style="margin-top: 15px; font-size: 0.8rem; color: #999;">
                            Product Code: <?php echo htmlspecialchars($product['barcode']); ?>
                        </div>
                        <div style="margin-top: 10px; display: flex; gap: 8px;">
                            <a href="../admin/products.php?action=edit&id=<?php echo $product['id']; ?>" class="btn btn-warning btn-sm">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="../admin/products.php?action=edit&id=<?php echo $product['id']; ?>#stock" class="btn btn-info btn-sm">
                                <i class="fas fa-boxes"></i> Manage Stock
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html> 