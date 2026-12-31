<?php

session_start();
include("config.php");


/*
|--------------------------------------------------------------------------
| CASHIER ACCESS
|--------------------------------------------------------------------------
*/

if (!isse2t($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'cashier'
) 

/*
|--------------------------------------------------------------------------
| CREATE CART
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['cart']) ||
    !is_array($_SESSION['cart'])
) {
    $_SESSION['cart'] = [];
}


/*
|--------------------------------------------------------------------------
| GET POST DATA
|--------------------------------------------------------------------------
*/

$product_id = isset($_POST['product_id'])
    ? (int)$_POST['product_id']
    : 0;

$size_id = isset($_POST['size_id'])
    ? (int)$_POST['size_id']
    : 0;

$selected_addons = isset($_POST['addons'])
    && is_array($_POST['addons'])
        ? $_POST['addons']
        : [];


if ($product_id <= 0) {
    die("Invalid product.");
}


/*
|--------------------------------------------------------------------------
| GET PRODUCT
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        id,
        product_name,
        stock,
        status
    FROM products
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param(
    "i",
    $product_id
);

$stmt->execute();

$product_result =
    $stmt->get_result();

if (
    $product_result->num_rows !== 1
) {
    die("Product not found.");
}

$product =
    $product_result->fetch_assoc();


/*
|--------------------------------------------------------------------------
| CHECK STOCK
|--------------------------------------------------------------------------
*/

if ((int)$product['stock'] <= 0) {
    die("Product is out of stock.");
}

if (
    isset($product['status']) &&
    $product['status'] !== null &&
    $product['status'] !== 'Available'
) {
    die("Product is unavailable.");
}


/*
|--------------------------------------------------------------------------
| GET SIZE / PRICE
|--------------------------------------------------------------------------
*/

$size_name = "";
$base_price = 0;


if ($size_id > 0) {

    $stmt = $conn->prepare("
        SELECT
            id,
            size_name,
            price
        FROM product_sizes
        WHERE id = ?
        AND product_id = ?
        LIMIT 1
    ");

    $stmt->bind_param(
        "ii",
        $size_id,
        $product_id
    );

    $stmt->execute();

    $size_result =
        $stmt->get_result();

    if (
        $size_result->num_rows !== 1
    ) {
        die("Invalid product size.");
    }

    $size =
        $size_result->fetch_assoc();

    $size_name =
        $size['size_name'];

    $base_price =
        (float)$size['price'];

} else {

    /*
    |--------------------------------------------------------------------------
    | PRODUCT WITHOUT SIZE
    |--------------------------------------------------------------------------
    |
    | If your products table has a price column, this will use it.
    |
    */

    $column_check = $conn->query("
        SHOW COLUMNS
        FROM products
        LIKE 'price'
    ");

    if (
        $column_check &&
        $column_check->num_rows > 0
    ) {

        $stmt = $conn->prepare("
            SELECT price
            FROM products
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->bind_param(
            "i",
            $product_id
        );

        $stmt->execute();

        $price_result =
            $stmt->get_result();

        $price_row =
            $price_result->fetch_assoc();

        $base_price =
            (float)($price_row['price'] ?? 0);

    }

}


/*
|--------------------------------------------------------------------------
| GET ADD-ONS FROM DATABASE
|--------------------------------------------------------------------------
*/

$addons = [];

$addon_total = 0;


if (count($selected_addons) > 0) {

    /*
    | Remove duplicate IDs
    */

    $selected_addons =
        array_unique(
            array_map(
                'intval',
                $selected_addons
            )
        );


    foreach (
        $selected_addons
        as $addon_id
    ) {

        if ($addon_id <= 0) {
            continue;
        }


        $stmt = $conn->prepare("
            SELECT
                id,
                addon_name,
                price
            FROM addons
            WHERE id = ?
            AND status = 'Available'
            LIMIT 1
        ");

        $stmt->bind_param(
            "i",
            $addon_id
        );

        $stmt->execute();

        $addon_result =
            $stmt->get_result();


        if (
            $addon_result->num_rows === 1
        ) {

            $addon =
                $addon_result->fetch_assoc();

            $addon_price =
                (float)$addon['price'];

            $addons[] = [
                'id' => (int)$addon['id'],
                'name' => $addon['addon_name'],
                'price' => $addon_price
            ];

            $addon_total +=
                $addon_price;
        }
    }
}


/*
|--------------------------------------------------------------------------
| FINAL ITEM PRICE
|--------------------------------------------------------------------------
*/

$unit_price =
    $base_price +
    $addon_total;


/*
|--------------------------------------------------------------------------
| CREATE UNIQUE CART ID
|--------------------------------------------------------------------------
|
| Same product with different add-ons becomes
| a separate cart item.
|
*/

$addon_key = "";

if (count($addons) > 0) {

    $addon_ids = [];

    foreach (
        $addons
        as $addon
    ) {

        $addon_ids[] =
            (int)$addon['id'];
    }

    sort($addon_ids);

    $addon_key =
        implode(
            "-",
            $addon_ids
        );
}

$cart_key =
    $product_id .
    "_" .
    $size_id .
    "_" .
    md5($addon_key);


/*
|--------------------------------------------------------------------------
| ADD TO CART
|--------------------------------------------------------------------------
*/

if (
    isset($_SESSION['cart'][$cart_key])
) {

    $_SESSION['cart'][$cart_key]['quantity']++;

} else {

    $_SESSION['cart'][$cart_key] = [

        'product_id' =>
            $product_id,

        'size_id' =>
            $size_id,

        'name' =>
            $product['product_name'],

        'size' =>
            $size_name,

        'base_price' =>
            $base_price,

        'addon_total' =>
            $addon_total,

        'price' =>
            $unit_price,

        'addons' =>
            $addons,

        'quantity' =>
            1
    ];
}


/*
|--------------------------------------------------------------------------
| RETURN TO POS
|--------------------------------------------------------------------------
*/

header("Location: pos.php");

exit();

?>