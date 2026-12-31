<?php

session_start();
include("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['role'] !== 'admin') {
    die("Access Denied!");
}


$year =
    isset($_GET['year'])
    ? (int) $_GET['year']
    : date('Y');


$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS orders,
        COALESCE(SUM(total),0) AS sales

    FROM orders

    WHERE YEAR(order_date) = ?
");

$stmt->bind_param(
    "i",
    $year
);

$stmt->execute();

$summary =
    $stmt->get_result()
         ->fetch_assoc();


$stmt = $conn->prepare("
    SELECT
        MONTH(order_date) AS month_number,
        MONTHNAME(order_date) AS month_name,
        COUNT(*) AS orders,
        COALESCE(SUM(total),0) AS sales

    FROM orders

    WHERE YEAR(order_date) = ?

    GROUP BY
        MONTH(order_date),
        MONTHNAME(order_date)

    ORDER BY
        month_number ASC
");

$stmt->bind_param(
    "i",
    $year
);

$stmt->execute();

$monthly =
    $stmt->get_result();

?>

<!DOCTYPE html>

<html>

<head>

<meta charset="UTF-8">

<title>Yearly Sales Report</title>

<style>

body {
    margin: 0;

    font-family: Arial;

    background: #f5f5f5;
}

.container {
    max-width: 1000px;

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

    margin: 20px 0;

    border-radius: 8px;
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

    margin-bottom: 20px;

    border-radius: 8px;
}

table {
    width: 100%;

    border-collapse: collapse;
}

th,
td {
    padding: 13px;

    border-bottom: 1px solid #ddd;

    text-align: left;
}

th {
    background: #5a3825;

    color: white;
}

a {
    display: inline-block;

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

<a href="reports.php">
    ← Back to Reports
</a>

<h1>
    📊 Yearly Sales Report
</h1>


<form method="GET">

<label>
    Select Year:
</label>

<input
    type="number"
    name="year"
    value="<?= $year ?>"
    min="2020"
    max="2100"
>

<button type="submit">
    View
</button>

</form>


<div class="summary">

<strong>
    Year:
</strong>

<?= $year ?>

<br><br>

<strong>
    Total Orders:
</strong>

<?= $summary['orders'] ?>

<br><br>

<strong>
    Total Revenue:
</strong>

₱<?= number_format(
    $summary['sales'],
    2
) ?>

</div>


<table>

<tr>

<th>
    Month
</th>

<th>
    Orders
</th>

<th>
    Sales
</th>

</tr>


<?php while (
    $row =
    $monthly->fetch_assoc()
): ?>

<tr>

<td>

<?= htmlspecialchars(
    $row['month_name']
) ?>

</td>

<td>

<?= $row['orders'] ?>

</td>

<td>

₱<?= number_format(
    $row['sales'],
    2
) ?>

</td>

</tr>

<?php endwhile; ?>

</table>

</div>

</body>

</html>