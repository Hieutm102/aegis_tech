<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['product_csrf'])) {
    $_SESSION['product_csrf'] = bin2hex(random_bytes(32));
}

function addProductEscape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$errors = [];
$success = '';

$productName = '';
$sku = '';
$brand = '';
$description = '';
$price = '';
$originalPrice = '';
$stockQuantity = '0';
$warranty = '';
$status = 'active';
$categoryId = '';

$categories = [];

$categoryResult = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     WHERE status = 'active'
     ORDER BY category_name ASC"
);

if ($categoryResult) {
    while ($category = $categoryResult->fetch_assoc()) {
        $categories[] = $category;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['product_csrf'], $csrfToken)
    ) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    }

    $productName = trim($_POST['product_name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $originalPrice = trim($_POST['original_price'] ?? '');
    $stockQuantity = trim($_POST['stock_quantity'] ?? '0');
    $warranty = trim($_POST['warranty'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $categoryId = $_POST['category_id'] ?? '';

    $specNames = $_POST['spec_name'] ?? [];
    $specValues = $_POST['spec_value'] ?? [];

    // Basic validation
    if ($productName === '' || strlen($productName) > 150) {
        $errors[] = "Product name is required and must not exceed 150 characters.";
    }

    if ($brand === '' || strlen($brand) > 100) {
        $errors[] = "Brand is required and must not exceed 100 characters.";
    }

    if ($description === '') {
        $errors[] = "Product description is required.";
    }

    if (
        !is_numeric($price) ||
        (float)$price <= 0 ||
        (float)$price > 999999999999999
    ) {
        $errors[] = "Please enter a valid selling price.";
    }

    if ($originalPrice !== '') {
        if (
            !is_numeric($originalPrice) ||
            (float)$originalPrice < 0 ||
            (float)$originalPrice > 999999999999999
        ) {
            $errors[] = "Please enter a valid original price.";
        } elseif ((float)$originalPrice < (float)$price) {
            $errors[] = "Original price should not be lower than the selling price.";
        }
    }

    if (
        filter_var($stockQuantity, FILTER_VALIDATE_INT) === false ||
        (int)$stockQuantity < 0
    ) {
        $errors[] = "Stock quantity must be a non-negative whole number.";
    }

    if ($sku !== '' && strlen($sku) > 50) {
        $errors[] = "SKU must not exceed 50 characters.";
    }

    if ($warranty !== '' && strlen($warranty) > 100) {
        $errors[] = "Warranty must not exceed 100 characters.";
    }

    if (!in_array($status, ['active', 'inactive'], true)) {
        $errors[] = "Invalid product status.";
    }

    // Check that the selected category exists and is active
    $validCategory = false;

    if (filter_var($categoryId, FILTER_VALIDATE_INT) !== false) {
        $categoryStmt = $conn->prepare(
            "SELECT category_id
             FROM categories
             WHERE category_id = ? AND status = 'active'"
        );

        $categoryStmt->bind_param("i", $categoryId);
        $categoryStmt->execute();

        $validCategory = $categoryStmt->get_result()->num_rows > 0;
        $categoryStmt->close();
    }

    if (!$validCategory) {
        $errors[] = "Please select a valid category.";
    }

    // Validate specification input
    if (!is_array($specNames) || !is_array($specValues)) {
        $errors[] = "Invalid product specifications.";
        $specNames = [];
        $specValues = [];
    }

    // Validate uploaded image
    $imagePath = null;
    $uploadedFilePath = null;

    if (
        !isset($_FILES['product_image']) ||
        $_FILES['product_image']['error'] === UPLOAD_ERR_NO_FILE
    ) {
        $errors[] = "Please select a product image.";
    } elseif ($_FILES['product_image']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "The image upload failed. Please try again.";
    } else {
        $image = $_FILES['product_image'];

        if ($image['size'] > 5 * 1024 * 1024) {
            $errors[] = "Image size must not exceed 5 MB.";
        } else {
            $imageInfo = @getimagesize($image['tmp_name']);
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($image['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (
                $imageInfo === false ||
                !isset($allowedTypes[$mimeType])
            ) {
                $errors[] = "Only JPG, PNG, and WEBP images are allowed.";
            } else {
                $uploadDirectory = __DIR__ . '/../assets/images/products/';

                if (
                    !is_dir($uploadDirectory) &&
                    !mkdir($uploadDirectory, 0755, true)
                ) {
                    $errors[] = "Unable to create the product image folder.";
                } else {
                    $fileName = bin2hex(random_bytes(16))
                        . '.'
                        . $allowedTypes[$mimeType];

                    $uploadedFilePath = $uploadDirectory . $fileName;
                    $imagePath = 'assets/images/products/' . $fileName;

                    if (!move_uploaded_file(
                        $image['tmp_name'],
                        $uploadedFilePath
                    )) {
                        $errors[] = "Unable to save the uploaded image.";
                        $uploadedFilePath = null;
                        $imagePath = null;
                    }
                }
            }
        }
    }

    // Save product and specifications
    if (empty($errors)) {
        try {
            $conn->begin_transaction();

            $skuValue = ($sku === '') ? null : $sku;
            $originalPriceValue = ($originalPrice === '')
                ? null
                : $originalPrice;

            $stockValue = (int)$stockQuantity;

            $stmt = $conn->prepare(
                "INSERT INTO products
                (
                    category_id,
                    sku,
                    product_name,
                    brand,
                    description,
                    price,
                    original_price,
                    stock_quantity,
                    warranty,
                    image,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "issssssisss",
                $categoryId,
                $skuValue,
                $productName,
                $brand,
                $description,
                $price,
                $originalPriceValue,
                $stockValue,
                $warranty,
                $imagePath,
                $status
            );

            $stmt->execute();
            $newProductId = $conn->insert_id;
            $stmt->close();

            // Save optional specifications
            $specStmt = $conn->prepare(
                "INSERT INTO product_specs
                (product_id, spec_name, spec_value)
                VALUES (?, ?, ?)"
            );

            foreach ($specNames as $index => $specName) {
                $specName = trim((string)$specName);
                $specValue = trim((string)($specValues[$index] ?? ''));

                if ($specName === '' && $specValue === '') {
                    continue;
                }

                if ($specName === '' || $specValue === '') {
                    throw new Exception(
                        "Each specification must have both a name and a value."
                    );
                }

                if (strlen($specName) > 100 || strlen($specValue) > 255) {
                    throw new Exception(
                        "Specification names or values are too long."
                    );
                }

                $specStmt->bind_param(
                    "iss",
                    $newProductId,
                    $specName,
                    $specValue
                );

                $specStmt->execute();
            }

            $specStmt->close();

            $conn->commit();

            header("Location: products.php?added=1");
            exit;

        } catch (Throwable $e) {
            $conn->rollback();

            if ($uploadedFilePath && file_exists($uploadedFilePath)) {
                unlink($uploadedFilePath);
            }

            $errors[] = "Unable to save the product. Please check the SKU and try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product | Aegis Tech Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <aside class="admin-sidebar">
        <div class="admin-brand">
            <h2>Aegis Tech</h2>
            <span>Admin Panel</span>
        </div>

        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-link">
                <span>📊</span> Dashboard
            </a>

            <a href="users.php" class="nav-link">
                <span>👥</span> User Management
            </a>

            <a href="products.php" class="nav-link active">
                <span>🖥️</span> Product Management
            </a>

            <a href="categories.php" class="nav-link">
                <span>📁</span> Category Management
            </a>

            <a href="../index.php" class="nav-link">
                <span>🏠</span> Back to Store
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div class="admin-profile">
                <div class="profile-avatar">A</div>
                <div>
                    <strong>Administrator</strong>
                    <small>Admin Account</small>
                </div>
            </div>

            <a href="../logout.php" class="nav-link logout-link">
                <span>🚪</span> Logout
            </a>
        </div>
    </aside>

    <main class="admin-main">

        <header class="admin-header">
            <div>
                <h1>Add New Product</h1>
                <p>Create a new product for your store.</p>
            </div>

            <a href="products.php" class="store-button">
                ← Back to Products
            </a>
        </header>

        <section class="dashboard-section product-form-section">

            <?php if (!empty($errors)): ?>
                <div class="form-message error">
                    <?php foreach ($errors as $error): ?>
                        <p><?= addProductEscape($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST"
                  enctype="multipart/form-data"
                  class="admin-product-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= addProductEscape($_SESSION['product_csrf']) ?>"
                >

                <h2>Basic Information</h2>

                <div class="product-form-grid">

                    <div class="form-group">
                        <label for="product_name">Product Name *</label>
                        <input
                            type="text"
                            id="product_name"
                            name="product_name"
                            maxlength="150"
                            value="<?= addProductEscape($productName) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="sku">SKU</label>
                        <input
                            type="text"
                            id="sku"
                            name="sku"
                            maxlength="50"
                            value="<?= addProductEscape($sku) ?>"
                            placeholder="Example: AEG-GAM-001"
                        >
                    </div>

                    <div class="form-group">
                        <label for="category_id">Category *</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select a category</option>

                            <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= (int)$category['category_id'] ?>"
                                    <?= (string)$categoryId === (string)$category['category_id'] ? 'selected' : '' ?>
                                >
                                    <?= addProductEscape($category['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="brand">Brand *</label>
                        <input
                            type="text"
                            id="brand"
                            name="brand"
                            maxlength="100"
                            value="<?= addProductEscape($brand) ?>"
                            placeholder="Example: ASUS, MSI, Aegis"
                            required
                        >
                    </div>

                </div>

                <div class="form-group">
                    <label for="description">Product Description *</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="5"
                        required
                    ><?= addProductEscape($description) ?></textarea>
                </div>

                <div class="product-form-divider"></div>

                <h2>Pricing and Inventory</h2>

                <div class="product-form-grid">

                    <div class="form-group">
                        <label for="price">Selling Price (₫) *</label>
                        <input
                            type="number"
                            id="price"
                            name="price"
                            min="1"
                            step="1"
                            value="<?= addProductEscape($price) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="original_price">Original Price (₫)</label>
                        <input
                            type="number"
                            id="original_price"
                            name="original_price"
                            min="0"
                            step="1"
                            value="<?= addProductEscape($originalPrice) ?>"
                            placeholder="Optional"
                        >
                    </div>

                    <div class="form-group">
                        <label for="stock_quantity">Stock Quantity *</label>
                        <input
                            type="number"
                            id="stock_quantity"
                            name="stock_quantity"
                            min="0"
                            step="1"
                            value="<?= addProductEscape($stockQuantity) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="warranty">Warranty</label>
                        <input
                            type="text"
                            id="warranty"
                            name="warranty"
                            maxlength="100"
                            value="<?= addProductEscape($warranty) ?>"
                            placeholder="Example: 24 months"
                        >
                    </div>

                    <div class="form-group">
                        <label for="status">Product Status *</label>
                        <select id="status" name="status" required>
                            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>
                                Active
                            </option>
                            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>
                                Inactive
                            </option>
                        </select>
                    </div>

                </div>

                <div class="product-form-divider"></div>

                <h2>Product Image</h2>

                <div class="form-group">
                    <label for="product_image">Upload Image *</label>
                    <input
                        type="file"
                        id="product_image"
                        name="product_image"
                        accept=".jpg,.jpeg,.png,.webp"
                        required
                    >
                    <small>Accepted formats: JPG, PNG, WEBP. Maximum size: 5 MB.</small>
                </div>

                <div class="product-form-divider"></div>

                <h2>Product Specifications</h2>
                <p class="form-description">
                    Add specifications that match this product. For example,
                    CPU, GPU, RAM, storage, screen size, or operating system.
                </p>

                <div id="specification-container">

                    <?php
                    $displaySpecNames = is_array($specNames ?? null)
                        ? $specNames
                        : [];

                    $displaySpecValues = is_array($specValues ?? null)
                        ? $specValues
                        : [];

                    $rowCount = max(
                        3,
                        min(20, count($displaySpecNames))
                    );

                    for ($i = 0; $i < $rowCount; $i++):
                    ?>

                        <div class="specification-row">
                            <input
                                type="text"
                                name="spec_name[]"
                                placeholder="Specification name (e.g. CPU)"
                                maxlength="100"
                                value="<?= addProductEscape($displaySpecNames[$i] ?? '') ?>"
                            >

                            <input
                                type="text"
                                name="spec_value[]"
                                placeholder="Value (e.g. Intel Core i7)"
                                maxlength="255"
                                value="<?= addProductEscape($displaySpecValues[$i] ?? '') ?>"
                            >

                            <button
                                type="button"
                                class="remove-spec-button"
                                onclick="removeSpecification(this)"
                            >
                                Remove
                            </button>
                        </div>

                    <?php endfor; ?>

                </div>

                <button
                    type="button"
                    class="add-spec-button"
                    onclick="addSpecification()"
                >
                    + Add Specification
                </button>

                <div class="product-form-actions">
                    <a href="products.php" class="cancel-product-button">
                        Cancel
                    </a>

                    <button type="submit" class="save-product-button">
                        Save Product
                    </button>
                </div>

            </form>

        </section>

    </main>

</div>

<script>
function addSpecification() {
    const container = document.getElementById('specification-container');

    if (container.children.length >= 20) {
        alert('You can add a maximum of 20 specifications.');
        return;
    }

    const row = document.createElement('div');
    row.className = 'specification-row';

    row.innerHTML = `
        <input
            type="text"
            name="spec_name[]"
            placeholder="Specification name (e.g. CPU)"
            maxlength="100"
        >

        <input
            type="text"
            name="spec_value[]"
            placeholder="Value (e.g. Intel Core i7)"
            maxlength="255"
        >

        <button
            type="button"
            class="remove-spec-button"
            onclick="removeSpecification(this)"
        >
            Remove
        </button>
    `;

    container.appendChild(row);
}

function removeSpecification(button) {
    const container = document.getElementById('specification-container');

    if (container.children.length <= 1) {
        alert('At least one specification row must remain.');
        return;
    }

    button.closest('.specification-row').remove();
}
</script>

</body>
</html>