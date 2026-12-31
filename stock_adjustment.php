<?php

session_start();
include("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}



$products = $conn->query("
    SELECT id, product_name, stock
    FROM products
    ORDER BY product_name ASC
");

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $product_id = (int) $_POST['product_id'];
    $new_stock = (int) $_POST['new_stock'];
    $reason = trim($_POST['reason']);

    if ($new_stock < 0) {

        $error = "Stock cannot be negative.";

    } else {

        $conn->begin_transaction();

        try {

            $stmt = $conn->prepare("
                SELECT stock
                FROM products
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->bind_param(
                "i",
                $product_id
            );

            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows !== 1) {
                throw new Exception(
                    "Product not found."
                );
            }

            $product =
                $result->fetch_assoc();

            $previous_stock =
                (int) $product['stock'];

            $difference =
                $new_stock - $previous_stock;


            if ($difference === 0) {

                throw new Exception(
                    "New stock is the same as current stock."
                );

            }


            $stmt = $conn->prepare("
                UPDATE products
                SET stock = ?
                WHERE id = ?
            ");

            $stmt->bind_param(
                "ii",
                $new_stock,
                $product_id
            );

            if (!$stmt->execute()) {
                throw new Exception(
                    "Failed to update stock."
                );
            }


            $type = "Adjustment";

            $quantity = abs($difference);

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
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "iisiiis",
                $product_id,
                $_SESSION['user_id'],
                $type,
                $quantity,
                $previous_stock,
                $new_stock,
                $reason
            );

            if (!$stmt->execute()) {
                throw new Exception(
                    "Failed to save history."
                );
            }

            $conn->commit();

            header("Location: inventory.php");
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

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Stock Adjustment</title>

<style>

body {
    margin: 0;
    font-family: Arial;
    background: #f5f5f5;
}

.box {
    max-width: 600px;
    margin: 50px auto;
    padding: 30px;
    background: white;
    border-radius: 12px;
}

h1 {
    color: #5a3825;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
}

select,
input,
textarea {
    width: 100%;
    padding: 12px;
    box-sizing: border-box;
    border: 1px solid #ccc;
    border-radius: 7px;
}

textarea {
    min-height: 100px;
}

button,
a {
    padding: 12px 18px;
    border: none;
    border-radius: 7px;
    text-decoration: none;
    display: inline-block;
}

button {
    background: #5a3825;
    color: white;
    cursor: pointer;
}

a {
    background: #777;
    color: white;
    margin-left: 5px;
}

.error {
    background: #ffe5e5;
    color: #b00020;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 15px;
}

</style>

</head>

<body>

<div class="box">

<h1>
    ⚙ Stock Adjustment
</h1>

<p>
    Set the actual physical stock count.
</p>

<?php if ($error): ?>

<div class="error">
    <?= htmlspecialchars($error) ?>
</div>

<?php endif; ?>

<form method="POST">

<div class="form-group">

<label>
    Product
</label>

<select name="product_id" required>

<option value="">
    Select Product
</option>

<?php while (
    $product =
    $products->fetch_assoc()
): ?>

<option value="<?= $product['id'] ?>">

<?= htmlspecialchars(
    $product['product_name']
) ?>

— Current:
<?= $product['stock'] ?>

</option>

<?php endwhile; ?>

</select>

</div>


<div class="form-group">

<label>
    Actual Stock
</label>

<input
    type="number"
    name="new_stock"
    min="0"
    required
>

</div>


<div class="form-group">

<label>
    Reason
</label>

<textarea
    name="reason"
    placeholder="Example: Physical inventory count"
></textarea>

</div>


<button type="submit">
    Save Adjustment
</button>

<a href="inventory.php">
    Cancel
</a>

</form>

</div>

</body>

</html>