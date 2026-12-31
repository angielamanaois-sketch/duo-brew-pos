<?php

session_start();
include("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}




$date = $_GET['date'] ?? date('Y-m-d');


$stmt = $conn->prepare("
    SELECT
        orders.id,
        orders.total,
        orders.cash,
        orders.change_amount,
        orders.order_date,
        users.fullname

    FROM orders

    INNER JOIN users
        ON orders.user_id = users.id

    WHERE DATE(order_date) = ?

    ORDER BY order_date DESC
");

$stmt->bind_param(
    "s",
    $date
);

$stmt->execute();

$sales = $stmt->get_result();


$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS orders,
        COALESCE(SUM(total),0) AS total

    FROM orders

    WHERE DATE(order_date) = ?
");

$stmt->bind_param(
    "s",
    $date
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

<title>Daily Sales Report</title>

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

.header {
    display: flex;

    justify-content: space-between;

    align-items: center;
}

h1 {
    color: #5a3825;
}

form {
    background: white;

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

    cursor: pointer;
}

.summary {
    background: white;

    padding: 20px;

    margin-bottom: 20px;

    border-radius: 10px;
}

table {
    width: 100%;

    background: white;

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

.back {
    background: #777;

    color: white;

    text-decoration: none;

    padding: 10px 15px;

    border-radius: 6px;
}

</style>

</head>

<body>

<div class="container">


<div class="header">

<h1>
    📅 Daily Sales Report
</h1>

<a
    href="reports.php"
    class="back"
>
    Back
</a>

</div>


<form method="GET">

<label>
    Select Date:
</label>

<input
    type="date"
    name="date"
    value="<?= htmlspecialchars($date) ?>"
>

<button type="submit">
    View Report
</button>

</form>


<div class="summary">

<strong>
    Date:
</strong>

<?= date(
    'F d, Y',
    strtotime($date)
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
    $summary['total'],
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
    Time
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
    'h:i A',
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