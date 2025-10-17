<?php
include "db_connect.php";

// Get items for dropdown (all items, no stock filter)
$items_result = $conn->query("SELECT * FROM items");

if(isset($_POST['submit'])){
    $item_ids = $_POST['item_id'];
    $quantities = $_POST['quantity'];
    $customer_names = $_POST['customer_name'];
    $return_dates = $_POST['return_date'];

    $added_count = 0;

    for($i=0; $i<count($item_ids); $i++){
        if($item_ids[$i] != "" && $quantities[$i] != ""){
            $item_id = (int)$item_ids[$i];
            $quantity = (float)$quantities[$i];
            $customer_name = $conn->real_escape_string($customer_names[$i]);
            $return_date = $conn->real_escape_string($return_dates[$i]);

            // Insert into customer_returns table
            $conn->query("INSERT INTO customer_returns (item_id, quantity, customer_name, return_date, replacement_given)
                          VALUES ($item_id, $quantity, '$customer_name', '$return_date', 0)");

            // Insert into defective_items table
            $conn->query("INSERT INTO defective_items (item_id, quantity, source_customer, date_received)
                          VALUES ($item_id, $quantity, '$customer_name', '$return_date')");

            $added_count++;
        }
    }

    // Redirect to avoid resubmission
    header("Location: ".$_SERVER['PHP_SELF']."?added=$added_count");
    exit;
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Multi-Item Customer Returns</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f9f9f9;
            color: #333;
            margin: 100px;
        }

        h2 {
            color: #444;
            font-weight: 600;
            margin-bottom: 20px;
        }

        table {
            width: 80%;
            border-collapse: collapse;
            background-color: #fff;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
        }

        th {
            background-color: #f0f0f0;
            font-weight: 600;
            color: #555;
        }

        tr {
            border-bottom: 1px solid #e0e0e0;
            transition: background-color 0.3s;
        }

        tr:hover {
            background-color: #f1f8ff;
        }

        input[type="number"], input[type="text"], input[type="date"], select {
            padding: 6px 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
            width: 100%;
            box-sizing: border-box;
        }

        button, input[type="submit"], .add-row-btn {
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        button:hover, .add-row-btn:hover {
            opacity: 0.9;
        }

        .remove-btn {
            background-color: #d9534f;
            color: #fff;
        }

        .remove-btn:hover {
            background-color: #c9302c;
        }

        .add-row-btn {
            background-color: #0275d8;
            color: #fff;
            margin-bottom: 20px;
        }

        .add-row-btn:hover {
            background-color: #025aa5;
        }

        input[type="submit"] {
            background-color: #5cb85c;
            color: #fff;
        }

        input[type="submit"]:hover {
            background-color: #4cae4c;
        }
    </style>

    <!-- Include jQuery for searchable dropdown -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Include Select2 for search functionality -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        function addRow(){
            let table = document.getElementById("returnTable");
            let rowCount = table.rows.length;
            let row = table.insertRow(rowCount);

            row.innerHTML = `<td>
                                <select name="item_id[]" class="select-item" required>
                                    <option value="">Select Item</option>
                                    <?php
                                    $items_result = $conn->query("SELECT * FROM items");
                                    while($row = $items_result->fetch_assoc()){
                                        echo "<option value='".$row['item_id']."'>".$row['item_name']."</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                            <td><input type="number" name="quantity[]" required></td>
                            <td><input type="text" name="customer_name[]" required></td>
                            <td><input type="date" name="return_date[]" required></td>
                            <td><button type="button" class="remove-btn" onclick="removeRow(this)">Remove</button></td>`;

            // Reinitialize Select2 on the new row
            $('.select-item').select2({width: '100%'});
        }

        function removeRow(btn){
            let row = btn.parentNode.parentNode;
            row.parentNode.removeChild(row);
        }

        $(document).ready(function(){
            // Initialize Select2 on all select boxes
            $('.select-item').select2({width: '100%'});
        });
    </script>
</head>
<body>
    <?php
    if(isset($_GET['added'])){
    $added_count = (int)$_GET['added'];
    echo "<div style='padding:10px; margin:10px 0; background:#e8f5e9; color:#2e7d32; border-left:6px solid #4caf50;'>
            $added_count customer return(s) recorded successfully!
          </div>";
}
?>

    <h2>Multi-Item Customer Returns (Defective Products)</h2>
    <form method="post" action="">
        <table id="returnTable">
            <tr>
                <th>Item</th>
                <th>Quantity</th>
                <th>Customer Name</th>
                <th>Return Date</th>
                <th>Action</th>
            </tr>
            <tr>
                <td>
                    <select name="item_id[]" class="select-item" required>
                        <option value="">Select Item</option>
                        <?php
                        $items_result = $conn->query("SELECT * FROM items");
                        while($row = $items_result->fetch_assoc()){
                            echo "<option value='".$row['item_id']."'>".$row['item_name']."</option>";
                        }
                        ?>
                    </select>
                </td>
                <td><input type="number" name="quantity[]" required></td>
                <td><input type="text" name="customer_name[]" required></td>
                <td><input type="date" name="return_date[]" required></td>
                <td><button type="button" class="remove-btn" onclick="removeRow(this)">Remove</button></td>
            </tr>
        </table>
        <br>
        <button type="button" class="add-row-btn" onclick="addRow()">Add Another Item</button><br>
        <input type="submit" name="submit" value="Record Returns">
    </form>
</body>
</html>
