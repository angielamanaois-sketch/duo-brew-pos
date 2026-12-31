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
| CHECK CART
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['cart']) ||
    !is_array($_SESSION['cart']) ||
    count($_SESSION['cart']) === 0
) {

    header("Location: pos.php");

    exit();
}


/*
|--------------------------------------------------------------------------
| CALCULATE TOTAL
|--------------------------------------------------------------------------
*/

$total = 0;

foreach (
    $_SESSION['cart']
    as $item
) {

    $price =
        (float)($item['price'] ?? 0);

    $quantity =
        (int)($item['quantity'] ?? 0);

    $total +=
        $price * $quantity;
}


/*
|--------------------------------------------------------------------------
| PROCESS CHECKOUT
|--------------------------------------------------------------------------
*/

$error = "";


if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $cash = isset($_POST['cash'])
        ? (float)$_POST['cash']
        : 0;


    /*
    |--------------------------------------------------------------------------
    | VALIDATE CASH
    |--------------------------------------------------------------------------
    */

    if ($cash < $total) {

        $error =
            "Insufficient cash.";

    } else {

        $change =
            $cash - $total;


        /*
        |--------------------------------------------------------------------------
        | START TRANSACTION
        |--------------------------------------------------------------------------
        */

        $conn->begin_transaction();


        try {


            /*
            |--------------------------------------------------------------------------
            | CREATE ORDER
            |--------------------------------------------------------------------------
            */

            $stmt = $conn->prepare("
                INSERT INTO orders
                (
                    user_id,
                    total,
                    cash,
                    change_amount,
                    order_date
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    NOW()
                )
            ");

            $user_id =
                (int)$_SESSION['user_id'];

            $stmt->bind_param(
                "iddd",
                $user_id,
                $total,
                $cash,
                $change
            );

            $stmt->execute();


            /*
            |--------------------------------------------------------------------------
            | ORDER ID
            |--------------------------------------------------------------------------
            */

            $order_id =
                $conn->insert_id;


            /*
            |--------------------------------------------------------------------------
            | PREPARE ORDER ITEM
            |--------------------------------------------------------------------------
            */

            $item_stmt = $conn->prepare("
                INSERT INTO order_items
                (
                    order_id,
                    product_id,
                    quantity,
                    price,
                    subtotal
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?
                )
            ");


            /*
            |--------------------------------------------------------------------------
            | ADD ORDER ITEMS
            |--------------------------------------------------------------------------
            */

            foreach (
                $_SESSION['cart']
                as $item
            ) {

                $product_id =
                    (int)($item['product_id'] ?? 0);

                $quantity =
                    (int)($item['quantity'] ?? 1);

                $price =
                    (float)($item['price'] ?? 0);

                $subtotal =
                    $price * $quantity;


                /*
                |--------------------------------------------------------------------------
                | INSERT ORDER ITEM
                |--------------------------------------------------------------------------
                */

                $item_stmt->bind_param(
                    "iiidd",
                    $order_id,
                    $product_id,
                    $quantity,
                    $price,
                    $subtotal
                );

                $item_stmt->execute();


                /*
                |--------------------------------------------------------------------------
                | ORDER ITEM ID
                |--------------------------------------------------------------------------
                */

                $order_item_id =
                    $conn->insert_id;


                /*
                |--------------------------------------------------------------------------
                | SAVE ADD-ONS
                |--------------------------------------------------------------------------
                */

                if (
                    !empty($item['addons']) &&
                    is_array($item['addons'])
                ) {

                    $addon_stmt = $conn->prepare("
                        INSERT INTO order_item_addons
                        (
                            order_item_id,
                            addon_id,
                            addon_name,
                            addon_price
                        )
                        VALUES
                        (
                            ?,
                            ?,
                            ?,
                            ?
                        )
                    ");


                    foreach (
                        $item['addons']
                        as $addon
                    ) {

                        $addon_id =
                            (int)(
                                $addon['id'] ?? 0
                            );

                        $addon_name =
                            $addon['name'] ?? '';

                        $addon_price =
                            (float)(
                                $addon['price'] ?? 0
                            );


                        $addon_stmt->bind_param(
                            "iisd",
                            $order_item_id,
                            $addon_id,
                            $addon_name,
                            $addon_price
                        );

                        $addon_stmt->execute();

                    }

                }


                /*
                |--------------------------------------------------------------------------
                | DEDUCT PRODUCT STOCK
                |--------------------------------------------------------------------------
                */

                $stock_stmt = $conn->prepare("
                    UPDATE products
                    SET stock = stock - ?
                    WHERE id = ?
                    AND stock >= ?
                ");

                $stock_stmt->bind_param(
                    "iii",
                    $quantity,
                    $product_id,
                    $quantity
                );

                $stock_stmt->execute();


                /*
                |--------------------------------------------------------------------------
                | CHECK STOCK UPDATE
                |--------------------------------------------------------------------------
                */

                if (
                    $stock_stmt->affected_rows === 0
                ) {

                    throw new Exception(
                        "Insufficient stock for product ID " .
                        $product_id
                    );

                }

            }


            /*
            |--------------------------------------------------------------------------
            | COMMIT
            |--------------------------------------------------------------------------
            */

            $conn->commit();


            /*
            |--------------------------------------------------------------------------
            | CLEAR CART
            |--------------------------------------------------------------------------
            */

            $_SESSION['cart'] = [];


            /*
            |--------------------------------------------------------------------------
            | RECEIPT
            |--------------------------------------------------------------------------
            */

            header(
                "Location: receipt.php?id=" .
                $order_id
            );

            exit();

        } catch (
            Exception $e
        ) {

            /*
            |--------------------------------------------------------------------------
            | ROLLBACK
            |--------------------------------------------------------------------------
            */

            $conn->rollback();

            $error =
                "Checkout failed: " .
                $e->getMessage();
        }

    }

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

<title>Checkout - Duo Brew</title>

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

    background: #eee1cf;

    color: #5a3825;
}

.checkout-box {

    width: 95%;

    max-width: 500px;

    margin: 50px auto;

    background: white;

    padding: 30px;

    border-radius: 18px;

    box-shadow:
        0 5px 20px
        rgba(0,0,0,.15);
}

h1 {

    text-align: center;

    margin-bottom: 25px;

    color: #5a3825;
}

.total {

    display: flex;

    justify-content: space-between;

    font-size: 24px;

    font-weight: bold;

    padding: 15px 0;

    border-bottom:
        1px solid #ddd;
}

label {

    display: block;

    margin-top: 20px;

    margin-bottom: 8px;

    font-weight: bold;
}

input {

    width: 100%;

    padding: 13px;

    border:
        1px solid #ccc;

    border-radius: 8px;

    font-size: 18px;
}

button {

    width: 100%;

    margin-top: 20px;

    padding: 14px;

    border: none;

    border-radius: 8px;

    background: #198754;

    color: white;

    font-size: 16px;

    font-weight: bold;

    cursor: pointer;
}

button:hover {

    background: #146c43;
}

.back {

    display: block;

    text-align: center;

    margin-top: 15px;

    color: #dc3545;

    text-decoration: none;
}

.error {

    background: #f8d7da;

    color: #842029;

    padding: 12px;

    border-radius: 8px;

    margin-bottom: 15px;

    text-align: center;
}

</style>

</head>

<body>

<div class="checkout-box">

    <h1>
        🧋 Checkout
    </h1>


    <?php if ($error !== ""): ?>

        <div class="error">

            <?= htmlspecialchars(
                $error
            ) ?>

        </div>

    <?php endif; ?>


    <div class="total">

        <span>
            Total
        </span>

        <span>
            ₱<?= number_format(
                $total,
                2
            ) ?>
        </span>

    </div>


    <form
        method="POST"
    >

        <label>
            Cash Received
        </label>

        <input
            type="number"
            name="cash"
            min="<?= htmlspecialchars($total) ?>"
            step="0.01"
            placeholder="Enter cash amount"
            required
            autofocus
        >


        <button
            type="submit"
        >
            Complete Payment
        </button>

    </form>


    <a
        href="pos.php"
        class="back"
    >
        ← Back to POS
    </a>

</div>

</body>

</html>