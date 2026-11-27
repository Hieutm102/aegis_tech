<?php
session_start();

require_once __DIR__ . '/includes/db.php';

$errors = [];

$username = "";
$email = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get form values
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    // Validate username
    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = "Username must be between 3 and 50 characters.";
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate password
    if (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    // Confirm password
    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
    }

    // Check whether username or email already exists
    if (empty($errors)) {
        $checkSql = "SELECT user_id FROM users
                     WHERE username = ? OR email = ?";

        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("ss", $username, $email);
        $checkStmt->execute();

        $result = $checkStmt->get_result();

        if ($result->num_rows > 0) {
            $errors[] = "Username or email is already registered.";
        }

        $checkStmt->close();
    }

    // Insert new account
    if (empty($errors)) {

        // Hash the password before saving it
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $insertSql = "INSERT INTO users (username, email, password)
                      VALUES (?, ?, ?)";

        try {
            $insertStmt = $conn->prepare($insertSql);
            $insertStmt->bind_param(
                "sss",
                $username,
                $email,
                $hashedPassword
            );

            $insertStmt->execute();
            $insertStmt->close();

            // Store a success message for the login page
            $_SESSION['registration_success'] = "Account created successfully! You can now log in.";

            // Redirect to the login page
            header("Location: login.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | Aegis Tech</title>

    <link rel="stylesheet" href="assets/css/account.css">
    <script src="assets/js/register-validation.js" defer></script>
</head>

<body>

    <div class="account-container">

        <div class="account-card">

            <a href="index.php" class="brand">
                <span class="brand-icon">A</span>
                <span>Aegis <strong>Tech</strong></span>
            </a>

            <div class="account-heading">
                <p class="eyebrow">JOIN THE COMMUNITY</p>
                <h1>Create Account</h1>
                <p>Register to enjoy your Aegis Tech experience.</p>
            </div>

            

            <?php if (!empty($errors)): ?>

                <div class="message error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

            <?php endif; ?>

            <form action="" method="POST" id="registerForm">

                <div class="form-group">
                    <label for="username">Username</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Enter your username"
                        value="<?= htmlspecialchars($username) ?>"
                        minlength="3"
                        maxlength="50"
                        required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        value="<?= htmlspecialchars($email) ?>"
                        maxlength="100"
                        required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="At least 8 characters"
                        minlength="8"
                        required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Enter your password again"
                        minlength="8"
                        required>
                </div>

                <button type="submit" class="register-button">
                    Create Account
                </button>

            </form>

            <div class="account-footer">
                Already have an account?
                <a href="login.php">Login</a>
            </div>

            <a href="index.php" class="back-home">
                ← Back to Home
            </a>

        </div>

    </div>

</body>

</html>