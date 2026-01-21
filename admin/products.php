<?php
session_start();
require_once dirname(__DIR__) . '/includes/functions.php';

// Check if user is logged in and is administrator
if (!is_logged_in() || $_SESSION['user_role'] !== 'teacher') {
    header('Location: ../index.php');
    exit();
}

$pdo = getDB();
$message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = sanitize_input($_POST['name']);
                $description = sanitize_input($_POST['description']);
                $price = floatval($_POST['price']);
                $stock_quantity = intval($_POST['stock_quantity']);
                $min_stock = intval($_POST['min_stock']);
                $category = sanitize_input($_POST['category']);
                
                // Generate barcode
                $barcode = generate_barcode(0); // Will be updated after insert
                
                $sql = "INSERT INTO products (name, description, barcode, price, stock_quantity, min_stock, category) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                
                if ($stmt->execute([$name, $description, $barcode, $price, $stock_quantity, $min_stock, $category])) {
                    $product_id = $pdo->lastInsertId();
                    // Update barcode with actual product ID
                    $actual_barcode = generate_barcode($product_id);
                    $pdo->prepare("UPDATE products SET barcode = ? WHERE id = ?")->execute([$actual_barcode, $product_id]);
                    
                    // Log stock movement
                    if ($stock_quantity > 0) {
                        $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_stock, new_stock, reference_number, notes, created_by) VALUES (?, 'in', ?, 0, ?, 'INITIAL', 'Initial stock', ?)")->execute([$product_id, $stock_quantity, $stock_quantity, $_SESSION['user_id']]);
                    }
                    
                    $message = 'Product added successfully!';
                    log_activity($_SESSION['user_id'], 'add_product', "Added product: $name");
                } else {
                    $error_message = 'Failed to add product.';
                }
                break;
                
            case 'edit':
                $id = intval($_POST['id']);
                $name = sanitize_input($_POST['name']);
                $description = sanitize_input($_POST['description']);
                $price = floatval($_POST['price']);
                $stock_quantity = intval($_POST['stock_quantity']);
                $min_stock = intval($_POST['min_stock']);
                $category = sanitize_input($_POST['category']);
                
                // Get current stock for comparison
                $stmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = ?");
                $stmt->execute([$id]);
                $current_stock = $stmt->fetch()['stock_quantity'];
                
                $sql = "UPDATE products SET name = ?, description = ?, price = ?, stock_quantity = ?, min_stock = ?, category = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                
                if ($stmt->execute([$name, $description, $price, $stock_quantity, $min_stock, $category, $id])) {
                    // Log stock movement if changed
                    if ($stock_quantity != $current_stock) {
                        $movement_type = $stock_quantity > $current_stock ? 'in' : 'out';
                        $quantity = abs($stock_quantity - $current_stock);
                        $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_stock, new_stock, reference_number, notes, created_by) VALUES (?, ?, ?, ?, ?, 'ADJUSTMENT', 'Stock adjustment', ?)")->execute([$id, $movement_type, $quantity, $current_stock, $stock_quantity, $_SESSION['user_id']]);
                    }
                    
                    $message = 'Product updated successfully!';
                    log_activity($_SESSION['user_id'], 'edit_product', "Updated product: $name");
                } else {
                    $error_message = 'Failed to update product.';
                }
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                
                // Soft delete - set status to inactive
                $sql = "UPDATE products SET status = 'inactive' WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                
                if ($stmt->execute([$id])) {
                    $message = 'Product deleted successfully!';
                    log_activity($_SESSION['user_id'], 'delete_product', "Deleted product ID: $id");
                } else {
                    $error_message = 'Failed to delete product.';
                }
                break;
        }
    }
}

// Get products
$filter = $_GET['filter'] ?? '';
$search = $_GET['search'] ?? '';

$where_conditions = ["status = 'active'"];
$params = [];

if ($filter === 'low_stock') {
    $where_conditions[] = "stock_quantity <= min_stock";
}

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR barcode LIKE ? OR category LIKE ?)";
    $search_param = "%$search%";
    $params = [$search_param, $search_param, $search_param];
}

$where_clause = implode(' AND ', $where_conditions);
$sql = "SELECT * FROM products WHERE $where_clause ORDER BY name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get product for editing
$edit_product = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([intval($_GET['id'])]);
    $edit_product = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management - Koperasi Sekolah</title>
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
                    <li><a href="products.php" class="nav-link active"><i class="fas fa-box"></i> Products</a></li>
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
                <h1 class="page-title">Product Management</h1>
                <p class="page-subtitle">Manage your cooperative products</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <!-- Search and Filter -->
            <div class="card">
                <div class="search-filter">
                    <div class="search-box">
                        <form method="GET" style="display: flex; gap: 10px;">
                            <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-primary">Search</button>
                        </form>
                    </div>
                    <a href="products.php" class="btn btn-secondary">All Products</a>
                    <a href="products.php?filter=low_stock" class="btn btn-warning">Low Stock</a>
                    <a href="products.php?action=add" class="btn btn-success">Add Product</a>
                </div>
            </div>

            <!-- Add/Edit Product Form -->
            <?php if (isset($_GET['action']) && ($_GET['action'] === 'add' || $_GET['action'] === 'edit')): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><?php echo $_GET['action'] === 'add' ? 'Add New Product' : 'Edit Product'; ?></h2>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $_GET['action']; ?>">
                    <?php if ($edit_product): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_product['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Product Name</label>
                            <input type="text" name="name" id="name" required value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="category">Category</label>
                            <input type="text" name="category" id="category" required value="<?php echo $edit_product ? htmlspecialchars($edit_product['category']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea name="description" id="description" rows="3"><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="price">Price (MYR)</label>
                            <input type="number" name="price" id="price" step="0.01" required value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="stock_quantity">Stock Quantity</label>
                            <input type="number" name="stock_quantity" id="stock_quantity" required value="<?php echo $edit_product ? $edit_product['stock_quantity'] : '0'; ?>">
                        </div>
                        <div class="form-group">
                            <label for="min_stock">Minimum Stock</label>
                            <input type="number" name="min_stock" id="min_stock" required value="<?php echo $edit_product ? $edit_product['min_stock'] : '10'; ?>">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <a href="products.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <?php echo $_GET['action'] === 'add' ? 'Add Product' : 'Update Product'; ?>
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- Products Table -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Products List</h2>
                    <span>Total: <?php echo count($products); ?> products</span>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Barcode</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['barcode']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                    <?php if ($product['description']): ?>
                                        <br><small><?php echo htmlspecialchars($product['description']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($product['category']); ?></td>
                                <td><?php echo format_currency($product['price']); ?></td>
                                <td>
                                    <span class="<?php echo $product['stock_quantity'] <= $product['min_stock'] ? 'text-danger' : ''; ?>">
                                        <?php echo $product['stock_quantity']; ?>
                                    </span>
                                    <?php if ($product['stock_quantity'] <= $product['min_stock']): ?>
                                        <br><small class="text-danger">Low Stock!</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $product['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($product['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this product?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
</body>
</html> 