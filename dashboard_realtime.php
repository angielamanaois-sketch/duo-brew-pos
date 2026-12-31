<?php
session_start();
include("config.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit();
}

/* TODAY */
$stmt = $conn->prepare("
    SELECT
        COALESCE(SUM(total), 0) AS sales,
        COUNT(*) AS orders
    FROM orders
    WHERE DATE(order_date) = CURDATE()
");
$stmt->execute();
$today = $stmt->get_result()->fetch_assoc();

/* MONTH */
$stmt = $conn->prepare("
    SELECT
        COALESCE(SUM(total), 0) AS sales,
        COUNT(*) AS orders
    FROM orders
    WHERE YEAR(order_date) = YEAR(CURDATE())
    AND MONTH(order_date) = MONTH(CURDATE())
");
$stmt->execute();
$month = $stmt->get_result()->fetch_assoc();

/* TOTAL */
$result = $conn->query("
    SELECT
        COALESCE(SUM(total), 0) AS revenue,
        COUNT(*) AS orders
    FROM orders
");
$overall = $result->fetch_assoc();

/* PRODUCTS */
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM products
");
$total_products = $result->fetch_assoc()['total'];

/* LOW STOCK */
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM products
    WHERE stock <= 5
");
$low_stock = $result->fetch_assoc()['total'];

/* BEST SELLING */
$best_products = $conn->query("
    SELECT
        products.product_name,
        SUM(order_items.quantity) AS total_sold
    FROM order_items
    INNER JOIN products
        ON order_items.product_id = products.id
    GROUP BY order_items.product_id
    ORDER BY total_sold DESC
    LIMIT 5
");

/* RECENT SALES */
$recent_sales = $conn->query("
    SELECT
        orders.id,
        orders.total,
        orders.order_date,
        users.fullname
    FROM orders
    INNER JOIN users
        ON orders.user_id = users.id
    ORDER BY orders.order_date DESC
    LIMIT 10
");

$data = [
    "today_sales" => number_format($today['sales'], 2),
    "today_orders" => $today['orders'],

    "monthly_sales" => number_format($month['sales'], 2),
    "monthly_orders" => $month['orders'],

    "total_revenue" => number_format($overall['revenue'], 2),
    "total_orders" => $overall['orders'],

    "total_products" => $total_products,
    "low_stock" => $low_stock,

    "best_products" => [],
    "recent_sales" => []
];

while ($product = $best_products->fetch_assoc()) {
    $data["best_products"][] = [
        "name" => $product['product_name'],
        "sold" => $product['total_sold']
    ];
}

while ($sale = $recent_sales->fetch_assoc()) {
    $data["recent_sales"][] = [
        "id" => $sale['id'],
        "fullname" => $sale['fullname'],
        "total" => number_format($sale['total'], 2)
    ];
}

header("Content-Type: application/json");

echo json_encode($data);