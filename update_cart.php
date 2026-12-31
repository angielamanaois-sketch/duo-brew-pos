<?php

session_start();
include("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| MAKE SURE CART EXISTS
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/*
|--------------------------------------------------------------------------
| GET CART ID
|--------------------------------------------------------------------------
*/

$id = isset($_POST['id'])
    ? (string)$_POST['id']
    : '';

$action = isset($_POST['action'])
    ? strtolower(trim($_POST['action']))
    : '';

/*
|--------------------------------------------------------------------------
| VALIDATE CART ID
|--------------------------------------------------------------------------
*/

if ($id === '') {
    header("Location: pos.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| CHECK IF ITEM EXISTS
|--------------------------------------------------------------------------
*/

if (!array_key_exists($id, $_SESSION['cart'])) {
    header("Location: pos.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| REMOVE ITEM
|--------------------------------------------------------------------------
*/

if ($action === 'remove') {

    unset($_SESSION['cart'][$id]);

    header("Location: pos.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| PLUS
|--------------------------------------------------------------------------
*/

if ($action === 'plus') {

    $currentQty = (int)$_SESSION['cart'][$id]['quantity'];

    $productId = 0;

    if (isset($_SESSION['cart'][$id]['product_id'])) {
        $productId = (int)$_SESSION['cart'][$id]['product_id'];
    }

    /*
    |--------------------------------------------------------------------------
    | CHECK PRODUCT STOCK
    |--------------------------------------------------------------------------
    */

    if ($productId > 0) {

        $stmt = $conn->prepare("
            SELECT stock, status
            FROM products
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $productId);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows > 0) {

            $product = $result->fetch_assoc();

            $stock = (int)$product['stock'];

            /*
            | Allow plus only if stock is available
            */

            if (
                $currentQty < $stock &&
                strtolower($product['status']) === 'available'
            ) {

                $_SESSION['cart'][$id]['quantity'] =
                    $currentQty + 1;
            }
        }

        $stmt->close();

    } else {

        /*
        | If product_id is not stored,
        | still allow quantity increase.
        */

        $_SESSION['cart'][$id]['quantity'] =
            $currentQty + 1;
    }
}

/*
|--------------------------------------------------------------------------
| MINUS
|--------------------------------------------------------------------------
*/

elseif ($action === 'minus') {

    $currentQty =
        (int)$_SESSION['cart'][$id]['quantity'];

    $currentQty--;

    if ($currentQty <= 0) {

        /*
        | Automatically remove when quantity reaches zero
        */

        unset($_SESSION['cart'][$id]);

    } else {

        $_SESSION['cart'][$id]['quantity'] =
            $currentQty;
    }
}

/*
|--------------------------------------------------------------------------
| UNKNOWN ACTION
|--------------------------------------------------------------------------
*/

else {

    // Do nothing if action is invalid
}

/*
|--------------------------------------------------------------------------
| BACK TO POS
|--------------------------------------------------------------------------
*/

header("Location: pos.php");
exit();

?>