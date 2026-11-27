
<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

// Generate CSRF token
if (empty($_SESSION['category_csrf'])) {
    $_SESSION['category_csrf'] = bin2hex(random_bytes(32));
}

// Get category ID
$categoryId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$categoryId || $categoryId <= 0) {
    header("Location: categories.php?error=invalid_id");
    exit;
}

// Fetch category
$stmt = $conn->prepare(
    "SELECT category_id, category_name, description
     FROM categories
     WHERE category_id = ?"
);

$stmt->bind_param("i", $categoryId);
$stmt->execute();

$result = $stmt->get_result();
$category = $result->fetch_assoc();

$stmt->close();

if (!$category) {
    header("Location: categories.php?error=not_found");
    exit;
}

$error = '';

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['category_csrf'], $csrfToken)
    ) {
        $error = "Invalid request. Please refresh the page.";

    } else {

        $categoryName = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($categoryName === '') {
            $error = "Category name is required.";

        } elseif (strlen($categoryName) > 100) {
            $error = "Category name must not exceed 100 characters.";

        } else {

            $updateStmt = $conn->prepare(
                "UPDATE categories
                 SET category_name = ?, description = ?
                 WHERE category_id = ?"
            );

            $updateStmt->bind_param(
                "ssi",
                $categoryName,
                $description,
                $categoryId
            );

            if ($updateStmt->execute()) {
                $updateStmt->close();

                header("Location: categories.php?updated=1");
                exit;

            } else {

                $error = ($updateStmt->errno === 1062)
                    ? "This category name already exists."
                    : "Unable to update category.";

                $updateStmt->close();
            }
        }
    }

    // Keep entered values after validation errors
    $category['category_name'] = $categoryName;
    $category['description'] = $description;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Category | Aegis Tech</title>

    <link rel="stylesheet" href="../assets/css/admin.css?v=2">
</head>

<body>

<div class="admin-layout">

    <aside class="admin-sidebar">

        <a href="../index.php" class="admin-brand">
            <span class="brand-icon">A</span>
            <span>Aegis <strong>Tech</strong></span>
        </a>

        <p class="sidebar-label">MAIN MENU</p>

        <nav class="sidebar-nav">

            <a href="dashboard.php" class="nav-link">
                <span>📊</span> Dashboard
            </a>

            <a href="products.php" class="nav-link">
                <span>🖥️</span> Product Management
            </a>

            <a href="categories.php" class="nav-link active">
                <span>📁</span> Category Management
            </a>

            <a href="../index.php" class="nav-link">
                <span>🏠</span> Back to Store
            </a>

        </nav>

        <div class="sidebar-bottom">

            <div class="admin-profile">
                <div class="admin-avatar">A</div>

                <div>
                    <strong>
                        <?= htmlspecialchars($_SESSION['username']) ?>
                    </strong>
                    <small>Administrator</small>
                </div>
            </div>

            <a href="../logout.php" class="logout-link">
                ↪ Logout
            </a>

        </div>

    </aside>


    <main class="admin-main">

        <header class="admin-header">

            <div>
                <p class="header-eyebrow">
                    AEGIS TECH / ADMINISTRATION
                </p>

                <h1>Edit Category</h1>

                <p>Update your product category information.</p>
            </div>

            <a href="categories.php" class="store-button">
                ← Back to Categories
            </a>

        </header>


        <section class="dashboard-section">

            <div class="section-heading">
                <div>
                    <h2>Edit Category Information</h2>
                    <p>
                        Category ID: #<?= (int)$category['category_id'] ?>
                    </p>
                </div>
            </div>

            <?php if ($error): ?>

                <p class="error-message">
                    <?= htmlspecialchars($error) ?>
                </p>

            <?php endif; ?>


            <form method="POST" class="admin-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['category_csrf']) ?>"
                >

                <div class="form-group">

                    <label for="category_name">
                        Category Name
                    </label>

                    <input
                        type="text"
                        id="category_name"
                        name="category_name"
                        maxlength="100"
                        value="<?= htmlspecialchars($category['category_name']) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="description">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        rows="5"
                    ><?= htmlspecialchars($category['description'] ?? '') ?></textarea>

                </div>


                <button type="submit" class="btn-primary">
                    Save Changes
                </button>

                <a href="categories.php" class="store-button">
                    Cancel
                </a>

            </form>

        </section>

    </main>

</div>

</body>
</html>
