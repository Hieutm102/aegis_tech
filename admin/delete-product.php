
<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: products.php");
    exit;
}

// Validate CSRF token
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($csrfToken) ||
    !isset($_SESSION['product_csrf']) ||
    !hash_equals($_SESSION['product_csrf'], $csrfToken)
) {
    header("Location: products.php?error=invalid_request");
    exit;
}

// Validate product ID
$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

if (!$productId || $productId <= 0) {
    header("Location: products.php?error=invalid_product");
    exit;
}

// Soft-delete the product
$stmt = $conn->prepare(
    "UPDATE products
     SET status = 'deleted'
     WHERE product_id = ?
       AND status != 'deleted'"
);

$stmt->bind_param("i", $productId);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    $stmt->close();

    header("Location: products.php?deleted=1");
    exit;
}

$stmt->close();

header("Location: products.php?error=delete_failed");
exit;
