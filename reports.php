<?php

session_start();
include("config.php");

/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| DATE FILTER
|--------------------------------------------------------------------------
*/

$today = date("Y-m-d");

$start_date = isset($_GET['start_date'])
    ? $_GET['start_date']
    : $today;

$end_date = isset($_GET['end_date'])
    ? $_GET['end_date']
    : $today;


/*
|--------------------------------------------------------------------------
| VALIDATE DATES
|--------------------------------------------------------------------------
*/

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
    $start_date = $today;
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
    $end_date = $today;
}


/*
|--------------------------------------------------------------------------
| SALES SUMMARY
|--------------------------------------------------------------------------
*/

$total_sales = 0;
$total_orders = 0;


/*
| IMPORTANT:
| This query assumes your orders table contains:
| id
| total
| created_at
|
| If your table uses a different date column,
| change created_at below.
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        COALESCE(SUM(total), 0) AS total_sales,
        COUNT(*) AS total_orders
    FROM orders
    WHERE DATE(created_at) BETWEEN ? AND ?
");

if (!$stmt) {

    die(
        "Sales Summary SQL Error: " .
        htmlspecialchars($conn->error)
    );
}

$stmt->bind_param(
    "ss",
    $start_date,
    $end_date
);

if (!$stmt->execute()) {

    die(
        "Sales Summary Execute Error: " .
        htmlspecialchars($stmt->error)
    );
}

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {

    $total_sales = (float) $row['total_sales'];
    $total_orders = (int) $row['total_orders'];
}


/*
|--------------------------------------------------------------------------
| STOCK OUT SUMMARY
|--------------------------------------------------------------------------
*/

$total_stock_out = 0;

$stmt = $conn->prepare("
    SELECT
        COALESCE(SUM(quantity), 0) AS total_stock_out
    FROM inventory_history
    WHERE transaction_type = 'Stock Out'
    AND DATE(created_at) BETWEEN ? AND ?
");

if (!$stmt) {

    die(
        "Stock Out SQL Error: " .
        htmlspecialchars($conn->error)
    );
}

$stmt->bind_param(
    "ss",
    $start_date,
    $end_date
);

if (!$stmt->execute()) {

    die(
        "Stock Out Execute Error: " .
        htmlspecialchars($stmt->error)
    );
}

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {

    $total_stock_out = (int) $row['total_stock_out'];
}


/*
|--------------------------------------------------------------------------
| STOCK IN SUMMARY
|--------------------------------------------------------------------------
*/

$total_stock_in = 0;

$stmt = $conn->prepare("
    SELECT
        COALESCE(SUM(quantity), 0) AS total_stock_in
    FROM inventory_history
    WHERE transaction_type = 'Stock In'
    AND DATE(created_at) BETWEEN ? AND ?
");

if (!$stmt) {

    die(
        "Stock In SQL Error: " .
        htmlspecialchars($conn->error)
    );
}

$stmt->bind_param(
    "ss",
    $start_date,
    $end_date
);

if (!$stmt->execute()) {

    die(
        "Stock In Execute Error: " .
        htmlspecialchars($stmt->error)
    );
}

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {

    $total_stock_in = (int) $row['total_stock_in'];
}


/*
|--------------------------------------------------------------------------
| CURRENT INVENTORY
|--------------------------------------------------------------------------
*/

$current_inventory = 0;

$result = $conn->query("
    SELECT
        COALESCE(SUM(stock), 0) AS current_inventory
    FROM products
");

if (!$result) {

    die(
        "Inventory SQL Error: " .
        htmlspecialchars($conn->error)
    );
}

if ($row = $result->fetch_assoc()) {

    $current_inventory = (int) $row['current_inventory'];
}


/*
|--------------------------------------------------------------------------
| PRODUCT COUNT
|--------------------------------------------------------------------------
*/

$total_products = 0;

$result = $conn->query("
    SELECT COUNT(*) AS total_products
    FROM products
");

if (!$result) {

    die(
        "Products SQL Error: " .
        htmlspecialchars($conn->error)
    );
}

if ($row = $result->fetch_assoc()) {

    $total_products = (int) $row['total_products'];
}


/*
|--------------------------------------------------------------------------
| TOP SELLING PRODUCTS
|--------------------------------------------------------------------------
*/

$top_products = $conn->query("
    SELECT
        product_name,
        stock
    FROM products
    ORDER BY stock DESC
    LIMIT 10
");

if (!$top_products) {

    die(
        "Products Report SQL Error: " .
        htmlspecialchars($conn->error)
    );
}


/*
|--------------------------------------------------------------------------
| INVENTORY HISTORY
|--------------------------------------------------------------------------
*/

$history = $conn->query("
    SELECT
        ih.id,
        ih.product_id,
        ih.user_id,
        ih.transaction_type,
        ih.quantity,
        ih.previous_stock,
        ih.new_stock,
        ih.reason,
        ih.created_at,
        p.product_name
    FROM inventory_history ih
    LEFT JOIN products p
        ON ih.product_id = p.id
    WHERE DATE(ih.created_at) BETWEEN
        '$start_date' AND '$end_date'
    ORDER BY ih.created_at DESC
    LIMIT 100
");

if (!$history) {

    die(
        "Inventory History SQL Error: " .
        htmlspecialchars($conn->error)
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Reports | Duo Brew</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background: #eee1cf;
    color: #3f291d;
}

.container {
    width: 95%;
    max-width: 1250px;
    margin: 35px auto;
}

.header {
    margin-bottom: 25px;
}

.header h1 {
    margin: 0;
    color: #5a3825;
    font-size: 32px;
}

.header p {
    margin-top: 8px;
    color: #777;
}


/*
|--------------------------------------------------------------------------
| FILTER
|--------------------------------------------------------------------------
*/

.filter-box {
    background: white;
    padding: 20px;
    border-radius: 14px;
    margin-bottom: 25px;
    box-shadow: 0 5px 18px rgba(0,0,0,0.08);
}

.filter-form {
    display: flex;
    gap: 15px;
    align-items: end;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.filter-group label {
    font-weight: bold;
    color: #5a3825;
}

.filter-group input {
    padding: 11px;
    border: 1px solid #d4c5b6;
    border-radius: 8px;
}

.filter-button {
    padding: 11px 20px;
    border: none;
    border-radius: 8px;
    background: #8b5e3c;
    color: white;
    cursor: pointer;
    font-weight: bold;
}

.filter-button:hover {
    background: #5a3825;
}


/*
|--------------------------------------------------------------------------
| CARDS
|--------------------------------------------------------------------------
*/

.cards {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(210px, 1fr));
    gap: 18px;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 23px;
    border-radius: 14px;
    box-shadow: 0 5px 18px rgba(0,0,0,0.08);
}

.card-title {
    color: #777;
    font-size: 14px;
    margin-bottom: 10px;
}

.card-value {
    color: #5a3825;
    font-size: 28px;
    font-weight: bold;
}


/*
|--------------------------------------------------------------------------
| SECTIONS
|--------------------------------------------------------------------------
*/

.section {
    background: white;
    padding: 25px;
    border-radius: 14px;
    margin-bottom: 25px;
    box-shadow: 0 5px 18px rgba(0,0,0,0.08);
}

.section h2 {
    margin-top: 0;
    color: #5a3825;
}


/*
|--------------------------------------------------------------------------
| TABLE
|--------------------------------------------------------------------------
*/

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th,
td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #f4eadf;
    color: #5a3825;
}

tr:hover {
    background: #faf7f3;
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.stock-in {
    background: #dff5e3;
    color: #217a32;
}

.stock-out {
    background: #ffe0e0;
    color: #b00020;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #777;
}


/*
|--------------------------------------------------------------------------
| PRINT
|--------------------------------------------------------------------------
*/

.print-button {
    margin-top: 15px;
    padding: 11px 20px;
    border: none;
    border-radius: 8px;
    background: #5a3825;
    color: white;
    cursor: pointer;
    font-weight: bold;
}

@media print {

    body {
        background: white;
    }

    .filter-box,
    .print-button {
        display: none;
    }

    .container {
        width: 100%;
        margin: 0;
    }

    .card,
    .section {
        box-shadow: none;
        border: 1px solid #ddd;
    }
}

@media (max-width: 600px) {

    .container {
        width: 92%;
    }

    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }

    .filter-group input,
    .filter-button {
        width: 100%;
    }

}

</style>

</head>

<body>

<div class="container">


    <!-- HEADER -->

    <div class="header">

        <h1>
            Duo Brew Reports
        </h1>

        <p>
            Sales and inventory summary
        </p>

    </div>


    <!-- DATE FILTER -->

    <div class="filter-box">

        <form
            method="GET"
            class="filter-form"
        >

            <div class="filter-group">

                <label>
                    Start Date
                </label>

                <input
                    type="date"
                    name="start_date"
                    value="<?= htmlspecialchars($start_date) ?>"
                    required
                >

            </div>


            <div class="filter-group">

                <label>
                    End Date
                </label>

                <input
                    type="date"
                    name="end_date"
                    value="<?= htmlspecialchars($end_date) ?>"
                    required
                >

            </div>


            <button
                type="submit"
                class="filter-button"
            >
                Generate Report
            </button>

        </form>

    </div>


    <!-- SUMMARY CARDS -->

    <div class="cards">


        <div class="card">

            <div class="card-title">
                Total Sales
            </div>

            <div class="card-value">
                ₱<?= number_format($total_sales, 2) ?>
            </div>

        </div>


        <div class="card">

            <div class="card-title">
                Total Orders
            </div>

            <div class="card-value">
                <?= number_format($total_orders) ?>
            </div>

        </div>


        <div class="card">

            <div class="card-title">
                Stock In
            </div>

            <div class="card-value">
                <?= number_format($total_stock_in) ?>
            </div>

        </div>


        <div class="card">

            <div class="card-title">
                Stock Out
            </div>

            <div class="card-value">
                <?= number_format($total_stock_out) ?>
            </div>

        </div>


        <div class="card">

            <div class="card-title">
                Current Inventory
            </div>

            <div class="card-value">
                <?= number_format($current_inventory) ?>
            </div>

        </div>


        <div class="card">

            <div class="card-title">
                Total Products
            </div>

            <div class="card-value">
                <?= number_format($total_products) ?>
            </div>

        </div>

    </div>


    <!-- INVENTORY HISTORY -->

    <div class="section">

        <h2>
            Inventory Transactions
        </h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>
                            Date
                        </th>

                        <th>
                            Product
                        </th>

                        <th>
                            Type
                        </th>

                        <th>
                            Quantity
                        </th>

                        <th>
                            Previous Stock
                        </th>

                        <th>
                            New Stock
                        </th>

                        <th>
                            Reason
                        </th>

                    </tr>

                </thead>

                <tbody>

                <?php if ($history->num_rows > 0): ?>

                    <?php while ($row = $history->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= date(
                                    "M d, Y h:i A",
                                    strtotime($row['created_at'])
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['product_name'] ?? 'Unknown Product'
                                ) ?>
                            </td>

                            <td>

                                <?php if (
                                    strtolower($row['transaction_type'])
                                    === 'stock out'
                                ): ?>

                                    <span class="badge stock-out">
                                        Stock Out
                                    </span>

                                <?php else: ?>

                                    <span class="badge stock-in">
                                        Stock In
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= (int) $row['quantity'] ?>
                            </td>

                            <td>
                                <?= (int) $row['previous_stock'] ?>
                            </td>

                            <td>
                                <?= (int) $row['new_stock'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['reason'] ?? '-'
                                ) ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td
                            colspan="7"
                            class="empty"
                        >
                            No inventory transactions found.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- PRODUCT INVENTORY -->

    <div class="section">

        <h2>
            Product Inventory
        </h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>
                            Product
                        </th>

                        <th>
                            Current Stock
                        </th>

                    </tr>

                </thead>

                <tbody>

                <?php if ($top_products->num_rows > 0): ?>

                    <?php while (
                        $product = $top_products->fetch_assoc()
                    ): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars(
                                    $product['product_name']
                                ) ?>
                            </td>

                            <td>
                                <?= (int) $product['stock'] ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td
                            colspan="2"
                            class="empty"
                        >
                            No products found.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <button
        class="print-button"
        onclick="window.print()"
    >
        Print Report
    </button>

</div>

</body>

</html>