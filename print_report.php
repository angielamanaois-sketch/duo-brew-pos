<?php

session_start();
include("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}



$start =
    $_GET['start']
    ?? date('Y-m-01');

$end =
    $_GET['end']
    ?? date('Y-m-d');


$stmt = $conn->prepare("
    SELECT
        orders.id,
        orders.total,
        orders.order_date,
        users.fullname

    FROM orders

    INNER JOIN users
        ON orders.user_id = users.id

    WHERE DATE(order_date)
    BETWEEN ? AND ?

    ORDER BY order_date ASC
");

$stmt->bind_param(
    "ss",
    $start,
    $end
);

$stmt->execute();

$sales =
    $stmt->get_result();


$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS orders,
        COALESCE(SUM(total),0) AS total

    FROM orders

    WHERE DATE(order_date)
    BETWEEN ? AND ?
");

$stmt->bind_param(
    "ss",
    $start,
    $end
);

$stmt->execute();

$summary =
    $stmt->get_result()
         ->fetch_assoc();

?>

<!DOCTYPE html>

<html>

<head>

<meta charset="UTF-8">

<title>Printable Sales Report</title>

<style>

body {
    font-family: Arial;

    margin: 30px;
}

.header {
    text-align: center;
}

.header h1 {
    margin-bottom: 5px;
}

.filter {
    margin: 20px 0;

    text-align: center;
}

table {
    width: 100%;

    border-collapse: collapse;

    margin-top: 20px;
}

th,
td {
    border: 1px solid #333;

    padding: 8px;
}

th {
    background: #eee;
}

.summary {
    margin-top: 20px;

    font-size: 18px;
}

button {
    padding: 10px 20px;

    cursor: pointer;
}

@media print {

    .filter {
        display: none;
    }

}

</style>

</head>

<body>


<div class="header">

<h1>
    🧋 MILK TEA SHOP
</h1>

<h2>
    Sales Report
</h2>

<p>

<?= date(
    'F d, Y',
    strtotime($start)
) ?>

to

<?= date(
    'F d, Y',
    strtotime($end)
) ?>

</p>

</div>


<div class="filter">

<form method="GET">

<input
    type="date"
    name="start"
    value="<?= htmlspecialchars($start) ?>"
>

<input
    type="date"
    name="end"
    value="<?= htmlspecialchars($end) ?>"
>

<button type="submit">
    Generate
</button>

<button
    type="button"
    onclick="window.print()"
>
    🖨 Print
</button>

</form>

</div>


<div class="summary">

<strong>
    Total Orders:
</strong>

<?= $summary['orders'] ?>

&nbsp;&nbsp;&nbsp;

<strong>
    Total Sales:
</strong>

₱<?= number_format(
    $summary['total'],
    2
) ?>

</div>


<table>

<tr>

<th>
    Receipt No.
</th>

<th>
    Cashier
</th>

<th>
    Date
</th>

<th>
    Total
</th>

</tr>


<?php while (
    $sale =
    $sales->fetch_assoc()
): ?>

<tr>

<td>

#<?= str_pad(
    $sale['id'],
    6,
    '0',
    STR_PAD_LEFT
) ?>

</td>

<td>

<?= htmlspecialchars(
    $sale['fullname']
) ?>

</td>

<td>

<?= date(
    'M d, Y h:i A',
    strtotime(
        $sale['order_date']
    )
) ?>

</td>

<td>

₱<?= number_format(
    $sale['total'],
    2
) ?>

</td>

</tr>

<?php endwhile; ?>

</table>

</body>

</html>