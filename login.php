<?php
session_start();

require_once __DIR__ . '/includes/db.php';

// If already logged in, redirect based on role
if (isset($_SESSION['user_id'])) {

    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: index.php");
    }

    exit;
}

$errors = [];
$loginIdentifier = "";

// Get registration success message, if available
$registrationSuccess = $_SESSION['registration_success'] ?? '';

// Clear the message so it only appears once
unset($_SESSION['registration_success']);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $loginIdentifier = trim($_POST["login_identifier"] ?? "");
    $password = $_POST["password"] ?? "";

    // Validate empty fields
    if ($loginIdentifier === "" || $password === "") {
        $errors[] = "Please enter your username/email and password.";
    } else {

        // Find account by username OR email
        $sql = "SELECT user_id, username, email, password,
                       profile_image, role, status
                FROM users
                WHERE username = ? OR email = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ss",
            $loginIdentifier,
            $loginIdentifier
        );

        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            // Check password
            if (password_verify($password, $user['password'])) {

                // Check whether the account is active
                if ($user['status'] !== 'active') {
                    $errors[] = "This account is inactive. Please contact an administrator.";
                } else {

                    // Create a new session ID after login
                    session_regenerate_id(true);

                    // Save account information in the session
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['profile_image'] = $user['profile_image'];
                    $_SESSION['role'] = $user['role'];

                    // Redirect based on user role
                    if ($user['role'] === 'admin') {
                        header("Location: admin/dashboard.php");
                    } else {
                        header("Location: index.php");
                    }

                    exit;
                }
            } else {
                $errors[] = "Incorrect username/email or password.";
            }
        } else {
            $errors[] = "Incorrect username/email or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Aegis Tech</title>

    <link rel="stylesheet" href="assets/css/account.css">
</head>

<body>

    <div class="account-container">

        <div class="account-card">

            <a href="index.php" class="brand">
                <span class="brand-icon">A</span>
                <span>Aegis <strong>Tech</strong></span>
            </a>

            <div class="account-heading">
                <p class="eyebrow">WELCOME BACK</p>
                <h1>Login</h1>
                <p>Sign in to continue your Aegis Tech experience.</p>
            </div>
            <?php if (!empty($registrationSuccess)): ?>

                <div class="message success">
                    <?= htmlspecialchars($registrationSuccess) ?>
                </div>

            <?php endif; ?>
            <?php if (!empty($errors)): ?>

                <div class="message error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

            <?php endif; ?>

            <form action="" method="POST" id="loginForm" novalidate>

                <div class="form-group">
                    <label for="login_identifier">Username or Email</label>

                    <input
                        type="text"
                        id="login_identifier"
                        name="login_identifier"
                        placeholder="Enter your username or email"
                        value="<?= htmlspecialchars($loginIdentifier) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required>
                </div>

                <button type="submit" class="register-button">
                    Login
                </button>

            </form>

            <div class="account-footer">
                Don't have an account?
                <a href="register.php">Register</a>
            </div>

            <a href="index.php" class="back-home">
                ← Back to Home
            </a>

        </div>

    </div>
    <script src="assets/js/login.js"></script>
</body>

</html>