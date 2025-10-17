<?php
include "db_connect.php"; // Connect to database

$limit = 50; // Number of rows per page
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Delete sale if delete_id is set
if(isset($_GET['delete_id'])){
    $id = $_GET['delete_id'];

    // Restore stock
    $row = $conn->query("SELECT * FROM sales WHERE sale_id=$id")->fetch_assoc();
    $conn->query("UPDATE items SET stock_quantity = stock_quantity + ".$row['quantity']." WHERE item_id=".$row['item_id']);

    $conn->query("DELETE FROM sales WHERE sale_id=$id");
    header("Location: view_sales.php");
    exit;
}

// --- Prepare filters ---
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
$customer_filter = isset($_GET['customer_name']) ? $_GET['customer_name'] : '';
$item_filter = isset($_GET['item_id']) ? $_GET['item_id'] : '';
$search_text = isset($_GET['search_text']) ? $_GET['search_text'] : '';

// --- SQL query with filters ---
$where = "WHERE 1";
if($from_date != '') $where .= " AND sale_date >= '$from_date'";
if($to_date != '') $where .= " AND sale_date <= '$to_date'";
if($customer_filter != '') $where .= " AND customer_name = '$customer_filter'";
if($item_filter != '') $where .= " AND sales.item_id = $item_filter";
if($search_text != '') $where .= " AND (sale_id LIKE '%$search_text%' OR customer_name LIKE '%$search_text%' OR item_name LIKE '%$search_text%')";

// Total rows for pagination
$total_rows_result = $conn->query("SELECT COUNT(*) AS total FROM sales JOIN items ON sales.item_id = items.item_id $where");
$total_rows = $total_rows_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Fetch rows for current page
$sql = "SELECT sales.*, items.item_name FROM sales 
        JOIN items ON sales.item_id = items.item_id 
        $where
        ORDER BY sale_date DESC
        LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);

// --- Get unique customers for dropdown ---
$customers_result = $conn->query("SELECT DISTINCT customer_name FROM sales ORDER BY customer_name ASC");

// --- Get all items for dropdown ---
$items_result = $conn->query("SELECT * FROM items ORDER BY item_name ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Sales</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9f9f9; color: #333; margin: 30px; }
        h2 { color: #444; font-weight: 600; margin-bottom: 20px; }
        a.add-sale-btn { display: inline-block; background-color: #4CAF50; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: 600; transition: background-color 0.3s; margin-bottom: 20px; }
        a.add-sale-btn:hover { background-color: #45a049; }
        table { width: 100%; border-collapse: collapse; background-color: #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.1); border-radius: 8px; overflow: hidden; }
        th, td { padding: 12px 15px; text-align: left; }
        th { background-color: #f0f0f0; font-weight: 600; color: #555; }
        tr { border-bottom: 1px solid #e0e0e0; transition: background-color 0.3s; }
        tr:hover { background-color: #f1f8ff; }
        td a { color: #d9534f; text-decoration: none; font-weight: 600; }
        td a:hover { text-decoration: underline; }
        form.filters { margin-bottom: 20px; display: flex; flex-wrap: wrap; gap: 10px; }
        form.filters input, form.filters select { padding: 6px 10px; border-radius: 5px; border: 1px solid #ccc; }
        form.filters input[type="submit"] { background-color: #2196f3; color: #fff; border: none; cursor: pointer; }
        form.filters input[type="submit"]:hover { background-color: #1976d2; }
        tfoot tr { background-color: #f0f0f0; font-weight: 600; }
        .pagination { margin-top: 15px; text-align: center; }
        .pagination a { margin: 0 5px; padding: 6px 12px; background: #2196f3; color: white; text-decoration: none; border-radius: 4px; }
        .pagination a.active { background: #1976d2; font-weight: bold; }
        .pagination a:hover { background: #1976d2; }
    </style>
</head>
<body>
    <h2>All Sales</h2>
    <a href="add_sales.php" class="add-sale-btn">Add New Sale</a>

    <!-- Filter Form -->
    <form method="get" class="filters">
        From: <input type="date" name="from_date" value="<?php echo $from_date; ?>">
        To: <input type="date" name="to_date" value="<?php echo $to_date; ?>">

        Customer:
        <select name="customer_name">
            <option value="">All</option>
            <?php while($c = $customers_result->fetch_assoc()) {
                $selected = ($c['customer_name'] == $customer_filter) ? "selected" : "";
                echo "<option value='".$c['customer_name']."' $selected>".$c['customer_name']."</option>";
            } ?>
        </select>

        Item:
        <select name="item_id">
            <option value="">All</option>
            <?php
            $items_result = $conn->query("SELECT * FROM items ORDER BY item_name ASC");
            while($i = $items_result->fetch_assoc()) {
                $selected = ($i['item_id'] == $item_filter) ? "selected" : "";
                echo "<option value='".$i['item_id']."' $selected>".$i['item_name']."</option>";
            }
            ?>
        </select>

        Search: <input type="text" name="search_text" placeholder="Sale ID, Customer, Item" value="<?php echo $search_text; ?>">
        <input type="submit" value="Filter">
    </form>

    <table>
        <tr>
            <th>Sale ID</th>
            <th>Customer</th>
            <th>Item</th>
            <th>Quantity</th>
            <th>Selling Price</th>
            <th>Sale Date</th>
            <th>Subtotal</th>
            <th>Actions</th>
        </tr>

        <?php
        $total_quantity = 0;
        $total_revenue = 0;
        while($row = $result->fetch_assoc()){
            $subtotal = $row['quantity'] * $row['selling_price'];
            $total_quantity += $row['quantity'];
            $total_revenue += $subtotal;

            echo "<tr>";
            echo "<td>".$row['sale_id']."</td>";
            echo "<td>".$row['customer_name']."</td>";
            echo "<td>".$row['item_name']."</td>";
            echo "<td>".$row['quantity']."</td>";
            echo "<td>".$row['selling_price']."</td>";
            echo "<td>".$row['sale_date']."</td>";
            echo "<td>".$subtotal."</td>";
            echo "<td>
                    <a href='view_sales.php?delete_id=".$row['sale_id']."' onclick=\"return confirm('Are you sure?')\">Delete</a>
                  </td>";
            echo "</tr>";
        }
        ?>

        <!-- Totals Row -->
        <tfoot>
            <tr>
                <td colspan="3">Totals</td>
                <td><?php echo $total_quantity; ?></td>
                <td></td>
                <td></td>
                <td><?php echo number_format($total_revenue, 2); ?></td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <!-- Pagination -->
    <div class="pagination">
        <?php
        for($p=1; $p<=$total_pages; $p++){
            $active = ($p == $page) ? "active" : "";
            // Preserve current filters in page links
            $link = "?page=$p&from_date=$from_date&to_date=$to_date&customer_name=$customer_filter&item_id=$item_filter&search_text=$search_text";
            echo "<a href='$link' class='$active'>$p</a>";
        }
        ?>
    </div>

</body>
</html>
