<?php

session_start();
include("config.php");

header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "Not logged in"
    ]);
    exit();
}

$result = $conn->query("
    SELECT
        id,
        product_name,
        category,
        price,
        stock,
        image
    FROM products
    ORDER BY product_name ASC
");

$products = [];

while ($row = $result->fetch_assoc()) {

    $products[] = [
        "id" => $row['id'],
        "product_name" => $row['product_name'],
        "category" => $row['category'],
        "price" => $row['price'],
        "stock" => $row['stock'],
        "image" => $row['image']
    ];

}

echo json_encode([
    "success" => true,
    "products" => $products
]);

?>