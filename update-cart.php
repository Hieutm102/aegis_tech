<?php

require_once __DIR__ . '/includes/products.php';
require_once __DIR__ . '/includes/cart.php';

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit;
}

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

// Validate product and cart item.
if (
    $productId === false ||
    $productId === null ||
    !isset($products[$productId]) ||
    !isset($_SESSION['cart'][$productId])
) {
    $_SESSION['cart_message'] = 'Invalid cart item.';
    header('Location: cart.php');
    exit;
}

// Update quantity with stock validation.
updateCartQuantity($productId, $quantity);

header('Location: cart.php');
exit;