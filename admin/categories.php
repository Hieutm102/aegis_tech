
<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

// Generate CSRF token
if (empty($_SESSION['category_csrf'])) {
    $_SESSION['category_csrf'] = bin2hex(random_bytes(32));
}

$success = '';
$error = '';

// =====================================
// HANDLE POST REQUESTS
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['category_csrf'], $csrfToken)
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $action = $_POST['action'] ?? '';

        // =====================================
        // ACTIVATE / DEACTIVATE CATEGORY
        // =====================================
        if ($action === 'toggle_status') {

            $categoryId = filter_input(
                INPUT_POST,
                'category_id',
                FILTER_VALIDATE_INT
            );

            if (!$categoryId || $categoryId < 1) {
                $error = "Invalid category.";
            } else {

                // Get current category status
                $stmt = $conn->prepare(
                    "SELECT status
                     FROM categories
                     WHERE category_id = ?"
                );

                if (!$stmt) {
                    $error = "Unable to check category status.";
                } else {

                    $stmt->bind_param("i", $categoryId);
                    $stmt->execute();
                    $stmt->bind_result($currentStatus);

                    if (!$stmt->fetch()) {
                        $error = "Category not found.";
                        $stmt->close();
                    } else {

                        $stmt->close();

                        // Determine new status
                        if ($currentStatus === 'active') {
                            $newStatus = 'inactive';
                        } elseif ($currentStatus === 'inactive') {
                            $newStatus = 'active';
                        } else {
                            $newStatus = null;
                            $error = "Invalid category status.";
                        }

                        // Update category status
                        if ($newStatus !== null) {

                            $updateStmt = $conn->prepare(
                                "UPDATE categories
                                 SET status = ?
                                 WHERE category_id = ?"
                            );

                            if (!$updateStmt) {
                                $error = "Unable to update category status.";
                            } else {

                                $updateStmt->bind_param(
                                    "si",
                                    $newStatus,
                                    $categoryId
                                );

                                if ($updateStmt->execute()) {

                                    $updateStmt->close();

                                    header(
                                        "Location: categories.php?status_updated=1"
                                    );
                                    exit;

                                } else {

                                    $error = "Failed to update category status.";
                                    $updateStmt->close();
                                }
                            }
                        }
                    }
                }
            }
        }

        // =====================================
        // ADD NEW CATEGORY
        // =====================================
        elseif ($action === 'add_category') {

            $rawCategoryName = $_POST['category_name'] ?? '';
            $rawDescription = $_POST['description'] ?? '';

            $categoryName = is_string($rawCategoryName)
                ? trim($rawCategoryName)
                : '';

            $description = is_string($rawDescription)
                ? trim($rawDescription)
                : '';

            if ($categoryName === '') {

                $error = "Category name is required.";

            } elseif (strlen($categoryName) > 100) {

                $error = "Category name must not exceed 100 characters.";

            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO categories (category_name, description)
                     VALUES (?, ?)"
                );

                if (!$stmt) {

                    $error = "Unable to prepare category insertion.";

                } else {

                    $stmt->bind_param(
                        "ss",
                        $categoryName,
                        $description
                    );

                    if ($stmt->execute()) {

                        $stmt->close();

                        header("Location: categories.php?added=1");
                        exit;

                    } else {

                        if ($stmt->errno === 1062) {
                            $error = "This category already exists.";
                        } else {
                            $error = "Unable to add category. Please try again.";
                        }

                        $stmt->close();
                    }
                }
            }

        } else {

            $error = "Invalid action.";
        }
    }
}

// =====================================
// SUCCESS MESSAGES
// =====================================
if (isset($_GET['added'])) {
    $success = "Category added successfully!";
}

if (isset($_GET['status_updated'])) {
    $success = "Category status updated successfully!";
}

// =====================================
// GET ALL CATEGORIES
// =====================================
$categoriesQuery = $conn->query(
    "SELECT category_id, category_name, description, status, created_at
     FROM categories
     ORDER BY category_id DESC"
);

if (!$categoriesQuery) {
    die("Failed to load categories: " . htmlspecialchars($conn->error));
}

$categories = $categoriesQuery->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Category Management | Aegis Tech</title>

    <link rel="stylesheet" href="../assets/css/admin.css?v=2">
</head>

<body>

    <div class="admin-layout">

        <!-- SIDEBAR -->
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

    <a href="products.php" class="nav-link">
        <span>🖥️</span>
        Product Management
    </a>

    <a href="categories.php" class="nav-link active">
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

        <!-- MAIN CONTENT -->
        <main class="admin-main">

            <!-- PAGE HEADER -->
            <header class="admin-header">

                <div>
                    <p class="header-eyebrow">
                        AEGIS TECH / ADMINISTRATION
                    </p>

                    <h1>Category Management</h1>

                    <p>
                        View and manage your product categories.
                    </p>
                </div>

                <a href="../index.php" class="store-button">
                    Visit Store ↗
                </a>

            </header>

            <!-- ADD NEW CATEGORY FORM -->
            <section class="dashboard-section">

                <div class="section-heading">

                    <div>
                        <h2>Add New Category</h2>

                        <p>
                            Create a category for your products.
                        </p>
                    </div>

                </div>

                <?php if ($success): ?>

                    <p class="success-message">
                        <?= htmlspecialchars($success) ?>
                    </p>

                <?php endif; ?>

                <?php if ($error): ?>

                    <p class="error-message">
                        <?= htmlspecialchars($error) ?>
                    </p>

                <?php endif; ?>

                <form method="POST" action="categories.php" class="admin-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['category_csrf']) ?>">

                    <input
                        type="hidden"
                        name="action"
                        value="add_category">

                    <div class="form-group">

                        <label for="category_name">
                            Category Name
                        </label>

                        <input
                            type="text"
                            id="category_name"
                            name="category_name"
                            maxlength="100"
                            placeholder="Example: Gaming Accessories"
                            required>

                    </div>

                    <div class="form-group">

                        <label for="description">
                            Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            placeholder="Describe this category..."></textarea>

                    </div>

                    <button type="submit" class="btn-primary">
                        + Add Category
                    </button>

                </form>

            </section>

            <!-- PRODUCT CATEGORIES TABLE -->
            <section class="dashboard-section">

                <div class="section-heading">

                    <div>
                        <h2>Product Categories</h2>

                        <p>
                            Total categories:
                            <strong><?= count($categories) ?></strong>
                        </p>
                    </div>

                </div>

                <div class="table-wrapper">

                    <table class="users-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Category Name</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($categories)): ?>

                                <?php foreach ($categories as $category): ?>

                                    <tr>

                                        <td>
                                            #<?= (int)$category['category_id'] ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= htmlspecialchars($category['category_name']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $category['description'] ?? 'No description'
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="status-badge <?= htmlspecialchars($category['status']) ?>">
                                                <?= htmlspecialchars(ucfirst($category['status'])) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                date(
                                                    'd M Y',
                                                    strtotime($category['created_at'])
                                                )
                                            ) ?>
                                        </td>

                                        <!-- ACTIONS -->
                                        <td class="category-actions">

                                            <!-- EDIT BUTTON -->
                                            <a
                                                href="edit-category.php?id=<?= (int)$category['category_id'] ?>"
                                                class="btn-edit">
                                                Edit
                                            </a>

                                            <!-- ACTIVATE / DEACTIVATE BUTTON -->
                                            <form
                                                method="POST"
                                                action="categories.php"
                                                class="category-status-form">

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['category_csrf']) ?>">

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="toggle_status">

                                                <input
                                                    type="hidden"
                                                    name="category_id"
                                                    value="<?= (int)$category['category_id'] ?>">

                                                <?php if ($category['status'] === 'active'): ?>

                                                    <button
                                                        type="submit"
                                                        class="btn-deactivate">
                                                        Deactivate
                                                    </button>

                                                <?php else: ?>

                                                    <button
                                                        type="submit"
                                                        class="btn-activate">
                                                        Activate
                                                    </button>

                                                <?php endif; ?>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6" class="empty-message">
                                        No categories found.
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
