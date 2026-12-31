<?php

session_start();
include("config.php");

/* =========================================================
   CASHIER ACCESS
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'cashier') {
    die("Access Denied! Cashier access only.");
}


/* =========================================================
   CREATE CART
========================================================= */

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}


/* =========================================================
   SELECT CATEGORY
========================================================= */

$category_id = isset($_GET['category'])
    ? (int) $_GET['category']
    : 0;


/* =========================================================
   GET CATEGORIES
========================================================= */

$categories = $conn->query("
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
");


/* =========================================================
   GET PRODUCTS
========================================================= */

if ($category_id > 0) {

    $stmt = $conn->prepare("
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
        WHERE p.category_id = ?
          AND p.stock > 0
          AND (
              p.status = 'Available'
              OR p.status IS NULL
          )
        ORDER BY p.product_name ASC
    ");

    $stmt->bind_param("i", $category_id);
    $stmt->execute();

    $products = $stmt->get_result();

} else {

    $products = $conn->query("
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
        WHERE p.stock > 0
          AND (
              p.status = 'Available'
              OR p.status IS NULL
          )
        ORDER BY p.product_name ASC
    ");
}


/* =========================================================
   GET ADD-ONS
========================================================= */

$addons = [];

$addon_result = $conn->query("
    SELECT
        id,
        addon_name,
        price
    FROM addons
    WHERE status = 'Available'
    ORDER BY addon_name ASC
");

if ($addon_result) {

    while ($addon = $addon_result->fetch_assoc()) {
        $addons[] = $addon;
    }
}


/* =========================================================
   CART TOTAL
========================================================= */

$cart_total = 0;

foreach ($_SESSION['cart'] as $item) {

    $price = isset($item['price'])
        ? (float) $item['price']
        : 0;

    $quantity = isset($item['quantity'])
        ? (int) $item['quantity']
        : 0;

    $cart_total += $price * $quantity;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Duo Brew POS</title>

<style>

/* =========================================================
   RESET
========================================================= */

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}


/* =========================================================
   BODY
========================================================= */

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #eee1cf;
    color: #76543e;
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

    gap: 15px;
}

.logo-area h1 {
    font-size: 28px;
    letter-spacing: 1px;
}

.logo-area p {
    font-size: 12px;
    margin-top: 3px;
    opacity: .85;
}

.header-right {
    display: flex;
    gap: 10px;
}

.header-right a {
    display: inline-block;

    color: white;
    text-decoration: none;

    background: #8b5e3c;

    padding: 10px 15px;

    border-radius: 7px;

    font-weight: bold;
}

.header-right a:hover {
    background: #70472e;
}


/* =========================================================
   MAIN
========================================================= */

.container {
    width: 96%;
    max-width: 1800px;

    margin: 20px auto;
}

.pos {
    display: grid;

    grid-template-columns:
        minmax(0, 1fr)
        400px;

    gap: 20px;

    align-items: start;
}


/* =========================================================
   MENU BOX
========================================================= */

.menu-box {
    background: #bd956f;

    border-radius: 22px;

    padding: 25px;

    box-shadow:
        0 4px 15px rgba(0,0,0,.10);
}

.menu-title {
    text-align: center;

    color: white;

    margin-bottom: 25px;
}

.menu-title h1 {
    font-size: 42px;
    font-weight: 800;
    letter-spacing: -1px;
}

.menu-title p {
    font-size: 13px;
    letter-spacing: 1px;
    margin-top: 3px;
}


/* =========================================================
   CATEGORIES
========================================================= */

.categories {
    display: flex;
    flex-wrap: wrap;

    gap: 8px;

    margin-bottom: 20px;
}

.category-btn {
    display: inline-block;

    text-decoration: none;

    color: #76543e;

    background: #f3e8d7;

    padding: 9px 14px;

    border-radius: 20px;

    font-size: 13px;

    font-weight: bold;

    transition: .2s;
}

.category-btn:hover {
    background: #5a3825;
    color: white;
}

.category-btn.active {
    background: #5a3825;
    color: white;
}


/* =========================================================
   PRODUCTS
========================================================= */

.products {
    display: grid;

    grid-template-columns:
        repeat(
            auto-fill,
            minmax(190px, 1fr)
        );

    gap: 15px;
}


/* =========================================================
   PRODUCT CARD
========================================================= */

.product {
    background: #f3e8d7;

    border-radius: 15px;

    padding: 15px;

    text-align: center;

    box-shadow:
        0 4px 10px rgba(0,0,0,.15);

    transition:
        transform .2s ease,
        box-shadow .2s ease;
}

.product:hover {
    transform: translateY(-3px);

    box-shadow:
        0 7px 16px rgba(0,0,0,.18);
}


/* =========================================================
   PRODUCT IMAGE
========================================================= */

.product-image {
    width: 95px;
    height: 105px;

    margin: 0 auto 10px;

    border-radius:
        8px 8px 18px 18px;

    overflow: hidden;

    background:
        linear-gradient(
            #eee 0 18%,
            #c9b28e 19% 70%,
            #8c684b 71%
        );

    position: relative;

    box-shadow:
        0 3px 5px rgba(0,0,0,.20);
}

.product-image::before {
    content: "";

    position: absolute;

    width: 70px;
    height: 15px;

    background: white;

    border-radius: 50%;

    top: -4px;
    left: 12px;

    z-index: 1;
}

.product-image::after {
    content: "DUO\A BREW";

    white-space: pre;

    position: absolute;

    top: 48%;
    left: 50%;

    transform:
        translate(-50%, -50%);

    color: white;

    font-size: 9px;

    font-weight: bold;

    line-height: 9px;

    text-align: center;

    z-index: 1;
}

.real-image {
    width: 100%;
    height: 100%;

    object-fit: cover;

    position: relative;

    z-index: 2;
}


/* =========================================================
   PRODUCT NAME
========================================================= */

.product h3 {
    color: #76543e;

    font-size: 17px;

    margin-bottom: 12px;

    min-height: 38px;

    display: flex;

    align-items: center;

    justify-content: center;
}


/* =========================================================
   SIZE BUTTONS
========================================================= */

.sizes {
    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 5px;
}

.size-btn {
    width: 100%;

    border: none;

    background: #8b5e3c;

    color: white;

    padding: 8px 3px;

    border-radius: 6px;

    cursor: pointer;

    font-size: 12px;

    font-weight: bold;

    transition: .2s;
}

.size-btn:hover {
    background: #5a3825;

    transform: translateY(-1px);
}

.size-btn span {
    display: block;

    font-size: 10px;

    font-weight: normal;

    margin-top: 2px;
}


/* =========================================================
   CART
========================================================= */

.cart {
    background: white;

    border-radius: 15px;

    padding: 20px;

    height: fit-content;

    position: sticky;

    top: 20px;

    box-shadow:
        0 4px 12px rgba(0,0,0,.12);
}

.cart h2 {
    color: #5a3825;

    margin-bottom: 15px;

    font-size: 22px;
}


/* =========================================================
   CART ITEM
========================================================= */

.cart-item {
    padding: 14px 0;

    border-bottom:
        1px solid #eee;
}

.item-name {
    font-weight: bold;

    color: #5a3825;

    line-height: 20px;
}

.item-price {
    font-size: 13px;

    color: #777;

    margin-top: 4px;
}


/* =========================================================
   ADDONS IN CART
========================================================= */

.cart-addons {
    margin-top: 6px;

    padding-left: 10px;

    font-size: 12px;

    color: #777;
}

.cart-addon {
    margin: 2px 0;
}


/* =========================================================
   CART CONTROLS
========================================================= */

.quantity {
    display: flex;

    align-items: center;

    gap: 7px;

    margin-top: 9px;

    width: 100%;
}

.quantity form {
    margin: 0;
    padding: 0;
}

.qty-btn {
    width: 32px;
    height: 32px;

    border: none;

    border-radius: 6px;

    cursor: pointer;

    font-size: 18px;

    font-weight: bold;

    display: flex;

    align-items: center;

    justify-content: center;
}

.minus-btn {
    background: #e8d8cc;

    color: #5a3825;
}

.minus-btn:hover {
    background: #d7c0b0;
}

.plus-btn {
    background: #8b5e3c;

    color: white;
}

.plus-btn:hover {
    background: #5a3825;
}

.qty-number {
    min-width: 25px;

    text-align: center;

    color: #5a3825;
}


/* =========================================================
   REMOVE BUTTON
========================================================= */

.remove-form {
    margin-left: auto !important;

    flex-shrink: 0;
}

.remove-btn {
    border: none;

    background: #dc3545;

    color: white;

    padding: 7px 12px;

    min-width: 75px;

    width: 75px;

    height: 32px;

    border-radius: 6px;

    cursor: pointer;

    font-size: 11px;

    font-weight: bold;

    white-space: nowrap;

    display: inline-flex;

    align-items: center;

    justify-content: center;
}

.remove-btn:hover {
    background: #b02a37;
}


/* =========================================================
   TOTAL
========================================================= */

.cart-total {
    display: flex;

    justify-content: space-between;

    border-top:
        2px solid #eee;

    margin-top: 15px;

    padding-top: 15px;

    font-size: 22px;

    font-weight: bold;

    color: #5a3825;
}


/* =========================================================
   CHECKOUT
========================================================= */

.checkout {
    display: block;

    width: 100%;

    margin-top: 15px;

    padding: 14px;

    background: #198754;

    color: white;

    text-align: center;

    text-decoration: none;

    border-radius: 8px;

    font-weight: bold;
}

.checkout:hover {
    background: #146c43;
}


/* =========================================================
   CLEAR
========================================================= */

.clear {
    display: block;

    text-align: center;

    margin-top: 10px;

    color: #dc3545;

    text-decoration: none;

    font-size: 14px;

    font-weight: bold;
}

.clear:hover {
    text-decoration: underline;
}


/* =========================================================
   EMPTY
========================================================= */

.empty {
    text-align: center;

    padding: 30px 10px;

    color: #777;

    line-height: 20px;
}


/* =========================================================
   ADD-ON MODAL
========================================================= */

.modal {
    display: none;

    position: fixed;

    z-index: 9999;

    inset: 0;

    background:
        rgba(0,0,0,.65);

    align-items: center;

    justify-content: center;

    padding: 20px;
}

.modal.show {
    display: flex;
}

.modal-box {
    width: 100%;

    max-width: 480px;

    background: white;

    border-radius: 18px;

    padding: 25px;

    box-shadow:
        0 10px 40px rgba(0,0,0,.30);

    max-height: 90vh;

    overflow-y: auto;
}

.modal-header {
    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 18px;
}

.modal-header h2 {
    color: #5a3825;

    font-size: 22px;
}

.close-modal {
    width: 35px;
    height: 35px;

    border: none;

    border-radius: 50%;

    background: #eee;

    color: #555;

    font-size: 22px;

    cursor: pointer;
}

.modal-product {
    text-align: center;

    margin-bottom: 20px;

    color: #76543e;
}

.modal-product strong {
    font-size: 18px;
}

.addon-list {
    display: grid;

    gap: 10px;
}

.addon-option {
    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 10px;

    border: 1px solid #ddd;

    border-radius: 10px;

    padding: 12px;

    cursor: pointer;

    transition: .2s;
}

.addon-option:hover {
    background: #f8f1e8;

    border-color: #8b5e3c;
}

.addon-left {
    display: flex;

    align-items: center;

    gap: 10px;
}

.addon-left input {
    width: 18px;
    height: 18px;

    accent-color: #5a3825;
}

.addon-name {
    font-weight: bold;

    color: #5a3825;
}

.addon-price {
    color: #198754;

    font-weight: bold;
}

.modal-buttons {
    display: flex;

    gap: 10px;

    margin-top: 20px;
}

.modal-btn {
    flex: 1;

    border: none;

    padding: 13px;

    border-radius: 8px;

    cursor: pointer;

    font-weight: bold;
}

.cancel-btn {
    background: #eee;

    color: #555;
}

.add-order-btn {
    background: #198754;

    color: white;
}

.add-order-btn:hover {
    background: #146c43;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1100px) {

    .pos {
        grid-template-columns: 1fr;
    }

    .cart {
        position: static;
    }
}

@media (max-width: 700px) {

    .header {
        display: block;
    }

    .header-right {
        margin-top: 10px;
    }

    .menu-box {
        padding: 15px;
    }

    .menu-title h1 {
        font-size: 32px;
    }

    .products {
        grid-template-columns:
            repeat(2, 1fr);
    }

    .product {
        padding: 10px;
    }

    .product-image {
        width: 75px;
        height: 85px;
    }

    .product h3 {
        font-size: 14px;

        min-height: 34px;
    }

    .size-btn {
        font-size: 10px;
    }

    .quantity {
        gap: 5px;
    }

    .qty-btn {
        width: 30px;
        height: 30px;
    }

    .remove-btn {
        min-width: 70px;
        width: 70px;
        padding: 6px;
        font-size: 10px;
    }
}

@media (max-width: 450px) {

    .container {
        width: 98%;

        margin-top: 10px;
    }

    .menu-box {
        border-radius: 15px;

        padding: 10px;
    }

    .products {
        gap: 8px;
    }

    .product {
        border-radius: 10px;

        padding: 8px;
    }

    .product-image {
        width: 65px;
        height: 75px;
    }

    .sizes {
        grid-template-columns:
            repeat(2, 1fr);

        gap: 4px;
    }

    .cart {
        padding: 15px;
    }

    .cart h2 {
        font-size: 19px;
    }

    .remove-btn {
        min-width: 65px;
        width: 65px;
        font-size: 9px;
    }
}

</style>

</head>

<body>


<!-- =========================================================
     HEADER
========================================================= -->

<div class="header">

    <div class="logo-area">

        <h1>
            🧋 DUO BREW
        </h1>

        <p>
            MILKTEA & COFFEE FOR EVERYONE
        </p>

    </div>

    <div class="header-right">

        <a href="logout.php">
            Logout
        </a>

    </div>

</div>


<div class="container">

<div class="pos">


<!-- =========================================================
     MENU
========================================================= -->

<div class="menu-box">

    <div class="menu-title">

        <h1>
            DUO BREW
        </h1>

        <p>
            MILKTEA & COFFEE FOR EVERYONE
        </p>

    </div>


    <!-- =====================================================
         CATEGORIES
    ====================================================== -->

    <div class="categories">

        <a
            href="pos.php"
            class="category-btn <?= $category_id === 0 ? 'active' : '' ?>"
        >
            ALL
        </a>

        <?php if ($categories): ?>

            <?php while ($cat = $categories->fetch_assoc()): ?>

                <a
                    href="pos.php?category=<?= (int)$cat['id'] ?>"
                    class="category-btn <?= $category_id === (int)$cat['id'] ? 'active' : '' ?>"
                >

                    <?= htmlspecialchars(
                        $cat['category_name']
                    ) ?>

                </a>

            <?php endwhile; ?>

        <?php endif; ?>

    </div>


    <!-- =====================================================
         PRODUCTS
    ====================================================== -->

    <div class="products">

    <?php if ($products && $products->num_rows > 0): ?>

        <?php while ($product = $products->fetch_assoc()): ?>

            <?php

            /* GET PRODUCT SIZES */

            $size_stmt = $conn->prepare("
                SELECT
                    id,
                    size_name,
                    price
                FROM product_sizes
                WHERE product_id = ?
                ORDER BY id ASC
            ");

            $size_stmt->bind_param(
                "i",
                $product['id']
            );

            $size_stmt->execute();

            $sizes = $size_stmt->get_result();

            ?>


            <div class="product">


                <!-- PRODUCT IMAGE -->

                <div class="product-image">

                    <?php if (
                        !empty($product['image']) &&
                        file_exists(
                            "uploads/" . $product['image']
                        )
                    ): ?>

                        <img
                            src="uploads/<?= htmlspecialchars(
                                $product['image']
                            ) ?>"
                            class="real-image"
                            alt="<?= htmlspecialchars(
                                $product['product_name']
                            ) ?>"
                        >

                    <?php endif; ?>

                </div>


                <!-- PRODUCT NAME -->

                <h3>

                    <?= htmlspecialchars(
                        $product['product_name']
                    ) ?>

                </h3>


                <!-- PRODUCT SIZES -->

                <div class="sizes">

                <?php if (
                    $sizes &&
                    $sizes->num_rows > 0
                ): ?>

                    <?php while ($size = $sizes->fetch_assoc()): ?>

                        <?php
                        $productNameJS =
                            htmlspecialchars(
                                $product['product_name'],
                                ENT_QUOTES,
                                'UTF-8'
                            );

                        $sizeNameJS =
                            htmlspecialchars(
                                $size['size_name'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                        ?>

                        <button
                            type="button"
                            class="size-btn"
                            onclick="openAddonModal(
                                <?= (int)$product['id'] ?>,
                                <?= (int)$size['id'] ?>,
                                '<?= $productNameJS ?>',
                                '<?= $sizeNameJS ?>',
                                <?= (float)$size['price'] ?>
                            )"
                        >

                            <?= htmlspecialchars(
                                $size['size_name']
                            ) ?>

                            <span>

                                ₱<?= number_format(
                                    (float)$size['price'],
                                    2
                                ) ?>

                            </span>

                        </button>

                    <?php endwhile; ?>

                <?php else: ?>

                    <button
                        type="button"
                        class="size-btn"
                        style="grid-column:1/-1;"
                        onclick="openAddonModal(
                            <?= (int)$product['id'] ?>,
                            0,
                            '<?= htmlspecialchars(
                                $product['product_name'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>',
                            '',
                            0
                        )"
                    >

                        ADD TO ORDER

                    </button>

                <?php endif; ?>

                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div
            class="empty"
            style="grid-column:1/-1;"
        >

            🧋

            <br><br>

            No products available.

        </div>

    <?php endif; ?>

    </div>

</div>


<!-- =========================================================
     CART
========================================================= -->

<div class="cart">

    <h2>
        🛒 Current Order
    </h2>


    <?php if (count($_SESSION['cart']) > 0): ?>

        <?php foreach ($_SESSION['cart'] as $id => $item): ?>

            <div class="cart-item">


                <!-- PRODUCT NAME -->

                <div class="item-name">

                    <?= htmlspecialchars(
                        $item['name'] ?? 'Product'
                    ) ?>

                    <?php if (
                        isset($item['size']) &&
                        $item['size'] !== ''
                    ): ?>

                        -
                        <?= htmlspecialchars(
                            $item['size']
                        ) ?>

                    <?php endif; ?>

                </div>


                <!-- PRICE -->

                <div class="item-price">

                    ₱<?= number_format(
                        (float)($item['price'] ?? 0),
                        2
                    ) ?>

                    ×

                    <?= (int)(
                        $item['quantity'] ?? 0
                    ) ?>

                </div>


                <!-- ADDONS -->

                <?php if (!empty($item['addons'])): ?>

                    <div class="cart-addons">

                        <strong>Add-ons:</strong>

                        <?php foreach (
                            $item['addons'] as $cart_addon
                        ): ?>

                            <div class="cart-addon">

                                +
                                <?= htmlspecialchars(
                                    $cart_addon['name']
                                ) ?>

                                —
                                ₱<?= number_format(
                                    (float)$cart_addon['price'],
                                    2
                                ) ?>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>


                <!-- CART CONTROLS -->

                <div class="quantity">


                    <!-- MINUS -->

                    <form
                        action="update_cart.php"
                        method="POST"
                    >

                        <input
                            type="hidden"
                            name="id"
                            value="<?= htmlspecialchars(
                                (string)$id
                            ) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="minus"
                        >

                        <button
                            type="submit"
                            class="qty-btn minus-btn"
                        >
                            −
                        </button>

                    </form>


                    <!-- QUANTITY -->

                    <strong class="qty-number">

                        <?= (int)(
                            $item['quantity'] ?? 0
                        ) ?>

                    </strong>


                    <!-- PLUS -->

                    <form
                        action="update_cart.php"
                        method="POST"
                    >

                        <input
                            type="hidden"
                            name="id"
                            value="<?= htmlspecialchars(
                                (string)$id
                            ) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="plus"
                        >

                        <button
                            type="submit"
                            class="qty-btn plus-btn"
                        >
                            +
                        </button>

                    </form>


                    <!-- REMOVE -->

                    <form
                        action="remove_from_cart.php"
                        method="POST"
                        class="remove-form"
                    >

                        <input
                            type="hidden"
                            name="id"
                            value="<?= htmlspecialchars(
                                (string)$id
                            ) ?>"
                        >

                        <button
                            type="submit"
                            class="remove-btn"
                        >
                            REMOVE
                        </button>

                    </form>

                </div>

            </div>

        <?php endforeach; ?>


        <!-- TOTAL -->

        <div class="cart-total">

            <span>
                Total
            </span>

            <span>

                ₱<?= number_format(
                    $cart_total,
                    2
                ) ?>

            </span>

        </div>


        <!-- CHECKOUT -->

        <a
            href="checkout.php"
            class="checkout"
        >
            Proceed to Checkout
        </a>


        <!-- CLEAR -->

        <a
            href="clear_cart.php"
            class="clear"
        >
            Clear Order
        </a>


    <?php else: ?>

        <div class="empty">

            🛒

            <br><br>

            Your order is empty.

        </div>

    <?php endif; ?>

</div>


</div>

</div>


<!-- =========================================================
     ADD-ON MODAL
========================================================= -->

<div
    class="modal"
    id="addonModal"
>

    <div class="modal-box">


        <div class="modal-header">

            <h2>
                Customize Order
            </h2>

            <button
                type="button"
                class="close-modal"
                onclick="closeAddonModal()"
            >
                ×
            </button>

        </div>


        <div class="modal-product">

            <strong id="modalProductName">
                Product
            </strong>

            <br>

            <span id="modalProductSize"></span>

            <br>

            <span id="modalProductPrice"></span>

        </div>


        <form
            action="add_to_cart.php"
            method="POST"
            id="addonForm"
        >

            <input
                type="hidden"
                name="product_id"
                id="modalProductId"
            >

            <input
                type="hidden"
                name="size_id"
                id="modalSizeId"
            >


            <!-- ADDON LIST -->

            <div class="addon-list">

                <?php if (count($addons) > 0): ?>

                    <?php foreach ($addons as $addon): ?>

                        <label class="addon-option">

                            <div class="addon-left">

                                <input
                                    type="checkbox"
                                    name="addons[]"
                                    value="<?= (int)$addon['id'] ?>"
                                >

                                <span class="addon-name">

                                    <?= htmlspecialchars(
                                        $addon['addon_name']
                                    ) ?>

                                </span>

                            </div>

                            <span class="addon-price">

                                +₱<?= number_format(
                                    (float)$addon['price'],
                                    2
                                ) ?>

                            </span>

                        </label>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p
                        style="
                            text-align:center;
                            color:#777;
                        "
                    >
                        No add-ons available.
                    </p>

                <?php endif; ?>

            </div>


            <!-- MODAL BUTTONS -->

            <div class="modal-buttons">

                <button
                    type="button"
                    class="modal-btn cancel-btn"
                    onclick="closeAddonModal()"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="modal-btn add-order-btn"
                >
                    Add to Order
                </button>

            </div>

        </form>

    </div>

</div>


<script>

/* =========================================================
   OPEN ADD-ON MODAL
========================================================= */

function openAddonModal(
    productId,
    sizeId,
    productName,
    sizeName,
    price
) {

    document.getElementById(
        "modalProductId"
    ).value = productId;


    document.getElementById(
        "modalSizeId"
    ).value = sizeId;


    document.getElementById(
        "modalProductName"
    ).textContent = productName;


    document.getElementById(
        "modalProductSize"
    ).textContent =
        sizeName !== ""
            ? "Size: " + sizeName
            : "";


    document.getElementById(
        "modalProductPrice"
    ).textContent =
        "Price: ₱" +
        Number(price).toFixed(2);


    document.getElementById(
        "addonModal"
    ).classList.add("show");
}


/* =========================================================
   CLOSE MODAL
========================================================= */

function closeAddonModal() {

    document.getElementById(
        "addonModal"
    ).classList.remove("show");


    document.querySelectorAll(
        '#addonForm input[type="checkbox"]'
    ).forEach(function(checkbox) {

        checkbox.checked = false;

    });
}


/* =========================================================
   CLICK OUTSIDE MODAL
========================================================= */

document.getElementById(
    "addonModal"
).addEventListener(
    "click",
    function(event) {

        if (event.target === this) {

            closeAddonModal();

        }

    }
);

</script>


</body>

</html>