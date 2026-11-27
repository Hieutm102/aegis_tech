
<?php
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/auth.php';

$successMessage = '';
$errorMessage = '';

$name = '';
$email = '';
$subject = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || $email === '' || $subject === '' || $message === '') {
        $errorMessage = 'Please complete all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address.';
    } else {
        $successMessage = 'Your form has been submitted successfully for this demonstration.';
        $name = '';
        $email = '';
        $subject = '';
        $message = '';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Contact Aegis Tech for computer sales enquiries and customer support.">

    <title>Contact Us | Aegis Tech</title>

<link rel="stylesheet" href="assets/css/css.css">
    <script src="assets/js/js.js" defer></script>
</head>

<body>

    <!-- HEADER -->
    <header class="site-header">
        <div class="header-main container">

            <a href="index.php" class="brand" aria-label="Aegis Tech home">
                <span class="brand-symbol">A</span>
                <span class="brand-text">
                    <strong>AEGIS TECH</strong>
                    <small>BUILD YOUR DREAM PC</small>
                </span>
            </a>

            <form class="search-form" id="searchForm" role="search" action="index.php">
                <input
                    type="search"
                    id="searchInput"
                    name="search"
                    placeholder="Search products, brands, or categories..."
                    aria-label="Search products"
                    autocomplete="off">
                <button type="submit" aria-label="Search">⌕</button>
            </form>

            <div class="header-actions">

                <?php if (isLoggedIn()): ?>
                    <div class="account-menu">

                        <?php if (isAdmin()): ?>
                            <a href="admin/dashboard.php" class="header-link admin-shortcut">
                                <span>🛡️</span>
                                <span>Admin Dashboard</span>
                            </a>
                        <?php endif; ?>

                        <a href="profile.php" class="header-link">
                            <span class="action-icon">👤</span>
                            <span><?= htmlspecialchars($_SESSION['username']) ?></span>
                        </a>

                        <a href="logout.php" class="header-link">Logout</a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="header-link">
                        <span class="action-icon">👤</span>
                        <span>Login / Register</span>
                    </a>
                <?php endif; ?>

                <a href="cart.php" class="header-link cart-link" id="cartButton">
                    <span class="action-icon">🛒</span>
                    <span>Cart</span>
                    <span class="cart-count" id="cartCount">
                        <?= getCartCount() ?>
                    </span>
                </a>

            </div>
        </div>

        <!-- NAVIGATION -->
        <nav class="main-nav">
            <div class="container nav-inner">

                <button
                    type="button"
                    class="mobile-menu-button"
                    id="mobileMenuButton"
                    aria-label="Toggle navigation"
                    aria-expanded="false"
                    aria-controls="navLinks">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <div class="nav-links" id="navLinks">
                    <a href="index.php">Home</a>
                    <a href="index.php#products">Desktop PC</a>
                    <a href="index.php#products">Laptops</a>
                    <a href="index.php#products">Components</a>
                    <a href="index.php#products">Accessories</a>
                    <a href="contact.php" class="active">Contact Us</a>
                </div>

            </div>
        </nav>
    </header>

    <!-- MAIN CONTENT -->
    <main class="container contact-page">

        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span>/</span>
            <span>Contact Us</span>
        </div>

        <section class="contact-hero">
            <span class="eyebrow">WE ARE HERE TO HELP</span>
            <h1>Contact Aegis Tech</h1>
            <p>
                Have a question about our products or need assistance?
                Send us a message and our team will be happy to help.
            </p>
        </section>

        <section class="contact-layout">

            <!-- CONTACT INFORMATION -->
            <div class="contact-information">
                <span class="eyebrow">GET IN TOUCH</span>
                <h2>Let's talk about technology.</h2>
                <p class="contact-description">
                    Contact us for product enquiries, shopping assistance
                    or general questions about Aegis Tech.
                </p>

                <div class="contact-info-card">
                    <span class="contact-info-icon">✉</span>
                    <div>
                        <h3>Email</h3>
                        <p>support@aegistech.example</p>
                    </div>
                </div>

                <div class="contact-info-card">
                    <span class="contact-info-icon">☎</span>
                    <div>
                        <h3>Phone</h3>
                        <p>0123 456 789</p>
                    </div>
                </div>

                <div class="contact-info-card">
                    <span class="contact-info-icon">⌖</span>
                    <div>
                        <h3>Address</h3>
                        <p>Ho Chi Minh City, Vietnam</p>
                    </div>
                </div>

                <p class="contact-note">
                    <strong>Note:</strong> The contact details above are
                    demonstration information. Replace them with your actual
                    project details if required.
                </p>
            </div>

            <!-- CONTACT FORM -->
            <div class="contact-form-card">
                <h2>Send us a message</h2>
                <p>Complete the form below to submit your enquiry.</p>

                <?php if ($successMessage !== ''): ?>
                    <div class="form-message success-message" role="status">
                        <?= htmlspecialchars($successMessage) ?>
                    </div>
                <?php endif; ?>

                <?php if ($errorMessage !== ''): ?>
                    <div class="form-message error-message" role="alert">
                        <?= htmlspecialchars($errorMessage) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="contact.php" class="contact-form" id="contactForm">

                    <div class="form-field">
                        <label for="name">Full Name</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="<?= htmlspecialchars($name) ?>"
                            placeholder="Enter your name"
                            required>
                    </div>

                    <div class="form-field">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars($email) ?>"
                            placeholder="Enter your email"
                            required>
                    </div>

                    <div class="form-field">
                        <label for="subject">Subject</label>
                        <input
                            type="text"
                            id="subject"
                            name="subject"
                            value="<?= htmlspecialchars($subject) ?>"
                            placeholder="What is your enquiry about?"
                            required>
                    </div>

                    <div class="form-field">
                        <label for="message">Message</label>
                        <textarea
                            id="message"
                            name="message"
                            rows="6"
                            placeholder="Write your message here..."
                            required><?= htmlspecialchars($message) ?></textarea>
                    </div>

                    <button type="submit" class="button button-primary contact-submit">
                        Send Message
                    </button>

                </form>
            </div>

        </section>
    </main>

    <!-- FOOTER -->
    <footer class="site-footer" id="footer">
        <div class="container footer-inner">

            <div>
                <a href="index.php" class="brand footer-brand">
                    <span class="brand-symbol">A</span>
                    <span class="brand-text">
                        <strong>AEGIS TECH</strong>
                        <small>BUILD YOUR DREAM PC</small>
                    </span>
                </a>

                <p>Powering your next great idea.</p>
            </div>

            <p>
                © <?= date("Y") ?> Aegis Tech.
                Student project demonstration.
            </p>

        </div>
    </footer>

</body>
</html>
