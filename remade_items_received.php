<?php
include "db_connect.php";

if(isset($_POST['submit'])){
    $item_ids = $_POST['item_id'];
    $quantities = $_POST['quantity'];
    $suppliers = $_POST['supplier_name'];
    $dates = $_POST['date_received'];

    for($i=0; $i<count($item_ids); $i++){
        if($item_ids[$i] != "" && $quantities[$i] != ""){
            $item_id = $item_ids[$i];
            $quantity = $quantities[$i];
            $supplier = $suppliers[$i];
            $date = $dates[$i];

            // Validate pending defective
            $pending = $conn->query("SELECT SUM(quantity) as total_pending FROM defective_items WHERE item_id=$item_id")->fetch_assoc()['total_pending'];
            if($quantity > $pending){
                // Redirect with error
                header("Location: ".$_SERVER['PHP_SELF']."?error=1&msg=Quantity exceeds pending defective");
                exit();
            }

            // Insert into remade_items_received
            $conn->query("INSERT INTO remade_items_received (item_id, quantity, supplier_name, date_received)
                          VALUES ($item_id, $quantity, '$supplier', '$date')");

            // Update remade_stock
            $existing = $conn->query("SELECT * FROM remade_stock WHERE item_id=$item_id")->fetch_assoc();
            if($existing){
                $conn->query("UPDATE remade_stock SET quantity = quantity + $quantity WHERE item_id=$item_id");
            } else {
                $conn->query("INSERT INTO remade_stock (item_id, quantity) VALUES ($item_id, $quantity)");
            }

            // Update defective_items
            $defective = $conn->query("SELECT * FROM defective_items WHERE item_id=$item_id ORDER BY date_received ASC");
            $remaining = $quantity;

            while($row = $defective->fetch_assoc()){
                if($remaining <= 0) break;

                if($row['quantity'] <= $remaining){
                    $remaining -= $row['quantity'];
                    $conn->query("DELETE FROM defective_items WHERE defective_id=".$row['defective_id']);
                } else {
                    $new_qty = $row['quantity'] - $remaining;
                    $conn->query("UPDATE defective_items SET quantity=$new_qty WHERE defective_id=".$row['defective_id']);
                    $remaining = 0;
                }
            }
        }
    }

    // Redirect after success
    header("Location: ".$_SERVER['PHP_SELF']."?success=1");
    exit();
}

// Get items with pending defective quantities for dropdown
$defective_result = $conn->query("
    SELECT items.item_id, items.item_name, SUM(defective_items.quantity) as pending_qty
    FROM defective_items
    JOIN items ON defective_items.item_id = items.item_id
    GROUP BY items.item_id
    HAVING pending_qty > 0
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Receive Remade Items</title>
    <style>
        body {
            font-family: "Poppins", sans-serif;
            background-color: #f9fafc;
            color: #333;
            margin: 0;
            padding: 0;
        }

        h2 {
            text-align: center;
            background-color: #fff;
            padding: 20px;
            margin: 0;
            border-bottom: 2px solid #e4e7eb;
            color: #2c3e50;
            font-weight: 600;
        }

        form {
            max-width: 900px;
            margin: 40px auto;
            background: #fff;
            padding: 25px 40px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 12px 10px;
            border-bottom: 1px solid #e0e0e0;
            text-align: left;
        }

        th {
            background-color: #f1f4f8;
            color: #444;
            font-weight: 600;
        }

        input[type="number"],
        input[type="text"],
        input[type="date"],
        select {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        input:focus, select:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 5px rgba(52,152,219,0.2);
        }

        button, input[type="submit"] {
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 10px 18px;
            font-size: 15px;
            cursor: pointer;
            transition: 0.3s ease;
        }

        button:hover, input[type="submit"]:hover {
            background-color: #2980b9;
        }

        .remove-btn {
            background-color: #e74c3c;
        }

        .remove-btn:hover {
            background-color: #c0392b;
        }

        .add-btn {
            background-color: #2ecc71;
        }

        .add-btn:hover {
            background-color: #27ae60;
        }

        .success-box {
            text-align: center;
            background: #eafaf1;
            border: 1px solid #2ecc71;
            color: #27ae60;
            padding: 12px;
            border-radius: 8px;
            max-width: 600px;
            margin: 20px auto;
            font-weight: 500;
        }

        .error-box {
            text-align: center;
            background: #fdeaea;
            border: 1px solid #e74c3c;
            color: #c0392b;
            padding: 12px;
            border-radius: 8px;
            max-width: 600px;
            margin: 20px auto;
            font-weight: 500;
        }
    </style>

    <script>
        function addRow(){
            let table = document.getElementById("remadeTable");
            let rowCount = table.rows.length;
            let row = table.insertRow(rowCount);
            row.innerHTML = `<td>
                                <select name="item_id[]" onchange="updateMaxQty(this)" class="item-select">
                                    <option value="">Select Item</option>
                                    <?php
                                    $defective_result = $conn->query("
                                        SELECT items.item_id, items.item_name, SUM(defective_items.quantity) as pending_qty
                                        FROM defective_items
                                        JOIN items ON defective_items.item_id = items.item_id
                                        GROUP BY items.item_id
                                        HAVING pending_qty > 0
                                    ");
                                    while($row = $defective_result->fetch_assoc()){
                                        echo "<option value='".$row['item_id']."' data-pending='".$row['pending_qty']."'>".$row['item_name']." (Pending: ".$row['pending_qty'].")</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                            <td><input type="number" name="quantity[]" required oninput="checkQuantity(this)" max="0"></td>
                            <td><input type="text" name="supplier_name[]" required></td>
                            <td><input type="date" name="date_received[]" required></td>
                            <td><button type="button" class="remove-btn" onclick="removeRow(this)">Remove</button></td>`;
        }

        function removeRow(btn){
            let row = btn.parentNode.parentNode;
            row.parentNode.removeChild(row);
        }

        function updateMaxQty(select){
            let pending = select.options[select.selectedIndex].getAttribute('data-pending');
            let qtyInput = select.parentNode.nextElementSibling.firstElementChild;
            qtyInput.max = pending;
        }

        function checkQuantity(input){
            if(parseInt(input.value) > parseInt(input.max)){
                alert("Quantity cannot exceed pending defective items: " + input.max);
                input.value = "";
            }
        }
    </script>
</head>
<body>
    <?php
if(isset($_GET['success']) && $_GET['success'] == 1){
    echo "<div class='message'>
           Remade Items Received! 
          </div>";
}
?>

    <h2>Receive Remade Items from Supplier</h2>
    <form method="post" action="">
        <table id="remadeTable">
            <tr>
                <th>Item</th>
                <th>Quantity</th>
                <th>Supplier</th>
                <th>Date Received</th>
                <th>Action</th>
            </tr>
            <tr>
                <td>
                    <select name="item_id[]" onchange="updateMaxQty(this)" class="item-select">
                        <option value="">Select Item</option>
                        <?php
                        $defective_result = $conn->query("
                            SELECT items.item_id, items.item_name, SUM(defective_items.quantity) as pending_qty
                            FROM defective_items
                            JOIN items ON defective_items.item_id = items.item_id
                            GROUP BY items.item_id
                            HAVING pending_qty > 0
                        ");
                        while($row = $defective_result->fetch_assoc()){
                            echo "<option value='".$row['item_id']."' data-pending='".$row['pending_qty']."'>".$row['item_name']." (Pending: ".$row['pending_qty'].")</option>";
                        }
                        ?>
                    </select>
                </td>
                <td><input type="number" name="quantity[]" required oninput="checkQuantity(this)" max="0"></td>
                <td><input type="text" name="supplier_name[]" required></td>
                <td><input type="date" name="date_received[]" required></td>
                <td><button type="button" class="remove-btn" onclick="removeRow(this)">Remove</button></td>
            </tr>
        </table>
        <br>
        <button type="button" class="add-btn" onclick="addRow()">➕ Add Another Item</button><br><br>
        <input type="submit" name="submit" value="✅ Receive Remade Items">
    </form>
</body>
</html>