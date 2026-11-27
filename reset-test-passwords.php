<?php

require_once __DIR__ . '/includes/db.php';

// Set the admin password
$adminPassword = password_hash("Admin123!", PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "UPDATE users SET password = ? WHERE username = 'admin'"
);

$stmt->bind_param("s", $adminPassword);
$stmt->execute();

echo "Admin password updated successfully!<br>";

// Set the guest password
$guestPassword = password_hash("Guest123!", PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "UPDATE users SET password = ? WHERE username = 'guest'"
);

$stmt->bind_param("s", $guestPassword);
$stmt->execute();

echo "Guest password updated successfully!";

$stmt->close();
$conn->close();

?>