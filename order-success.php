
<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/products.php';

$userId = (int) $_SESSION['user_id'];
$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId || $orderId <= 0) {
    header("Location: index.php");
    exit;
}

// Get the order belonging to the logged-in customer.
$stmt = $conn->prepare(
    "SELECT *
     FROM orders
     WHERE order_id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $orderId, $userId);
$stmt->execute();

$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    header("Location: index.php");
    exit;
}

// Get the products belonging to this order.
$itemStmt = $conn->prepare(
    "SELECT *
     FROM order_items
     WHERE order_id = ?"
);

$itemStmt->bind_param("i", $orderId);
$itemStmt->execute();

$items = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$itemStmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order Confirmation | Aegis Tech</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            background: #0b0e17;
            color: #f8fafc;
            font-family: Arial, sans-serif;
        }

        .confirmation-container {
            max-width: 750px;
            margin: 40px auto;
            padding: 35px;
            background: #151827;
            border: 1px solid #30364a;
            border-radius: 15px;
        }

        .success-icon {
            text-align: center;
            font-size: 60px;
            color: #22c55e;
        }

        h1 {
            text-align: center;
            color: #22c55e;
        }

        .message {
            text-align: center;
            color: #a1a1aa;
            margin-bottom: 30px;
        }

        .order-info {
            background: #202638;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin: 12px 0;
        }

        .info-row span {
            color: #a1a1aa;
        }

        .info-row strong {
            text-align: right;
            overflow-wrap: anywhere;
        }

        h2 {
            font-size: 20px;
            margin-bottom: 20px;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #30364a;
        }

        .order-item strong {
            color: #06b6d4;
            text-align: right;
        }

        .order-total {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
            font-size: 20px;
            font-weight: bold;
        }

        .order-total strong {
            color: #06b6d4;
        }

        .home-button {
            display: block;
            text-align: center;
            margin-top: 30px;
            padding: 14px;
            background: linear-gradient(135deg, #8b5cf6, #06b6d4);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
        }

        @media (max-width: 500px) {
            .confirmation-container {
                padding: 20px;
            }

            .info-row,
            .order-item {
                font-size: 14px;
            }
        }
    </style>
</head>

<body>

    <main class="confirmation-container">

        <div class="success-icon">✓</div>

        <h1>Order Placed Successfully!</h1>

        <p class="message">
            Thank you for shopping with Aegis Tech.
            Your order has been received.
        </p>

        <section class="order-info">

            <div class="info-row">
                <span>Order ID</span>
                <strong>#<?= (int) $order['order_id'] ?></strong>
            </div>

            <div class="info-row">
                <span>Customer</span>
                <strong><?= htmlspecialchars($order['customer_name']) ?></strong>
            </div>

            <div class="info-row">
                <span>Email</span>
                <strong><?= htmlspecialchars($order['customer_email']) ?></strong>
            </div>

            <div class="info-row">
                <span>Phone</span>
                <strong><?= htmlspecialchars($order['phone']) ?></strong>
            </div>

            <div class="info-row">
                <span>Shipping Address</span>
                <strong><?= htmlspecialchars($order['shipping_address']) ?></strong>
            </div>

            <div class="info-row">
                <span>Payment Method</span>
                <strong><?= htmlspecialchars($order['payment_method']) ?></strong>
            </div>

            <div class="info-row">
                <span>Order Status</span>
                <strong><?= htmlspecialchars(ucfirst($order['order_status'])) ?></strong>
            </div>

            <div class="info-row">
                <span>Order Date</span>
                <strong><?= htmlspecialchars($order['created_at']) ?></strong>
            </div>

        </section>

        <h2>Order Items</h2>

        <?php foreach ($items as $item): ?>

            <div class="order-item">

                <div>
                    <strong>
                        <?= htmlspecialchars($item['product_name']) ?>
                    </strong>

                    <p>
                        Quantity: <?= (int) $item['quantity'] ?>
                    </p>
                </div>

                <strong>
                    <?= money($item['subtotal']) ?>
                </strong>

            </div>

        <?php endforeach; ?>

        <div class="order-total">
            <span>Total</span>
            <strong><?= money($order['total_amount']) ?></strong>
        </div>

        <a href="index.php" class="home-button">
            Continue Shopping
        </a>

    </main>

</body>
</html>
