<?php
include "db_connect.php"; // include database connection

if(isset($_POST['submit'])){
    $names = $_POST['item_name'];
    $categories = $_POST['category'];
    $purchase_prices = $_POST['purchase_price'];
    $selling_prices = $_POST['selling_price'];

    $added_count = 0;
    $skipped_items = [];

    for($i=0; $i<count($names); $i++){
        if(trim($names[$i]) != ""){  // make sure name is not empty
            $name = $conn->real_escape_string($names[$i]);
            $category = $conn->real_escape_string($categories[$i]);
            $purchase_price = $purchase_prices[$i];
            $selling_price = $selling_prices[$i];

            // --- Duplicate Check ---
            $check = $conn->query("SELECT * FROM items WHERE item_name='$name'");
            if($check->num_rows > 0){
                $skipped_items[] = $name;
                continue;
            }

            // --- Insert item ---
            $sql = "INSERT INTO items (item_name, category, purchase_price, selling_price)
                    VALUES ('$name', '$category', '$purchase_price', '$selling_price')";
            $conn->query($sql);
            $added_count++;
        }
    }

    // --- Redirect after submission to prevent resubmission ---
    $redirect_url = $_SERVER['PHP_SELF'] . "?added=$added_count";
    if(count($skipped_items) > 0){
        $redirect_url .= "&skipped=" . urlencode(implode(',', $skipped_items));
    }
    header("Location: $redirect_url");
    exit;
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Multiple Items</title>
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
            margin: 30px 0;
            color: #333;
        }

        /* --- Form Container --- */
        form {
            width: 90%;
            max-width: 900px;
            margin: 0 auto 50px;
            background: #ffffff;
            padding: 25px 30px;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.05);
        }

        /* --- Table Styles --- */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th, td {
            padding: 12px 15px;
            text-align: center;
            border-bottom: 1px solid #e0e0e0;
        }

        th {
            background-color: #f1f3f6;
            font-weight: 600;
            color: #555;
        }

        tr:nth-child(even) td {
            background-color: #fafafa;
        }

        input[type="text"], input[type="number"] {
            width: 90%;
            padding: 6px 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            transition: border 0.2s, box-shadow 0.2s;
        }

        input[type="text"]:focus, input[type="number"]:focus {
            border-color: #2196f3;
            box-shadow: 0 0 5px rgba(33,150,243,0.3);
        }

        /* --- Buttons --- */
        button, input[type="submit"] {
            background-color: #2196f3;
            color: white;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-size: 15px;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.2s;
        }

        button:hover, input[type="submit"]:hover {
            background-color: #1976d2;
            transform: translateY(-2px);
        }

        button:focus, input[type="submit"]:focus {
            outline: none;
        }

        /* Remove button specific */
        table button {
            background-color: #f44336;
        }

        table button:hover {
            background-color: #d32f2f;
        }

        /* Add Another Item Button */
        form > button {
            margin-top: 10px;
        }

        /* Success/Info Messages */
        p {
            width: 90%;
            max-width: 900px;
            margin: 10px auto;
            padding: 12px 20px;
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 6px solid #4caf50;
            border-radius: 10px;
            font-weight: 500;
        }

    </style>

    <script>
        function addRow(){
            let table = document.getElementById("itemsTable");
            let rowCount = table.rows.length;
            let row = table.insertRow(rowCount);

            row.innerHTML = `<td><input type="text" name="item_name[]" required></td>
                             <td><input type="text" name="category[]"></td>
                             <td><input type="number" step="0.01" name="purchase_price[]"></td>
                             <td><input type="number" step="0.01" name="selling_price[]"></td>
                             <td><button type="button" onclick="removeRow(this)">Remove</button></td>`;
        }

        function removeRow(btn){
            let row = btn.parentNode.parentNode;
            row.parentNode.removeChild(row);
        }
    </script>
</head>
<body>
    

<h2>Add Multiple Items</h2>

<?php
if(isset($_GET['added'])){
    $added_count = (int)$_GET['added'];
    echo "<p>$added_count item(s) added successfully!</p>";

    if(isset($_GET['skipped']) && $_GET['skipped'] != ""){
        $skipped_items = explode(',', $_GET['skipped']);
        echo "<p>Skipped duplicate items: ".implode(', ', $skipped_items)."</p>";
    }
}
?>

<form method="post" action="">
    <table id="itemsTable">
        <tr>
            <th>Name</th>
            <th>Category</th>
            <th>Purchase Price</th>
            <th>Selling Price</th>
            <th>Action</th>
        </tr>
        <tr>
            <td><input type="text" name="item_name[]" required></td>
            <td><input type="text" name="category[]"></td>
            <td><input type="number" step="0.01" name="purchase_price[]"></td>
            <td><input type="number" step="0.01" name="selling_price[]"></td>
            <td><button type="button" onclick="removeRow(this)">Remove</button></td>
        </tr>
    </table>

    <button type="button" onclick="addRow()">Add Another Item</button><br><br>
    <input type="submit" name="submit" value="Add Items">
</form>

</body>
</html>
