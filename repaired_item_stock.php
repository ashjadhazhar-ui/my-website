<?php
include "db_connect.php";

// Pagination settings
$limit = 10; // Items per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Filters
$search_item = isset($_GET['search_item']) ? $_GET['search_item'] : "";

// Count total records
$count_sql = "SELECT COUNT(*) as total FROM remade_stock rs
              JOIN items i ON rs.item_id = i.item_id
              WHERE i.item_name LIKE '%$search_item%'";
$total_result = $conn->query($count_sql);
$total_rows = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Fetch paginated and filtered data
$sql = "SELECT rs.*, i.item_name 
        FROM remade_stock rs
        JOIN items i ON rs.item_id = i.item_id
        WHERE i.item_name LIKE '%$search_item%'
        ORDER BY i.item_name ASC
        LIMIT $start, $limit";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Repaired/Remade Items Stock</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f9fafb;
            margin: 0;
            padding: 40px;
            color: #333;
        }
        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #1f2937;
        }
        form {
            text-align: center;
            margin-bottom: 20px;
        }
        input[type="text"] {
            padding: 6px 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
            width: 250px;
        }
        input[type="submit"] {
            padding: 7px 15px;
            border-radius: 5px;
            border: none;
            background-color: #3b82f6;
            color: #fff;
            cursor: pointer;
            transition: 0.2s;
        }
        input[type="submit"]:hover {
            background-color: #2563eb;
        }
        table {
            width: 90%;
            margin: 0 auto;
            border-collapse: collapse;
            background-color: #fff;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            border-radius: 10px;
            overflow: hidden;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        th {
            background-color: #f3f4f6;
            color: #111827;
            font-weight: 600;
        }
        tr:hover {
            background-color: #f1f5f9;
        }
        .pagination {
            text-align: center;
            margin-top: 20px;
        }
        .pagination a {
            display: inline-block;
            padding: 6px 12px;
            margin: 0 3px;
            border-radius: 5px;
            background-color: #e5e7eb;
            color: #111827;
            text-decoration: none;
            transition: 0.2s;
        }
        .pagination a:hover, .pagination a.active {
            background-color: #3b82f6;
            color: #fff;
        }
        @media (max-width: 768px) {
            table {
                width: 100%;
                font-size: 14px;
            }
            th, td {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <h2>Repaired / Remade Items Stock</h2>

    <form method="get">
        <input type="text" name="search_item" placeholder="Search Item Name" value="<?php echo htmlspecialchars($search_item); ?>">
        <input type="submit" value="Filter">
    </form>

    <table>
        <tr>
            <th>Item Name</th>
            <th>Quantity</th>
        </tr>
        <?php if($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo $row['item_name']; ?></td>
                    <td><?php echo $row['quantity']; ?></td>
                </tr>
        <?php } } else { ?>
            <tr>
                <td colspan="2" style="text-align:center;">No remade items in stock.</td>
            </tr>
        <?php } ?>
    </table>

    <div class="pagination">
        <?php for($i=1; $i<=$total_pages; $i++) { 
            $active = ($i == $page) ? "active" : "";
            $url = "?page=$i&search_item=".urlencode($search_item);
        ?>
            <a class="<?php echo $active; ?>" href="<?php echo $url; ?>"><?php echo $i; ?></a>
        <?php } ?>
    </div>
</body>
</html>
