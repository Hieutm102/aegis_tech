<?php
require_once __DIR__ . '/includes/auth.php';

requireLogin();

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/products.php';
require_once __DIR__ . '/includes/cart.php';

// Get the logged-in customer's information.
$userId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT username, email FROM users WHERE user_id = ?"
);
$stmt->bind_param("i", $userId);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: logout.php");
    exit;
}

// Check whether the cart contains valid products.
$cartItems = [];
$cartTotal = 0;

foreach ($_SESSION['cart'] as $productId => $quantity) {
    $productId = (int) $productId;
    $quantity = (int) $quantity;

    if ($quantity <= 0 || !isset($products[$productId])) {
        continue;
    }

    $product = $products[$productId];
    $subtotal = $product['price'] * $quantity;

    $cartItems[] = [
        'id' => $productId,
        'name' => $product['name'],
        'price' => $product['price'],
        'image' => $product['image'],
        'quantity' => $quantity,
        'subtotal' => $subtotal
    ];

    $cartTotal += $subtotal;
}

// Redirect if the cart is empty.
if (empty($cartItems)) {
    header("Location: cart.php");
    exit;
}

// Create CSRF token.
if (empty($_SESSION['checkout_csrf'])) {
    $_SESSION['checkout_csrf'] = bin2hex(random_bytes(32));
}

$errors = [];
$formValid = false;

// Default form values.
$customerName = $user['username'];
$customerEmail = $user['email'];
$phone = '';
$address = '';
$paymentMethod = 'cod';

// Validate the checkout form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $customerName = trim($_POST['customer_name'] ?? '');
    $customerEmail = trim($_POST['customer_email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['shipping_address'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? '';

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals(
            $_SESSION['checkout_csrf'],
            $csrfToken
        )
    ) {
        $errors[] = "Invalid form submission. Please refresh the page.";
    }

    if ($customerName === '' || strlen($customerName) > 100) {
        $errors[] = "Please enter a valid customer name.";
    }

    if (
        !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)
        || strlen($customerEmail) > 100
    ) {
        $errors[] = "Please enter a valid email address.";
    }

    if (!preg_match('/^[0-9+\-\s()]{8,20}$/', $phone)) {
        $errors[] = "Please enter a valid phone number.";
    }

    if ($address === '' || strlen($address) > 2000) {
        $errors[] = "Please enter a valid shipping address.";
    }

    if ($paymentMethod !== 'cod') {
        $errors[] = "Please select a valid payment method.";
    }

    if (empty($errors)) {
        $formValid = true;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | Aegis Tech</title>

    <link rel="stylesheet" href="assets/css/checkout.css">
</head>

<body>

    <div class="checkout-container">

        <header class="checkout-header">

            <a href="index.php" class="logo">
                AEGIS <span>TECH</span>
            </a>

            <a href="cart.php" class="back-link">
                ← Back to Cart
            </a>

        </header>

        <main>

            <div class="page-heading">
                <h1>Checkout</h1>
                <p>Complete your information to prepare your order.</p>
            </div>

            <?php if ($formValid): ?>

                <div class="success-message">
                    <h3>Information validated successfully!</h3>
                    <p>
                        Your checkout information is valid.
                        Order placement will be enabled in the next step.
                    </p>
                </div>

            <?php endif; ?>

            <?php if (!empty($errors)): ?>

                <div class="error-message">
                    <?php foreach ($errors as $error): ?>
                        <p>
                            <?= htmlspecialchars($error) ?>
                        </p>
                    <?php endforeach; ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="checkout.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['checkout_csrf']) ?>">

                <div class="checkout-layout">

                    <!-- CUSTOMER INFORMATION -->

                    <section class="checkout-form">

                        <div class="section-heading">
                            <h2>Customer Information</h2>
                            <p>Logged in as <?= htmlspecialchars($user['username']) ?></p>
                        </div>

                        <div class="form-group">

                            <label for="customer_name">Full Name</label>

                            <input
                                type="text"
                                id="customer_name"
                                name="customer_name"
                                maxlength="100"
                                value="<?= htmlspecialchars($customerName) ?>"
                                required>

                        </div>

                        <div class="form-group">

                            <label for="customer_email">Email Address</label>

                            <input
                                type="email"
                                id="customer_email"
                                name="customer_email"
                                maxlength="100"
                                value="<?= htmlspecialchars($customerEmail) ?>"
                                required>

                        </div>

                        <div class="form-group">

                            <label for="phone">Phone Number</label>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                maxlength="20"
                                placeholder="Enter your phone number"
                                value="<?= htmlspecialchars($phone) ?>"
                                required>

                        </div>

                        <div class="form-group">

                            <label for="shipping_address">
                                Shipping Address
                            </label>

                            <textarea
                                id="shipping_address"
                                name="shipping_address"
                                rows="4"
                                maxlength="2000"
                                placeholder="Enter your complete delivery address"
                                required><?= htmlspecialchars($address) ?></textarea>

                        </div>

                        <div class="section-heading payment-heading">
                            <h2>Payment Method</h2>
                        </div>

                        <label class="payment-option">

                            <input
                                type="radio"
                                name="payment_method"
                                value="cod"
                                <?= $paymentMethod === 'cod' ? 'checked' : '' ?>>

                            <span>
                                <strong>Cash on Delivery (COD)</strong>
                                <small>Pay when your computer is delivered.</small>
                            </span>

                        </label>

                        <button type="submit" class="place-order-button">
                            Validate Checkout Information
                        </button>

                    </section>

                    <!-- ORDER SUMMARY -->

                    <aside class="order-summary">

                        <h2>Your Order</h2>

                        <div class="order-items">

                            <?php foreach ($cartItems as $item): ?>

                                <div class="order-item">

                                    <img
                                        src="<?= htmlspecialchars($item['image']) ?>"
                                        alt="<?= htmlspecialchars($item['name']) ?>">

                                    <div class="item-information">

                                        <h3>
                                            <?= htmlspecialchars($item['name']) ?>
                                        </h3>

                                        <p>
                                            Quantity: <?= $item['quantity'] ?>
                                        </p>

                                        <strong>
                                            <?= money($item['subtotal']) ?>
                                        </strong>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <div class="summary-divider"></div>

                        <div class="summary-row">
                            <span>Subtotal</span>
                            <strong><?= money($cartTotal) ?></strong>
                        </div>

                        <div class="summary-row">
                            <span>Shipping</span>
                            <strong>Calculated later</strong>
                        </div>

                        <div class="summary-divider"></div>

                        <div class="summary-total">
                            <span>Total</span>
                            <strong><?= money($cartTotal) ?></strong>
                        </div>

                        <p class="summary-note">
                            Shipping charges are not included yet.
                        </p>

                    </aside>

                </div>

            </form>

        </main>

        <footer class="checkout-footer">
            &copy; <?= date('Y') ?> Aegis Tech. All rights reserved.
        </footer>

    </div>

</body>

</html>