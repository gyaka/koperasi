<?php
header('Content-Type: application/json');
require_once '../includes/functions.php';

// Get all active products
$products = get_all_products();

echo json_encode($products);
?> 