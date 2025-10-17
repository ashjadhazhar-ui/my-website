<?php
include "db_connect.php"; // Connect to database
session_start();


// Fetch all items for dropdown & stock info
$items_result = $conn->query("SELECT * FROM items WHERE stock_quantity > 0 ORDER BY item_name ASC");

// Prepare arrays for JS
$item_stocks = [];
$item_names = [];
$item_reference_prices = [];
while($row = $items_result->fetch_assoc()){
    $item_stocks[$row['item_id']] = $row['stock_quantity'];
    $item_names[$row['item_id']] = $row['item_name'];
    $item_reference_prices[$row['item_id']] = $row['selling_price']; // reference selling price
}

// Handle form submission
$errors = [];
$success_message = '';
$total_amount = 0;

if(isset($_POST['submit'])){
    $item_ids = $_POST['item_id'];
    $quantities = $_POST['quantity'];
    $selling_prices = $_POST['selling_price'];
    $customer_name = trim($_POST['customer_name']);
    $sale_date = $_POST['sale_date'];

    // Validate inputs
    foreach($quantities as $q){
        if($q <= 0) $errors[] = "Quantity must be greater than 0.";
    }
    foreach($selling_prices as $p){
        if($p < 0) $errors[] = "Selling price cannot be negative.";
    }
    if(empty($customer_name)) $errors[] = "Customer name cannot be empty.";

    // Cumulative stock check for multiple rows of same item
    $cumulative_stock = [];
    for($i=0; $i<count($item_ids); $i++){
        if($item_ids[$i] != ""){
            $item_id = $item_ids[$i];
            $cumulative_stock[$item_id] = ($cumulative_stock[$item_id] ?? 0) + $quantities[$i];
            if($cumulative_stock[$item_id] > $item_stocks[$item_id]){
                $errors[] = "Not enough stock for item: ".$item_names[$item_id];
            }
        }
    }

    // If no errors, process sale
    if(empty($errors)){
        $conn->begin_transaction();
        try {
            for($i=0; $i<count($item_ids); $i++){
                if($item_ids[$i] != ""){
                    $item_id = $item_ids[$i];
                    $quantity = $quantities[$i];
                    $price = $selling_prices[$i];

                    // Insert sale
                    $stmt = $conn->prepare("INSERT INTO sales (item_id, quantity, selling_price, customer_name, sale_date) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("iidss", $item_id, $quantity, $price, $customer_name, $sale_date);
                    $stmt->execute();
                    $stmt->close();

                    // Deduct stock
                    $stmt2 = $conn->prepare("UPDATE items SET stock_quantity = stock_quantity - ? WHERE item_id = ?");
                    $stmt2->bind_param("ii", $quantity, $item_id);
                    $stmt2->execute();
                    $stmt2->close();

                    $total_amount += $quantity * $price;
                }
            }
            $conn->commit();
            $_SESSION['sale_success'] = [
    'message' => "Sale recorded successfully!",
    'customer' => $customer_name,
    'total' => $total_amount
];
header("Refresh:0");
exit;
        } catch(Exception $e){
            $conn->rollback();
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>POS / Billing Sale</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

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
            font-size:15px; 
            font-weight: bold;
            max-width: 900px;
            margin: 0 auto 50px;
            background: #ffffff;
            padding: 30px 25px;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        input[type="text"], input[type="number"], input[type="date"], select {
            width: 95%;
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 15px;
            outline: none;
            transition: border 0.2s, box-shadow 0.2s;
        }

        input:focus, select:focus {
            border-color: #2196f3;
            box-shadow: 0 0 5px rgba(33,150,243,0.3);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        th, td {
            padding: 12px 10px;
            text-align: center;
        }

        th {
            background-color: #f1f3f6;
            color: #555;
            font-weight: 600;
        }

        tr:nth-child(even) td {
            background-color: #fafafa;
        }

        td {
            color: #333;
        }

        button, input[type="submit"] {
            border: none;
            border-radius: 12px;
            padding: 10px 20px;
            font-size: 15px;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.2s;
        }

        button {
            background-color: #f44336;
            color: white;
        }

        button:hover {
            background-color: #d32f2f;
            transform: translateY(-2px);
        }

        input[type="submit"] {
            background-color: #2196f3;
            color: white;
        }

        input[type="submit"]:hover {
            background-color: #1976d2;
            transform: translateY(-2px);
        }

        form > button[type="button"] {
            background-color: #4caf50;
            margin-top: 10px;
        }

        form > button[type="button"]:hover {
            background-color: #388e3c;
        }

        .message {
            width: 95%;
            max-width: 900px;
            margin: 15px auto;
            padding: 12px 20px;
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 6px solid #4caf50;
            border-radius: 10px;
            font-weight: 500;
        }

        @media(max-width: 800px) {
            th, td {
                padding: 10px 5px;
            }
            select, input {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<h2>Billing</h2>

<?php
if(!empty($errors)){
    echo "<div class='message error'><ul>";
    foreach($errors as $err) echo "<li>$err</li>";
    echo "</ul></div>";
}
if(isset($_SESSION['sale_success'])){
    echo "<div class='message'>
            <h4>{$_SESSION['sale_success']['message']}</h4>
            <p>Customer: ".htmlspecialchars($_SESSION['sale_success']['customer'])."</p>
            <p>Total Amount: Rs. ".number_format($_SESSION['sale_success']['total'],2)."</p>
          </div>";
    unset($_SESSION['sale_success']);
}

?>

<form method="post">
    <label>Customer Name:</label>
    <input type="text" name="customer_name" required><br>
    <label>Sale Date:</label>
    <input type="date" name="sale_date" required>

    <table id="salesTable">
        <tr>
            <th>Item</th>
            <th>Quantity</th>
            <th>Selling Price</th>
            <th>Reference Price</th>
            <th>Action</th>
        </tr>
        <tr>
            <td>
                <select name="item_id[]" class="item-select" required onchange="updateRefPrice(this)">
                    <option value="">Select Item</option>
                    <?php foreach($item_stocks as $id => $stock){
                        echo "<option value='$id'>".$item_names[$id]." (Stock: $stock)</option>";
                    } ?>
                </select>
            </td>
            <td><input type="number" name="quantity[]" min="1" required></td>
            <td><input type="number" step="0.01" name="selling_price[]" min="0" required></td>
            <td class="ref-price">--</td>
            <td><button type="button" class="remove-btn" onclick="removeRow(this)">Remove</button></td>
        </tr>
    </table>

    <button type="button" class="add-btn" onclick="addRow()">Add Another Item</button><br><br>
    <input type="submit" name="submit" value="Confirm Sale" class="compact-btn">
</form>

<script>
const itemReferencePrices = <?php echo json_encode($item_reference_prices); ?>;

$(document).ready(function(){
    $('.item-select').select2({placeholder:"Search item", width:'100%'});
});

function updateRefPrice(selectElement){
    const row = selectElement.closest('tr');
    const refCell = row.querySelector('.ref-price');
    const itemId = selectElement.value;
    if(itemId && itemReferencePrices[itemId]){
        refCell.textContent = "Rs. "+parseFloat(itemReferencePrices[itemId]).toFixed(2);
    } else {
        refCell.textContent = "--";
    }
}

function addRow(){
    let table = document.getElementById("salesTable");
    let row = table.insertRow(-1);
    let options = `<?php foreach($item_stocks as $id => $stock){ echo "<option value='$id'>".$item_names[$id]." (Stock: $stock)</option>"; } ?>`;
    row.innerHTML = `<td><select name="item_id[]" class="item-select" required onchange="updateRefPrice(this)">${options}</select></td>
                     <td><input type="number" name="quantity[]" min="1" required></td>
                     <td><input type="number" step="0.01" name="selling_price[]" min="0" required></td>
                     <td class="ref-price">--</td>
                     <td><button type="button" class="remove-btn" onclick="removeRow(this)">Remove</button></td>`;
    $('.item-select').select2({placeholder:"Search item", width:'100%'});
}

function removeRow(btn){
    btn.closest('tr').remove();
}
</script>

</body>
</html>
