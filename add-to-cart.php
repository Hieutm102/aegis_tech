<?php

require_once __DIR__ . '/includes/products.php';
require_once __DIR__ . '/includes/cart.php';

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Get submitted values.
$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

// Validate product ID.
if (
    $productId === false ||
    $productId === null ||
    !isset($products[$productId])
) {
    $_SESSION['cart_message'] = 'Invalid product.';
    header('Location: index.php');
    exit;
}

// Do not silently change invalid quantities to 1.
if ($quantity === false || $quantity === null || $quantity < 1) {
    $_SESSION['cart_message'] = 'Please enter a valid quantity.';
} else {
    addToCart($productId, $quantity);
}

// Validate redirect destination.
$redirect = $_POST['redirect'] ?? 'index.php';

$allowedPages = ['index.php', 'product-details.php'];

if (!in_array($redirect, $allowedPages, true)) {
    $redirect = 'index.php';
}

if ($redirect === 'product-details.php') {
    header('Location: product-details.php?id=' . $productId);
} else {
    header('Location: index.php');
}

exit;