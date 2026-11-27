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

function editProductEscape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Validate product ID
$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$productId || $productId <= 0) {
    header("Location: products.php");
    exit;
}

// Load existing product
$productStmt = $conn->prepare(
    "SELECT * FROM products WHERE product_id = ? AND status != 'deleted'"
);
$productStmt->bind_param("i", $productId);
$productStmt->execute();

$product = $productStmt->get_result()->fetch_assoc();
$productStmt->close();

if (!$product) {
    header("Location: products.php?error=not_found");
    exit;
}

// Load existing specifications
$specifications = [];

$specStmt = $conn->prepare(
    "SELECT spec_name, spec_value
     FROM product_specs
     WHERE product_id = ?
     ORDER BY spec_id ASC"
);
$specStmt->bind_param("i", $productId);
$specStmt->execute();

$specResult = $specStmt->get_result();

while ($spec = $specResult->fetch_assoc()) {
    $specifications[] = $spec;
}

$specStmt->close();

// Load categories
$categories = [];

$categoryResult = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     WHERE status = 'active' OR category_id = " . (int)$product['category_id'] . "
     ORDER BY category_name ASC"
);

if ($categoryResult) {
    while ($category = $categoryResult->fetch_assoc()) {
        $categories[] = $category;
    }
}

// Form values
$productName = $product['product_name'];
$sku = $product['sku'] ?? '';
$brand = $product['brand'];
$description = $product['description'];
$price = $product['price'];
$originalPrice = $product['original_price'] ?? '';
$stockQuantity = $product['stock_quantity'];
$warranty = $product['warranty'] ?? '';
$status = $product['status'];
$categoryId = $product['category_id'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF validation
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['product_csrf'], $csrfToken)
    ) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    }

    // Get submitted values
    $productName = trim($_POST['product_name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $originalPrice = trim($_POST['original_price'] ?? '');
    $stockQuantity = trim($_POST['stock_quantity'] ?? '');
    $warranty = trim($_POST['warranty'] ?? '');
    $status = $_POST['status'] ?? '';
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
        } elseif (
            is_numeric($price) &&
            (float)$originalPrice < (float)$price
        ) {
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

    // Validate category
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

    // Allow the existing category even if it has become inactive
    if ((int)$categoryId === (int)$product['category_id']) {
        $validCategory = true;
    }

    if (!$validCategory) {
        $errors[] = "Please select a valid category.";
    }

    // Validate specifications
    if (!is_array($specNames) || !is_array($specValues)) {
        $errors[] = "Invalid product specifications.";
        $specNames = [];
        $specValues = [];
    }

    if (count($specNames) > 20 || count($specValues) > 20) {
        $errors[] = "You can add a maximum of 20 specifications.";
    }

    $cleanSpecifications = [];

    foreach ($specNames as $index => $specName) {
        $specName = trim((string)$specName);
        $specValue = trim((string)($specValues[$index] ?? ''));

        if ($specName === '' && $specValue === '') {
            continue;
        }

        if ($specName === '' || $specValue === '') {
            $errors[] = "Each specification must have both a name and a value.";
            break;
        }

        if (strlen($specName) > 100 || strlen($specValue) > 255) {
            $errors[] = "Specification names or values are too long.";
            break;
        }

        $cleanSpecifications[] = [
            'name' => $specName,
            'value' => $specValue
        ];
    }

    // Check whether SKU is already used by another product
    if ($sku !== '') {
        $skuStmt = $conn->prepare(
            "SELECT product_id FROM products
             WHERE sku = ? AND product_id != ?"
        );

        $skuStmt->bind_param("si", $sku, $productId);
        $skuStmt->execute();

        if ($skuStmt->get_result()->num_rows > 0) {
            $errors[] = "This SKU is already being used by another product.";
        }

        $skuStmt->close();
    }

    // Keep existing image unless a new one is uploaded
    $imagePath = $product['image'];
    $uploadedFilePath = null;

    if (
        isset($_FILES['product_image']) &&
        $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES['product_image']['error'] !== UPLOAD_ERR_OK) {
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
                            . '.' . $allowedTypes[$mimeType];

                        $uploadedFilePath = $uploadDirectory . $fileName;
                        $imagePath = 'assets/images/products/' . $fileName;

                        if (!move_uploaded_file(
                            $image['tmp_name'],
                            $uploadedFilePath
                        )) {
                            $errors[] = "Unable to save the uploaded image.";
                            $uploadedFilePath = null;
                            $imagePath = $product['image'];
                        }
                    }
                }
            }
        }
    }

    // Update database
    if (empty($errors)) {
        try {
            $conn->begin_transaction();

            $skuValue = ($sku === '') ? null : $sku;
            $originalPriceValue = ($originalPrice === '')
                ? null
                : $originalPrice;

            $stockValue = (int)$stockQuantity;
            $categoryValue = (int)$categoryId;


            $updateStmt = $conn->prepare(
                "UPDATE products SET
        category_id = ?,
        sku = ?,
        product_name = ?,
        brand = ?,
        description = ?,
        price = ?,
        original_price = ?,
        stock_quantity = ?,
        warranty = ?,
        image = ?,
        status = ?
     WHERE product_id = ?"
            );

            $updateStmt->bind_param(
                "issssssisssi",
                $categoryValue,
                $skuValue,
                $productName,
                $brand,
                $description,
                $price,
                $originalPriceValue,
                $stockValue,
                $warranty,
                $imagePath,
                $status,
                $productId
            );

            $updateStmt->execute();
            $updateStmt->close();
            // Replace old specifications
            $deleteSpecs = $conn->prepare(
                "DELETE FROM product_specs WHERE product_id = ?"
            );

            $deleteSpecs->bind_param("i", $productId);
            $deleteSpecs->execute();
            $deleteSpecs->close();

            if (!empty($cleanSpecifications)) {
                $insertSpec = $conn->prepare(
                    "INSERT INTO product_specs
                     (product_id, spec_name, spec_value)
                     VALUES (?, ?, ?)"
                );

                foreach ($cleanSpecifications as $spec) {
                    $specName = $spec['name'];
                    $specValue = $spec['value'];

                    $insertSpec->bind_param(
                        "iss",
                        $productId,
                        $specName,
                        $specValue
                    );

                    $insertSpec->execute();
                }

                $insertSpec->close();
            }

            $conn->commit();

            // Delete previous image only after successful database update
            if (
                $uploadedFilePath &&
                $product['image'] &&
                strpos($product['image'], 'assets/images/products/') === 0
            ) {
                $oldImagePath = __DIR__ . '/../' . $product['image'];

                if (is_file($oldImagePath)) {
                    unlink($oldImagePath);
                }
            }

            header("Location: products.php?updated=1");
            exit;
        } catch (Throwable $e) {
            $conn->rollback();

            if ($uploadedFilePath && is_file($uploadedFilePath)) {
                unlink($uploadedFilePath);
            }

            $errors[] = "Unable to update the product. Please check the information and try again.";
        }
    }
}

// Display specifications after a failed submission
$displaySpecifications = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (($specNames ?? []) as $index => $name) {
        $displaySpecifications[] = [
            'spec_name' => $name,
            'spec_value' => $specValues[$index] ?? ''
        ];
    }
} else {
    $displaySpecifications = $specifications;
}

if (empty($displaySpecifications)) {
    $displaySpecifications = [
        ['spec_name' => '', 'spec_value' => ''],
        ['spec_name' => '', 'spec_value' => ''],
        ['spec_name' => '', 'spec_value' => '']
    ];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product | Aegis Tech Admin</title>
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
                    <h1>Edit Product</h1>
                    <p>Update product information and specifications.</p>
                </div>

                <a href="products.php" class="store-button">
                    ← Back to Products
                </a>
            </header>

            <section class="dashboard-section product-form-section">

                <?php if (!empty($errors)): ?>
                    <div class="form-message error">
                        <?php foreach ($errors as $error): ?>
                            <p><?= editProductEscape($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST"
                    enctype="multipart/form-data"
                    class="admin-product-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= editProductEscape($_SESSION['product_csrf']) ?>">

                    <h2>Basic Information</h2>

                    <div class="product-form-grid">

                        <div class="form-group">
                            <label for="product_name">Product Name *</label>
                            <input type="text" id="product_name"
                                name="product_name" maxlength="150"
                                value="<?= editProductEscape($productName) ?>"
                                required>
                        </div>

                        <div class="form-group">
                            <label for="sku">SKU</label>
                            <input type="text" id="sku" name="sku"
                                maxlength="50"
                                value="<?= editProductEscape($sku) ?>">
                        </div>

                        <div class="form-group">
                            <label for="category_id">Category *</label>
                            <select id="category_id" name="category_id" required>
                                <?php foreach ($categories as $category): ?>
                                    <option
                                        value="<?= (int)$category['category_id'] ?>"
                                        <?= (string)$categoryId === (string)$category['category_id'] ? 'selected' : '' ?>>
                                        <?= editProductEscape($category['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="brand">Brand *</label>
                            <input type="text" id="brand" name="brand"
                                maxlength="100"
                                value="<?= editProductEscape($brand) ?>"
                                required>
                        </div>

                    </div>

                    <div class="form-group">
                        <label for="description">Product Description *</label>
                        <textarea id="description" name="description"
                            rows="5" required><?= editProductEscape($description) ?></textarea>
                    </div>

                    <div class="product-form-divider"></div>

                    <h2>Pricing and Inventory</h2>

                    <div class="product-form-grid">

                        <div class="form-group">
                            <label for="price">Selling Price (₫) *</label>
                            <input type="number" id="price" name="price"
                                min="1" step="1"
                                value="<?= editProductEscape($price) ?>"
                                required>
                        </div>

                        <div class="form-group">
                            <label for="original_price">Original Price (₫)</label>
                            <input type="number" id="original_price"
                                name="original_price" min="0" step="1"
                                value="<?= editProductEscape($originalPrice) ?>">
                        </div>

                        <div class="form-group">
                            <label for="stock_quantity">Stock Quantity *</label>
                            <input type="number" id="stock_quantity"
                                name="stock_quantity" min="0" step="1"
                                value="<?= editProductEscape($stockQuantity) ?>"
                                required>
                        </div>

                        <div class="form-group">
                            <label for="warranty">Warranty</label>
                            <input type="text" id="warranty" name="warranty"
                                maxlength="100"
                                value="<?= editProductEscape($warranty) ?>">
                        </div>

                        <div class="form-group">
                            <label for="status">Product Status *</label>
                            <select id="status" name="status" required>
                                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>

                    </div>

                    <div class="product-form-divider"></div>

                    <h2>Product Image</h2>

                    <?php if (!empty($product['image'])): ?>
                        <div class="form-group">
                            <p>Current image:</p>
                            <img
                                src="../<?= editProductEscape($product['image']) ?>"
                                alt="Current product image"
                                style="max-width:180px; max-height:150px; object-fit:contain; border-radius:10px;">
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="product_image">Replace Product Image</label>
                        <input type="file" id="product_image"
                            name="product_image"
                            accept=".jpg,.jpeg,.png,.webp">
                        <small>
                            Optional. Leave empty to keep the current image.
                            JPG, PNG, WEBP. Maximum size: 5 MB.
                        </small>
                    </div>

                    <div class="product-form-divider"></div>

                    <h2>Product Specifications</h2>

                    <p class="form-description">
                        Update the specifications for this product.
                    </p>

                    <div id="specification-container">

                        <?php foreach ($displaySpecifications as $spec): ?>
                            <div class="specification-row">
                                <input
                                    type="text"
                                    name="spec_name[]"
                                    placeholder="Specification name (e.g. CPU)"
                                    maxlength="100"
                                    value="<?= editProductEscape($spec['spec_name'] ?? '') ?>">

                                <input
                                    type="text"
                                    name="spec_value[]"
                                    placeholder="Value (e.g. Intel Core i7)"
                                    maxlength="255"
                                    value="<?= editProductEscape($spec['spec_value'] ?? '') ?>">

                                <button type="button"
                                    class="remove-spec-button"
                                    onclick="removeSpecification(this)">
                                    Remove
                                </button>
                            </div>
                        <?php endforeach; ?>

                    </div>

                    <button type="button"
                        class="add-spec-button"
                        onclick="addSpecification()">
                        + Add Specification
                    </button>

                    <div class="product-form-actions">
                        <a href="products.php" class="cancel-product-button">
                            Cancel
                        </a>

                        <button type="submit" class="save-product-button">
                            Update Product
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
        <input type="text" name="spec_name[]"
               placeholder="Specification name (e.g. CPU)"
               maxlength="100">

        <input type="text" name="spec_value[]"
               placeholder="Value (e.g. Intel Core i7)"
               maxlength="255">

        <button type="button" class="remove-spec-button"
                onclick="removeSpecification(this)">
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