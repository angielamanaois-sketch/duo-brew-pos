
<?php
include("config.php");

// Inventory Staff account details
$fullname = "john";
$username = "jay";
$password = password_hash("john0987", PASSWORD_DEFAULT);
$role = "staff";

// Check if username already exists
$check = $conn->prepare("SELECT id FROM users WHERE username = ?");
$check->bind_param("s", $username);
$check->execute();

$result = $check->get_result();

if ($result->num_rows > 0) {
    echo "<h2>Staff account already exists.</h2>";
    exit();
}

// Insert Inventory Staff account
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

    echo "<h2>Inventory Staff account created successfully!</h2>";
    echo "<p><strong>Username:</strong> jay</p>";
    echo "<p><strong>Password:</strong> john0987</p>";
    echo "<p><strong>Role:</strong> staff</p>";

} else {

    echo "<h2>Error creating account</h2>";
    echo "<p>" . $stmt->error . "</p>";

}

$stmt->close();
$check->close();
$conn->close();
?>

