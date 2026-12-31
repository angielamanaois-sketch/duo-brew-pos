<?php
include("config.php");

// Cashier account details
$fullname = "zy";
$username = "zyrill";
$password = password_hash("zy0123", PASSWORD_DEFAULT);
$role = "cashier";

// Check if username already exists
$check = $conn->prepare("SELECT id FROM users WHERE username = ?");
$check->bind_param("s", $username);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    echo "Cashier account already exists.";
    exit();
}

// Insert cashier account
$stmt = $conn->prepare(
    "INSERT INTO users (fullname, username, password, role)
     VALUES (?, ?, ?, ?)"
);

$stmt->bind_param(
    "ssss",
    $fullname,
    $username,
    $password,
    $role
);

if ($stmt->execute()) {
    echo "<h2>Cashier account created successfully!</h2>";
    echo "<p><strong>Username:</strong> zyrill</p>";
    echo "<p><strong>Password:</strong> zy0123</p>";
    echo "<p><strong>Role:</strong> cashier</p>";
} else {
    echo "Error creating cashier account: " . $stmt->error;
}

$stmt->close();
$check->close();
$conn->close();
?>
