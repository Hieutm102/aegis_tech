<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

// Get user ID from URL or submitted form
$userId = filter_input(
    $_SERVER['REQUEST_METHOD'] === 'POST' ? INPUT_POST : INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$userId || $userId < 1) {
    header("Location: users.php");
    exit;
}

// Prevent deleting the currently logged-in administrator
if ((int)$userId === (int)$_SESSION['user_id']) {
    header("Location: users.php?error=self_delete");
    exit;
}

// Get account information
$stmt = $conn->prepare("
    SELECT user_id, username, email, role, status
    FROM users
    WHERE user_id = ?
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: users.php?error=not_found");
    exit;
}

$error = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Allow only GET for confirmation and POST for deletion
if (
    $_SERVER['REQUEST_METHOD'] !== 'GET' &&
    $_SERVER['REQUEST_METHOD'] !== 'POST'
) {
    http_response_code(405);
    exit('Method Not Allowed');
}

// Process deletion only after confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        $error = "Invalid request. Please refresh the page and try again.";
    } else {

        try {
            $deleteStmt = $conn->prepare("
                DELETE FROM users
                WHERE user_id = ?
            ");

            $deleteStmt->bind_param("i", $userId);
            $deleteStmt->execute();

            $deleteStmt->close();

            header("Location: users.php?deleted=1");
            exit;
        } catch (mysqli_sql_exception $e) {
            // The account may be referenced by another table
            $error = "This account could not be deleted because it may be linked to other records.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Confirm Account Deletion | Aegis Tech</title>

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
                    <h1>Delete User Account</h1>
                    <p>Review the account before confirming deletion.</p>
                </div>

                <a href="users.php" class="store-button">
                    ← Back to Users
                </a>

            </header>

            <section class="delete-user-section">

                <div class="delete-warning-icon">⚠️</div>

                <h2>Are you sure you want to delete this account?</h2>

                <p class="delete-warning-text">
                    This action cannot be undone. The account will be permanently
                    removed from the Aegis Tech database.
                </p>

                <div class="delete-user-details">

                    <div>
                        <span>User ID</span>
                        <strong>#<?= (int)$user['user_id'] ?></strong>
                    </div>

                    <div>
                        <span>Username</span>
                        <strong><?= htmlspecialchars($user['username']) ?></strong>
                    </div>

                    <div>
                        <span>Email</span>
                        <strong><?= htmlspecialchars($user['email']) ?></strong>
                    </div>

                    <div>
                        <span>Role</span>
                        <strong><?= htmlspecialchars(ucfirst($user['role'])) ?></strong>
                    </div>

                    <div>
                        <span>Status</span>
                        <strong><?= htmlspecialchars(ucfirst($user['status'])) ?></strong>
                    </div>

                </div>

                <?php if ($error !== ''): ?>

                    <div class="form-message error-message">
                        <?= htmlspecialchars($error) ?>
                    </div>

                <?php endif; ?>

                <form method="POST" class="delete-user-actions">

                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int)$user['user_id'] ?>">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <button type="submit" class="confirm-delete-button">
                        Yes, Delete Account
                    </button>

                    <a href="users.php" class="cancel-user-button">
                        Cancel
                    </a>

                </form>

            </section>

        </main>

    </div>

</body>

</html>