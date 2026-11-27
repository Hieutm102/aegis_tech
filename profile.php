<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

require_once __DIR__ . '/includes/db.php';

$userId = (int)$_SESSION['user_id'];

$errors = [];
$success = '';

// Get current user information
$stmt = $conn->prepare("
    SELECT user_id, username, email, password, profile_image, role, status
    FROM users
    WHERE user_id = ?
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Allow only GET and POST requests
if (
    $_SERVER['REQUEST_METHOD'] !== 'GET' &&
    $_SERVER['REQUEST_METHOD'] !== 'POST'
) {
    http_response_code(405);
    exit('Method Not Allowed');
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    } else {

        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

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

        // Check whether username is already used
        if (empty($errors)) {
            $check = $conn->prepare("
                SELECT user_id FROM users
                WHERE username = ? AND user_id != ?
            ");

            $check->bind_param("si", $username, $userId);
            $check->execute();

            if ($check->get_result()->num_rows > 0) {
                $errors[] = "This username is already being used.";
            }

            $check->close();
        }

        // Check whether email is already used
        if (empty($errors)) {
            $check = $conn->prepare("
                SELECT user_id FROM users
                WHERE email = ? AND user_id != ?
            ");

            $check->bind_param("si", $email, $userId);
            $check->execute();

            if ($check->get_result()->num_rows > 0) {
                $errors[] = "This email address is already being used.";
            }

            $check->close();
        }

        // Validate password change
        $changePassword = (
            $currentPassword !== '' ||
            $newPassword !== '' ||
            $confirmPassword !== ''
        );

        if ($changePassword) {

            if ($currentPassword === '') {
                $errors[] = "Enter your current password to change it.";
            } elseif (!password_verify($currentPassword, $user['password'])) {
                $errors[] = "Your current password is incorrect.";
            }

            if (strlen($newPassword) < 8) {
                $errors[] = "Your new password must contain at least 8 characters.";
            }

            if ($newPassword !== $confirmPassword) {
                $errors[] = "The new password and confirmation do not match.";
            }
        }

        // Validate profile image
        $newImagePath = null;

        if (
            isset($_FILES['profile_image']) &&
            $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES['profile_image'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = "There was a problem uploading your image.";
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = "Profile image must not exceed 2 MB.";
            } else {

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file['tmp_name']);

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                $imageInfo = getimagesize($file['tmp_name']);

                if (
                    !isset($allowedTypes[$mimeType]) ||
                    $imageInfo === false
                ) {
                    $errors[] = "Only valid JPG, PNG and WEBP images are allowed.";
                } else {
                    $uploadDirectory = __DIR__ . '/uploads/profiles/';

                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }

                    $fileName = 'user_' . $userId . '_' .
                        bin2hex(random_bytes(8)) . '.' .
                        $allowedTypes[$mimeType];

                    $newImagePath = 'uploads/profiles/' . $fileName;
                }
            }
        }

        // Save changes
        if (empty($errors)) {

            $conn->begin_transaction();

            try {

                // Update username and email
                $update = $conn->prepare("
                    UPDATE users
                    SET username = ?, email = ?
                    WHERE user_id = ?
                ");

                $update->bind_param("ssi", $username, $email, $userId);
                $update->execute();
                $update->close();

                // Update password if requested
                if ($changePassword) {

                    $hashedPassword = password_hash(
                        $newPassword,
                        PASSWORD_DEFAULT
                    );

                    $passwordUpdate = $conn->prepare("
                        UPDATE users
                        SET password = ?
                        WHERE user_id = ?
                    ");

                    $passwordUpdate->bind_param(
                        "si",
                        $hashedPassword,
                        $userId
                    );

                    $passwordUpdate->execute();
                    $passwordUpdate->close();
                }

                // Save new profile image
                if ($newImagePath !== null) {

                    if (!move_uploaded_file(
                        $file['tmp_name'],
                        __DIR__ . '/' . $newImagePath
                    )) {
                        throw new RuntimeException(
                            "Unable to save the uploaded profile image."
                        );
                    }

                    $imageUpdate = $conn->prepare("
                        UPDATE users
                        SET profile_image = ?
                        WHERE user_id = ?
                    ");

                    $imageUpdate->bind_param(
                        "si",
                        $newImagePath,
                        $userId
                    );

                    $imageUpdate->execute();
                    $imageUpdate->close();
                }

                $conn->commit();

                // Update session information
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;

                // Refresh user information
                $stmt = $conn->prepare("
                    SELECT user_id, username, email, password,
                           profile_image, role, status
                    FROM users
                    WHERE user_id = ?
                ");

                $stmt->bind_param("i", $userId);
                $stmt->execute();

                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!empty($user['profile_image'])) {
                    $_SESSION['profile_image'] = $user['profile_image'];
                }

                $success = "Your profile has been updated successfully!";
            } catch (Throwable $e) {

                $conn->rollback();

                $errors[] = "Unable to update your profile. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | Aegis Tech</title>

    <link rel="stylesheet" href="assets/css/profile.css">
</head>

<body>

    <header class="profile-header">

        <a href="index.php" class="profile-brand">
            <span class="brand-icon">A</span>
            <span>Aegis <strong>Tech</strong></span>
        </a>

        <nav>
            <a href="index.php">Back to Store</a>
            <a href="logout.php">Logout</a>
        </nav>

    </header>

    <main class="profile-container">

        <div class="profile-title">
            <p>AEGIS TECH / ACCOUNT</p>
            <h1>My Profile</h1>
            <span>Manage your personal information and account security.</span>
        </div>

        <section class="profile-card">

            <div class="profile-card-heading">
                <h2>Account Information</h2>
                <span class="account-role">
                    <?= htmlspecialchars(ucfirst($user['role'])) ?>
                </span>
            </div>

            <?php if ($success !== ''): ?>
                <div class="profile-message success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="profile-message error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <!-- Profile Picture -->
                <div class="profile-image-section">

                    <?php if (!empty($user['profile_image'])): ?>

                        <img
                            src="<?= htmlspecialchars($user['profile_image']) ?>"
                            alt="Profile picture"
                            class="profile-image">

                    <?php else: ?>

                        <div class="profile-image profile-image-placeholder">
                            <?= htmlspecialchars(strtoupper(substr($user['username'], 0, 1))) ?>
                        </div>

                    <?php endif; ?>

                    <div class="image-upload-info">
                        <label for="profile_image">Profile Picture</label>

                        <input
                            type="file"
                            id="profile_image"
                            name="profile_image"
                            accept=".jpg,.jpeg,.png,.webp">

                        <small>JPG, PNG or WEBP. Maximum size: 2 MB.</small>
                    </div>

                </div>

                <div class="profile-divider"></div>

                <!-- Personal Information -->
                <h3>Personal Information</h3>

                <div class="profile-form-grid">

                    <div class="profile-field">
                        <label for="username">Username</label>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            maxlength="50"
                            value="<?= htmlspecialchars($user['username']) ?>"
                            required>
                    </div>

                    <div class="profile-field">
                        <label for="email">Email Address</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            maxlength="100"
                            value="<?= htmlspecialchars($user['email']) ?>"
                            required>
                    </div>

                    <div class="profile-field">
                        <label>Account Status</label>

                        <input
                            type="text"
                            value="<?= htmlspecialchars(ucfirst($user['status'])) ?>"
                            disabled>
                    </div>

                    <div class="profile-field">
                        <label>Account Role</label>

                        <input
                            type="text"
                            value="<?= htmlspecialchars(ucfirst($user['role'])) ?>"
                            disabled>
                    </div>

                </div>

                <div class="profile-divider"></div>

                <!-- Password -->
                <h3>Change Password</h3>

                <p class="password-description">
                    Leave these fields empty if you do not want to change your password.
                </p>

                <div class="profile-form-grid">

                    <div class="profile-field">
                        <label for="current_password">Current Password</label>

                        <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            autocomplete="current-password">
                    </div>

                    <div class="profile-field">
                        <label for="new_password">New Password</label>

                        <input
                            type="password"
                            id="new_password"
                            name="new_password"
                            autocomplete="new-password">
                    </div>

                    <div class="profile-field">
                        <label for="confirm_password">Confirm New Password</label>

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            autocomplete="new-password">
                    </div>

                </div>

                <div class="profile-actions">

                    <button type="submit" class="save-profile-button">
                        Save Changes
                    </button>

                    <a href="index.php" class="cancel-profile-button">
                        Cancel
                    </a>

                </div>

            </form>

        </section>

    </main>

</body>

</html>