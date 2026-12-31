<?php

session_start();
include("config.php");

/*
|--------------------------------------------------------------------------
| ADMIN ONLY
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| OPTIONAL ADMIN ROLE CHECK
|--------------------------------------------------------------------------
|
| If your system uses roles and you want only ADMIN to add products,
| uncomment the following block.
|
*/

// if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
//     die("Access Denied. Admin only.");
// }

$error = "";
$success = "";

/*
|--------------------------------------------------------------------------
| GET CATEGORIES
|--------------------------------------------------------------------------
*/

$categories = $conn->query("
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
");

if (!$categories) {
    $error = "Failed to load categories: " . $conn->error;
}

/*
|--------------------------------------------------------------------------
| ADD PRODUCT
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    /*
    |--------------------------------------------------------------------------
    | GET FORM DATA
    |--------------------------------------------------------------------------
    */

    $product_name = trim($_POST['product_name'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $category_id  = (int)($_POST['category_id'] ?? 0);
    $stock        = (int)($_POST['stock'] ?? 0);

    $price_r    = (float)($_POST['price_r'] ?? 0);
    $price_m    = (float)($_POST['price_m'] ?? 0);
    $price_l    = (float)($_POST['price_l'] ?? 0);
    $price_b1t1 = (float)($_POST['price_b1t1'] ?? 0);

    /*
    |--------------------------------------------------------------------------
    | MAIN PRICE
    |--------------------------------------------------------------------------
    |
    | The main price column is kept as the Regular price.
    | This makes the products table compatible with POS pages
    | that use products.price.
    |
    */

    $main_price = $price_r;

    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */

    if ($product_name === "") {

        $error = "Product name is required.";

    } elseif ($category_id <= 0) {

        $error = "Please select a category.";

    } elseif ($stock < 0) {

        $error = "Stock cannot be negative.";

    } elseif (
        $price_r < 0 ||
        $price_m < 0 ||
        $price_l < 0 ||
        $price_b1t1 < 0
    ) {

        $error = "Price cannot be negative.";

    } elseif (
        $price_r <= 0 &&
        $price_m <= 0 &&
        $price_l <= 0 &&
        $price_b1t1 <= 0
    ) {

        $error = "Please enter at least one product price.";

    } else {

        /*
        |--------------------------------------------------------------------------
        | CHECK DUPLICATE PRODUCT
        |--------------------------------------------------------------------------
        */

        $check = $conn->prepare("
            SELECT id
            FROM products
            WHERE product_name = ?
            AND category_id = ?
            LIMIT 1
        ");

        if (!$check) {

            $error = "Database error: " . $conn->error;

        } else {

            $check->bind_param(
                "si",
                $product_name,
                $category_id
            );

            if (!$check->execute()) {

                $error =
                    "Failed to check product: "
                    . $check->error;

            } else {

                $duplicate = $check->get_result();

                if ($duplicate->num_rows > 0) {

                    $error =
                        "This product already exists in this category.";

                } else {

                    /*
                    |--------------------------------------------------------------------------
                    | IMAGE UPLOAD
                    |--------------------------------------------------------------------------
                    */

                    $image_name = "";

                    if (
                        isset($_FILES['image']) &&
                        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
                    ) {

                        if (
                            $_FILES['image']['error']
                            !== UPLOAD_ERR_OK
                        ) {

                            $error =
                                "There was an error uploading the image.";

                        } else {

                            $upload_dir = "uploads/";

                            /*
                            | Create uploads folder if it does not exist
                            */

                            if (!is_dir($upload_dir)) {

                                if (
                                    !mkdir(
                                        $upload_dir,
                                        0777,
                                        true
                                    )
                                ) {

                                    $error =
                                        "Failed to create uploads folder.";
                                }
                            }

                            if ($error === "") {

                                $original_name =
                                    basename(
                                        $_FILES['image']['name']
                                    );

                                $extension =
                                    strtolower(
                                        pathinfo(
                                            $original_name,
                                            PATHINFO_EXTENSION
                                        )
                                    );

                                $allowed = [
                                    "jpg",
                                    "jpeg",
                                    "png",
                                    "webp"
                                ];

                                if (
                                    !in_array(
                                        $extension,
                                        $allowed,
                                        true
                                    )
                                ) {

                                    $error =
                                        "Only JPG, JPEG, PNG and WEBP images are allowed.";

                                } else {

                                    /*
                                    | Generate unique filename
                                    */

                                    $image_name =
                                        uniqid(
                                            "product_",
                                            true
                                        )
                                        . "."
                                        . $extension;

                                    $image_path =
                                        $upload_dir
                                        . $image_name;

                                    if (
                                        !move_uploaded_file(
                                            $_FILES['image']['tmp_name'],
                                            $image_path
                                        )
                                    ) {

                                        $error =
                                            "Failed to upload image.";

                                        $image_name = "";
                                    }
                                }
                            }
                        }
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | INSERT PRODUCT
                    |--------------------------------------------------------------------------
                    */

                    if ($error === "") {

                        /*
                        | Product status is based on stock.
                        */

                        $status =
                            ($stock > 0)
                            ? "Available"
                            : "Unavailable";

                        /*
                        | Begin database transaction.
                        */

                        $conn->begin_transaction();

                        try {

                            /*
                            |--------------------------------------------------------------------------
                            | INSERT DIRECTLY INTO PRODUCTS
                            |--------------------------------------------------------------------------
                            |
                            | NO product_sizes table is used.
                            |
                            | Prices are stored directly in:
                            |
                            | price
                            | price_r
                            | price_m
                            | price_l
                            | price_b1t1
                            |
                            */

                            $stmt = $conn->prepare("
                                INSERT INTO products
                                (
                                    category_id,
                                    product_name,
                                    description,
                                    price,
                                    price_r,
                                    price_m,
                                    price_l,
                                    price_b1t1,
                                    stock,
                                    status,
                                    image
                                )
                                VALUES
                                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ");

                            if (!$stmt) {

                                throw new Exception(
                                    "Failed to prepare product insert: "
                                    . $conn->error
                                );
                            }

                            /*
                            |--------------------------------------------------------------------------
                            | BIND PARAMETERS
                            |--------------------------------------------------------------------------
                            |
                            | i = integer
                            | s = string
                            | d = decimal/double
                            |
                            */

                            $stmt->bind_param(
                                "issddddiiss",
                                $category_id,
                                $product_name,
                                $description,
                                $main_price,
                                $price_r,
                                $price_m,
                                $price_l,
                                $price_b1t1,
                                $stock,
                                $status,
                                $image_name
                            );

                            /*
                            |--------------------------------------------------------------------------
                            | EXECUTE
                            |--------------------------------------------------------------------------
                            */

                            if (!$stmt->execute()) {

                                throw new Exception(
                                    "Failed to save product: "
                                    . $stmt->error
                                );
                            }

                            /*
                            |--------------------------------------------------------------------------
                            | COMMIT
                            |--------------------------------------------------------------------------
                            */

                            $conn->commit();

                            /*
                            |--------------------------------------------------------------------------
                            | REDIRECT AFTER SUCCESS
                            |--------------------------------------------------------------------------
                            */

                            header(
                                "Location: products.php?success=1"
                            );

                            exit();

                        } catch (Exception $e) {

                            /*
                            |--------------------------------------------------------------------------
                            | ROLLBACK
                            |--------------------------------------------------------------------------
                            */

                            $conn->rollback();

                            /*
                            |--------------------------------------------------------------------------
                            | DELETE IMAGE IF DATABASE SAVE FAILED
                            |--------------------------------------------------------------------------
                            */

                            if (
                                $image_name !== "" &&
                                file_exists(
                                    "uploads/" . $image_name
                                )
                            ) {

                                unlink(
                                    "uploads/" . $image_name
                                );
                            }

                            $error = $e->getMessage();
                        }
                    }
                }
            }

            $check->close();
        }
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Add Product - Duo Brew POS</title>

<style>

/*
|--------------------------------------------------------------------------
| RESET
|--------------------------------------------------------------------------
*/

* {
    box-sizing: border-box;
}

/*
|--------------------------------------------------------------------------
| BODY
|--------------------------------------------------------------------------
*/

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    color: #333;
}

/*
|--------------------------------------------------------------------------
| NAVBAR
|--------------------------------------------------------------------------
*/

.navbar {
    background: #5a3825;
    color: white;

    padding: 18px 25px;

    display: flex;
    justify-content: space-between;
    align-items: center;
}

.navbar h2 {
    margin: 0;
}

.navbar a {
    color: white;
    text-decoration: none;

    background: #8b5e3c;

    padding: 10px 15px;

    border-radius: 7px;

    transition: .2s;
}

.navbar a:hover {
    background: #7b4d30;
}

/*
|--------------------------------------------------------------------------
| CONTAINER
|--------------------------------------------------------------------------
*/

.container {
    max-width: 850px;

    margin: auto;

    padding: 30px 20px;
}

/*
|--------------------------------------------------------------------------
| CARD
|--------------------------------------------------------------------------
*/

.card {
    background: white;

    border-radius: 15px;

    padding: 30px;

    box-shadow:
        0 3px 15px rgba(0,0,0,.08);
}

/*
|--------------------------------------------------------------------------
| TITLE
|--------------------------------------------------------------------------
*/

h1 {
    margin-top: 0;

    color: #5a3825;
}

/*
|--------------------------------------------------------------------------
| FORM GROUP
|--------------------------------------------------------------------------
*/

.form-group {
    margin-bottom: 18px;
}

/*
|--------------------------------------------------------------------------
| LABEL
|--------------------------------------------------------------------------
*/

label {
    display: block;

    font-weight: bold;

    margin-bottom: 7px;

    color: #5a3825;
}

/*
|--------------------------------------------------------------------------
| INPUTS
|--------------------------------------------------------------------------
*/

input,
textarea,
select {
    width: 100%;

    padding: 12px;

    border: 1px solid #ddd;

    border-radius: 7px;

    font-size: 15px;

    outline: none;
}

input:focus,
textarea:focus,
select:focus {
    border-color: #8b5e3c;
}

/*
|--------------------------------------------------------------------------
| TEXTAREA
|--------------------------------------------------------------------------
*/

textarea {
    min-height: 90px;

    resize: vertical;
}

/*
|--------------------------------------------------------------------------
| PRICE TITLE
|--------------------------------------------------------------------------
*/

.price-title {
    color: #5a3825;

    font-size: 18px;

    font-weight: bold;

    margin-top: 25px;

    margin-bottom: 12px;
}

/*
|--------------------------------------------------------------------------
| PRICE GRID
|--------------------------------------------------------------------------
*/

.price-grid {
    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 12px;
}

/*
|--------------------------------------------------------------------------
| PRICE BOX
|--------------------------------------------------------------------------
*/

.price-box {
    background: #faf7f4;

    padding: 12px;

    border-radius: 8px;
}

.price-box label {
    text-align: center;
}

/*
|--------------------------------------------------------------------------
| BUTTONS
|--------------------------------------------------------------------------
*/

.buttons {
    display: flex;

    gap: 10px;

    margin-top: 25px;
}

.save-btn,
.cancel-btn {
    padding: 13px 20px;

    border: none;

    border-radius: 8px;

    text-decoration: none;

    cursor: pointer;

    font-size: 15px;
}

/*
|--------------------------------------------------------------------------
| SAVE
|--------------------------------------------------------------------------
*/

.save-btn {
    background: #5a3825;

    color: white;
}

.save-btn:hover {
    background: #7b4d30;
}

/*
|--------------------------------------------------------------------------
| CANCEL
|--------------------------------------------------------------------------
*/

.cancel-btn {
    background: #6c757d;

    color: white;
}

.cancel-btn:hover {
    background: #5a6268;
}

/*
|--------------------------------------------------------------------------
| ERROR
|--------------------------------------------------------------------------
*/

.error {
    background: #f8d7da;

    color: #842029;

    padding: 12px;

    border-radius: 7px;

    margin-bottom: 20px;
}

/*
|--------------------------------------------------------------------------
| RESPONSIVE
|--------------------------------------------------------------------------
*/

@media(max-width:700px) {

    .price-grid {
        grid-template-columns: 1fr 1fr;
    }

    .card {
        padding: 20px;
    }

}

@media(max-width:450px) {

    .price-grid {
        grid-template-columns: 1fr;
    }

    .buttons {
        flex-direction: column;
    }

    .save-btn,
    .cancel-btn {
        width: 100%;

        text-align: center;
    }

}

</style>

</head>

<body>

<!--
|--------------------------------------------------------------------------
| NAVBAR
|--------------------------------------------------------------------------
-->

<div class="navbar">

    <h2>🧋 Duo Brew</h2>

    <a href="products.php">
        Products
    </a>

</div>


<!--
|--------------------------------------------------------------------------
| MAIN CONTAINER
|--------------------------------------------------------------------------
-->

<div class="container">

<div class="card">

<h1>
    Add Product
</h1>


<!--
|--------------------------------------------------------------------------
| ERROR MESSAGE
|--------------------------------------------------------------------------
-->

<?php if ($error !== ""): ?>

<div class="error">

    <?= htmlspecialchars($error) ?>

</div>

<?php endif; ?>


<!--
|--------------------------------------------------------------------------
| PRODUCT FORM
|--------------------------------------------------------------------------
-->

<form
    method="POST"
    enctype="multipart/form-data"
>


<!--
|--------------------------------------------------------------------------
| PRODUCT NAME
|--------------------------------------------------------------------------
-->

<div class="form-group">

    <label>
        Product Name
    </label>

    <input
        type="text"
        name="product_name"
        placeholder="Example: Pearl Milk Tea"
        required
    >

</div>


<!--
|--------------------------------------------------------------------------
| CATEGORY
|--------------------------------------------------------------------------
-->

<div class="form-group">

    <label>
        Category
    </label>

    <select
        name="category_id"
        required
    >

        <option value="">
            -- Select Category --
        </option>

        <?php if ($categories): ?>

            <?php while (
                $category =
                $categories->fetch_assoc()
            ): ?>

                <option
                    value="<?= (int)$category['id'] ?>"
                >

                    <?= htmlspecialchars(
                        $category['category_name']
                    ) ?>

                </option>

            <?php endwhile; ?>

        <?php endif; ?>

    </select>

</div>


<!--
|--------------------------------------------------------------------------
| DESCRIPTION
|--------------------------------------------------------------------------
-->

<div class="form-group">

    <label>
        Description
    </label>

    <textarea
        name="description"
        placeholder="Product description..."
    ></textarea>

</div>


<!--
|--------------------------------------------------------------------------
| STOCK
|--------------------------------------------------------------------------
-->

<div class="form-group">

    <label>
        Stock
    </label>

    <input
        type="number"
        name="stock"
        min="0"
        value="0"
        required
    >

</div>


<!--
|--------------------------------------------------------------------------
| PRICES
|--------------------------------------------------------------------------
-->

<div class="price-title">

    Size Prices

</div>


<div class="price-grid">


<!--
|--------------------------------------------------------------------------
| REGULAR
|--------------------------------------------------------------------------
-->

<div class="price-box">

    <label>
        Regular (R)
    </label>

    <input
        type="number"
        name="price_r"
        min="0"
        step="0.01"
        value="0"
        placeholder="20.00"
    >

</div>


<!--
|--------------------------------------------------------------------------
| MEDIUM
|--------------------------------------------------------------------------
-->

<div class="price-box">

    <label>
        Medium (M)
    </label>

    <input
        type="number"
        name="price_m"
        min="0"
        step="0.01"
        value="0"
        placeholder="30.00"
    >

</div>


<!--
|--------------------------------------------------------------------------
| LARGE
|--------------------------------------------------------------------------
-->

<div class="price-box">

    <label>
        Large (L)
    </label>

    <input
        type="number"
        name="price_l"
        min="0"
        step="0.01"
        value="0"
        placeholder="40.00"
    >

</div>


<!--
|--------------------------------------------------------------------------
| BUY 1 TAKE 1
|--------------------------------------------------------------------------
-->

<div class="price-box">

    <label>
        Buy 1 Take 1
    </label>

    <input
        type="number"
        name="price_b1t1"
        min="0"
        step="0.01"
        value="0"
        placeholder="38.00"
    >

</div>


</div>


<!--
|--------------------------------------------------------------------------
| IMAGE
|--------------------------------------------------------------------------
-->

<div
    class="form-group"
    style="margin-top:20px;"
>

    <label>
        Product Image
    </label>

    <input
        type="file"
        name="image"
        accept=".jpg,.jpeg,.png,.webp"
    >

</div>


<!--
|--------------------------------------------------------------------------
| BUTTONS
|--------------------------------------------------------------------------
-->

<div class="buttons">

    <button
        type="submit"
        class="save-btn"
    >
        Save Product
    </button>

    <a
        href="products.php"
        class="cancel-btn"
    >
        Cancel
    </a>

</div>


</form>

</div>

</div>

</body>

</html>
```

