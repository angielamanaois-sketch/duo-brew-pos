<?php

session_start();
include("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}





$id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($id <= 0) {
    die("Invalid sale.");
}


/*
|--------------------------------------------------------------------------
| ORDER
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
    $id
);

$stmt->execute();

$result =
    $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Sale not found.");
}

$order =
    $result->fetch_assoc();


/*
|--------------------------------------------------------------------------
| ITEMS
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
");

$stmt->bind_param(
    "i",
    $id
);

$stmt->execute();

$items =
    $stmt->get_result();

?>

<!DOCTYPE html>

<html>

<head>

<meta charset="UTF-8">

<title>Sale Details</title>

<style>

body {
    font-family: Arial;

    background: #f5f5f5;

    margin: 0;
}

.container {
    max-width: 800px;

    margin: auto;

    padding: 30px;
}

.box {
    background: white;

    padding: 25px;

    border-radius: 10px;

    margin-bottom: 20px;
}

h1 {
    color: #5a3825;
}

table {
    width: 100%;

    border-collapse: collapse;
}

th,
td {
    padding: 12px;

    border-bottom: 1px solid #ddd;

    text-align: left;
}

th {
    background: #5a3825;

    color: white;
}

.total {
    text-align: right;

    font-size: 22px;

    font-weight: bold;

    margin-top: 20px;
}

a {
    display: inline-block;

    background: #777;

    color: white;

    padding: 10px 15px;

    text-decoration: none;

    border-radius: 6px;

    margin-bottom: 20px;
}

</style>

</head>

<body>

<div class="container">

<a href="dashboard.php">
    ← Dashboard
</a>


<div class="box">

<h1>
    Sale #<?= str_pad(
        $order['id'],
        6,
        '0',
        STR_PAD_LEFT
    ) ?>
</h1>

<p>

<strong>
    Cashier:
</strong>

<?= htmlspecialchars(
    $order['fullname']
) ?>

</p>


<p>

<strong>
    Date:
</strong>

<?= date(
    'M d, Y h:i A',
    strtotime(
        $order['order_date']
    )
) ?>

</p>

</div>


<div class="box">

<h2>
    Order Items
</h2>


<table>

<tr>

<th>
    Product
</th>

<th>
    Quantity
</th>

<th>
    Price
</th>

<th>
    Subtotal
</th>

</tr>


<?php while (
    $item =
    $items->fetch_assoc()
): ?>

<tr>

<td>

<?= htmlspecialchars(
    $item['product_name']
) ?>

</td>

<td>

<?= $item['quantity'] ?>

</td>

<td>

₱<?= number_format(
    $item['price'],
    2
) ?>

</td>

<td>

₱<?= number_format(
    $item['subtotal'],
    2
) ?>

</td>

</tr>

<?php endwhile; ?>

</table>


<div class="total">

Total:

₱<?= number_format(
    $order['total'],
    2
) ?>

<br>

Cash:

₱<?= number_format(
    $order['cash'],
    2
) ?>

<br>

Change:

₱<?= number_format(
    $order['change_amount'],
    2
) ?>

</div>

</div>

</div>

</body>

</html>