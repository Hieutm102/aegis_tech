<?php
require_once __DIR__ . '/includes/products.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore gaming computers, desktop PCs, and computer systems at Aegis Tech.">

    <title>Aegis Tech | Desktop Computers</title>

    <link rel="stylesheet" href="assets/css/css.css">
    <script src="assets/js/js.js" defer></script>
</head>

<body>

    <!-- HEADER -->
    <header class="site-header">

        <div class="header-main container">

            <a href="index.php" class="brand" aria-label="Aegis Tech home">
                <span class="brand-symbol">A</span>

                <span class="brand-text">
                    <strong>AEGIS TECH</strong>
                    <small>BUILD YOUR DREAM PC</small>
                </span>
            </a>

            <!-- SEARCH -->
            <form class="search-form" id="searchForm" role="search">
                <input
                    type="search"
                    id="searchInput"
                    placeholder="Search products, brands, or categories..."
                    aria-label="Search products"
                    autocomplete="off">

                <button type="submit" aria-label="Search">⌕</button>
            </form>

            <!-- HEADER ACTIONS -->
            <div class="header-actions">


                <?php if (isLoggedIn()): ?>

                    <div class="account-menu">

                        <?php if (isAdmin()): ?>
                            <a href="admin/dashboard.php" class="header-link admin-shortcut">
                                <span>🛡️</span>
                                <span>Admin Dashboard</span>
                            </a>
                        <?php endif; ?>

                        <a href="profile.php" class="header-link">
                            <span class="action-icon">👤</span>
                            <span>
                                <?= htmlspecialchars($_SESSION['username']) ?>
                            </span>
                        </a>

                        <a href="logout.php" class="header-link">
                            Logout
                        </a>

                    </div>

                <?php else: ?>

                    <a href="login.php" class="header-link">
                        <span class="action-icon">👤</span>
                        <span>Login / Register</span>
                    </a>

                <?php endif; ?>
                <a href="cart.php" class="header-link cart-link" id="cartButton">
                    <span class="action-icon">🛒</span>
                    <span>Cart</span>
                    <span class="cart-count" id="cartCount">
                        <?= getCartCount() ?>
                    </span>
                </a>

            </div>
        </div>

        <!-- NAVIGATION -->
        <nav class="main-nav">

            <div class="container nav-inner">

                <button
                    type="button"
                    class="mobile-menu-button"
                    id="mobileMenuButton"
                    aria-label="Toggle navigation"
                    aria-expanded="false"
                    aria-controls="navLinks">

                    <span></span>
                    <span></span>
                    <span></span>

                </button>

                <div class="nav-links" id="navLinks">

                    <a href="index.php">Home</a>

                    <div class="nav-dropdown">

                        <div class="dropdown-heading">

                            <a href="#products"
                                class="active dropdown-trigger"
                                data-nav-group="desktop">
                                Desktop PC
                            </a>

                            <button
                                type="button"
                                class="dropdown-toggle"
                                aria-label="Open Desktop PC categories"
                                aria-expanded="false">

                                <span class="dropdown-arrow">⌄</span>

                            </button>

                        </div>

                        <div class="dropdown-menu">

                            <div class="dropdown-title">
                                <span>EXPLORE DESKTOP PCS</span>
                                <small>Find your perfect setup</small>
                            </div>

                            <a href="#products" data-nav-category="Gaming PC">
                                <span class="dropdown-icon">🎮</span>
                                <span>Gaming PC</span>
                                <span class="menu-arrow">›</span>
                            </a>

                            <a href="#products" data-nav-category="Office PC">
                                <span class="dropdown-icon">💻</span>
                                <span>Office PC</span>
                                <span class="menu-arrow">›</span>
                            </a>

                            <a href="#products" data-nav-category="Mini PC">
                                <span class="dropdown-icon">🖥️</span>
                                <span>Mini PC</span>
                                <span class="menu-arrow">›</span>
                            </a>

                            <a href="#products" data-nav-category="All-in-One">
                                <span class="dropdown-icon">⚡</span>
                                <span>All-in-One</span>
                                <span class="menu-arrow">›</span>
                            </a>

                        </div>

                    </div>

                    <a href="#products" data-nav-group="laptops">Laptops</a>
                    <a href="#products" data-nav-group="components">Components</a>
                    <a href="#products" data-nav-group="accessories">Accessories</a>
                    <a href="contact.php">Support</a>

                </div>

            </div>

        </nav>

    </header>


    <!-- MAIN CONTENT -->
    <main class="container">

        <!-- BREADCRUMB -->
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span>/</span>
            <span>Desktop Computers</span>
        </div>


        <!-- HERO SECTION -->
        <section class="category-hero">

            <div class="hero-content">

                <span class="eyebrow">PERFORMANCE STARTS HERE</span>

                <h1>Desktop Computers</h1>

                <p>Powerful performance. Built for your needs.</p>

                <div class="hero-tags">
                    <span>Gaming PCs</span>
                    <span>Office PCs</span>
                    <span>Custom Builds</span>
                </div>

            </div>

            <div class="hero-decoration" aria-hidden="true">
                <span class="glow glow-purple"></span>
                <span class="glow glow-cyan"></span>
                <span class="hero-letter">A</span>
            </div>

        </section>


        <!-- PRODUCT CATALOG -->
        <section class="catalog-section" id="products">

            <!-- FILTER SIDEBAR -->
            <aside class="filter-sidebar" id="filterSidebar">

                <div class="filter-heading">
                    <h2>Filters</h2>
                    <button type="button" id="clearFilters" class="text-button">
                        Clear all
                    </button>
                </div>


                <!-- BRAND FILTER -->
                <div class="filter-group">

                    <h3>Brand</h3>

                    <?php foreach (["Aegis", "ASUS", "MSI", "Dell", "HP", "Lenovo","head"] as $brand): ?>

                        <label class="filter-option">
                            <input
                                type="checkbox"
                                name="brand"
                                value="<?= htmlspecialchars($brand) ?>">

                            <span><?= htmlspecialchars($brand) ?></span>
                        </label>

                    <?php endforeach; ?>

                </div>


                <!-- PRICE FILTER -->
                <div class="filter-group">

                    <h3>Price range</h3>

                    <label class="filter-option">
                        <input type="radio" name="priceRange" value="0-10000000">
                        <span>Under 10,000,000₫</span>
                    </label>

                    <label class="filter-option">
                        <input type="radio" name="priceRange" value="10000000-20000000">
                        <span>10M – 20M₫</span>
                    </label>

                    <label class="filter-option">
                        <input type="radio" name="priceRange" value="20000000-30000000">
                        <span>20M – 30M₫</span>
                    </label>

                    <label class="filter-option">
                        <input type="radio" name="priceRange" value="30000000-999999999">
                        <span>Over 30M₫</span>
                    </label>

                </div>


                <!-- CATEGORY FILTER -->
                <div class="filter-group">

                    <h3>Category</h3>

                    <?php foreach (["Gaming PC", "Office PC", "Mini PC", "All-in-One"] as $category): ?>

                        <label class="filter-option">
                            <input
                                type="checkbox"
                                name="category"
                                value="<?= htmlspecialchars($category) ?>">

                            <span><?= htmlspecialchars($category) ?></span>
                        </label>

                    <?php endforeach; ?>

                </div>


                <!-- FEATURE FILTER -->
                <div class="filter-group">

                    <h3>Features</h3>

                    <?php foreach (["RTX graphics", "SSD storage", "RGB lighting"] as $feature): ?>

                        <label class="filter-option">
                            <input
                                type="checkbox"
                                name="feature"
                                value="<?= htmlspecialchars($feature) ?>"
                                disabled>

                            <span><?= htmlspecialchars($feature) ?></span>
                        </label>

                    <?php endforeach; ?>

                    

                </div>

            </aside>


            <!-- CATALOG CONTENT -->
            <div class="catalog-content">

                <!-- TOOLBAR -->
                <div class="catalog-toolbar">

                    <div>
                        <h2>Explore our PCs</h2>

                        <p>
                            <span id="productCount"><?= count($products) ?></span>
                            products available
                        </p>
                    </div>

                    <div class="toolbar-actions">

                        <label for="sortSelect">Sort by</label>

                        <select id="sortSelect">
                            <option value="featured">Featured</option>
                            <option value="price-low">Price: low to high</option>
                            <option value="price-high">Price: high to low</option>
                            <option value="name">Name: A to Z</option>
                        </select>

                    </div>

                </div>


                <!-- ACTIVE FILTERS -->
                <div class="active-filters" id="activeFilters"></div>


                <!-- PRODUCT GRID -->
                <div class="product-grid" id="productGrid">

                    <?php foreach ($products as $index => $product): ?>

                        <?php
                        $discount = 0;

                        if ($product["old_price"] > 0) {
                            $discount = round(
                                (($product["old_price"] - $product["price"])
                                    / $product["old_price"]) * 100
                            );
                        }
                        ?>

                        <article
                            class="product-card"
                            data-name="<?= htmlspecialchars($product["name"]) ?>"
                            data-brand="<?= htmlspecialchars($product["brand"]) ?>"
                            data-category="<?= htmlspecialchars($product["category"]) ?>"
                            data-price="<?= (int)$product["price"] ?>"
                            data-index="<?= $index ?>">

                            <!-- PRODUCT IMAGE -->
                            <div class="product-image-wrap">

                                <?php if ($product["badge"] !== ""): ?>

                                    <span class="product-badge">
                                        <?= htmlspecialchars($product["badge"]) ?>
                                    </span>

                                <?php endif; ?>

                                <button
                                    type="button"
                                    class="wishlist-button"
                                    aria-label="Add to wishlist">
                                    ♡
                                </button>

                                <img
                                    class="product-image"
                                    src="<?= htmlspecialchars($product["image"]) ?>"
                                    alt="<?= htmlspecialchars($product["name"]) ?>"
                                    loading="lazy">

                            </div>


                            <!-- PRODUCT INFORMATION -->
                            <div class="product-info">

                                <span class="product-category">
                                    <?= htmlspecialchars($product["category"]) ?>
                                </span>

                                <h3>
                                    <?= htmlspecialchars($product["name"]) ?>
                                </h3>


                                <!-- PRODUCT SPECIFICATIONS -->
                                <ul class="product-specs">

                                    <li>
                                        <?= htmlspecialchars($product["cpu"]) ?>
                                    </li>

                                    <li>
                                        <?= htmlspecialchars($product["ram"]) ?>
                                        ·
                                        <?= htmlspecialchars($product["storage"]) ?>
                                    </li>

                                    <li>
                                        <?= htmlspecialchars($product["gpu"]) ?>
                                    </li>

                                </ul>


                                <!-- PRODUCT PRICING -->
                                <div class="product-pricing">

                                    <span class="current-price">
                                        <?= money($product["price"]) ?>
                                    </span>

                                    <div class="price-details">

                                        <span class="old-price">
                                            <?= money($product["old_price"]) ?>
                                        </span>

                                        <?php if ($discount > 0): ?>

                                            <span class="discount-badge">
                                                -<?= $discount ?>%
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </div>


                                                                <!-- STOCK STATUS -->
                                <div class="stock-status">
                                    <?php if ($product['stock_quantity'] > 0): ?>
                                        <span class="stock-dot"></span>
                                        In stock
                                    <?php else: ?>
                                        <span class="stock-dot" style="background:#ef4444;"></span>
                                        Out of stock
                                    <?php endif; ?>
                                </div>


                                <!-- PRODUCT ACTIONS -->
                                <div class="product-actions">

                                    <?php if ($product['stock_quantity'] > 0): ?>
                                        <form action="add-to-cart.php" method="POST">
                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?= $index ?>">

                                            <input
                                                type="hidden"
                                                name="quantity"
                                                value="1">

                                            <input
                                                type="hidden"
                                                name="redirect"
                                                value="index.php">

                                            <button
                                                type="submit"
                                                class="button button-primary add-to-cart">

                                                <span>＋</span>
                                                Add to cart

                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="button button-primary add-to-cart" disabled style="opacity:0.5;cursor:not-allowed;">
                                            Out of Stock
                                        </button>
                                    <?php endif; ?>

                                    <a
                                        class="view-details"
                                        href="product-details.php?id=<?= $index ?>">
                                        View Details
                                    </a>

                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>


                <!-- EMPTY SEARCH RESULT -->
                <div class="empty-state" id="emptyState" hidden>

                    <span class="empty-icon">⌕</span>

                    <h3>No products found</h3>

                    <p>Try changing your search or filters.</p>

                    <button
                        type="button"
                        class="button button-primary"
                        id="resetSearch">

                        Show all products

                    </button>

                </div>

            </div>

        </section>

    </main>


    <!-- TOAST NOTIFICATION -->
    <div class="toast" id="toast" role="status" aria-live="polite"></div>


    <!-- FOOTER -->
    <footer class="site-footer" id="footer">

        <div class="container footer-inner">

            <div>

                <a href="index.php" class="brand footer-brand">

                    <span class="brand-symbol">A</span>

                    <span class="brand-text">
                        <strong>AEGIS TECH</strong>
                        <small>BUILD YOUR DREAM PC</small>
                    </span>

                </a>

                <p>Powering your next great idea.</p>

            </div>

            <p>
                © <?= date("Y") ?> Aegis Tech.
                Student project demonstration.
            </p>

        </div>

    </footer>

</body>

</html>