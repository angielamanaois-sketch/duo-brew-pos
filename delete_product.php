<?php

session_start();
include("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (
    !isset($_GET['id']) ||
    !is_numeric($_GET['id'])
) {
    die("Invalid product ID.");
}

$id = (int) $_GET['id'];


/*
----------------------------------------
GET IMAGE
----------------------------------------
*/

$stmt = $conn->prepare("
    SELECT image
    FROM products
    WHERE id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Product not found.");
}

$product = $result->fetch_assoc();

$stmt->close();


/*
----------------------------------------
DELETE PRODUCT
----------------------------------------
*/

$stmt = $conn->prepare("
    DELETE FROM products
    WHERE id = ?
");

$stmt->bind_param("i", $id);

if ($stmt->execute()) {

    if (
        !empty($product['image']) &&
        file_exists(
            "uploads/" . $product['image']
        )
    ) {

        unlink(
            "uploads/" . $product['image']
        );

    }

}

$stmt->close();

header("Location: products.php");
exit();

?>