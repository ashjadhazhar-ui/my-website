<?php
include "db_connect.php"; // Connect to database

// Fetch all items for the dropdown
$items_result = $conn->query("SELECT * FROM items ORDER BY item_name ASC");

// Create a PHP array of item_id => purchase_price to send to JS
$item_prices = [];
$items_result_for_js = $conn->query("SELECT item_id, purchase_price FROM items");
while ($row = $items_result_for_js->fetch_assoc()) {
    $item_prices[$row['item_id']] = $row['purchase_price'];
}

// Fetch all suppliers for the dropdown
$suppliers_result = $conn->query("SELECT * FROM suppliers ORDER BY supplier_name ASC");

// Handle form submission
if(isset($_POST['submit'])){
    $item_ids = $_POST['item_id'];
    $quantities = $_POST['quantity'];
    $prices = $_POST['purchase_price'];
    $supplier_type = $_POST['supplier_type'];
    $purchase_date = $_POST['purchase_date'];

    if($supplier_type == 'permanent'){
        $supplier_id = $_POST['supplier_id'];
        if(empty($supplier_id)){
            die("<p style='color:red;'>Please select a permanent supplier.</p>");
        }
        $supplier_name = null;
    } else {
        $supplier_name = trim($_POST['supplier_name']);
        if(empty($supplier_name)){
            die("<p style='color:red;'>Please enter a temporary supplier name.</p>");
        }
        $supplier_id = null;
    }

    $added_count = 0;

    for($i=0; $i<count($item_ids); $i++){
        if(!empty($item_ids[$i]) && !empty($quantities[$i])){
            $item_id = (int)$item_ids[$i];
            $quantity = (float)$quantities[$i];
            $price = (float)$prices[$i];

            if($supplier_type == 'permanent'){
                $sql = "INSERT INTO purchases (item_id, quantity, purchase_price, supplier_id, purchase_date)
                        VALUES ($item_id, $quantity, $price, $supplier_id, '$purchase_date')";
            } else {
                $supplier_name_escaped = $conn->real_escape_string($supplier_name);
                $sql = "INSERT INTO purchases (item_id, quantity, purchase_price, supplier_name, purchase_date)
                        VALUES ($item_id, $quantity, $price, '$supplier_name_escaped', '$purchase_date')";
            }

            if($conn->query($sql)){
                $conn->query("UPDATE items SET stock_quantity = stock_quantity + $quantity WHERE item_id = $item_id");
                $added_count++;
            }
        }
    }

    // ✅ Redirect after submission to prevent resubmission on refresh
    header("Location: " . $_SERVER['PHP_SELF'] . "?added=$added_count");
    exit;
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Purchases</title>

    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <style>
        body{font-family:sans-serif; background:#f5f7fa; color:#333;}
        h2{text-align:center; margin:20px;}
        form{width:95%; max-width:1000px; margin:20px auto; background:#fff; padding:25px; border-radius:15px; box-shadow:0 5px 20px rgba(0,0,0,0.05);}
        table{width:100%; border-collapse:collapse;}
        th,td{padding:10px 12px; text-align:center;}
        th{background:#f1f3f6; font-weight:600;}
        tr:nth-child(even) td{background:#fafafa;}
        input, select{padding:6px 10px; border-radius:6px; border:1px solid #ccc; width:90%;}
        input[type="submit"], button{padding:8px 16px; border:none; border-radius:8px; cursor:pointer; margin-top:10px;}
        input[type="submit"]{background:#2196f3; color:#fff;}
        input[type="submit"]:hover{background:#1976d2;}
        button{background:#f44336; color:#fff;}
        button:hover{background:#d32f2f;}
        .supplier-section {display:flex; gap:30px; align-items:center; margin-bottom:15px; flex-wrap:wrap;}
        .hidden{display:none;}
        p{background:#e8f5e9; border-left:6px solid #4caf50; padding:10px; margin-top:15px;}
        .supplier-label {display:flex; align-items:center; font-size:16px; gap:5px;}
        #permanent-supplier, #temporary-supplier {margin-bottom:20px; width:50%;}
        .compact-btn {background-color:#2196f3; color:white; border-radius:8px; padding:8px 16px; width:auto; font-size:14px; cursor:pointer; transition:background-color 0.3s, transform 0.2s;}
        .compact-btn:hover {background-color:#1976d2; transform:translateY(-2px);}
        .ref-price {color:#555; font-size:13px; margin-top:4px;}
    </style>
</head>
<body>

<h2>Add Purchases</h2>

<form method="post">

<!-- Supplier Type -->
<div class="supplier-section">
    <label class="supplier-label">
        <input type="radio" name="supplier_type" value="permanent" checked> <strong>Permanent Supplier</strong>
    </label>
    <label class="supplier-label">
        <input type="radio" name="supplier_type" value="temporary"> <strong>Temporary Supplier</strong>
    </label>
</div>

<!-- Supplier Selection -->
<div id="permanent-supplier">
    <select name="supplier_id" class="supplier-select" required>
        <option value="">Select Supplier</option>
        <?php while($sup = $suppliers_result->fetch_assoc()){
            echo "<option value='".$sup['supplier_id']."'>".$sup['supplier_name']."</option>";
        } ?>
    </select>
</div>

<div id="temporary-supplier" class="hidden">
    <input type="text" name="supplier_name" placeholder="Enter Supplier Name">
</div>

<!-- Purchase Date for All Items -->
<div class="row-inputs">
    <input type="date" name="purchase_date" required>
</div>
<br>
<!-- Purchase Items Table -->
<table id="purchaseTable">
    <tr>
        <th>Item</th>
        <th>Quantity</th>
        <th>Purchase Price</th>
        <th>Reference Price</th>
        <th>Action</th>
    </tr>
    <tr>
        <td>
            <select name="item_id[]" class="item-select" required onchange="updateReferencePrice(this)">
                <option value="">Select Item</option>
                <?php
                $items_result->data_seek(0);
                while($row = $items_result->fetch_assoc()){
                    echo "<option value='".$row['item_id']."'>".$row['item_name']."</option>";
                }
                ?>
            </select>
        </td>
        <td><input type="number" name="quantity[]" required></td>
        <td><input type="number" step="0.01" name="purchase_price[]" required></td>
        <td class="ref-price">--</td>
        <td><button type="button" onclick="removeRow(this)">Remove</button></td>
    </tr>
</table>

<button type="button" onclick="addRow()">Add Another Item</button><br>
<input type="submit" name="submit" value="Add Purchase" class="compact-btn">

</form>

<script>
    document.addEventListener('keydown', function(e) {
    // Shift + Enter → add new item
    if (e.shiftKey && e.key === 'Enter') {
        e.preventDefault();
        addRow();
    }
});

const itemPrices = <?php echo json_encode($item_prices); ?>;

function updateReferencePrice(selectElement){
    const itemId = selectElement.value;
    const refCell = selectElement.parentNode.parentNode.querySelector('.ref-price');
    if(itemId && itemPrices[itemId]){
        refCell.textContent = "Rs. " + parseFloat(itemPrices[itemId]).toFixed(2);
    } else {
        refCell.textContent = "--";
    }
}

function addRow(){
    let table = document.getElementById("purchaseTable");
    let row = table.insertRow(-1);
    row.innerHTML = `<td>
                        <select name="item_id[]" class="item-select" required onchange="updateReferencePrice(this)">
                            <option value="">Select Item</option>
                            <?php
                            $items_result->data_seek(0);
                            while($row = $items_result->fetch_assoc()){
                                echo "<option value='".$row['item_id']."'>".$row['item_name']."</option>";
                            }
                            ?>
                        </select>
                     </td>
                     <td><input type="number" name="quantity[]" required></td>
                     <td><input type="number" step="0.01" name="purchase_price[]" required></td>
                     <td class="ref-price">--</td>
                     <td><button type="button" onclick="removeRow(this)">Remove</button></td>`;
    $('.item-select').select2({placeholder:"Search item", allowClear:true});
}

function removeRow(btn){
    let row = btn.parentNode.parentNode;
    row.parentNode.removeChild(row);
}

// Supplier toggle
$('input[name="supplier_type"]').change(function(){
    if($(this).val() == 'permanent'){
        $('#permanent-supplier').show();
        $('#temporary-supplier').hide();
    } else {
        $('#permanent-supplier').hide();
        $('#temporary-supplier').show();
    }
});
$('input[name="supplier_type"]').change(function(){
    if($(this).val() == 'permanent'){
        $('#permanent-supplier').show();
        $('#temporary-supplier').hide();

        // Enable and require permanent supplier
        $('select[name="supplier_id"]').prop('required', true);
        $('input[name="supplier_name"]').prop('required', false);
    } else {
        $('#permanent-supplier').hide();
        $('#temporary-supplier').show();

        // Enable and require temporary supplier
        $('select[name="supplier_id"]').prop('required', false);
        $('input[name="supplier_name"]').prop('required', true);
    }
});

// Initialize Select2
$(document).ready(function(){
    $('.item-select').select2({placeholder:"Search item", allowClear:true});
    $('.supplier-select').select2({placeholder:"Search supplier", allowClear:true});
});
</script>

</body>
</html>
