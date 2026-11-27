<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

// Get total number of registered users
$totalUsersQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM users"
);
$totalUsers = $totalUsersQuery->fetch_assoc()['total'];

// Get total number of administrators
$totalAdminsQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'"
);
$totalAdmins = $totalAdminsQuery->fetch_assoc()['total'];

// Get total number of normal users
$totalNormalUsersQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'user'"
);
$totalNormalUsers = $totalNormalUsersQuery->fetch_assoc()['total'];

// Get total active accounts
$totalActiveQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE status = 'active'"
);
$totalActive = $totalActiveQuery->fetch_assoc()['total'];

// Get the latest 5 registered accounts
$recentUsersQuery = $conn->query(
    "SELECT user_id, username, email, role, status, created_at
     FROM users
     ORDER BY created_at DESC
     LIMIT 5"
);

$recentUsers = $recentUsersQuery->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Aegis Tech</title>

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

    <a href="dashboard.php" class="nav-link active">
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

        <!-- Main Content -->
        <main class="admin-main">

            <header class="admin-header">
                <div>
                    <p class="header-eyebrow">AEGIS TECH / ADMINISTRATION</p>
                    <h1>Dashboard</h1>
                    <p>Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>!</p>
                </div>

                <a href="../index.php" class="store-button">
                    Visit Store ↗
                </a>
            </header>

            <!-- Statistics -->
            <section class="stats-grid">

                <div class="stat-card">
                    <div class="stat-icon purple">👥</div>
                    <p>Total Users</p>
                    <h2><?= number_format((int)$totalUsers) ?></h2>
                    <small>All registered accounts</small>
                </div>

                <div class="stat-card">
                    <div class="stat-icon cyan">🛡️</div>
                    <p>Administrators</p>
                    <h2><?= number_format((int)$totalAdmins) ?></h2>
                    <small>Accounts with admin access</small>
                </div>

                <div class="stat-card">
                    <div class="stat-icon pink">👤</div>
                    <p>Normal Users</p>
                    <h2><?= number_format((int)$totalNormalUsers) ?></h2>
                    <small>Customer accounts</small>
                </div>

                <div class="stat-card">
                    <div class="stat-icon green">✓</div>
                    <p>Active Accounts</p>
                    <h2><?= number_format((int)$totalActive) ?></h2>
                    <small>Accounts currently active</small>
                </div>

            </section>

            <!-- Recent Users -->
            <section class="dashboard-section">

                <div class="section-heading">
                    <div>
                        <h2>Recently Registered Users</h2>
                        <p>The five most recently created accounts.</p>
                    </div>

                    <a href="users.php" class="view-all">
                        View All Users →
                    </a>
                </div>

                <div class="table-wrapper">

                    <table class="users-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Registered</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($recentUsers) > 0): ?>

                                <?php foreach ($recentUsers as $user): ?>

                                    <tr>
                                        <td>#<?= (int)$user['user_id'] ?></td>

                                        <td>
                                            <strong>
                                                <?= htmlspecialchars($user['username']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($user['email']) ?>
                                        </td>

                                        <td>
                                            <span class="role-badge <?= $user['role'] ?>">
                                                <?= htmlspecialchars(ucfirst($user['role'])) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="status-badge <?= $user['status'] ?>">
                                                <?= htmlspecialchars(ucfirst($user['status'])) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(date(
                                                'd M Y',
                                                strtotime($user['created_at'])
                                            )) ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6" class="empty-message">
                                        No registered users found.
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