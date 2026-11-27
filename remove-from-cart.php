
<?php

require_once __DIR__ . '/includes/products.php';
require_once __DIR__ . '/includes/cart.php';

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit;
}

// Get product ID and removal quantity.
$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$removeQuantity = filter_input(INPUT_POST, 'remove_quantity', FILTER_VALIDATE_INT);

// Check product ID.
if (
    $productId === false ||
    $productId === null ||
    !isset($_SESSION['cart'][$productId])
) {
    header('Location: cart.php');
    exit;
}

// Get current quantity.
$currentQuantity = $_SESSION['cart'][$productId];

// Validate removal quantity.
if (
    $removeQuantity !== false &&
    $removeQuantity !== null &&
    $removeQuantity >= 1 &&
    $removeQuantity <= $currentQuantity
) {
    $remainingQuantity = $currentQuantity - $removeQuantity;

    if ($remainingQuantity === 0) {
        removeFromCart($productId);
    } else {
        updateCartQuantity($productId, $remainingQuantity);
    }
}

// Return to cart.
header('Location: cart.php');
exit;
