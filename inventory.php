<?php

session_start();
include("config.php");

/*
|--------------------------------------------------------------------------
| ADMIN AND INVENTORY STAFF ONLY
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}




/*
|--------------------------------------------------------------------------
| INVENTORY SUMMARY
|--------------------------------------------------------------------------
*/

$total_products = 0;
$total_stock = 0;
$low_stock = 0;
$out_of_stock = 0;


/* Total products */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM products
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_products = $row['total'];
}


/* Total stock */

$result = $conn->query("
    SELECT COALESCE(SUM(stock), 0) AS total
    FROM products
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_stock = $row['total'];
}


/* Low stock */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM products
    WHERE stock > 0
    AND stock <= 10
");

if ($result) {
    $row = $result->fetch_assoc();
    $low_stock = $row['total'];
}


/* Out of stock */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM products
    WHERE stock <= 0
");

if ($result) {
    $row = $result->fetch_assoc();
    $out_of_stock = $row['total'];
}


/*
|--------------------------------------------------------------------------
| PRODUCTS
|--------------------------------------------------------------------------
*/

$products = $conn->query("
    SELECT
        products.*,
        categories.category_name
    FROM products
    LEFT JOIN categories
        ON products.category_id = categories.id
    ORDER BY products.product_name ASC
");

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Inventory Management</title>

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

.navbar {
    background: #5a3825;
    color: white;
    padding: 18px 25px;

    display: flex;
    justify-content: space-between;
    align-items: center;
}

.navbar h2 {
    margin: 0;
}

.navbar-right {
    display: flex;
    gap: 10px;
}

.navbar a {
    color: white;
    text-decoration: none;
    background: #8b5e3c;
    padding: 10px 14px;
    border-radius: 7px;
}

.container {
    max-width: 1300px;
    margin: auto;
    padding: 30px 20px;
}

h1 {
    color: #5a3825;
}


/* SUMMARY */

.summary {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(200px, 1fr));

    gap: 20px;

    margin: 25px 0;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 12px;

    box-shadow:
        0 3px 12px rgba(0,0,0,0.08);
}

.card-icon {
    font-size: 28px;
}

.card-title {
    color: #777;
    margin-top: 8px;
}

.card-number {
    font-size: 28px;
    font-weight: bold;
    color: #5a3825;
    margin-top: 5px;
}


/* ACTIONS */

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 25px;
}

.btn {
    color: white;
    text-decoration: none;
    padding: 12px 16px;
    border-radius: 7px;
}

.stock-in {
    background: #198754;
}

.stock-out {
    background: #dc3545;
}

.adjustment {
    background: #6c757d;
}

.history {
    background: #5a3825;
}


/* TABLE */

.table-box {
    background: white;
    padding: 20px;
    border-radius: 12px;

    box-shadow:
        0 3px 12px rgba(0,0,0,0.08);

    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th,
td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    text-align: left;
}

th {
    background: #f8f5f2;
    color: #5a3825;
}


/* STOCK STATUS */

.stock-good {
    color: #198754;
    font-weight: bold;
}

.stock-low {
    color: #d97706;
    font-weight: bold;
}

.stock-empty {
    color: #dc3545;
    font-weight: bold;
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 12px;
}

.badge-good {
    background: #e7f7ed;
    color: #198754;
}

.badge-low {
    background: #fff3cd;
    color: #856404;
}

.badge-empty {
    background: #ffe5e5;
    color: #b00020;
}


@media (max-width: 600px) {

    .navbar {
        display: block;
    }

    .navbar-right {
        margin-top: 10px;
    }

}

</style>

</head>

<body>


<div class="navbar">

    <h2>
        🧋Duobrew
    </h2>

    <div class="navbar-right">

        <?php if ($_SESSION['role'] === 'admin'): ?>

            <a href="dashboard.php">
                Dashboard
            </a>

        <?php endif; ?>

        <a href="logout.php">
            Logout
        </a>

    </div>

</div>


<div class="container">

    <h1>
        📦 Inventory Management
    </h1>

    <p>
        Manage product stock and inventory transactions.
    </p>


    <!-- SUMMARY -->

    <div class="summary">

        <div class="card">

            <div class="card-icon">
                🧋
            </div>

            <div class="card-title">
                Total Products
            </div>

            <div class="card-number" id="total_products">
                <?= $total_products ?>
            </div>

        </div>


        <div class="card">

            <div class="card-icon">
                📦
            </div>

            <div class="card-title">
                Total Stock
            </div>

            <div class="card-number" id="total_stock">
                <?= $total_stock ?>
            </div>

        </div>


        <div class="card">

            <div class="card-icon">
                ⚠️
            </div>

            <div class="card-title">
                Low Stock
            </div>

            <div class="card-number" id="low_stock">
                <?= $low_stock ?>
            </div>

        </div>


        <div class="card">

            <div class="card-icon">
                🚫
            </div>

            <div class="card-title">
                Out of Stock
            </div>

            <div class="card-number" id="out_of_stock">
                <?= $out_of_stock ?>
            </div>

        </div>

    </div>


    <!-- ACTIONS -->

    <div class="actions">

        <a
            href="stock_in.php"
            class="btn stock-in"
        >
            + Stock In
        </a>

        <a
            href="stock_out.php"
            class="btn stock-out"
        >
            - Stock Out
        </a>

        <a
            href="stock_adjustment.php"
            class="btn adjustment"
        >
            ⚙ Stock Adjustment
        </a>

        <a
            href="inventory_history.php"
            class="btn history"
        >
            📋 Inventory History
        </a>

    </div>


    <!-- PRODUCTS -->

    <div class="table-box">

        <table>

            <thead>

                <tr>

                    <th>
                        Product
                    </th>

                    <th>
                        Category
                    </th>

                    <th>
                        Price
                    </th>

                    <th>
                        Current Stock
                    </th>

                    <th>
                        Status
                    </th>

                </tr>

            </thead>

            <tbody>

            <?php if ($products->num_rows > 0): ?>

                <?php while (
                    $product =
                    $products->fetch_assoc()
                ): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars(
                                $product['product_name']
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $product['category_name']
                                ?? 'No Category'
                            ) ?>
                        </td>

                        <td>
                            ₱<?= number_format(
                                $product['price'],
                                2
                            ) ?>
                        </td>

                        <td>

                            <?php if (
                                $product['stock'] <= 0
                            ): ?>

                                <span class="stock-empty">
                                    0
                                </span>

                            <?php elseif (
                                $product['stock'] <= 10
                            ): ?>

                                <span class="stock-low">
                                    <?= $product['stock'] ?>
                                </span>

                            <?php else: ?>

                                <span class="stock-good">
                                    <?= $product['stock'] ?>
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <?php if (
                                $product['stock'] <= 0
                            ): ?>

                                <span
                                    class="badge badge-empty"
                                >
                                    Out of Stock
                                </span>

                            <?php elseif (
                                $product['stock'] <= 10
                            ): ?>

                                <span
                                    class="badge badge-low"
                                >
                                    Low Stock
                                </span>

                            <?php else: ?>

                                <span
                                    class="badge badge-good"
                                >
                                    In Stock
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>

                    <td
                        colspan="5"
                        style="text-align:center;"
                    >
                        No products available.
                    </td>

                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>
<script>

function updateInventory() {

    fetch("inventory.php")
        .then(response => response.text())
        .then(data => {

            const parser = new DOMParser();

            const newDocument =
                parser.parseFromString(data, "text/html");


            /*
            ==========================================
            UPDATE SUMMARY
            ==========================================
            */

            const newTotalProducts =
                newDocument.querySelector("#total_products");

            const newTotalStock =
                newDocument.querySelector("#total_stock");

            const newLowStock =
                newDocument.querySelector("#low_stock");

            const newOutOfStock =
                newDocument.querySelector("#out_of_stock");


            if (newTotalProducts) {

                document.querySelector("#total_products").innerHTML =
                    newTotalProducts.innerHTML;

            }


            if (newTotalStock) {

                document.querySelector("#total_stock").innerHTML =
                    newTotalStock.innerHTML;

            }


            if (newLowStock) {

                document.querySelector("#low_stock").innerHTML =
                    newLowStock.innerHTML;

            }


            if (newOutOfStock) {

                document.querySelector("#out_of_stock").innerHTML =
                    newOutOfStock.innerHTML;

            }


            /*
            ==========================================
            UPDATE PRODUCT TABLE
            ==========================================
            */

            const currentTable =
                document.querySelector(".table-box table");

            const newTable =
                newDocument.querySelector(".table-box table");


            if (currentTable && newTable) {

                currentTable.innerHTML =
                    newTable.innerHTML;

            }

        })

        .catch(error => {

            console.log(
                "Inventory auto-update error:",
                error
            );

        });

}


/*
==================================================
CHECK DATABASE EVERY 3 SECONDS
==================================================
*/

setInterval(updateInventory, 3000);

</script>
</body>

</html>