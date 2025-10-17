<?php
include "db_connect.php";

if(isset($_POST['submit'])){
    $item_ids = $_POST['item_id'];
    $quantities = $_POST['quantity'];
    $selling_prices = $_POST['selling_price'];
    $sale_date = date('Y-m-d');

    $total_amount = 0;

    for($i=0; $i<count($item_ids); $i++){
        if($item_ids[$i] != "" && $quantities[$i] != ""){
            $item_id = $item_ids[$i];
            $quantity = $quantities[$i];
            $selling_price = $selling_prices[$i];

            $stock = $conn->query("SELECT quantity FROM remade_stock WHERE item_id=$item_id")->fetch_assoc();
            if(!$stock || $quantity > $stock['quantity']){
                echo "Error: Not enough stock for item ID $item_id. Available: ".$stock['quantity'];
                exit;
            }

            $conn->query("INSERT INTO remade_sales (item_id, quantity, selling_price, sale_date)
                          VALUES ($item_id, $quantity, $selling_price, '$sale_date')");

            $conn->query("UPDATE remade_stock SET quantity = quantity - $quantity WHERE item_id=$item_id");

            $total_amount += $quantity * $selling_price;
        }
    }

    echo "<div class='success-msg'>Sale recorded successfully! Total Amount: <b>$total_amount</b></div>";
}

$remade_items = $conn->query("SELECT remade_stock.item_id, items.item_name, remade_stock.quantity
                              FROM remade_stock
                              JOIN items ON remade_stock.item_id = items.item_id
                              WHERE remade_stock.quantity > 0");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Remade POS</title>
    <style>
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background-color: #f9fafc;
            margin: 0;
            padding: 40px;
            color: #333;
        }

        h2 {
            text-align: center;
            color: #2b2b2b;
            font-size: 26px;
            margin-bottom: 30px;
        }

        form {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 900px;
            margin: 0 auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th {
            background-color: #f1f4f9;
            padding: 12px;
            text-align: left;
            font-weight: bold;
            border-bottom: 2px solid #dfe3e8;
        }

        td {
            padding: 10px;
            border-bottom: 1px solid #e6e9ef;
        }

        select, input[type="number"], input[type="date"], input[type="text"] {
            width: 95%;
            padding: 8px 10px;
            border: 1px solid #cdd3da;
            border-radius: 6px;
            background-color: #fff;
            font-size: 15px;
        }

        select:focus, input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 4px rgba(59,130,246,0.3);
        }

        button, input[type="submit"] {
            background-color: #3b82f6;
            border: none;
            color: white;
            padding: 10px 18px;
            border-radius: 6px;
            font-size: 15px;
            cursor: pointer;
            transition: 0.2s ease;
        }

        button:hover, input[type="submit"]:hover {
            background-color: #2563eb;
        }

        button[type="button"]:not(:last-child) {
            background-color: #64748b;
        }

        button[type="button"]:not(:last-child):hover {
            background-color: #475569;
        }

        .success-msg {
            background-color: #e6f4ea;
            color: #256d33;
            padding: 15px 20px;
            border: 1px solid #b4e0b8;
            border-radius: 8px;
            text-align: center;
            margin: 20px auto;
            width: fit-content;
            font-weight: bold;
        }
    </style>

    <script>
        function addRow(){
            let table = document.getElementById("posTable");
            let rowCount = table.rows.length;
            let row = table.insertRow(rowCount);

            row.innerHTML = `<td>
                                <select name="item_id[]" onchange="updateMaxQty(this)">
                                    <option value="">Select Item</option>
                                    <?php
                                    $remade_items = $conn->query("SELECT remade_stock.item_id, items.item_name, remade_stock.quantity
                                                                  FROM remade_stock
                                                                  JOIN items ON remade_stock.item_id = items.item_id
                                                                  WHERE remade_stock.quantity > 0");
                                    while($row = $remade_items->fetch_assoc()){
                                        echo "<option value='".$row['item_id']."' data-max='".$row['quantity']."'>".$row['item_name']." (Available: ".$row['quantity'].")</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                            <td><input type="number" name="quantity[]" required oninput="checkQuantity(this)" max="0"></td>
                            <td><input type="number" step="0.01" name="selling_price[]" required></td>
                            <td><button type="button" onclick="removeRow(this)">Remove</button></td>`;
        }

        function removeRow(btn){
            let row = btn.parentNode.parentNode;
            row.parentNode.removeChild(row);
        }

        function updateMaxQty(select){
            let maxQty = select.options[select.selectedIndex].getAttribute('data-max');
            let qtyInput = select.parentNode.nextElementSibling.firstElementChild;
            qtyInput.max = maxQty;
        }

        function checkQuantity(input){
            if(parseInt(input.value) > parseInt(input.max)){
                alert("Quantity cannot exceed available stock: " + input.max);
                input.value = "";
            }
        }
    </script>
</head>
<body>
    <h2>Remade POS (Sell Remade Items)</h2>
    <form method="post" action="">
        <table id="posTable">
            <tr>
                <th>Item</th>
                <th>Quantity</th>
                <th>Selling Price</th>
                <th>Action</th>
            </tr>
            <tr>
                <td>
                    <select name="item_id[]" onchange="updateMaxQty(this)">
                        <option value="">Select Item</option>
                        <?php
                        $remade_items = $conn->query("SELECT remade_stock.item_id, items.item_name, remade_stock.quantity
                                                      FROM remade_stock
                                                      JOIN items ON remade_stock.item_id = items.item_id
                                                      WHERE remade_stock.quantity > 0");
                        while($row = $remade_items->fetch_assoc()){
                            echo "<option value='".$row['item_id']."' data-max='".$row['quantity']."'>".$row['item_name']." (Available: ".$row['quantity'].")</option>";
                        }
                        ?>
                    </select>
                </td>
                <td><input type="number" name="quantity[]" required oninput="checkQuantity(this)" max="0"></td>
                <td><input type="number" step="0.01" name="selling_price[]" required></td>
                <td><button type="button" onclick="removeRow(this)">Remove</button></td>
            </tr>
        </table>
        <br>
        <button type="button" onclick="addRow()">Add Another Item</button><br><br>
        <input type="submit" name="submit" value="Record Sale">
    </form>
</body>
</html>
