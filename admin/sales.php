<?php
session_start();
require_once dirname(__DIR__) . '/includes/functions.php';

// Check if user is logged in and is administrator
if (!is_logged_in()) {
    header('Location: ../index.php');
    exit();
}

$pdo = getDB();
$message = '';
$error_message = '';

// Handle AJAX requests
if (isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['ajax_action']) {
        case 'scan_product':
            $barcode = trim($_POST['barcode']);
            $product = get_product_by_barcode($barcode);
            
            if ($product) {
                echo json_encode([
                    'success' => true,
                    'product' => $product
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Product not found'
                ]);
            }
            exit();
            
        case 'complete_sale':
            $cart_items = json_decode($_POST['cart_items'], true);
            $total_amount = floatval($_POST['total_amount']);
            $payment_amount = floatval($_POST['payment_amount']);
            $payment_method = $_POST['payment_method'];
            $notes = $_POST['notes'] ?? '';
            
            if (empty($cart_items)) {
                echo json_encode(['success' => false, 'message' => 'Cart is empty']);
                exit();
            }
            
            try {
                $pdo->beginTransaction();
                
                // Generate transaction number
                $transaction_number = 'TRX' . date('YmdHis') . rand(100, 999);
                
                // Create sales record
                $change_amount = $payment_amount - $total_amount;
                $sql = "INSERT INTO sales_records (transaction_number, cashier_id, total_amount, payment_method, payment_amount, change_amount, notes) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$transaction_number, $_SESSION['user_id'], $total_amount, $payment_method, $payment_amount, $change_amount, $notes]);
                
                $sales_record_id = $pdo->lastInsertId();
                
                // Process cart items
                foreach ($cart_items as $item) {
                    $product_id = $item['product_id'];
                    $quantity = $item['quantity'];
                    $unit_price = $item['price'];
                    $total_price = $item['total'];
                    
                    // Insert sales item
                    $sql = "INSERT INTO sales_items (sales_record_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$sales_record_id, $product_id, $quantity, $unit_price, $total_price]);
                    
                    // Update stock
                    $sql = "UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$quantity, $product_id]);
                    
                    // Log stock movement
                    $sql = "INSERT INTO stock_movements (product_id, movement_type, quantity, previous_stock, new_stock, reference_number, notes, created_by) VALUES (?, 'out', ?, (SELECT stock_quantity + ? FROM products WHERE id = ?), (SELECT stock_quantity FROM products WHERE id = ?), ?, 'Sale transaction', ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$product_id, $quantity, $quantity, $product_id, $product_id, $transaction_number, $_SESSION['user_id']]);
                }
                
                $pdo->commit();
                
                log_activity($_SESSION['user_id'], 'complete_sale', "Completed sale: $transaction_number");
                
                echo json_encode([
                    'success' => true,
                    'transaction_number' => $transaction_number,
                    'message' => 'Sale completed successfully!'
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                echo json_encode([
                    'success' => false,
                    'message' => 'Error completing sale: ' . $e->getMessage()
                ]);
            }
            exit();
    }
}

// Get recent sales
$stmt = $pdo->query("SELECT sr.*, u.full_name as cashier_name FROM sales_records sr JOIN users u ON sr.cashier_id = u.id ORDER BY sr.created_at DESC LIMIT 20");
$recent_sales = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Management - Koperasi Sekolah</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .pos-container {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 20px;
            height: calc(100vh - 200px);
        }
        
        .product-scanner {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        
        .cart-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
        }
        
        .cart-items {
            flex: 1;
            overflow-y: auto;
            margin-bottom: 20px;
        }
        
        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #e1e5e9;
        }
        
        .cart-item-info {
            flex: 1;
        }
        
        .cart-item-name {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .cart-item-price {
            color: #666;
            font-size: 0.9rem;
        }
        
        .cart-item-quantity {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quantity-btn {
            background: #667eea;
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .cart-total {
            border-top: 2px solid #e1e5e9;
            padding-top: 20px;
            margin-top: auto;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .total-amount {
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .payment-section {
            margin-top: 20px;
        }
        
        .payment-input {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 1.1rem;
            margin-bottom: 10px;
        }
        
        .change-amount {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            color: #28a745;
        }
        
        .barcode-scanner-container {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .barcode-input {
            font-size: 1.2rem;
            padding: 15px;
            text-align: center;
            letter-spacing: 2px;
            flex: 1;
        }
        
        .scan-btn {
            padding: 15px 20px;
            white-space: nowrap;
        }
        
        .scanner-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.8);
        }
        
        .scanner-modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 20px;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            text-align: center;
        }
        
        .scanner-video {
            width: 100%;
            max-width: 400px;
            height: 300px;
            background: #000;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .scanner-controls {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }
        
        .scanned-product {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }
        
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .product-card {
            background: #f8f9fa;
            border: 1px solid #e1e5e9;
            border-radius: 8px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .product-card:hover {
            background: #667eea;
            color: white;
        }
        
        .product-card.selected {
            background: #667eea;
            color: white;
        }
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .main-content .pos-container {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 20px;
            height: calc(100vh - 200px);
        }
        @media (max-width: 1100px) {
            .main-content .pos-container {
                grid-template-columns: 1fr;
                grid-template-rows: auto auto;
                height: auto;
            }
        }
        @media (max-width: 900px) {
            .main-content {
                gap: 10px;
            }
            .main-content .pos-container {
                grid-template-columns: 1fr;
                grid-template-rows: auto auto;
                height: auto;
            }
        }
        @media (max-width: 600px) {
            .main-content {
                gap: 5px;
            }
            .main-content .pos-container {
                grid-template-columns: 1fr;
                grid-template-rows: auto auto;
                height: auto;
            }
        }
        .recent-sales-scroll {
            max-height: 300px;
            overflow-y: auto;
        }
        @media (max-width: 900px) {
            .recent-sales-scroll {
                max-height: 200px;
            }
            .table-container table {
                font-size: 0.95em;
            }
        }
        @media (max-width: 600px) {
            .recent-sales-scroll {
                max-height: 120px;
            }
            .table-container table {
                font-size: 0.85em;
            }
        }
        .card {
            margin-bottom: 0;
        }
        .main-content .card {
            margin-top: 0;
        }
        .product-grid-scroll {
            max-height: 300px;
            overflow-y: auto;
            margin-bottom: 32px !important;
        }
        @media (max-width: 900px) {
            .product-grid-scroll {
                max-height: 200px;
                margin-bottom: 20px !important;
            }
        }
        @media (max-width: 600px) {
            .product-grid-scroll {
                max-height: 120px;
                margin-bottom: 12px !important;
            }
        }
        .recent-sales-card {
            margin-top: 32px !important;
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
    <li><a href="sales.php" class="nav-link active"><i class="fas fa-shopping-cart"></i> Sales</a></li>
    <li><a href="users.php" class="nav-link"><i class="fas fa-users"></i> Users</a></li>
    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
<?php elseif ($_SESSION['user_role'] === 'teacher'): ?>
    <li><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
    <li><a href="products.php" class="nav-link"><i class="fas fa-box"></i> Products</a></li>
    <li><a href="reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
<?php elseif ($_SESSION['user_role'] === 'student'): ?>
    <li><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
    <li><a href="sales.php" class="nav-link active"><i class="fas fa-shopping-cart"></i> Sales</a></li>
    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
<?php endif; ?>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">Sales Management</h1>
                <p class="page-subtitle">Process sales transactions</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <!-- Point of Sale Interface -->
            <div class="pos-container">
                <!-- Product Scanner and Selection -->
                <div class="product-scanner">
                    <h2>Product Scanner</h2>
                    
                    <!-- Enhanced Barcode Scanner -->
                    <div class="form-group">
                        <label for="barcode">Scan Barcode or Enter Product Code</label>
                        <div class="barcode-scanner-container">
                            <input type="text" id="barcode" class="form-control barcode-input" placeholder="Scan barcode here..." autofocus>
                            <button type="button" id="scan-btn" class="btn btn-secondary scan-btn">
                                <i class="fas fa-barcode"></i> Scan
                            </button>
                        </div>
                        <small class="form-text text-muted">
                            <i class="fas fa-info-circle"></i> 
                            Press Enter after scanning or typing barcode. Use camera scanner button for mobile devices.
                        </small>
                    </div>
                    
                    <div id="scanned-product-info"></div>
                    
                    <!-- Barcode Scanner Modal -->
                    <div id="scanner-modal" class="scanner-modal">
                        <div class="scanner-modal-content">
                            <h3><i class="fas fa-camera"></i> Barcode Scanner</h3>
                            <p>Position the barcode within the camera view</p>
                            <video id="scanner-video" class="scanner-video" autoplay></video>
                            <div class="scanner-controls">
                                <button type="button" id="start-scan" class="btn btn-primary">
                                    <i class="fas fa-play"></i> Start Scanner
                                </button>
                                <button type="button" id="stop-scan" class="btn btn-secondary">
                                    <i class="fas fa-stop"></i> Stop Scanner
                                </button>
                                <button type="button" id="close-scanner" class="btn btn-danger">
                                    <i class="fas fa-times"></i> Close
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Product Selection -->
                    <h3>Quick Product Selection</h3>
                    <div class="product-grid product-grid-scroll" id="product-grid">
                        <!-- Products will be loaded here -->
                    </div>
                </div>

                <!-- Shopping Cart -->
                <div class="cart-container">
                    <h2>Shopping Cart</h2>
                    
                    <div class="cart-items" id="cart-items">
                        <!-- Cart items will be displayed here -->
                        <p style="text-align: center; color: #666; margin-top: 50px;">Cart is empty</p>
                    </div>
                    
                    <div class="cart-total">
                        <div class="total-row">
                            <span>Subtotal:</span>
                            <span id="subtotal">MYR 0.00</span>
                        </div>
                        <div class="total-row">
                            <span>Total:</span>
                            <span class="total-amount" id="total-amount">MYR 0.00</span>
                        </div>
                        
                        <div class="payment-section">
                            <div class="form-group">
                                <label for="payment-method">Payment Method</label>
                                <select id="payment-method" class="form-control">
                                    <option value="cash">Cash</option>
                                    <option value="card">Card</option>
                                    <option value="transfer">Transfer</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="payment-amount">Payment Amount</label>
                                <input type="number" id="payment-amount" class="payment-input" placeholder="Enter payment amount" step="100">
                            </div>
                            
                            <div class="change-amount" id="change-amount" style="display: none;">
                                Change: <span id="change-value">MYR 0.00</span>
                            </div>
                            
                            <div class="form-group">
                                <label for="notes">Notes</label>
                                <textarea id="notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                            </div>
                            
                            <button type="button" id="complete-sale" class="btn btn-success" style="width: 100%; margin-top: 10px;">
                                <i class="fas fa-check"></i> Complete Sale
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Sales -->
            <div class="card recent-sales-card">
                <div class="card-header">
                    <h2 class="card-title">Recent Sales</h2>
                </div>
                <div class="table-container recent-sales-scroll" style="max-height: 300px; overflow-y: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Transaction</th>
                                <th>Cashier</th>
                                <th>Amount</th>
                                <th>Payment Method</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (
                                $recent_sales as $sale): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($sale['transaction_number']); ?></td>
                                <td><?php echo htmlspecialchars($sale['cashier_name']); ?></td>
                                <td><?php echo format_currency($sale['total_amount']); ?></td>
                                <td><?php echo ucfirst($sale['payment_method']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?></td>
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

    <script src="../assets/js/barcode-scanner.js"></script>
    <script>
        // Global variables
        let cart = [];
        let products = [];
        let barcodeScanner = null;
        let barcodeInput = null;

        // Load products for quick selection
        function loadProducts() {
            fetch('../api/products.php')
                .then(response => response.json())
                .then(data => {
                    products = data;
                    displayProducts();
                })
                .catch(error => console.error('Error loading products:', error));
        }

        // Display products in grid
        function displayProducts() {
            const grid = document.getElementById('product-grid');
            grid.innerHTML = '';
            let highPriceWarning = false;
            
            products.forEach(product => {
                // Show warning if price is suspiciously high
                if (product.price > 1000) highPriceWarning = true;
                const card = document.createElement('div');
                card.className = 'product-card';
                card.innerHTML = `
                    <div class="product-name">${product.name}</div>
                    <div class="product-price">${formatCurrency(product.price)}</div>
                    <div class="product-stock">Stock: ${product.stock_quantity}</div>
                `;
                card.onclick = () => addToCart(product);
                grid.appendChild(card);
            });
            // Show warning if needed
            if (highPriceWarning) {
                const warning = document.createElement('div');
                warning.style = 'color: #b22222; background: #fff3cd; border: 1px solid #ffeeba; padding: 10px; border-radius: 6px; margin-bottom: 10px;';
                warning.innerHTML = '<b>⚠️ Warning:</b> Some product prices are above MYR 1,000.00.<br>These may be old Rupiah values. Please update your product prices in the <a href="products.php">Product Management</a> page.';
                grid.parentNode.insertBefore(warning, grid);
            }
        }

        // Add product to cart
        function addToCart(product) {
            const existingItem = cart.find(item => item.product_id === product.id);
            
            if (existingItem) {
                existingItem.quantity++;
                existingItem.total = existingItem.quantity * existingItem.price;
            } else {
                cart.push({
                    product_id: product.id,
                    name: product.name,
                    price: product.price,
                    quantity: 1,
                    total: product.price
                });
            }
            
            updateCartDisplay();
            updateTotal();
        }

        // Update cart display
        function updateCartDisplay() {
            const cartContainer = document.getElementById('cart-items');
            
            if (cart.length === 0) {
                cartContainer.innerHTML = '<p style="text-align: center; color: #666; margin-top: 50px;">Cart is empty</p>';
                return;
            }
            
            cartContainer.innerHTML = cart.map((item, index) => `
                <div class="cart-item">
                    <div class="cart-item-info">
                        <div class="cart-item-name">${item.name}</div>
                        <div class="cart-item-price">${formatCurrency(item.price)} x ${item.quantity}</div>
                    </div>
                    <div class="cart-item-quantity">
                        <button class="quantity-btn" onclick="updateQuantity(${index}, -1)">-</button>
                        <span>${item.quantity}</span>
                        <button class="quantity-btn" onclick="updateQuantity(${index}, 1)">+</button>
                        <button class="quantity-btn" onclick="removeItem(${index})" style="background: #dc3545;">×</button>
                    </div>
                </div>
            `).join('');
        }

        // Update item quantity
        function updateQuantity(index, change) {
            const item = cart[index];
            const newQuantity = item.quantity + change;
            
            if (newQuantity <= 0) {
                removeItem(index);
            } else {
                item.quantity = newQuantity;
                item.total = item.quantity * item.price;
                updateCartDisplay();
                updateTotal();
            }
        }

        // Remove item from cart
        function removeItem(index) {
            cart.splice(index, 1);
            updateCartDisplay();
            updateTotal();
        }

        // Update total
        function updateTotal() {
            const total = cart.reduce((sum, item) => sum + item.total, 0);
            document.getElementById('subtotal').textContent = formatCurrency(total);
            document.getElementById('total-amount').textContent = formatCurrency(total);
            
            // Update change amount
            const paymentAmount = parseFloat(document.getElementById('payment-amount').value) || 0;
            const change = paymentAmount - total;
            
            if (change >= 0) {
                document.getElementById('change-value').textContent = formatCurrency(change);
                document.getElementById('change-amount').style.display = 'block';
            } else {
                document.getElementById('change-amount').style.display = 'none';
            }
        }

        // Format currency
        function formatCurrency(amount) {
            return 'MYR ' + new Intl.NumberFormat('en-MY', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(amount);
        }

        // Enhanced barcode scanning with QuaggaJS
        function initBarcodeScanner() {
            const barcodeInputElement = document.getElementById('barcode');
            const videoElement = document.getElementById('scanner-video');
            const scannerContainer = document.getElementById('scanner-modal');

            // Initialize barcode input with autocomplete
            barcodeInput = new BarcodeInput(barcodeInputElement, function(barcode) {
                scanProduct(barcode);
            });

            // Initialize barcode scanner
            barcodeScanner = new BarcodeScanner();
            barcodeScanner.init(videoElement, scannerContainer, function(barcode) {
                scanProduct(barcode);
                document.getElementById('scanner-modal').style.display = 'none';
            });
        }

        // Handle scan button click
        document.getElementById('scan-btn').addEventListener('click', function() {
            if (BarcodeScanner.isSupported()) {
                document.getElementById('scanner-modal').style.display = 'block';
                barcodeScanner.start();
            } else {
                alert('Camera access not supported in this browser. Please enter barcode manually.');
            }
        });

        // Close scanner modal
        document.getElementById('close-scanner').addEventListener('click', function() {
            barcodeScanner.stop();
            document.getElementById('scanner-modal').style.display = 'none';
        });

        // Stop scanner button
        document.getElementById('stop-scan').addEventListener('click', function() {
            barcodeScanner.stop();
        });

        // Scan product
        function scanProduct(barcode) {
            fetch('sales.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_action=scan_product&barcode=${encodeURIComponent(barcode)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addToCart(data.product);
                    showScannedProduct(data.product);
                } else {
                    alert('Product not found: ' + barcode);
                }
            })
            .catch(error => {
                console.error('Error scanning product:', error);
                alert('Error scanning product');
            });
        }

        // Show scanned product info
        function showScannedProduct(product) {
            const container = document.getElementById('scanned-product-info');
            container.innerHTML = `
                <div class="scanned-product">
                    <strong>${product.name}</strong><br>
                    ${formatCurrency(product.price)} - Stock: ${product.stock_quantity}
                </div>
            `;
            
            setTimeout(() => {
                container.innerHTML = '';
            }, 3000);
        }

        // Handle payment amount changes
        document.getElementById('payment-amount').addEventListener('input', updateTotal);

        // Complete sale
        document.getElementById('complete-sale').addEventListener('click', function() {
            if (cart.length === 0) {
                alert('Cart is empty');
                return;
            }
            
            const total = cart.reduce((sum, item) => sum + item.total, 0);
            const paymentAmount = parseFloat(document.getElementById('payment-amount').value) || 0;
            const paymentMethod = document.getElementById('payment-method').value;
            const notes = document.getElementById('notes').value;
            
            if (paymentAmount < total) {
                alert('Payment amount is insufficient');
                return;
            }
            
            if (confirm('Complete this sale?')) {
                fetch('sales.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `ajax_action=complete_sale&cart_items=${encodeURIComponent(JSON.stringify(cart))}&total_amount=${total}&payment_amount=${paymentAmount}&payment_method=${paymentMethod}&notes=${encodeURIComponent(notes)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Sale completed! Transaction: ${data.transaction_number}`);
                        cart = [];
                        updateCartDisplay();
                        updateTotal();
                        document.getElementById('payment-amount').value = '';
                        document.getElementById('notes').value = '';
                        location.reload(); // Refresh to show new sale
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error completing sale:', error);
                    alert('Error completing sale');
                });
            }
        });

        // Load products on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadProducts();
            initBarcodeScanner();
        });
    </script>
</body>
</html> 