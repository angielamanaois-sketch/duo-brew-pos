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


/*
|--------------------------------------------------------------------------
| Check whether category has products
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM products
    WHERE category_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

$row = $result->fetch_assoc();

$stmt->close();


if ($row['total'] > 0) {

    die(
        "Cannot delete this category because it contains products. "
        . "<br><br>"
        . "<a href='categories.php'>Go Back</a>"
    );

}


/*
|--------------------------------------------------------------------------
| Delete category
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    DELETE FROM categories
    WHERE id = ?
");

$stmt->bind_param("i", $id);

$stmt->execute();

$stmt->close();

header("Location: categories.php");
exit();

?>