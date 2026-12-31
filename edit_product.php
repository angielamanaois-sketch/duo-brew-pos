```php
<?php
require_once "config.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid product ID.");
}

$product_id = (int) $_GET['id'];

/* =========================
   GET PRODUCT
========================= */
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");

if (!$stmt) {
    die("Failed to prepare product query: " . $conn->error);
}

$stmt->bind_param("i", $product_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Product not found.");
}

$product = $result->fetch_assoc();
$stmt->close();


/* =========================
   GET CATEGORIES
========================= */
$categories = [];

$cat_stmt = $conn->prepare("
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
");

if (!$cat_stmt) {
    die("Failed to prepare category query: " . $conn->error);
}

$cat_stmt->execute();
$cat_result = $cat_stmt->get_result();

while ($row = $cat_result->fetch_assoc()) {
    $categories[] = $row;
}

$cat_stmt->close();


/* =========================
   CURRENT VALUES
========================= */
$product_name = $product['product_name'] ?? '';
$description  = $product['description'] ?? '';
$category_id  = (int)($product['category_id'] ?? 0);

$price_r      = (float)($product['price_r'] ?? 0);
$price_m      = (float)($product['price_m'] ?? 0);
$price_l      = (float)($product['price_l'] ?? 0);
$price_b1t1   = (float)($product['price_b1t1'] ?? 0);

$stock        = (int)($product['stock'] ?? 0);
$status       = $product['status'] ?? 'Available';

$current_image = $product['image'] ?? '';

$message = "";
$error = "";


/* =========================
   UPDATE PRODUCT
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product_name = trim($_POST['product_name'] ?? '');
    $description  = trim($_POST['description'] ?? '');

    $category_id = (int)($_POST['category_id'] ?? 0);

    $price_r = (float)($_POST['price_r'] ?? 0);
    $price_m = (float)($_POST['price_m'] ?? 0);
    $price_l = (float)($_POST['price_l'] ?? 0);
    $price_b1t1 = (float)($_POST['price_b1t1'] ?? 0);

    $stock = (int)($_POST['stock'] ?? 0);

    $status = $_POST['status'] ?? 'Available';


    /* =========================
       VALIDATION
    ========================= */

    if ($product_name === '') {
        $error = "Product name is required.";
    }

    elseif ($category_id <= 0) {
        $error = "Please select a category.";
    }

    elseif ($price_r < 0 || $price_m < 0 || $price_l < 0 || $price_b1t1 < 0) {
        $error = "Prices cannot be negative.";
    }

    elseif ($stock < 0) {
        $error = "Stock cannot be negative.";
    }


    /* =========================
       CHECK DUPLICATE PRODUCT
    ========================= */

    if ($error === '') {

        $duplicate_stmt = $conn->prepare("
            SELECT id
            FROM products
            WHERE product_name = ?
            AND id != ?
            LIMIT 1
        ");

        if (!$duplicate_stmt) {
            $error = "Failed to prepare duplicate check: " . $conn->error;
        } else {

            $duplicate_stmt->bind_param(
                "si",
                $product_name,
                $product_id
            );

            $duplicate_stmt->execute();

            $duplicate_result = $duplicate_stmt->get_result();

            if ($duplicate_result->num_rows > 0) {
                $error = "A product with this name already exists.";
            }

            $duplicate_stmt->close();
        }
    }


    /* =========================
       IMAGE UPLOAD
    ========================= */

    $new_image = $current_image;

    if ($error === '' && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $error = "There was an error uploading the image.";
        } else {

            $upload_dir = __DIR__ . "/uploads/";

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $allowed_types = [
                'image/jpeg',
                'image/png',
                'image/webp',
                'image/gif'
            ];

            $file_type = mime_content_type($_FILES['image']['tmp_name']);

            if (!in_array($file_type, $allowed_types)) {

                $error = "Only JPG, PNG, WEBP, and GIF images are allowed.";

            } else {

                $extension = strtolower(
                    pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION)
                );

                $filename = "product_" . time() . "_" . uniqid() . "." . $extension;

                $destination = $upload_dir . $filename;

                if (move_uploaded_file(
                    $_FILES['image']['tmp_name'],
                    $destination
                )) {

                    /* Delete old image */
                    if (
                        !empty($current_image) &&
                        file_exists(__DIR__ . "/uploads/" . $current_image)
                    ) {
                        @unlink(__DIR__ . "/uploads/" . $current_image);
                    }

                    $new_image = $filename;

                } else {
                    $error = "Failed to upload the new image.";
                }
            }
        }
    }


    /* =========================
       UPDATE DATABASE
    ========================= */

    if ($error === '') {

        /*
         * price = Regular price
         *
         * Size prices are stored directly
         * inside the products table.
         *
         * NO product_sizes table is used.
         */

        $main_price = $price_r;

        $update = $conn->prepare("
            UPDATE products
            SET
                category_id = ?,
                product_name = ?,
                description = ?,
                price = ?,
                price_r = ?,
                price_m = ?,
                price_l = ?,
                price_b1t1 = ?,
                stock = ?,
                status = ?,
                image = ?
            WHERE id = ?
        ");

        if (!$update) {

            $error = "Failed to prepare product update: " . $conn->error;

        } else {

            $update->bind_param(
                "issdddddiisi",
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
                $new_image,
                $product_id
            );

            if ($update->execute()) {

                $message = "Product updated successfully.";

                $current_image = $new_image;

                $product['product_name'] = $product_name;
                $product['description'] = $description;
                $product['category_id'] = $category_id;
                $product['price'] = $main_price;
                $product['price_r'] = $price_r;
                $product['price_m'] = $price_m;
                $product['price_l'] = $price_l;
                $product['price_b1t1'] = $price_b1t1;
                $product['stock'] = $stock;
                $product['status'] = $status;
                $product['image'] = $new_image;

            } else {

                $error = "Failed to update product: " . $update->error;
            }

            $update->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Product - Duo Brew</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #eee1cf;
            color: #5a3825;
        }

        .container {
            max-width: 850px;
            margin: auto;
            background: #ffffff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.10);
        }

        h1 {
            margin-top: 0;
            color: #5a3825;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .message {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: #dff0d8;
            color: #2e6b2e;
        }

        .error {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: #f8d7da;
            color: #842029;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input,
        textarea,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 15px;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .price-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .price-box {
            background: #f8f2ea;
            padding: 15px;
            border-radius: 10px;
        }

        .price-box label {
            font-size: 14px;
        }

        .current-image {
            margin-top: 10px;
        }

        .current-image img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #ddd;
        }

        .info {
            padding: 12px;
            background: #f8f2ea;
            border-left: 5px solid #8b5e3c;
            margin-bottom: 20px;
            border-radius: 6px;
        }

        .buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        button,
        .back-btn {
            border: none;
            padding: 13px 22px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            text-decoration: none;
        }

        button {
            background: #5a3825;
            color: white;
        }

        button:hover {
            background: #8b5e3c;
        }

        .back-btn {
            background: #ddd;
            color: #333;
        }

        .back-btn:hover {
            background: #ccc;
        }

        @media (max-width: 700px) {

            body {
                padding: 15px;
            }

            .container {
                padding: 20px;
            }

            .price-grid {
                grid-template-columns: 1fr 1fr;
            }

            .buttons {
                flex-direction: column;
            }

            button,
            .back-btn {
                width: 100%;
                text-align: center;
            }
        }

        @media (max-width: 450px) {

            .price-grid {
                grid-template-columns: 1fr;
            }
        }

    </style>
</head>

<body>

<div class="container">

    <h1>Edit Product</h1>

    <div class="subtitle">
        DUO BREW - MilkTea & Coffee
    </div>

    <?php if ($message): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="info">
        <strong>Price Structure:</strong><br>
        Regular, Medium, Large, and Buy 1 Take 1 prices are stored directly
        in the <strong>products</strong> table.
        The old <strong>product_sizes</strong> table is not required.
    </div>

    <form method="POST" enctype="multipart/form-data">

        <!-- PRODUCT NAME -->
        <div class="form-group">

            <label for="product_name">
                Product Name
            </label>

            <input
                type="text"
                id="product_name"
                name="product_name"
                value="<?= htmlspecialchars($product_name) ?>"
                required
            >

        </div>


        <!-- CATEGORY -->
        <div class="form-group">

            <label for="category_id">
                Category
            </label>

            <select
                id="category_id"
                name="category_id"
                required
            >

                <option value="">
                    Select Category
                </option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int)$category['id'] ?>"
                        <?= $category_id == $category['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($category['category_name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <!-- DESCRIPTION -->
        <div class="form-group">

            <label for="description">
                Description
            </label>

            <textarea
                id="description"
                name="description"
            ><?= htmlspecialchars($description) ?></textarea>

        </div>


        <!-- PRICES -->
        <div class="form-group">

            <label>
                Product Prices
            </label>

            <div class="price-grid">

                <div class="price-box">

                    <label for="price_r">
                        Regular (R)
                    </label>

                    <input
                        type="number"
                        id="price_r"
                        name="price_r"
                        step="0.01"
                        min="0"
                        value="<?= htmlspecialchars($price_r) ?>"
                        required
                    >

                </div>


                <div class="price-box">

                    <label for="price_m">
                        Medium (M)
                    </label>

                    <input
                        type="number"
                        id="price_m"
                        name="price_m"
                        step="0.01"
                        min="0"
                        value="<?= htmlspecialchars($price_m) ?>"
                    >

                </div>


                <div class="price-box">

                    <label for="price_l">
                        Large (L)
                    </label>

                    <input
                        type="number"
                        id="price_l"
                        name="price_l"
                        step="0.01"
                        min="0"
                        value="<?= htmlspecialchars($price_l) ?>"
                    >

                </div>


                <div class="price-box">

                    <label for="price_b1t1">
                        Buy 1 Take 1
                    </label>

                    <input
                        type="number"
                        id="price_b1t1"
                        name="price_b1t1"
                        step="0.01"
                        min="0"
                        value="<?= htmlspecialchars($price_b1t1) ?>"
                    >

                </div>

            </div>

        </div>


        <!-- STOCK -->
        <div class="form-group">

            <label for="stock">
                Stock
            </label>

            <input
                type="number"
                id="stock"
                name="stock"
                min="0"
                value="<?= htmlspecialchars($stock) ?>"
                required
            >

        </div>


        <!-- STATUS -->
        <div class="form-group">

            <label for="status">
                Status
            </label>

            <select
                id="status"
                name="status"
                required
            >

                <option
                    value="Available"
                    <?= $status === 'Available' ? 'selected' : '' ?>
                >
                    Available
                </option>

                <option
                    value="Unavailable"
                    <?= $status === 'Unavailable' ? 'selected' : '' ?>
                >
                    Unavailable
                </option>

            </select>

        </div>


        <!-- IMAGE -->
        <div class="form-group">

            <label for="image">
                Product Image
            </label>

            <input
                type="file"
                id="image"
                name="image"
                accept="image/jpeg,image/png,image/webp,image/gif"
            >

            <?php if (!empty($current_image)): ?>

                <div class="current-image">

                    <p>
                        <strong>Current Image:</strong>
                    </p>

                    <img
                        src="uploads/<?= htmlspecialchars($current_image) ?>"
                        alt="Current Product Image"
                    >

                </div>

            <?php endif; ?>

        </div>


        <!-- BUTTONS -->
        <div class="buttons">

            <button type="submit">
                Update Product
            </button>

            <a
                href="products.php"
                class="back-btn"
            >
                Back to Products
            </a>

        </div>

    </form>

</div>

</body>
</html>
```
