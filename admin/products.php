
<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

// Create CSRF token for product actions
if (empty($_SESSION['product_csrf'])) {
    $_SESSION['product_csrf'] = bin2hex(random_bytes(32));
}

// Search and category filter
$search = trim($_GET['search'] ?? '');
$categoryId = filter_input(
    INPUT_GET,
    'category_id',
    FILTER_VALIDATE_INT
);

$categoryId = $categoryId ?: 0;

// Get categories for the filter
$categoryQuery = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     WHERE status = 'active'
     ORDER BY category_name ASC"
);

$categories = $categoryQuery->fetch_all(MYSQLI_ASSOC);

// Get products
$sql = "SELECT
            p.product_id,
            p.sku,
            p.product_name,
            p.brand,
            p.price,
            p.stock_quantity,
            p.image,
            p.status,
            c.category_name
        FROM products p
        INNER JOIN categories c
            ON p.category_id = c.category_id
        WHERE p.status <> 'deleted'
          AND (
              p.product_name LIKE CONCAT('%', ?, '%')
              OR p.brand LIKE CONCAT('%', ?, '%')
              OR p.sku LIKE CONCAT('%', ?, '%')
          )
          AND (? = 0 OR p.category_id = ?)
        ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "sssii",
    $search,
    $search,
    $search,
    $categoryId,
    $categoryId
);

$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Helper for safe HTML output
function productEscape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Product Management | Aegis Tech</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

<div class="admin-layout">

    <!-- Sidebar -->
    <aside class="admin-sidebar">

        <a href="../index.php" class="admin-brand">
            <span class="brand-icon">A</span>
            <span>Aegis <strong>Tech</strong></span>
        </a>

        <p class="sidebar-label">MAIN MENU</p>

        <nav class="sidebar-nav">

            <a href="dashboard.php" class="nav-link">
                <span>📊</span>
                Dashboard
            </a>

            <a href="users.php" class="nav-link">
                <span>👥</span>
                User Management
            </a>

            <a href="products.php" class="nav-link active">
                <span>🖥️</span>
                Product Management
            </a>

            <a href="categories.php" class="nav-link">
                <span>📁</span>
                Category Management
            </a>

            <a href="../index.php" class="nav-link">
                <span>🏠</span>
                Back to Store
            </a>

        </nav>

        <div class="sidebar-bottom">

            <div class="admin-profile">
                <div class="admin-avatar">A</div>

                <div>
                    <strong>
                        <?= productEscape($_SESSION['username'] ?? 'Admin') ?>
                    </strong>
                    <small>Administrator</small>
                </div>
            </div>

            <a href="../logout.php" class="logout-link">
                ↪ Logout
            </a>

        </div>

    </aside>

    <!-- Main Content -->
    <main class="admin-main">

        <header class="admin-header">

            <div>
                <p class="header-eyebrow">
                    AEGIS TECH / ADMINISTRATION
                </p>

                <h1>Product Management</h1>

                <p>Manage your store products and inventory.</p>
            </div>

            <a href="add-product.php" class="add-product-button">
                + Add New Product
            </a>

        </header>

        <section class="dashboard-section">

            <div class="section-heading">
                <div>
                    <h2>All Products</h2>
                    <p>View, search and manage your store products.</p>
                </div>
            </div>

            <!-- Search and Filter -->
            <form method="GET" action="products.php"
                  class="product-filter-form">

                <div class="filter-search">
                    <label for="search">Search Products</label>

                    <input
                        type="text"
                        id="search"
                        name="search"
                        placeholder="Search by name, brand or SKU..."
                        value="<?= productEscape($search) ?>"
                    >
                </div>

                <div class="filter-group">
                    <label for="category_id">Category</label>

                    <select name="category_id" id="category_id">

                        <option value="0">All Categories</option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= (int)$category['category_id'] ?>"
                                <?= $categoryId === (int)$category['category_id']
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= productEscape($category['category_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="filter-actions">

                    <button type="submit" class="filter-button">
                        Search
                    </button>

                    <a href="products.php" class="reset-filter-button">
                        Reset
                    </a>

                </div>

            </form>

            <p class="filter-result-count">
                Showing
                <strong><?= count($products) ?></strong>
                product(s).
            </p>

            <!-- Products Table -->
            <div class="table-wrapper">

                <table class="users-table products-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Brand</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!empty($products)): ?>

                            <?php foreach ($products as $product): ?>

                                <tr>

                                    <td>
                                        #<?= (int)$product['product_id'] ?>
                                    </td>

                                    <td>
                                        <div class="product-admin-cell">

                                            <?php if (!empty($product['image'])): ?>

                                                <img
                                                    src="<?= productEscape('../' . ltrim($product['image'], '/')) ?>"
                                                    alt="<?= productEscape($product['product_name']) ?>"
                                                    class="product-admin-image"
                                                >

                                            <?php else: ?>

                                                <div class="product-admin-placeholder">
                                                    🖥️
                                                </div>

                                            <?php endif; ?>

                                            <div>
                                                <strong>
                                                    <?= productEscape($product['product_name']) ?>
                                                </strong>

                                                <small>
                                                    <?= productEscape($product['sku'] ?: 'No SKU') ?>
                                                </small>
                                            </div>

                                        </div>
                                    </td>

                                    <td>
                                        <?= productEscape($product['category_name']) ?>
                                    </td>

                                    <td>
                                        <?= productEscape($product['brand']) ?>
                                    </td>

                                    <td>
                                        <?= number_format((float)$product['price'], 0, ',', '.') ?>₫
                                    </td>

                                    <td>
                                        <?= number_format((int)$product['stock_quantity']) ?>
                                    </td>

                                    <td>
                                        <span class="status-badge <?= productEscape($product['status']) ?>">
                                            <?= productEscape(ucfirst($product['status'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="product-action-buttons">

                                            <a
                                                href="edit-product.php?id=<?= (int)$product['product_id'] ?>"
                                                class="edit-user-button"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                method="POST"
                                                action="delete-product.php"
                                                onsubmit="return confirm('Are you sure you want to remove this product?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="product_id"
                                                    value="<?= (int)$product['product_id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= productEscape($_SESSION['product_csrf']) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="delete-user-button"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" class="empty-message">
                                    No products found.
                                    Try another search or add a new product.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>
