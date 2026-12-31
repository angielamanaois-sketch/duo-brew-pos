<?php

session_start();
include("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}



$result = $conn->query("
    SELECT
        categories.id,
        categories.category_name,
        COUNT(products.id) AS product_count
    FROM categories
    LEFT JOIN products
        ON categories.id = products.category_id
    GROUP BY categories.id
    ORDER BY categories.category_name ASC
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Categories</title>

<style>

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f5f5;
}

.container {
    max-width: 900px;
    margin: 40px auto;
    padding: 20px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

h1 {
    color: #5a3825;
}

.add-btn {
    background: #8b5e3c;
    color: white;
    text-decoration: none;
    padding: 11px 16px;
    border-radius: 7px;
}

.table-box {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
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
}

.edit,
.delete {
    color: white;
    padding: 7px 10px;
    text-decoration: none;
    border-radius: 5px;
}

.edit {
    background: #6c757d;
}

.delete {
    background: #dc3545;
}

.back {
    display: inline-block;
    margin-top: 20px;
    background: #777;
    color: white;
    padding: 10px 15px;
    text-decoration: none;
    border-radius: 7px;
}

</style>

</head>

<body>

<div class="container">

<div class="header">

<h1>Categories</h1>

<a href="add_category.php"
   class="add-btn">
    + Add Category
</a>

</div>

<div class="table-box">

<table>

<thead>

<tr>

<th>ID</th>
<th>Category Name</th>
<th>Products</th>
<th>Actions</th>

</tr>

</thead>

<tbody>

<?php while (
    $category =
    $result->fetch_assoc()
): ?>

<tr>

<td>
    <?= $category['id'] ?>
</td>

<td>
    <?= htmlspecialchars(
        $category['category_name']
    ) ?>
</td>

<td>
    <?= $category['product_count'] ?>
</td>

<td>

<a
    href="edit_category.php?id=<?= $category['id'] ?>"
    class="edit"
>
    Edit
</a>

<a
    href="delete_category.php?id=<?= $category['id'] ?>"
    class="delete"
    onclick="return confirm(
        'Delete this category?'
    );"
>
    Delete
</a>

</td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

<a href="dashboard.php"
   class="back">
    ← Dashboard
</a>

</div>

</body>

</html>