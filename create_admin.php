<?php
include("config.php");

$fullname = "Administrator";
$username = "admin";
$password = password_hash("admin123", PASSWORD_DEFAULT);
$role = "admin";

$stmt = $conn->prepare(
    "INSERT INTO users (fullname, username, password, role)
     VALUES (?, ?, ?, ?)"
);

$stmt->bind_param("ssss", $fullname, $username, $password, $role);

if ($stmt->execute()) {
    echo "Admin account created successfully.<br>";
    echo "Username: admin<br>";
    echo "Password: admin123";
} else {
    echo "Error: " . $stmt->error;
}
?>