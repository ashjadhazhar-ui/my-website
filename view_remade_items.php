<?php
include "db_connect.php";

// Pagination setup
$limit = 50;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter variables
$item_name = isset($_GET['item_name']) ? trim($_GET['item_name']) : '';
$supplier_name = isset($_GET['supplier_name']) ? trim($_GET['supplier_name']) : '';
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';

// Base query
$query = "
    SELECT r.*, i.item_name 
    FROM remade_items_received r
    JOIN items i ON r.item_id = i.item_id
    WHERE 1
";

// Apply filters
if ($item_name !== '') {
    $query .= " AND i.item_name LIKE '%" . $conn->real_escape_string($item_name) . "%'";
}
if ($supplier_name !== '') {
    $query .= " AND r.supplier_name LIKE '%" . $conn->real_escape_string($supplier_name) . "%'";
}
if ($from_date !== '') {
    $query .= " AND r.date_received >= '" . $conn->real_escape_string($from_date) . "'";
}
if ($to_date !== '') {
    $query .= " AND r.date_received <= '" . $conn->real_escape_string($to_date) . "'";
}

// Count total records
$count_query = str_replace("SELECT r.*, i.item_name", "SELECT COUNT(*) AS total_records", $query);
$count_result = $conn->query($count_query);
$total_records = $count_result->fetch_assoc()['total_records'] ?? 0;
$total_pages = ceil($total_records / $limit);

// Apply order and pagination
$query .= " ORDER BY r.date_received DESC LIMIT $limit OFFSET $offset";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Remade Items Received</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f9f9f9;
            color: #333;
            padding: 30px;
        }
        h2 {
            text-align: center;
            color: #444;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .filter-box {
            background: #f8f8f8;
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        .filter-box input {
            padding: 6px 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        .filter-box button {
            padding: 6px 12px;
            background-color: #007BFF;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        .filter-box button:hover {
            background-color: #0056b3;
        }
        .filter-box a {
            padding: 6px 12px;
            background: #6c757d;
            color: white;
            border-radius: 6px;
            text-decoration: none;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        th {
            background-color: #f0f0f0;
            font-weight: 600;
            color: #555;
        }
        tr:hover {
            background-color: #f1f8ff;
        }
        .pagination {
            margin-top: 20px;
            text-align: center;
        }
        .pagination a {
            padding: 6px 10px;
            border: 1px solid #ccc;
            margin: 0 3px;
            text-decoration: none;
            color: black;
            border-radius: 4px;
        }
        .pagination a.active {
            background-color: #007BFF;
            color: white;
        }
        .pagination a:hover {
            background-color: #ddd;
        }
    </style>
</head>
<body>

<h2>All Remade Items Received</h2>

<div class="filter-box">
    <form method="GET" action="">
        <input type="text" name="item_name" placeholder="Search by Item Name" value="<?php echo htmlspecialchars($item_name); ?>">
        <input type="text" name="supplier_name" placeholder="Search by Supplier" value="<?php echo htmlspecialchars($supplier_name); ?>">
        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>">
        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
        <button type="submit">Filter</button>
        <a href="all_remade_items.php">Reset</a>
    </form>
</div>

<table>
    <tr>
        <th>Item</th>
        <th>Quantity</th>
        <th>Supplier Name</th>
        <th>Date Received</th>
    </tr>
    <?php
    if($result && $result->num_rows > 0){
        while($row = $result->fetch_assoc()){
            echo "<tr>
                    <td>{$row['item_name']}</td>
                    <td>{$row['quantity']}</td>
                    <td>{$row['supplier_name']}</td>
                    <td>{$row['date_received']}</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='4' style='text-align:center;'>No remade items found.</td></tr>";
    }
    ?>
</table>

<div class="pagination">
    <?php
    if($total_pages > 1){
        for($i=1; $i<=$total_pages; $i++){
            $active = ($i == $page) ? "active" : "";
            echo "<a class='$active' href='?page=$i&item_name=$item_name&supplier_name=$supplier_name&from_date=$from_date&to_date=$to_date'>$i</a>";
        }
    }
    ?>
</div>

</body>
</html>
