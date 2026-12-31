<?php

session_start();
include("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}



$month =
    isset($_GET['month'])
    ? $_GET['month']
    : date('Y-m');


$start_date =
    $month . "-01";

$end_date =
    date(
        'Y-m-t',
        strtotime($start_date)
    );


$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS orders,
        COALESCE(SUM(total),0) AS sales

    FROM orders

    WHERE DATE(order_date)
    BETWEEN ? AND ?
");

$stmt->bind_param(
    "ss",
    $start_date,
    $end_date
);

$stmt->execute();

$summary =
    $stmt->get_result()
         ->fetch_assoc();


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

    ORDER BY order_date DESC
");

$stmt->bind_param(
    "ss",
    $start_date,
    $end_date
);

$stmt->execute();

$sales =
    $stmt->get_result();

?>

<!DOCTYPE html>

<html>

<head>

<meta charset="UTF-8">

<title>Monthly Sales</title>

<style>

body {
    font-family: Arial;

    background: #f5f5f5;

    margin: 0;
}

.container {
    max-width: 1100px;

    margin: auto;

    padding: 30px;
}

h1 {
    color: #5a3825;
}

form,
.summary,
table {
    background: white;
}

form {
    padding: 15px;

    border-radius: 8px;

    margin: 20px 0;
}

input,
button {
    padding: 10px;
}

button {
    background: #5a3825;

    color: white;

    border: none;

    border-radius: 5px;
}

.summary {
    padding: 20px;

    border-radius: 8px;

    margin-bottom: 20px;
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

a {
    display: inline-block;

    margin-bottom: 15px;

    background: #777;

    color: white;

    padding: 10px 15px;

    text-decoration: none;

    border-radius: 6px;
}

</style>

</head>

<body>

<div class="container">

<a href="reports.php">
    ← Back to Reports
</a>

<h1>
    📅 Monthly Sales Report
</h1>


<form method="GET">

<label>
    Select Month:
</label>

<input
    type="month"
    name="month"
    value="<?= htmlspecialchars($month) ?>"
>

<button type="submit">
    View
</button>

</form>


<div class="summary">

<strong>
    Month:
</strong>

<?= date(
    'F Y',
    strtotime($start_date)
) ?>

<br><br>

<strong>
    Total Orders:
</strong>

<?= $summary['orders'] ?>

<br><br>

<strong>
    Total Sales:
</strong>

₱<?= number_format(
    $summary['sales'],
    2
) ?>

</div>


<table>

<tr>

<th>
    Receipt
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

</div>

</body>

</html>