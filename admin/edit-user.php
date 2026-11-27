
<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

// Get user ID
$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId || $userId < 1) {
    header("Location: users.php");
    exit;
}

// Get user information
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
    header("Location: users.php");
    exit;
}

// Check whether this is the currently logged-in administrator
$isOwnAccount = ((int)$userId === (int)$_SESSION['user_id']);

$errors = [];
$success = false;

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] !== 'GET' &&
    $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    } else {

        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        $role = $_POST['role'] ?? '';
        $status = $_POST['status'] ?? '';

        // Validate username
        if ($username === '') {
            $errors[] = "Username is required.";
        } elseif (strlen($username) > 50) {
            $errors[] = "Username cannot exceed 50 characters.";
        }

        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        } elseif (strlen($email) > 100) {
            $errors[] = "Email cannot exceed 100 characters.";
        }

        // Validate role
        if (!in_array($role, ['admin', 'user'], true)) {
            $errors[] = "Invalid account role.";
        }

        // Validate status
        if (!in_array($status, ['active', 'inactive'], true)) {
            $errors[] = "Invalid account status.";
        }

        // Prevent administrators from changing their own access
        if ($isOwnAccount) {
            $role = $user['role'];
            $status = $user['status'];
        }

        // Check duplicate username
        if (empty($errors)) {
            $checkUsername = $conn->prepare("
                SELECT user_id
                FROM users
                WHERE username = ? AND user_id != ?
            ");

            $checkUsername->bind_param("si", $username, $userId);
            $checkUsername->execute();

            if ($checkUsername->get_result()->num_rows > 0) {
                $errors[] = "This username is already being used.";
            }

            $checkUsername->close();
        }

        // Check duplicate email
        if (empty($errors)) {
            $checkEmail = $conn->prepare("
                SELECT user_id
                FROM users
                WHERE email = ? AND user_id != ?
            ");

            $checkEmail->bind_param("si", $email, $userId);
            $checkEmail->execute();

            if ($checkEmail->get_result()->num_rows > 0) {
                $errors[] = "This email address is already being used.";
            }

            $checkEmail->close();
        }

        // Update account
        if (empty($errors)) {

            $update = $conn->prepare("
                UPDATE users
                SET username = ?,
                    email = ?,
                    role = ?,
                    status = ?
                WHERE user_id = ?
            ");

            $update->bind_param(
                "ssssi",
                $username,
                $email,
                $role,
                $status,
                $userId
            );

            if ($update->execute()) {

                $success = true;

                // Update current session if editing own account
                if ($isOwnAccount) {
                    $_SESSION['username'] = $username;
                    $_SESSION['email'] = $email;
                }

                // Refresh displayed user information
                $user['username'] = $username;
                $user['email'] = $email;
                $user['role'] = $role;
                $user['status'] = $status;

            } else {
                $errors[] = "Unable to update this account.";
            }

            $update->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit User | Aegis Tech</title>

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
                <h1>Edit User Account</h1>
                <p>Update account information and permissions.</p>
            </div>

            <a href="users.php" class="store-button">
                ← Back to Users
            </a>

        </header>

        <section class="edit-user-section">

            <div class="edit-user-heading">
                <h2>Account Information</h2>
                <p>Editing account #<?= (int)$user['user_id'] ?></p>
            </div>

            <?php if ($success): ?>
                <div class="form-message success-message">
                    Account updated successfully!
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="form-message error-message">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($isOwnAccount): ?>
                <div class="form-message info-message">
                    You are editing your own account. Your role and status cannot be changed here.
                </div>
            <?php endif; ?>

            <form method="POST" class="edit-user-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                >

                <div class="form-field">
                    <label for="username">Username</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        maxlength="50"
                        value="<?= htmlspecialchars($user['username']) ?>"
                        required
                    >
                </div>

                <div class="form-field">
                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="100"
                        value="<?= htmlspecialchars($user['email']) ?>"
                        required
                    >
                </div>

                <div class="form-field">
                    <label for="role">Account Role</label>

                    <select
                        id="role"
                        name="role"
                        <?= $isOwnAccount ? 'disabled' : '' ?>
                    >
                        <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>
                            User
                        </option>

                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>
                            Admin
                        </option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="status">Account Status</label>

                    <select
                        id="status"
                        name="status"
                        <?= $isOwnAccount ? 'disabled' : '' ?>
                    >
                        <option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>
                            Active
                        </option>

                        <option value="inactive" <?= $user['status'] === 'inactive' ? 'selected' : '' ?>>
                            Inactive
                        </option>
                    </select>
                </div>

                <div class="edit-user-actions">

                    <button type="submit" class="save-user-button">
                        Save Changes
                    </button>

                    <a href="users.php" class="cancel-user-button">
                        Cancel
                    </a>

                </div>

            </form>

        </section>

    </main>

</div>

</body>
</html>
