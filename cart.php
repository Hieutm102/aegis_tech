<?php

require_once __DIR__ . '/includes/products.php';
require_once __DIR__ . '/includes/cart.php';

// Calculate the cart subtotal.
$subtotal = getCartTotal();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Shopping Cart | Aegis Tech</title>

    <link rel="stylesheet" href="assets/css/css.css">
    <link rel="stylesheet" href="assets/css/cart.css">
</head>

<body>

    <!-- HEADER -->
    <header class="site-header">
        <div class="header-main container">

            <a href="index.php" class="brand">
                <span class="brand-symbol">A</span>

                <span class="brand-text">
                    <strong>AEGIS TECH</strong>
                    <small>BUILD YOUR DREAM PC</small>
                </span>
            </a>

            <a href="index.php" class="back-link">
                ← Continue Shopping
            </a>

        </div>
    </header>


    <!-- SHOPPING CART -->
    <main class="container cart-page">
        <?php if (!empty($_SESSION['cart_message'])): ?>

            <div class="cart-message">
                <?= htmlspecialchars($_SESSION['cart_message']) ?>
            </div>

            <?php unset($_SESSION['cart_message']); ?>

        <?php endif; ?>
        <div class="cart-heading">
            <h1>Shopping Cart</h1>

            <p>
                You have <?= getCartCount() ?> item(s) in your cart.
            </p>
        </div>


        <?php if (empty($_SESSION['cart'])): ?>

            <!-- EMPTY CART -->
            <section class="empty-cart">

                <div class="empty-cart-icon">🛒</div>

                <h2>Your cart is empty</h2>

                <p>
                    You haven't added any products to your cart yet.
                </p>

                <a href="index.php" class="continue-button">
                    Explore Products
                </a>

            </section>


        <?php else: ?>

            <div class="cart-layout">

                <!-- CART PRODUCTS -->
                <section class="cart-products">

                    <?php foreach ($_SESSION['cart'] as $id => $quantity): ?>

                        <?php if (isset($products[$id])): ?>

                            <?php $product = $products[$id]; ?>

                            <article class="cart-item">

                                <div class="cart-item-image">
                                    <img
                                        src="<?= htmlspecialchars($product['image']) ?>"
                                        alt="<?= htmlspecialchars($product['name']) ?>">
                                </div>

                                <div class="cart-item-info">

                                    <span class="cart-category">
                                        <?= htmlspecialchars($product['category']) ?>
                                    </span>

                                    <h3>
                                        <?= htmlspecialchars($product['name']) ?>
                                    </h3>

                                    <p>
                                        Brand:
                                        <?= htmlspecialchars($product['brand']) ?>
                                    </p>

                                    <strong class="cart-item-price">
                                        <?= money($product['price']) ?>
                                    </strong>

                                    <form action="update-cart.php" method="POST" class="quantity-form">

                                        <input
                                            type="hidden"
                                            name="product_id"
                                            value="<?= (int)$id ?>">

                                        <label for="quantity-<?= (int)$id ?>">
                                            Quantity:
                                        </label>

                                        <input
                                            type="number"
                                            id="quantity-<?= (int)$id ?>"
                                            name="quantity"
                                            value="<?= (int)$quantity ?>"
                                            min="1"
                                            max="99"
                                            required>

                                        <button type="submit">
                                            Update
                                        </button>

                                    </form>
                                    <form action="remove-from-cart.php" method="POST" class="remove-form">

                                        <input
                                            type="hidden"
                                            name="product_id"
                                            value="<?= (int)$id ?>">

                                        <label for="remove-<?= (int)$id ?>">
                                            Remove quantity:
                                        </label>

                                        <input
                                            type="number"
                                            id="remove-<?= (int)$id ?>"
                                            name="remove_quantity"
                                            value="1"
                                            min="1"
                                            max="<?= (int)$quantity ?>"
                                            required>

                                        <button type="submit" class="remove-button">
                                            Remove Selected
                                        </button>

                                    </form>
                                </div>

                                <div class="cart-item-total">

                                    <span>Item total</span>

                                    <strong>
                                        <?= money($product['price'] * $quantity) ?>
                                    </strong>

                                </div>

                            </article>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </section>


                <!-- ORDER SUMMARY -->
                <aside class="cart-summary">

                    <h2>Order Summary</h2>

                    <div class="summary-row">
                        <span>Total items</span>
                        <strong><?= getCartCount() ?></strong>
                    </div>

                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong><?= money($subtotal) ?></strong>
                    </div>

                    <div class="summary-row">
                        <span>Shipping</span>
                        <strong>Calculated later</strong>
                    </div>

                    <div class="summary-divider"></div>

                    <div class="summary-total">
                        <span>Subtotal</span>
                        <strong><?= money($subtotal) ?></strong>
                    </div>

                    <a href="checkout.php" class="checkout-button">
                        Proceed to Checkout
                    </a>

                    <a href="index.php" class="continue-shopping">
                        Continue Shopping
                    </a>

                </aside>

            </div>

        <?php endif; ?>

    </main>


    <!-- FOOTER -->
    <footer class="site-footer">
        <div class="container">
            <p>
                © <?= date('Y') ?> Aegis Tech.
                Student project demonstration.
            </p>
        </div>
    </footer>

</body>

</html>