<?php

session_start();
include("config.php");

/*
|--------------------------------------------------------------------------
| ADMIN ACCESS
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access Denied! Admin only.");
}


/*
|--------------------------------------------------------------------------
| GET PRODUCTS
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        p.id,
        p.product_name,
        p.description,
        p.image,
        p.stock,
        p.status,
        p.category_id,
        c.category_name
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.id
    ORDER BY p.id DESC
";

$result = $conn->query($sql);


/*
|--------------------------------------------------------------------------
| CHECK QUERY
|--------------------------------------------------------------------------
*/

if ($result === false) {

    die(
        "<div style='
            font-family:Arial;
            padding:30px;
            background:#ffe5e5;
            color:#842029;
            margin:30px;
            border-radius:10px;
        '>
            <h2>Database Query Error</h2>
            <p>" .
            htmlspecialchars($conn->error) .
            "</p>
            <p>
                Please check the <b>products</b> and
                <b>categories</b> tables.
            </p>
        </div>"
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

<title>Products - Duo Brew POS</title>

<style>

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #f5f5f5;

    color: #333;
}


/* =========================================================
   NAVBAR
========================================================= */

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

.navbar a {

    color: white;

    text-decoration: none;

    background: #8b5e3c;

    padding: 10px 15px;

    border-radius: 7px;

}


/* =========================================================
   CONTAINER
========================================================= */

.container {

    max-width: 1200px;

    margin: auto;

    padding: 30px 20px;

}


/* =========================================================
   HEADER
========================================================= */

.header {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 25px;

    gap: 15px;

}

.header h1 {

    color: #5a3825;

    margin: 0;

}

.add-btn {

    background: #8b5e3c;

    color: white;

    text-decoration: none;

    padding: 12px 18px;

    border-radius: 8px;

    font-weight: bold;

}


/* =========================================================
   TABLE
========================================================= */

.table-box {

    background: white;

    border-radius: 12px;

    padding: 20px;

    box-shadow:
        0 3px 12px
        rgba(0,0,0,.08);

    overflow-x: auto;

}

table {

    width: 100%;

    border-collapse: collapse;

}

th,
td {

    padding: 13px;

    border-bottom:
        1px solid #eee;

    text-align: left;

}

th {

    background: #f8f5f2;

    color: #5a3825;

}


/* =========================================================
   IMAGE
========================================================= */

.product-image {

    width: 65px;

    height: 65px;

    object-fit: cover;

    border-radius: 8px;

}

.no-image {

    width: 65px;

    height: 65px;

    background: #eee;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 8px;

    font-size: 25px;

}


/* =========================================================
   BUTTONS
========================================================= */

.edit-btn,
.delete-btn {

    text-decoration: none;

    padding: 7px 10px;

    border-radius: 5px;

    color: white;

    display: inline-block;

    margin: 2px;

    font-size: 13px;

}

.edit-btn {

    background: #6c757d;

}

.delete-btn {

    background: #dc3545;

}


/* =========================================================
   STATUS
========================================================= */

.available {

    color: #198754;

    font-weight: bold;

}

.unavailable {

    color: #dc3545;

    font-weight: bold;

}

.low-stock {

    color: #d97706;

    font-weight: bold;

}

.out-stock {

    color: #dc3545;

    font-weight: bold;

}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 700px) {

    .header {

        display: block;

    }

    .add-btn {

        display: inline-block;

        margin-top: 10px;

    }

}

</style>

</head>

<body>


<!-- =========================================================
     NAVBAR
========================================================= -->

<div class="navbar">

    <h2>
        🧋 Duo Brew
    </h2>

    <a href="dashboard.php">
        Dashboard
    </a>

</div>


<!-- =========================================================
     MAIN
========================================================= -->

<div class="container">


    <div class="header">

        <h1>
            Product Management
        </h1>

        <a
            href="add_product.php"
            class="add-btn"
        >
            + Add Product
        </a>

    </div>


    <div class="table-box">

        <table>

            <thead>

                <tr>

                    <th>
                        Image
                    </th>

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
                        Stock
                    </th>

                    <th>
                        Status
                    </th>

                    <th>
                        Actions
                    </th>

                </tr>

            </thead>


            <tbody>


            <?php if ($result->num_rows > 0): ?>


                <?php while ($product = $result->fetch_assoc()): ?>

                    <tr>


                        <!-- IMAGE -->

                        <td>

                            <?php

                            $imagePath =
                                "uploads/" .
                                ($product['image'] ?? '');

                            ?>

                            <?php if (
                                !empty($product['image']) &&
                                file_exists($imagePath)
                            ): ?>

                                <img
                                    src="<?= htmlspecialchars(
                                        $imagePath
                                    ) ?>"
                                    class="product-image"
                                    alt="Product"
                                >

                            <?php else: ?>

                                <div class="no-image">
                                    🧋
                                </div>

                            <?php endif; ?>

                        </td>


                        <!-- PRODUCT -->

                        <td>

                            <?= htmlspecialchars(
                                $product['product_name'] ?? ''
                            ) ?>

                        </td>


                        <!-- CATEGORY -->

                        <td>

                            <?= htmlspecialchars(
                                $product['category_name']
                                ?? 'No Category'
                            ) ?>

                        </td>


                        <!-- PRICE -->

                        <td>

                            <?php

                            /*
                            Product price may be stored
                            directly in products.
                            */

                            $price =
                                isset($product['price'])
                                    ? (float)$product['price']
                                    : 0;

                            ?>

                            ₱<?= number_format(
                                $price,
                                2
                            ) ?>

                        </td>


                        <!-- STOCK -->

                        <td>

                            <?php

                            $stock =
                                (int)(
                                    $product['stock']
                                    ?? 0
                                );

                            ?>

                            <?php if ($stock <= 0): ?>

                                <span class="out-stock">
                                    Out of Stock
                                </span>

                            <?php elseif ($stock <= 10): ?>

                                <span class="low-stock">
                                    <?= $stock ?>
                                    Low
                                </span>

                            <?php else: ?>

                                <?= $stock ?>

                            <?php endif; ?>

                        </td>


                        <!-- STATUS -->

                        <td>

                            <?php

                            $status =
                                $product['status']
                                ?? 'Available';

                            ?>

                            <?php if (
                                strtolower($status)
                                === 'available'
                            ): ?>

                                <span class="available">
                                    Available
                                </span>

                            <?php else: ?>

                                <span class="unavailable">
                                    <?= htmlspecialchars(
                                        $status
                                    ) ?>
                                </span>

                            <?php endif; ?>

                        </td>


                        <!-- ACTIONS -->

                        <td>

                            <a
                                href="edit_product.php?id=<?= (int)$product['id'] ?>"
                                class="edit-btn"
                            >
                                Edit
                            </a>

                            <a
                                href="delete_product.php?id=<?= (int)$product['id'] ?>"
                                class="delete-btn"
                                onclick="
                                    return confirm(
                                        'Are you sure you want to delete this product?'
                                    );
                                "
                            >
                                Delete
                            </a>

                        </td>


                    </tr>

                <?php endwhile; ?>


            <?php else: ?>


                <tr>

                    <td
                        colspan="7"
                        style="
                            text-align:center;
                            padding:30px;
                        "
                    >

                        No products found.

                    </td>

                </tr>


            <?php endif; ?>


            </tbody>

        </table>

    </div>

</div>

</body>

</html>