<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

// Get search and filter values
$search = trim($_GET['search'] ?? '');

$roleFilter = $_GET['role'] ?? '';
$statusFilter = $_GET['status'] ?? '';

// Only allow valid filter values
if (!in_array($roleFilter, ['', 'admin', 'user'], true)) {
    $roleFilter = '';
}

if (!in_array($statusFilter, ['', 'active', 'inactive'], true)) {
    $statusFilter = '';
}

// Get overall account statistics
$statsSql = "
    SELECT
        COUNT(*) AS total_users,
        SUM(role = 'admin') AS total_admins,
        SUM(role = 'user') AS total_normal_users,
        SUM(status = 'active') AS total_active
    FROM users
";

$statsResult = $conn->query($statsSql);
$stats = $statsResult->fetch_assoc();

// Search and filter users
$sql = "
    SELECT user_id, username, email, profile_image,
           role, status, created_at
    FROM users
    WHERE
        (? = '' OR username LIKE ? OR email LIKE ?)
        AND (? = '' OR role = ?)
        AND (? = '' OR status = ?)
    ORDER BY created_at DESC
";

$stmt = $conn->prepare($sql);

$searchTerm = "%" . $search . "%";

$stmt->bind_param(
    "sssssss",
    $search,
    $searchTerm,
    $searchTerm,
    $roleFilter,
    $roleFilter,
    $statusFilter,
    $statusFilter
);

$stmt->execute();

$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | Aegis Tech</title>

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

                <a href="users.php" class="nav-link active">
                    <span>👥</span>
                    User Management
                </a>

                <a href="products.php" class="nav-link">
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
                        <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>
                        <small>Administrator</small>
                    </div>
                </div>

                <a href="../logout.php" class="logout-link">↪ Logout</a>

            </div>

        </aside>

        <!-- Main Content -->
        <main class="admin-main">

            <header class="admin-header">

                <div>
                    <p class="header-eyebrow">AEGIS TECH / ADMINISTRATION</p>
                    <h1>User Management</h1>
                    <p>View and manage all registered customer accounts.</p>
                </div>

                <a href="../index.php" class="store-button">
                    Visit Store ↗
                </a>

            </header>

            <!-- Statistics -->
            <section class="stats-grid">

                <div class="stat-card">
                    <div class="stat-icon purple">👥</div>
                    <p>Total Accounts</p>
                    <h2><?= number_format((int)$stats['total_users']) ?></h2>
                    <small>All registered accounts</small>
                </div>

                <div class="stat-card">
                    <div class="stat-icon cyan">🛡️</div>
                    <p>Administrators</p>
                    <h2><?= number_format((int)$stats['total_admins']) ?></h2>
                    <small>Admin accounts</small>
                </div>

                <div class="stat-card">
                    <div class="stat-icon pink">👤</div>
                    <p>Normal Users</p>
                    <h2><?= number_format((int)$stats['total_normal_users']) ?></h2>
                    <small>Customer accounts</small>
                </div>

                <div class="stat-card">
                    <div class="stat-icon green">✓</div>
                    <p>Active Accounts</p>
                    <h2><?= number_format((int)$stats['total_active']) ?></h2>
                    <small>Currently active accounts</small>
                </div>

            </section>

            <!-- User Management Table -->
            <section class="dashboard-section">
                <?php if (isset($_GET['deleted']) && $_GET['deleted'] === '1'): ?>

                    <div class="form-message success-message">
                        User account deleted successfully!
                    </div>

                <?php endif; ?>

                <?php if (isset($_GET['error']) && $_GET['error'] === 'self_delete'): ?>

                    <div class="form-message error-message">
                        You cannot delete your own administrator account.
                    </div>

                <?php elseif (isset($_GET['error']) && $_GET['error'] === 'not_found'): ?>

                    <div class="form-message error-message">
                        The requested account could not be found.
                    </div>

                <?php endif; ?>
                <div class="section-heading">
                    <div>
                        <h2>All Registered Users</h2>
                        <p>Search and filter registered accounts.</p>
                    </div>
                </div>

                <!-- Search and Filter Form -->
                <form method="GET" action="users.php" class="user-filter-form">

                    <div class="filter-search">
                        <label for="search">Search users</label>

                        <input
                            type="text"
                            id="search"
                            name="search"
                            placeholder="Search username or email..."
                            value="<?= htmlspecialchars($search) ?>">
                    </div>

                    <div class="filter-group">
                        <label for="role">Role</label>

                        <select id="role" name="role">
                            <option value="" <?= $roleFilter === '' ? 'selected' : '' ?>>
                                All Roles
                            </option>

                            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>
                                Admin
                            </option>

                            <option value="user" <?= $roleFilter === 'user' ? 'selected' : '' ?>>
                                User
                            </option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="status">Status</label>

                        <select id="status" name="status">
                            <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>
                                All Statuses
                            </option>

                            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>
                                Active
                            </option>

                            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>
                                Inactive
                            </option>
                        </select>
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="filter-button">
                            🔍 Search
                        </button>

                        <a href="users.php" class="reset-filter-button">
                            Reset
                        </a>
                    </div>

                </form>

                <p class="filter-result-count">
                    Showing <strong><?= count($users) ?></strong> matching account(s).
                </p>

                <!-- Users Table -->
                <div class="table-wrapper">

                    <table class="users-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($users) > 0): ?>

                                <?php foreach ($users as $user): ?>

                                    <tr>

                                        <td>#<?= (int)$user['user_id'] ?></td>

                                        <td>
                                            <div class="user-cell">

                                                <?php if (!empty($user['profile_image'])): ?>

                                                    <img
                                                        src="../<?= htmlspecialchars(ltrim($user['profile_image'], '/')) ?>"
                                                        alt="Profile image"
                                                        class="user-avatar">

                                                <?php else: ?>

                                                    <div class="user-avatar user-avatar-fallback">
                                                        <?= htmlspecialchars(strtoupper(substr($user['username'], 0, 1))) ?>
                                                    </div>

                                                <?php endif; ?>

                                                <strong>
                                                    <?= htmlspecialchars($user['username']) ?>
                                                </strong>

                                            </div>
                                        </td>

                                        <td><?= htmlspecialchars($user['email']) ?></td>

                                        <td>
                                            <span class="role-badge <?= htmlspecialchars($user['role']) ?>">
                                                <?= htmlspecialchars(ucfirst($user['role'])) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="status-badge <?= htmlspecialchars($user['status']) ?>">
                                                <?= htmlspecialchars(ucfirst($user['status'])) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(date('d M Y', strtotime($user['created_at']))) ?>
                                        </td>
                                        <td>
                                            <div class="user-action-buttons">

                                                <a
                                                    href="view-user.php?id=<?= (int)$user['user_id'] ?>"
                                                    class="view-user-button">
                                                    👁 View
                                                </a>

                                                <a
                                                    href="edit-user.php?id=<?= (int)$user['user_id'] ?>"
                                                    class="edit-user-button">
                                                    ✏️ Edit
                                                </a>

                                                <?php if ((int)$user['user_id'] !== (int)$_SESSION['user_id']): ?>

                                                    <a
                                                        href="delete-user.php?id=<?= (int)$user['user_id'] ?>"
                                                        class="delete-user-button">
                                                        🗑️ Delete
                                                    </a>

                                                <?php else: ?>

                                                    <span class="own-account-label">Your Account</span>

                                                <?php endif; ?>

                                            </div>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="7" class="empty-message">
                                        No users match your search or filters.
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