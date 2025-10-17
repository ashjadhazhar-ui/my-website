<?php
include "db_connect.php"; // Connect to database

// --- Pagination settings ---
$limit = 50; // 50 purchases per page
$page = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$offset = ($page-1) * $limit;

// --- Handle delete ---
if(isset($_GET['delete_id'])){
    $id = (int)$_GET['delete_id'];
    // Reduce stock
    $stmt = $conn->prepare("SELECT item_id, quantity FROM purchases WHERE purchase_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    if($row){
        $stmt2 = $conn->prepare("UPDATE items SET stock_quantity = stock_quantity - ? WHERE item_id=?");
        $stmt2->bind_param("ii",$row['quantity'],$row['item_id']);
        $stmt2->execute();
        $stmt2->close();
    }

    $stmt3 = $conn->prepare("DELETE FROM purchases WHERE purchase_id=?");
    $stmt3->bind_param("i",$id);
    $stmt3->execute();
    $stmt3->close();

    header("Location: view_purchases.php");
    exit;
}

// --- Filters ---
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
$supplier_filter = isset($_GET['supplier_id']) ? $_GET['supplier_id'] : '';
$item_filter = isset($_GET['item_id']) ? $_GET['item_id'] : '';
$search_text = isset($_GET['search_text']) ? trim($_GET['search_text']) : '';

// --- Build WHERE clause dynamically ---
$where = [];
$params = [];
$types = "";

// Date filters
if($from_date != ''){
    $where[] = "p.purchase_date >= ?";
    $params[] = $from_date;
    $types .= "s";
}
if($to_date != ''){
    $where[] = "p.purchase_date <= ?";
    $params[] = $to_date;
    $types .= "s";
}

// Supplier filter (including temporary suppliers)
if($supplier_filter != ''){
    $where[] = "(p.supplier_id = ? OR p.supplier_name = (SELECT supplier_name FROM suppliers WHERE supplier_id=?))";
    $params[] = $supplier_filter;
    $params[] = $supplier_filter;
    $types .= "ii";
}

// Item filter
if($item_filter != ''){
    $where[] = "p.item_id = ?";
    $params[] = $item_filter;
    $types .= "i";
}

// Search text filter
if($search_text != ''){
    $where[] = "(p.purchase_id LIKE ? OR i.item_name LIKE ? OR COALESCE(s.supplier_name,p.supplier_name) LIKE ?)";
    $like = "%$search_text%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

// Combine WHERE
$where_sql = count($where) > 0 ? " WHERE ".implode(" AND ", $where) : "";

// --- Count total rows for pagination ---
$count_sql = "SELECT COUNT(*) as total FROM purchases p
              LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
              LEFT JOIN items i ON p.item_id = i.item_id
              $where_sql";
$stmt_count = $conn->prepare($count_sql);
if(count($params) > 0) $stmt_count->bind_param($types, ...$params);
$stmt_count->execute();
$total_rows = $stmt_count->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);
$stmt_count->close();

// --- Fetch paginated data ---
$sql = "SELECT 
            p.purchase_id,
            i.item_name,
            i.purchase_price AS reference_price,
            p.quantity,
            p.purchase_price,
            COALESCE(s.supplier_name, p.supplier_name) AS supplier_display_name,
            p.purchase_date,
            p.supplier_id
        FROM purchases p
        LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
        LEFT JOIN items i ON p.item_id = i.item_id
        $where_sql
        ORDER BY p.purchase_date DESC
        LIMIT ?, ?";
$stmt = $conn->prepare($sql);

if(count($params) > 0){
    $types2 = $types."ii";
    $params2 = array_merge($params, [$offset, $limit]);
    $stmt->bind_param($types2, ...$params2);
}else{
    $stmt->bind_param("ii",$offset,$limit);
}

$stmt->execute();
$result = $stmt->get_result();

// --- Get suppliers and items for filter dropdowns ---
$suppliers_result = $conn->query("SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name ASC");
$items_result = $conn->query("SELECT item_id, item_name FROM items ORDER BY item_name ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Purchases</title>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
        body {font-family:sans-serif; background:#f9fafb; color:#333; padding:40px;}
        h2{text-align:center; margin-bottom:30px;}
        .add-btn {padding:10px 20px; background:#28a745; color:white; border-radius:5px; text-decoration:none; margin-bottom:20px; display:inline-block;}
        .add-btn:hover {background:#218838;}
        table {width:90%; margin:0 auto; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);}
        th, td {padding:12px 15px; border-bottom:1px solid #e5e7eb; text-align:left;}
        th {background:#f3f4f6;}
        tr:hover {background:#f1f5f9;}
        tfoot tr {background:#f3f4f6; font-weight:600;}
        form.filters {margin-bottom:20px; text-align:center;}
        form.filters select, form.filters input {padding:6px 10px; margin-right:10px; border-radius:5px; border:1px solid #ccc;}
        form.filters input[type="submit"]{background:#2196f3; color:white; border:none; cursor:pointer;}
        form.filters input[type="submit"]:hover{background:#1976d2;}
        .pagination {text-align:center; margin-top:20px;}
        .pagination a {padding:6px 12px; margin:0 3px; border:1px solid #ccc; border-radius:5px; text-decoration:none; color:#333;}
        .pagination a.active {background:#2196f3; color:white; border-color:#2196f3;}
        .pagination a:hover {background:#1976d2; color:white;}
    </style>
</head>
<body>

<h2>All Purchases</h2>
<a href="add_purchase.php" class="add-btn">Add Purchase</a>

<form method="get" class="filters">
    From: <input type="date" name="from_date" value="<?php echo $from_date; ?>">
    To: <input type="date" name="to_date" value="<?php echo $to_date; ?>">
    Supplier:
    <select name="supplier_id" class="select2">
        <option value="">All</option>
        <?php
        $suppliers_result->data_seek(0);
        while($s = $suppliers_result->fetch_assoc()){
            $selected = ($s['supplier_id']==$supplier_filter)?"selected":"";
            echo "<option value='".$s['supplier_id']."' $selected>".$s['supplier_name']."</option>";
        }
        ?>
    </select>
    Item:
    <select name="item_id" class="select2">
        <option value="">All</option>
        <?php
        $items_result->data_seek(0);
        while($i = $items_result->fetch_assoc()){
            $selected = ($i['item_id']==$item_filter)?"selected":"";
            echo "<option value='".$i['item_id']."' $selected>".$i['item_name']."</option>";
        }
        ?>
    </select>
    Search: <input type="text" name="search_text" value="<?php echo htmlspecialchars($search_text); ?>" placeholder="ID, Item, Supplier">
    <input type="submit" value="Filter">
</form>

<table>
    <tr>
        <th>ID</th>
        <th>Item Name</th>
        <th>Quantity</th>
        <th>Purchase Price</th>
        <th>Supplier</th>
        <th>Date</th>
        <th>Action</th>
    </tr>

    <?php
    $total_quantity = 0;
    $total_amount = 0;
    while($row = $result->fetch_assoc()){
        $total_quantity += $row['quantity'];
        $total_amount += $row['quantity'] * $row['purchase_price'];

        // Color coding based on reference price
        $price_color = 'black';
        if($row['purchase_price'] > $row['reference_price']) $price_color = 'red';
        elseif($row['purchase_price'] < $row['reference_price']) $price_color = 'green';

        echo "<tr>";
        echo "<td>".$row['purchase_id']."</td>";
        echo "<td>".$row['item_name']."</td>";
        echo "<td>".$row['quantity']."</td>";
        echo "<td style='color:$price_color;'>".$row['purchase_price']."</td>";
        echo "<td>".$row['supplier_display_name']."</td>";
        echo "<td>".$row['purchase_date']."</td>";
        echo "<td><a href='view_purchases.php?delete_id=".$row['purchase_id']."' onclick=\"return confirm('Are you sure?')\">Delete</a></td>";
        echo "</tr>";
    }
    ?>

    <tfoot>
        <tr>
            <td colspan="2">Totals</td>
            <td><?php echo $total_quantity; ?></td>
            <td><?php echo number_format($total_amount,2); ?></td>
            <td colspan="3"></td>
        </tr>
    </tfoot>
</table>

<div class="pagination">
    <?php
    for($i=1;$i<=$total_pages;$i++){
        $active = ($i==$page)?"active":"";
        $url = $_SERVER['PHP_SELF']."?page=$i&from_date=$from_date&to_date=$to_date&supplier_id=$supplier_filter&item_id=$item_filter&search_text=".urlencode($search_text);
        echo "<a class='$active' href='$url'>$i</a>";
    }
    ?>
</div>

<script>
$(document).ready(function(){
    $('.select2').select2({width:'200px'});
});
</script>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
