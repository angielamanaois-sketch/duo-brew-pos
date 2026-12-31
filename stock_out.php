```php
<?php

session_start();
include("config.php");

/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| CREATE INVENTORY HISTORY TABLE IF NOT EXISTS
|--------------------------------------------------------------------------
*/

$create_history = "
CREATE TABLE IF NOT EXISTS inventory_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    transaction_type VARCHAR(50) NOT NULL,
    quantity INT NOT NULL,
    previous_stock INT NOT NULL,
    new_stock INT NOT NULL,
    reason TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB
";

if (!$conn->query($create_history)) {
    die(
        "Unable to create inventory_history table: " .
        htmlspecialchars($conn->error)
    );
}


/*
|--------------------------------------------------------------------------
| GET PRODUCTS
|--------------------------------------------------------------------------
*/

$products = $conn->query("
    SELECT
        id,
        product_name,
        stock
    FROM products
    ORDER BY product_name ASC
");

if (!$products) {
    die(
        "Failed to load products: " .
        htmlspecialchars($conn->error)
    );
}

$error = "";


/*
|--------------------------------------------------------------------------
| STOCK OUT PROCESS
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $product_id = isset($_POST['product_id'])
        ? (int) $_POST['product_id']
        : 0;

    $quantity = isset($_POST['quantity'])
        ? (int) $_POST['quantity']
        : 0;

    $reason = isset($_POST['reason'])
        ? trim($_POST['reason'])
        : "";


    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */

    if ($product_id <= 0) {

        $error = "Please select a product.";

    } elseif ($quantity <= 0) {

        $error = "Quantity must be greater than zero.";

    } else {

        $conn->begin_transaction();

        try {

            /*
            |--------------------------------------------------------------------------
            | GET PRODUCT
            |--------------------------------------------------------------------------
            */

            $stmt = $conn->prepare("
                SELECT
                    id,
                    product_name,
                    stock
                FROM products
                WHERE id = ?
                FOR UPDATE
            ");

            if (!$stmt) {
                throw new Exception(
                    "Unable to check product: " .
                    $conn->error
                );
            }

            $stmt->bind_param(
                "i",
                $product_id
            );

            if (!$stmt->execute()) {
                throw new Exception(
                    "Unable to execute product query: " .
                    $stmt->error
                );
            }

            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                throw new Exception(
                    "Product not found."
                );
            }

            $product = $result->fetch_assoc();

            $product_name = $product['product_name'];

            $previous_stock = (int) $product['stock'];


            /*
            |--------------------------------------------------------------------------
            | CHECK STOCK
            |--------------------------------------------------------------------------
            */

            if ($quantity > $previous_stock) {

                throw new Exception(
                    "Cannot remove " .
                    $quantity .
                    " item(s). Current stock is only " .
                    $previous_stock .
                    "."
                );
            }


            /*
            |--------------------------------------------------------------------------
            | CALCULATE NEW STOCK
            |--------------------------------------------------------------------------
            */

            $new_stock = $previous_stock - $quantity;


            /*
            |--------------------------------------------------------------------------
            | UPDATE STOCK
            |--------------------------------------------------------------------------
            */

            $stmt = $conn->prepare("
                UPDATE products
                SET stock = ?
                WHERE id = ?
            ");

            if (!$stmt) {
                throw new Exception(
                    "Unable to prepare stock update: " .
                    $conn->error
                );
            }

            $stmt->bind_param(
                "ii",
                $new_stock,
                $product_id
            );

            if (!$stmt->execute()) {
                throw new Exception(
                    "Unable to update stock: " .
                    $stmt->error
                );
            }


            /*
            |--------------------------------------------------------------------------
            | UPDATE STATUS
            |--------------------------------------------------------------------------
            */

            $status = ($new_stock > 0)
                ? "Available"
                : "Unavailable";

            $stmt = $conn->prepare("
                UPDATE products
                SET status = ?
                WHERE id = ?
            ");

            if (!$stmt) {
                throw new Exception(
                    "Unable to prepare status update: " .
                    $conn->error
                );
            }

            $stmt->bind_param(
                "si",
                $status,
                $product_id
            );

            if (!$stmt->execute()) {
                throw new Exception(
                    "Unable to update product status: " .
                    $stmt->error
                );
            }


            /*
            |--------------------------------------------------------------------------
            | SAVE INVENTORY HISTORY
            |--------------------------------------------------------------------------
            */

            $type = "Stock Out";

            $user_id = (int) $_SESSION['user_id'];

            $stmt = $conn->prepare("
                INSERT INTO inventory_history
                (
                    product_id,
                    user_id,
                    transaction_type,
                    quantity,
                    previous_stock,
                    new_stock,
                    reason
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?
                )
            ");

            if (!$stmt) {

                throw new Exception(
                    "Unable to prepare inventory history: " .
                    $conn->error
                );
            }

            $stmt->bind_param(
                "iisiiis",
                $product_id,
                $user_id,
                $type,
                $quantity,
                $previous_stock,
                $new_stock,
                $reason
            );

            if (!$stmt->execute()) {

                throw new Exception(
                    "Unable to save inventory history: " .
                    $stmt->error
                );
            }


            /*
            |--------------------------------------------------------------------------
            | COMMIT TRANSACTION
            |--------------------------------------------------------------------------
            */

            $conn->commit();


            /*
            |--------------------------------------------------------------------------
            | SUCCESS
            |--------------------------------------------------------------------------
            */

            header(
                "Location: inventory.php?success=stockout"
            );

            exit();


        } catch (Exception $e) {

            $conn->rollback();

            $error = $e->getMessage();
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

<title>Stock Out | Duo Brew</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background: #eee1cf;
    color: #3f291d;
}

.box {
    width: 100%;
    max-width: 650px;
    margin: 50px auto;
    padding: 35px;
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.10);
}

.header {
    margin-bottom: 25px;
}

.header h1 {
    margin: 0 0 8px;
    color: #5a3825;
    font-size: 30px;
}

.header p {
    margin: 0;
    color: #777;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
    color: #5a3825;
}

select,
input,
textarea {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #d4c5b6;
    border-radius: 9px;
    background: #fff;
    font-size: 15px;
    outline: none;
}

select:focus,
input:focus,
textarea:focus {
    border-color: #8b5e3c;
    box-shadow: 0 0 0 3px rgba(139,94,60,0.12);
}

textarea {
    min-height: 110px;
    resize: vertical;
}

.error {
    background: #ffe5e5;
    color: #a30000;
    border: 1px solid #ffbcbc;
    padding: 14px;
    border-radius: 9px;
    margin-bottom: 20px;
    line-height: 1.5;
}

.buttons {
    display: flex;
    gap: 10px;
    margin-top: 25px;
}

button,
.cancel {
    padding: 13px 20px;
    border: none;
    border-radius: 9px;
    text-decoration: none;
    font-size: 15px;
    cursor: pointer;
    font-weight: bold;
}

button {
    background: #8b5e3c;
    color: white;
}

button:hover {
    background: #5a3825;
}

.cancel {
    background: #777;
    color: white;
}

.cancel:hover {
    background: #555;
}

.stock-note {
    margin-top: 7px;
    font-size: 13px;
    color: #777;
}

@media (max-width: 700px) {

    .box {
        margin: 20px;
        padding: 25px;
    }

    .header h1 {
        font-size: 25px;
    }

    .buttons {
        flex-direction: column;
    }

    button,
    .cancel {
        width: 100%;
        text-align: center;
    }
}

</style>

</head>

<body>

<div class="box">

    <div class="header">

        <h1>Stock Out</h1>

        <p>
            Remove stock from Duo Brew inventory.
        </p>

    </div>


    <?php if ($error !== ""): ?>

        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>


    <form method="POST">


        <div class="form-group">

            <label for="product_id">
                Product
            </label>

            <select
                name="product_id"
                id="product_id"
                required
            >

                <option value="">
                    Select Product
                </option>

                <?php while ($product = $products->fetch_assoc()): ?>

                    <option
                        value="<?= (int) $product['id'] ?>"
                        <?= (
                            isset($_POST['product_id']) &&
                            (int) $_POST['product_id'] ===
                            (int) $product['id']
                        )
                        ? 'selected'
                        : ''
                        ?>
                    >

                        <?= htmlspecialchars(
                            $product['product_name']
                        ) ?>

                        — Current Stock:
                        <?= (int) $product['stock'] ?>

                    </option>

                <?php endwhile; ?>

            </select>

            <div class="stock-note">
                Select the product that you want to remove from inventory.
            </div>

        </div>


        <div class="form-group">

            <label for="quantity">
                Quantity
            </label>

            <input
                type="number"
                name="quantity"
                id="quantity"
                min="1"
                value="<?= isset($_POST['quantity'])
                    ? (int) $_POST['quantity']
                    : ''
                ?>"
                required
            >

        </div>


        <div class="form-group">

            <label for="reason">
                Reason
            </label>

            <textarea
                name="reason"
                id="reason"
                placeholder="Example: Damaged, expired, spoiled, missing, or other reason"
            ><?= isset($_POST['reason'])
                ? htmlspecialchars($_POST['reason'])
                : ''
            ?></textarea>

        </div>


        <div class="buttons">

            <button type="submit">
                Remove Stock
            </button>

            <a
                href="inventory.php"
                class="cancel"
            >
                Cancel
            </a>

        </div>

    </form>

</div>

</body>

</html>
```
