<?php

session_start();
include("config.php");


/*
|--------------------------------------------------------------------------
| CASHIER ACCESS
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {

    header("Location: login.php");

    exit();
}




/*
|--------------------------------------------------------------------------
| GET ORDER ID
|--------------------------------------------------------------------------
*/

$order_id =
    isset($_GET['id'])
        ? (int)$_GET['id']
        : 0;


if ($order_id <= 0) {

    die("Invalid order.");

}


/*
|--------------------------------------------------------------------------
| GET ORDER
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        orders.*,
        users.fullname

    FROM orders

    INNER JOIN users
        ON orders.user_id = users.id

    WHERE orders.id = ?
");

$stmt->bind_param(
    "i",
    $order_id
);

$stmt->execute();

$order_result =
    $stmt->get_result();


if (
    $order_result->num_rows !== 1
) {

    die("Order not found.");

}


$order =
    $order_result->fetch_assoc();


/*
|--------------------------------------------------------------------------
| GET ORDER ITEMS
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        order_items.*,
        products.product_name

    FROM order_items

    INNER JOIN products
        ON order_items.product_id =
           products.id

    WHERE order_items.order_id = ?

    ORDER BY order_items.id ASC
");

$stmt->bind_param(
    "i",
    $order_id
);

$stmt->execute();

$items =
    $stmt->get_result();


/*
|--------------------------------------------------------------------------
| POS SERIAL NUMBER
|--------------------------------------------------------------------------
*/

$pos_serial =
    "POS-" .
    date("Y") .
    "-" .
    str_pad(
        $order['id'],
        6,
        "0",
        STR_PAD_LEFT
    );

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Receipt</title>

<style>

body {

    margin: 0;

    background: #eee;

    font-family:
        Arial,
        Helvetica,
        sans-serif;
}

.receipt {

    width: 380px;

    max-width: 95%;

    margin: 30px auto;

    background: white;

    padding: 25px;

    box-shadow:
        0 3px 15px
        rgba(0,0,0,0.15);
}

.center {

    text-align: center;
}

.shop-name {

    font-size: 25px;

    font-weight: bold;

    color: #5a3825;
}

.address {

    font-size: 13px;

    line-height: 1.5;

    color: #555;

    margin-top: 8px;
}

.serial {

    font-size: 12px;

    font-weight: bold;

    margin-top: 8px;
}

.line {

    border-top:
        1px dashed #777;

    margin: 15px 0;
}

.info {

    display: flex;

    justify-content:
        space-between;

    gap: 10px;

    margin: 7px 0;

    font-size: 13px;
}

.item {

    margin: 10px 0;
}

.item-main {

    display: flex;

    justify-content:
        space-between;

    gap: 10px;

    font-size: 14px;
}

.item-name {

    font-weight: bold;

    color: #5a3825;
}

.item-price {

    white-space: nowrap;
}

.addons {

    padding-left: 12px;

    margin-top: 4px;

    font-size: 12px;

    color: #777;
}

.addon {

    display: flex;

    justify-content:
        space-between;

    margin: 2px 0;
}

.total {

    display: flex;

    justify-content:
        space-between;

    font-size: 20px;

    font-weight: bold;

    color: #5a3825;
}

.payment {

    display: flex;

    justify-content:
        space-between;

    margin: 7px 0;

    font-size: 14px;
}

.thank-you {

    text-align: center;

    font-size: 13px;

    color: #555;

    line-height: 1.5;
}

.buttons {

    text-align: center;

    margin-top: 20px;
}

button,
a {

    display: inline-block;

    padding: 11px 16px;

    border-radius: 7px;

    border: none;

    text-decoration: none;

    margin: 4px;

    cursor: pointer;
}

button {

    background: #5a3825;

    color: white;
}

a {

    background: #198754;

    color: white;
}


@media print {

    body {

        background: white;
    }

    .receipt {

        box-shadow: none;

        margin: 0;

        width: 100%;
    }

    .buttons {

        display: none;
    }

}

</style>

</head>

<body>

<div class="receipt">


<!-- =====================================================
     SHOP HEADER
====================================================== -->

<div class="center">

    <div class="shop-name">

        🧋 DUO BREW

    </div>

    <p>

        MILKTEA & COFFEE FOR EVERYONE

    </p>

    <div class="address">

       Phase 4B Quarry Towerville,<br>

        San Jose del Monte, Bulacan

    </div>

    <div class="serial">

        POS Serial No:
        <?= htmlspecialchars(
            $pos_serial
        ) ?>

    </div>

</div>


<div class="line"></div>


<!-- =====================================================
     ORDER INFORMATION
====================================================== -->

<div class="info">

    <strong>
        Receipt No:
    </strong>

    <span>

        #<?= str_pad(
            $order['id'],
            6,
            '0',
            STR_PAD_LEFT
        ) ?>

    </span>

</div>


<div class="info">

    <strong>
        Cashier:
    </strong>

    <span>

        <?= htmlspecialchars(
            $order['fullname']
        ) ?>

    </span>

</div>


<div class="info">

    <strong>
        Date:
    </strong>

    <span>

        <?= date(
            'M d, Y h:i A',
            strtotime(
                $order['order_date']
            )
        ) ?>

    </span>

</div>


<div class="line"></div>


<!-- =====================================================
     ITEMS
====================================================== -->

<?php while (
    $item =
    $items->fetch_assoc()
): ?>

    <div class="item">


        <!-- PRODUCT -->

        <div class="item-main">

            <span class="item-name">

                <?= htmlspecialchars(
                    $item['product_name']
                ) ?>

                ×
                <?= (int)$item['quantity'] ?>

            </span>

            <span class="item-price">

                ₱<?= number_format(
                    $item['subtotal'],
                    2
                ) ?>

            </span>

        </div>


        <!-- =================================================
             GET ADDONS
        ================================================== -->

        <?php

        $addon_stmt =
            $conn->prepare("
                SELECT
                    addon_name,
                    addon_price

                FROM order_item_addons

                WHERE order_item_id = ?

                ORDER BY id ASC
            ");

        $addon_stmt->bind_param(
            "i",
            $item['id']
        );

        $addon_stmt->execute();

        $item_addons =
            $addon_stmt->get_result();

        ?>


        <?php if (
            $item_addons->num_rows > 0
        ): ?>

            <div class="addons">

                <strong>
                    Add-ons:
                </strong>

                <?php while (
                    $addon =
                    $item_addons->fetch_assoc()
                ): ?>

                    <div class="addon">

                        <span>

                            + <?= htmlspecialchars(
                                $addon['addon_name']
                            ) ?>

                        </span>

                        <span>

                            ₱<?= number_format(
                                $addon['addon_price'],
                                2
                            ) ?>

                        </span>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php endif; ?>


    </div>

<?php endwhile; ?>


<div class="line"></div>


<!-- =====================================================
     TOTAL
====================================================== -->

<div class="total">

    <span>
        TOTAL
    </span>

    <span>

        ₱<?= number_format(
            $order['total'],
            2
        ) ?>

    </span>

</div>


<div class="payment">

    <span>
        Cash
    </span>

    <span>

        ₱<?= number_format(
            $order['cash'],
            2
        ) ?>

    </span>

</div>


<div class="payment">

    <span>
        Change
    </span>

    <span>

        ₱<?= number_format(
            $order['change_amount'],
            2
        ) ?>

    </span>

</div>


<div class="line"></div>


<!-- =====================================================
     FOOTER
====================================================== -->

<div class="thank-you">

    Thank you for your purchase! 🧋

    <br>

    Please come again.

</div>


<!-- =====================================================
     BUTTONS
====================================================== -->

<div class="buttons">

    <button
        onclick="window.print()"
    >

        🖨 Print Receipt

    </button>


    <a href="pos.php">

        New Order

    </a>

</div>


</div>

</body>

</html>