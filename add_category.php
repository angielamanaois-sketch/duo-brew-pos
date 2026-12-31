<?php

session_start();
include("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();


$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_name =
        trim($_POST['category_name']);

    if ($category_name === "") {

        $error = "Category name is required.";

    } else {

        $stmt = $conn->prepare("
            SELECT id
            FROM categories
            WHERE category_name = ?
        ");

        $stmt->bind_param(
            "s",
            $category_name
        );

        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows > 0) {

            $error = "Category already exists.";

        } else {

            $stmt = $conn->prepare("
                INSERT INTO categories
                (category_name)
                VALUES (?)
            ");

            $stmt->bind_param(
                "s",
                $category_name
            );

            if ($stmt->execute()) {

                header(
                    "Location: categories.php"
                );

                exit();

            } else {

                $error =
                    "Failed to add category.";

            }

        }

        $stmt->close();

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<title>Add Category</title>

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

<h1>Add Category</h1>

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
    placeholder="Example: Milk Tea"
    required
>

<button type="submit">
    Save Category
</button>

<a href="categories.php">
    Cancel
</a>

</form>

</div>

</body>

</html>