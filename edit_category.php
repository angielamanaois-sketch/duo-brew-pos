<?php

session_start();
include("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


if (
    !isset($_GET['id']) ||
    !is_numeric($_GET['id'])
) {
    die("Invalid category ID.");
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare("
    SELECT *
    FROM categories
    WHERE id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Category not found.");
}

$category = $result->fetch_assoc();

$stmt->close();

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_name =
        trim($_POST['category_name']);

    if ($category_name === "") {

        $error =
            "Category name is required.";

    } else {

        $stmt = $conn->prepare("
            UPDATE categories
            SET category_name = ?
            WHERE id = ?
        ");

        $stmt->bind_param(
            "si",
            $category_name,
            $id
        );

        if ($stmt->execute()) {

            header(
                "Location: categories.php"
            );

            exit();

        } else {

            $error =
                "Failed to update category.";

        }

        $stmt->close();

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<title>Edit Category</title>

<style>

body {
    font-family: Arial;
    background: #f5f5f5;
}

.box {
    max-width: 500px;
    margin: 80px auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
}

h1 {
    color: #5a3825;
}

input {
    width: 100%;
    padding: 12px;
    box-sizing: border-box;
    margin: 10px 0 20px;
}

button,
a {
    padding: 11px 17px;
    border: none;
    border-radius: 7px;
    text-decoration: none;
}

button {
    background: #8b5e3c;
    color: white;
}

a {
    background: #777;
    color: white;
}

.error {
    color: #b00020;
    background: #ffe5e5;
    padding: 10px;
}

</style>

</head>

<body>

<div class="box">

<h1>Edit Category</h1>

<?php if ($error): ?>

<div class="error">
    <?= htmlspecialchars($error) ?>
</div>

<?php endif; ?>

<form method="POST">

<label>
    Category Name
</label>

<input
    type="text"
    name="category_name"
    value="<?= htmlspecialchars(
        $category['category_name']
    ) ?>"
    required
>

<button type="submit">
    Update Category
</button>

<a href="categories.php">
    Cancel
</a>

</form>

</div>

</body>

</html>