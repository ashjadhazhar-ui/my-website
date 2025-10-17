<?php
include "db_connect.php";

// Fetch pending returns
$pending_returns = $conn->query("
    SELECT cr.return_id, cr.customer_name, i.item_name, cr.quantity, cr.return_date
    FROM customer_returns cr
    JOIN items i ON cr.item_id = i.item_id
    WHERE cr.replacement_given = 0
");

if (isset($_POST['submit'])) {
    $return_id = $_POST['return_id'];
    $date_given = $_POST['date_given'];

    // Get return details
    $return = $conn->query("SELECT * FROM customer_returns WHERE return_id=$return_id")->fetch_assoc();
    $item_id = $return['item_id'];
    $quantity = $return['quantity'];

    // Check stock
    $stock = $conn->query("SELECT stock_quantity FROM items WHERE item_id=$item_id")->fetch_assoc()['stock_quantity'];
    if ($stock < $quantity) {
        die("Error: Not enough stock available to give replacement!");
    }

    // 1️⃣ Insert replacement record
    $conn->query("INSERT INTO replacements_given (return_id, item_id, quantity, date_given)
                  VALUES ($return_id, $item_id, $quantity, '$date_given')");

    // 2️⃣ Deduct from stock
    $conn->query("UPDATE items SET stock_quantity = stock_quantity - $quantity WHERE item_id = $item_id");

    // 3️⃣ Mark return as replaced
    $conn->query("UPDATE customer_returns SET replacement_given = 1, status='Replaced' WHERE return_id=$return_id");

    // 4️⃣ Redirect with success message
    header("Location: ".$_SERVER['PHP_SELF']."?success=1");
    exit();
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Give Replacement</title>
    <style>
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

        form {
            width: 95%;
            max-width: 600px;
            margin: 0 auto 50px;
            background: #ffffff;
            padding: 30px 25px;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.05);
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        select, input[type="date"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            transition: border 0.2s, box-shadow 0.2s;
        }

        select:focus, input:focus {
            border-color: #2196f3;
            box-shadow: 0 0 5px rgba(33,150,243,0.3);
        }

        input[type="submit"] {
            background-color: #4caf50;
            color: white;
            padding: 12px 25px;
            font-size: 16px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.2s;
        }

        input[type="submit"]:hover {
            background-color: #388e3c;
            transform: translateY(-2px);
        }

        .message {
            width: 95%;
            max-width: 600px;
            margin: 20px auto;
            padding: 15px 20px;
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 6px solid #4caf50;
            border-radius: 10px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <?php
if(isset($_GET['success']) && $_GET['success'] == 1){
    echo "<div class='message'>
            Replacement given successfully!
          </div>";
}
?>


<h2>Give Replacement for Returned Items</h2>

<?php
if(isset($_POST['submit'])){
    echo "<div class='message'>
            Replacement given successfully!
          </div>";
}
?>

<form method="post" action="">
    <label>Select Pending Return:</label>
    <select name="return_id" required>
        <option value="">-- Select Return --</option>
        <?php
        // Re-fetch pending returns
        $pending_returns = $conn->query("
            SELECT cr.return_id, cr.customer_name, i.item_name, cr.quantity, cr.return_date
            FROM customer_returns cr
            JOIN items i ON cr.item_id = i.item_id
            WHERE cr.replacement_given = 0
        ");
        while($row = $pending_returns->fetch_assoc()) {
            echo "<option value='".$row['return_id']."'>".
                 "Customer: ".$row['customer_name']." | Item: ".$row['item_name']." | Qty: ".$row['quantity']." | Date: ".$row['return_date'].
                 "</option>";
        }
        ?>
    </select>

    <label>Date Given:</label>
    <input type="date" name="date_given" required>

    <input type="submit" name="submit" value="Give Replacement">
</form>

</body>
</html>
