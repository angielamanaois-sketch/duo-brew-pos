<?php

session_start();
include("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}



$result = $conn->query("
    SELECT
        inventory_history.*,
        products.product_name,
        users.fullname
    FROM inventory_history

    INNER JOIN products
        ON inventory_history.product_id =
           products.id

    INNER JOIN users
        ON inventory_history.user_id =
           users.id

    ORDER BY
        inventory_history.id DESC
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Inventory History</title>

<style>

body {
    margin: 0;
    font-family: Arial;
    background: #f5f5f5;
}

.container {
    max-width: 1300px;
    margin: auto;
    padding: 30px 20px;
}

h1 {
    color: #5a3825;
}

.box {
    background: white;
    padding: 20px;
    border-radius: 12px;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th,
td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    text-align: left;
}

th {
    background: #f8f5f2;
    color: #5a3825;
}

.stock-in {
    color: #198754;
    font-weight: bold;
}

.stock-out {
    color: #dc3545;
    font-weight: bold;
}

.adjustment {
    color: #6c757d;
    font-weight: bold;
}

.back {
    display: inline-block;
    margin-top: 20px;
    padding: 11px 16px;
    background: #5a3825;
    color: white;
    text-decoration: none;
    border-radius: 7px;
}

</style>

</head>

<body>

<div class="container">

<h1>
    📋 Inventory History
</h1>

<div class="box">

<table>

<thead>

<tr>

<th>Date</th>
<th>Product</th>
<th>User</th>
<th>Type</th>
<th>Quantity</th>
<th>Previous Stock</th>
<th>New Stock</th>
<th>Reason</th>

</tr>

</thead>

<tbody>

<?php if ($result->num_rows > 0): ?>

<?php while (
    $row =
    $result->fetch_assoc()
): ?>

<tr>

<td>

<?= date(
    'M d, Y h:i A',
    strtotime(
        $row['transaction_date']
    )
) ?>

</td>

<td>

<?= htmlspecialchars(
    $row['product_name']
) ?>

</td>

<td>

<?= htmlspecialchars(
    $row['fullname']
) ?>

</td>

<td>

<?php if (
    $row['transaction_type'] ===
    'Stock In'
): ?>

<span class="stock-in">
    Stock In
</span>

<?php elseif (
    $row['transaction_type'] ===
    'Stock Out'
): ?>

<span class="stock-out">
    Stock Out
</span>

<?php else: ?>

<span class="adjustment">
    Adjustment
</span>

<?php endif; ?>

</td>

<td>
    <?= $row['quantity'] ?>
</td>

<td>
    <?= $row['previous_stock'] ?>
</td>

<td>
    <?= $row['new_stock'] ?>
</td>

<td>
    <?= htmlspecialchars(
        $row['reason'] ?? '-'
    ) ?>
</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>

<td
    colspan="8"
    style="text-align:center;"
>

No inventory transactions yet.

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

<a
    href="inventory.php"
    class="back"
>
    ← Back to Inventory
</a>

</div>

</body>

</html>