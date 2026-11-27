
<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

// Validate user ID
$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId || $userId < 1) {
    header("Location: users.php");
    exit;
}

// Retrieve user information
$stmt = $conn->prepare("
    SELECT user_id, username, email, profile_image,
           role, status, created_at, updated_at
    FROM users
    WHERE user_id = ?
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: users.php?error=not_found");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Details | Aegis Tech</title>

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
                <span>📊</span>Dashboard
            </a>

            <a href="users.php" class="nav-link active">
                <span>👥</span>User Management
            </a>

            <a href="../index.php" class="nav-link">
                <span>🏠</span>Back to Store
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
                <h1>User Details</h1>
                <p>View registered account information.</p>
            </div>

            <a href="users.php" class="store-button">
                ← Back to Users
            </a>

        </header>

        <section class="user-details-card">

            <!-- Profile Header -->
            <div class="user-details-profile">

                <?php if (!empty($user['profile_image'])): ?>

                    <img
                        src="../<?= htmlspecialchars(ltrim($user['profile_image'], '/')) ?>"
                        alt="User profile"
                        class="details-avatar"
                    >

                <?php else: ?>

                    <div class="details-avatar details-avatar-placeholder">
                        <?= htmlspecialchars(strtoupper(substr($user['username'], 0, 1))) ?>
                    </div>

                <?php endif; ?>

                <div class="details-profile-info">

                    <h2><?= htmlspecialchars($user['username']) ?></h2>

                    <p><?= htmlspecialchars($user['email']) ?></p>

                    <div class="details-badges">

                        <span class="role-badge <?= htmlspecialchars($user['role']) ?>">
                            <?= htmlspecialchars(ucfirst($user['role'])) ?>
                        </span>

                        <span class="status-badge <?= htmlspecialchars($user['status']) ?>">
                            <?= htmlspecialchars(ucfirst($user['status'])) ?>
                        </span>

                    </div>

                </div>

            </div>

            <div class="details-divider"></div>

            <!-- Account Information -->
            <h3>Account Information</h3>

            <div class="details-grid">

                <div class="details-item">
                    <span>User ID</span>
                    <strong>#<?= (int)$user['user_id'] ?></strong>
                </div>

                <div class="details-item">
                    <span>Username</span>
                    <strong><?= htmlspecialchars($user['username']) ?></strong>
                </div>

                <div class="details-item">
                    <span>Email Address</span>
                    <strong><?= htmlspecialchars($user['email']) ?></strong>
                </div>

                <div class="details-item">
                    <span>Account Role</span>
                    <strong><?= htmlspecialchars(ucfirst($user['role'])) ?></strong>
                </div>

                <div class="details-item">
                    <span>Account Status</span>
                    <strong><?= htmlspecialchars(ucfirst($user['status'])) ?></strong>
                </div>

                <div class="details-item">
                    <span>Registered Date</span>
                    <strong>
                        <?= htmlspecialchars(date('d M Y, H:i', strtotime($user['created_at']))) ?>
                    </strong>
                </div>

                <div class="details-item">
                    <span>Last Updated</span>
                    <strong>
                        <?= htmlspecialchars(date('d M Y, H:i', strtotime($user['updated_at']))) ?>
                    </strong>
                </div>

            </div>

            <!-- Actions -->
            <div class="details-actions">

                <a
                    href="edit-user.php?id=<?= (int)$user['user_id'] ?>"
                    class="save-user-button"
                >
                    ✏️ Edit Account
                </a>

                <a href="users.php" class="cancel-user-button">
                    Back to User List
                </a>

            </div>

        </section>

    </main>

</div>

</body>
</html>
