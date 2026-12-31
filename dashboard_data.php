<?php

session_start();
include("config.php");

/*
|--------------------------------------------------------------------------
| ADMIN ACCESS ONLY
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}




/*
|--------------------------------------------------------------------------
| TODAY
|--------------------------------------------------------------------------
*/

$today_sales = 0;
$today_orders = 0;

$stmt = $conn->prepare("
    SELECT
        COALESCE(SUM(total), 0) AS sales,
        COUNT(*) AS orders
    FROM orders
    WHERE DATE(order_date) = CURDATE()
");

$stmt->execute();

$result = $stmt->get_result();

$today = $result->fetch_assoc();

$today_sales = $today['sales'];
$today_orders = $today['orders'];


/*
|--------------------------------------------------------------------------
| THIS MONTH
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        COALESCE(SUM(total), 0) AS sales,
        COUNT(*) AS orders
    FROM orders
    WHERE YEAR(order_date) = YEAR(CURDATE())
    AND MONTH(order_date) = MONTH(CURDATE())
");

$stmt->execute();

$result = $stmt->get_result();

$month = $result->fetch_assoc();

$monthly_sales = $month['sales'];
$monthly_orders = $month['orders'];


/*
|--------------------------------------------------------------------------
| TOTAL SALES
|--------------------------------------------------------------------------
*/

$result = $conn->query("
    SELECT
        COALESCE(SUM(total), 0) AS revenue,
        COUNT(*) AS orders
    FROM orders
");

$overall = $result->fetch_assoc();

$total_revenue = $overall['revenue'];
$total_orders = $overall['orders'];


/*
|--------------------------------------------------------------------------
| TOTAL PRODUCTS
|--------------------------------------------------------------------------
*/

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM products
");

$total_products =
    $result->fetch_assoc()['total'];


/*
|--------------------------------------------------------------------------
| LOW STOCK
|--------------------------------------------------------------------------
*/

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM products
    WHERE stock <= 5
");

$low_stock =
    $result->fetch_assoc()['total'];


/*
|--------------------------------------------------------------------------
| BEST SELLING PRODUCTS
|--------------------------------------------------------------------------
*/

$best_products = $conn->query("
    SELECT
        products.product_name,
        SUM(order_items.quantity) AS total_sold

    FROM order_items

    INNER JOIN products
        ON order_items.product_id =
           products.id

    GROUP BY
        order_items.product_id

    ORDER BY
        total_sold DESC

    LIMIT 5
");


/*
|--------------------------------------------------------------------------
| RECENT SALES
|--------------------------------------------------------------------------
*/

$recent_sales = $conn->query("
    SELECT
        orders.id,
        orders.total,
        orders.order_date,
        users.fullname

    FROM orders

    INNER JOIN users
        ON orders.user_id = users.id

    ORDER BY
        orders.order_date DESC

    LIMIT 10
");

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    color: #333;
}


/* SIDEBAR */

.sidebar {
    position: fixed;

    left: 0;
    top: 0;

    width: 240px;
    height: 100vh;

    background: #5a3825;

    padding: 25px 15px;

    color: white;
}

.sidebar h2 {
    text-align: center;
    margin-bottom: 30px;
}

.sidebar a {
    display: block;

    color: white;

    text-decoration: none;

    padding: 13px 15px;

    margin-bottom: 7px;

    border-radius: 7px;
}

.sidebar a:hover {
    background: #7b4d30;
}


/* MAIN */

.main {
    margin-left: 240px;
    padding: 30px;
}


/* HEADER */

.header {
    display: flex;

    justify-content: space-between;
    align-items: center;

    margin-bottom: 25px;
}

.header h1 {
    margin: 0;
    color: #5a3825;
}


/* CARDS */

.cards {
    display: grid;

    grid-template-columns:
        repeat(auto-fit, minmax(210px, 1fr));

    gap: 20px;

    margin-bottom: 30px;
}

.card {
    background: white;

    padding: 22px;

    border-radius: 12px;

    box-shadow:
        0 3px 12px rgba(0,0,0,0.08);
}

.card-title {
    color: #777;

    font-size: 14px;
}

.card-value {
    margin-top: 8px;

    font-size: 28px;

    font-weight: bold;

    color: #5a3825;
}


/* CONTENT */

.content {
    display: grid;

    grid-template-columns:
        1fr 1fr;

    gap: 25px;
}

.panel {
    background: white;

    padding: 20px;

    border-radius: 12px;

    box-shadow:
        0 3px 12px rgba(0,0,0,0.08);
}

.panel h2 {
    margin-top: 0;

    color: #5a3825;
}


/* TABLE */

table {
    width: 100%;

    border-collapse: collapse;
}

th,
td {
    padding: 11px;

    border-bottom: 1px solid #eee;

    text-align: left;
}

th {
    background: #f8f8f8;
}


/* REPORT BUTTON */

.report-btn {
    display: inline-block;

    padding: 12px 18px;

    background: #5a3825;

    color: white;

    text-decoration: none;

    border-radius: 7px;
}


@media(max-width:900px) {

    .sidebar {
        position: static;

        width: 100%;

        height: auto;
    }

    .main {
        margin-left: 0;
    }

    .content {
        grid-template-columns: 1fr;
    }

}

</style>

</head>

<body>


<!-- SIDEBAR -->

<div class="sidebar">

<h2>
    🧋 Duobrew
</h2>


<a href="products.php">
    🧋 Products
</a>

<a href="inventory.php">
    📦 Inventory
</a>

<a href="reports.php">
    📈 Sales Reports
</a>


<a href="logout.php">
    🚪 Logout
</a>

</div>


<!-- MAIN -->

<div class="main">

<div class="header">

<h1>
    Dashboard
</h1>

<a
    href="reports.php"
    class="report-btn"
>
    View Sales Reports
</a>

</div>


<!-- =====================================================
     STATISTICS
===================================================== -->

<div class="cards">


<div class="card">

<div class="card-title">
    Today's Sales
</div>

<div class="card-value">

₱<?= number_format(
    $today_sales,
    2
) ?>

</div>

</div>


<div class="card">

<div class="card-title">
    Today's Orders
</div>

<div class="card-value">

<?= $today_orders ?>

</div>

</div>


<div class="card">

<div class="card-title">
    Monthly Sales
</div>

<div class="card-value">

₱<?= number_format(
    $monthly_sales,
    2
) ?>

</div>

</div>


<div class="card">

<div class="card-title">
    Monthly Orders
</div>

<div class="card-value">

<?= $monthly_orders ?>

</div>

</div>


<div class="card">

<div class="card-title">
    Total Revenue
</div>

<div class="card-value">

₱<?= number_format(
    $total_revenue,
    2
) ?>

</div>

</div>


<div class="card">

<div class="card-title">
    Total Orders
</div>

<div class="card-value">

<?= $total_orders ?>

</div>

</div>


<div class="card">

<div class="card-title">
    Products
</div>

<div class="card-value">

<?= $total_products ?>

</div>

</div>


<div class="card">

<div class="card-title">
    Low Stock Items
</div>

<div class="card-value">

<?= $low_stock ?>

</div>

</div>

</div>


<!-- =====================================================
     BEST SELLING + RECENT SALES
===================================================== -->

<div class="content">


<div class="panel">

<h2>
    🏆 Best-Selling Products
</h2>

<table>

<tr>

<th>
    Product
</th>

<th>
    Sold
</th>

</tr>


<?php while (
    $product =
    $best_products->fetch_assoc()
): ?>

<tr>

<td>

<?= htmlspecialchars(
    $product['product_name']
) ?>

</td>

<td>

<?= $product['total_sold'] ?>

</td>

</tr>

<?php endwhile; ?>

</table>

</div>


<div class="panel">

<h2>
    🧾 Recent Sales
</h2>

<table>

<tr>

<th>
    Receipt
</th>

<th>
    Cashier
</th>

<th>
    Total
</th>

</tr>


<?php while (
    $sale =
    $recent_sales->fetch_assoc()
): ?>

<tr>

<td>

<a
    href="sales_details.php?id=
    <?= $sale['id'] ?>"
>

#<?= str_pad(
    $sale['id'],
    6,
    '0',
    STR_PAD_LEFT
) ?>

</a>

</td>

<td>

<?= htmlspecialchars(
    $sale['fullname']
) ?>

</td>

<td>

₱<?= number_format(
    $sale['total'],
    2
) ?>

</td>

</tr>

<?php endwhile; ?>

</table>

</div>

</div>

</div>

</body>

</html>