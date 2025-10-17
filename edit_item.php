<?php
include "db_connect.php"; // Connect to database

if(isset($_GET['id'])){
    $id = $_GET['id'];
    $result = $conn->query("SELECT * FROM items WHERE item_id = $id");
    $item = $result->fetch_assoc();
} else {
    echo "No item selected!";
    exit;
}

// Update item if form is submitted
if(isset($_POST['update'])){
    $name = $_POST['item_name'];
    $category = $_POST['category'];
    $purchase_price = $_POST['purchase_price'];
    $selling_price = $_POST['selling_price'];
    $quantity = $_POST['stock_quantity'];

    $conn->query("UPDATE items SET 
        item_name='$name', 
        category='$category', 
        purchase_price='$purchase_price', 
        selling_price='$selling_price', 
        stock_quantity='$quantity' 
        WHERE item_id=$id");

    header("Location: view_items.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Item</title>
    <style>
        /* --- Global Styles --- */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
            margin: 0;
            padding: 0;
        }

        h2 {
            text-align: center;
            margin: 30px 0 20px;
            color: #333;
        }

        /* --- Form Container --- */
        form {
            width: 90%;
            max-width: 600px;
            margin: 0 auto 50px;
            background: #ffffff;
            padding: 30px 25px;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.05);
        }

        /* --- Form Fields --- */
        label {
            display: block;
            font-weight: 500;
            margin-bottom: 5px;
            color: #555;
        }

        input[type="text"], input[type="number"] {
            width: 100%;
            padding: 10px 12px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 10px;
            font-size: 15px;
            outline: none;
            transition: border 0.2s, box-shadow 0.2s;
        }

        input[type="text"]:focus, input[type="number"]:focus {
            border-color: #2196f3;
            box-shadow: 0 0 5px rgba(33,150,243,0.3);
        }

        /* --- Submit Button --- */
        input[type="submit"] {
            background-color: #2196f3;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px 25px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.2s;
        }

        input[type="submit"]:hover {
            background-color: #1976d2;
            transform: translateY(-2px);
        }

        input[type="submit"]:focus {
            outline: none;
        }

        /* --- Success / Info Message --- */
        p.info {
            width: 90%;
            max-width: 600px;
            margin: 10px auto;
            padding: 12px 20px;
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 6px solid #4caf50;
            border-radius: 10px;
            font-weight: 500;
        }
    </style>
</head>
<body>

<h2>Edit Item</h2>

<form method="post" action="">
    <label for="item_name">Name</label>
    <input type="text" id="item_name" name="item_name" value="<?php echo $item['item_name']; ?>" required>

    <label for="category">Category</label>
    <input type="text" id="category" name="category" value="<?php echo $item['category']; ?>">

    <label for="purchase_price">Purchase Price</label>
    <input type="number" id="purchase_price" step="0.01" name="purchase_price" value="<?php echo $item['purchase_price']; ?>">

    <label for="selling_price">Selling Price</label>
    <input type="number" id="selling_price" step="0.01" name="selling_price" value="<?php echo $item['selling_price']; ?>">

    <label for="stock_quantity">Quantity</label>
    <input type="number" id="stock_quantity" name="stock_quantity" value="<?php echo $item['stock_quantity']; ?>">

    <input type="submit" name="update" value="Update Item">
</form>

</body>
</html>
