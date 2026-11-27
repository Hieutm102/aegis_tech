<?php
require_once __DIR__ . '/includes/products.php';

// Get the selected product ID from the URL.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Check whether the product exists.
if ($id === false || $id === null || !isset($products[$id])) {
    http_response_code(404);
    exit('Product not found. <a href="index.php">Return to products</a>');
}

$product = $products[$id];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($product['name']) ?> | Aegis Tech</title>

    <link rel="stylesheet" href="assets/css/css.css">
    <link rel="stylesheet" href="assets/css/product-details.css">
    <script src="assets/js/product-details.js" defer></script>
</head>

<body>

    <header class="site-header">
        <div class="header-main container">
            <a href="index.php" class="brand">
                <span class="brand-symbol">A</span>
                <span class="brand-text">
                    <strong>AEGIS TECH</strong>
                    <small>BUILD YOUR DREAM PC</small>
                </span>
            </a>

            <a href="index.php" class="back-link">← Back to Products</a>
        </div>
    </header>

    <main class="product-details container">

        <div class="product-image">
            <img
                src="<?= htmlspecialchars($product['image']) ?>"
                alt="<?= htmlspecialchars($product['name']) ?>">
        </div>

        <section class="product-information">

            <span class="product-category">
                <?= htmlspecialchars($product['category']) ?>
            </span>

            <h1><?= htmlspecialchars($product['name']) ?></h1>

            <p class="product-brand">
                Brand: <?= htmlspecialchars($product['brand']) ?>
            </p>

            <?php if (!empty($product['badge'])): ?>
                <span class="product-badge">
                    <?= htmlspecialchars($product['badge']) ?>
                </span>
            <?php endif; ?>

            <div class="detail-price">
                <strong><?= money($product['price']) ?></strong>

                <?php if ($product['old_price'] > $product['price']): ?>
                    <del><?= money($product['old_price']) ?></del>
                <?php endif; ?>
            </div>

            <p class="product-description">
                <?= nl2br(htmlspecialchars($product['description'])) ?>
            </p>

            <h2>Specifications</h2>

            <div class="specification-list">

                <?php if (!empty($product['specifications'])): ?>

                    <?php foreach ($product['specifications'] as $specName => $specValue): ?>

                        <div class="specification-item">
                            <span><?= htmlspecialchars($specName) ?></span>

                            <strong><?= htmlspecialchars($specValue) ?></strong>
                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>No specifications available for this product.</p>

                <?php endif; ?>

            </div>

            <div class="specification-list">

                <div class="specification-item">
                    <span>Processor</span>
                    <strong><?= htmlspecialchars($product['cpu']) ?></strong>
                </div>

                <div class="specification-item">
                    <span>Memory</span>
                    <strong><?= htmlspecialchars($product['ram']) ?></strong>
                </div>

                <div class="specification-item">
                    <span>Storage</span>
                    <strong><?= htmlspecialchars($product['storage']) ?></strong>
                </div>

                <div class="specification-item">
                    <span>Graphics</span>
                    <strong><?= htmlspecialchars($product['gpu']) ?></strong>
                </div>

            </div>

            <div class="purchase-section">

                <label for="quantity">Quantity</label>

                <div class="quantity-control">
                    <button type="button" id="decreaseQuantity">−</button>

                    <input
                        type="number"
                        id="quantity"
                        value="1"
                        min="1"
                        max="99">

                    <button type="button" id="increaseQuantity">+</button>
                </div>

                <button
                    type="button"
                    class="detail-add-cart"
                    id="detailAddCart">
                    Add to Cart
                </button>

            </div>

            <p id="detailMessage" class="detail-message" aria-live="polite"></p>

        </section>

    </main>

    <footer class="site-footer">
        <div class="container">
            <p>© <?= date('Y') ?> Aegis Tech. All rights reserved.</p>
        </div>
    </footer>

</body>

</html>