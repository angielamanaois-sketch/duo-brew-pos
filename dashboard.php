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
| ADMIN ONLY
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access Denied! Admin only.");
}


/*
|--------------------------------------------------------------------------
| DEFAULT VALUES
|--------------------------------------------------------------------------
*/

$today_sales = 0;
$today_orders = 0;
$total_products = 0;
$total_categories = 0;
$low_stock = 0;


/*
|--------------------------------------------------------------------------
| TODAY SALES
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT COALESCE(SUM(total), 0) AS total_sales
    FROM orders
    WHERE DATE(created_at) = CURDATE()
");

if ($stmt) {

    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $today_sales = (float)$row['total_sales'];
    }

    $stmt->close();
}


/*
|--------------------------------------------------------------------------
| TODAY ORDERS
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total_orders
    FROM orders
    WHERE DATE(created_at) = CURDATE()
");

if ($stmt) {

    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $today_orders = (int)$row['total_orders'];
    }

    $stmt->close();
}


/*
|--------------------------------------------------------------------------
| TOTAL PRODUCTS
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total_products
    FROM products
");

if ($stmt) {

    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $total_products = (int)$row['total_products'];
    }

    $stmt->close();
}


/*
|--------------------------------------------------------------------------
| TOTAL CATEGORIES
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total_categories
    FROM categories
");

if ($stmt) {

    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $total_categories = (int)$row['total_categories'];
    }

    $stmt->close();
}


/*
|--------------------------------------------------------------------------
| LOW STOCK
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT COUNT(*) AS low_stock
    FROM products
    WHERE stock <= 10
");

if ($stmt) {

    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $low_stock = (int)$row['low_stock'];
    }

    $stmt->close();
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

<title>Duobrew Dashboard</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #eee1cf;
    color: #5a3825;
}


/* =========================================================
   HEADER
========================================================= */

.header {

    background: #5a3825;

    color: white;

    padding: 18px 25px;

    display: flex;

    justify-content: space-between;

    align-items: center;

}

.logo h1 {
    font-size: 25px;
}

.logo p {
    font-size: 12px;
    opacity: .8;
    margin-top: 3px;
}

.logout {

    background: #8b5e3c;

    color: white;

    text-decoration: none;

    padding: 10px 15px;

    border-radius: 7px;

    font-weight: bold;

}


/* =========================================================
   CONTAINER
========================================================= */

.container {

    width: 95%;

    max-width: 1400px;

    margin: 25px auto;

}


/* =========================================================
   WELCOME
========================================================= */

.welcome {

    margin-bottom: 25px;

}

.welcome h2 {

    font-size: 28px;

    color: #5a3825;

}

.welcome p {

    margin-top: 5px;

    color: #777;

}


/* =========================================================
   CARDS
========================================================= */

.cards {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 18px;

    margin-bottom: 25px;

}

.card {

    background: white;

    padding: 22px;

    border-radius: 15px;

    box-shadow:
        0 4px 12px
        rgba(0,0,0,.10);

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


/* =========================================================
   MENU
========================================================= */

.menu {

    background: white;

    padding: 25px;

    border-radius: 15px;

    box-shadow:
        0 4px 12px
        rgba(0,0,0,.10);

}

.menu h2 {

    margin-bottom: 20px;

    color: #5a3825;

}

.menu-grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 15px;

}

.menu-link {

    display: block;

    text-decoration: none;

    background: #f3e8d7;

    color: #5a3825;

    padding: 18px;

    border-radius: 10px;

    text-align: center;

    font-weight: bold;

    transition: .2s;

}

.menu-link:hover {

    background: #8b5e3c;

    color: white;

}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 900px) {

    .cards {

        grid-template-columns:
            repeat(2, 1fr);

    }

    .menu-grid {

        grid-template-columns:
            repeat(2, 1fr);

    }

}

@media (max-width: 550px) {

    .header {

        display: block;

    }

    .logout {

        display: inline-block;

        margin-top: 12px;

    }

    .cards {

        grid-template-columns: 1fr;

    }

    .menu-grid {

        grid-template-columns: 1fr;

    }

}

</style>

</head>

<body>


<!-- =========================================================
     HEADER
========================================================= -->

<div class="header">

    <div class="logo">

        <h1>
            🧋 DUO BREW
        </h1>

        <p>
            MILKTEA & COFFEE FOR EVERYONE
        </p>

    </div>

    <a
        href="logout.php"
        class="logout"
    >
        Logout
    </a>

</div>


<!-- =========================================================
     MAIN
========================================================= -->

<div class="container">


    <div class="welcome">

        <h2>
            Welcome,
            <?= htmlspecialchars(
                $_SESSION['fullname'] ?? 'Admin'
            ) ?>
        </h2>

        <p>
            Admin Dashboard
        </p>

    </div>


    <!-- =====================================================
         STATISTICS
    ====================================================== -->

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
                Total Products
            </div>

            <div class="card-value">
                <?= $total_products ?>
            </div>

        </div>


        <div class="card">

            <div class="card-title">
                Low Stock
            </div>

            <div class="card-value">
                <?= $low_stock ?>
            </div>

        </div>


    </div>


    <!-- =====================================================
         MENU
    ====================================================== -->

    <div class="menu">

        <h2>
            System Management
        </h2>


        <div class="menu-grid">


            <a
                href="products.php"
                class="menu-link"
            >
                🧋 Products
            </a>


            <a
                href="categories.php"
                class="menu-link"
            >
                📂 Categories
            </a>


            <a
                href="inventory.php"
                class="menu-link"
            >
                📦 Inventory
            </a>


            <a
                href="reports.php"
                class="menu-link"
            >
                📊 Reports
            </a>


            <a
                href="orders.php"
                class="menu-link"
            >
                🧾 Orders
            </a>


            <a
                href="user.php"
                class="menu-link"
            >
                👤 Users
            </a>


        </div>

    </div>


</div>

</body>

</html>