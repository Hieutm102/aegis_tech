<?php

// Start the session if it has not already started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Create an empty cart if one does not exist.
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/*
|--------------------------------------------------------------------------
| Get available product stock
|--------------------------------------------------------------------------
*/

function getProductStock($productId)
{
    global $products;

    if (!isset($products[$productId])) {
        return 0;
    }

    return max(0, (int)($products[$productId]['stock_quantity'] ?? 0));
}

/*
|--------------------------------------------------------------------------
| Add product to cart
|--------------------------------------------------------------------------
*/

function addToCart($productId, $quantity = 1)
{
    global $products;

    $productId = (int)$productId;
    $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

    // Check whether the product exists.
    if (!isset($products[$productId])) {
        $_SESSION['cart_message'] = 'This product is unavailable.';
        return false;
    }

    // Reject invalid quantities.
    if ($quantity === false || $quantity < 1) {
        $_SESSION['cart_message'] = 'Please enter a valid quantity.';
        return false;
    }

    $stock = getProductStock($productId);

    // Reject products with no stock.
    if ($stock < 1) {
        $_SESSION['cart_message'] = 'This product is currently out of stock.';
        return false;
    }

    // Get the current cart quantity.
    $currentQuantity = (int)($_SESSION['cart'][$productId] ?? 0);

    $newQuantity = $currentQuantity + $quantity;

    // Do not allow the cart quantity to exceed available stock.
    if ($newQuantity > $stock) {
        $_SESSION['cart_message'] =
            "Only {$stock} unit(s) are available. You already have {$currentQuantity} in your cart.";
        return false;
    }

    $_SESSION['cart'][$productId] = $newQuantity;

    $_SESSION['cart_message'] = 'Product added to your cart successfully.';

    return true;
}

/*
|--------------------------------------------------------------------------
| Count all products in cart
|--------------------------------------------------------------------------
*/

function getCartCount()
{
    return array_sum($_SESSION['cart'] ?? []);
}

/*
|--------------------------------------------------------------------------
| Calculate cart subtotal
|--------------------------------------------------------------------------
*/

function getCartTotal()
{
    global $products;

    $total = 0;

    foreach ($_SESSION['cart'] ?? [] as $id => $quantity) {
        if (isset($products[$id])) {
            $total += $products[$id]['price'] * (int)$quantity;
        }
    }

    return $total;
}

/*
|--------------------------------------------------------------------------
| Remove product from cart
|--------------------------------------------------------------------------
*/

function removeFromCart($productId)
{
    unset($_SESSION['cart'][$productId]);
}

/*
|--------------------------------------------------------------------------
| Update product quantity
|--------------------------------------------------------------------------
*/

function updateCartQuantity($productId, $quantity)
{
    global $products;

    $productId = (int)$productId;
    $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

    // Check whether the product exists in the cart.
    if (
        !isset($products[$productId]) ||
        !isset($_SESSION['cart'][$productId])
    ) {
        $_SESSION['cart_message'] = 'This cart item could not be found.';
        return false;
    }

    // Reject invalid quantities.
    if ($quantity === false || $quantity < 1) {
        $_SESSION['cart_message'] = 'Please enter a valid quantity.';
        return false;
    }

    $stock = getProductStock($productId);

    // Check stock before updating the cart.
    if ($quantity > $stock) {
        $_SESSION['cart_message'] =
            "Only {$stock} unit(s) are available. Please reduce the quantity.";
        return false;
    }

    $_SESSION['cart'][$productId] = $quantity;

    $_SESSION['cart_message'] = 'Cart quantity updated successfully.';

    return true;
}

?>