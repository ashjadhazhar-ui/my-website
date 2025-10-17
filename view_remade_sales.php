<?php
include "db_connect.php";

// Pagination setup
$limit = 50;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter variables
$item_name = isset($_GET['item_name']) ? trim($_GET['item_name']) : '';
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
$min_price = isset($_GET['min_price']) ? $_GET['min_price'] : '';
$max_price = isset($_GET['max_price']) ? $_GET['max_price'] : '';

// Base query
$query = "
    SELECT rs.remade_sale_id, i.item_name, rs.quantity, rs.selling_price, 
           (rs.quantity * rs.selling_price) AS total, rs.sale_date
    FROM remade_sales rs
    JOIN items i ON rs.item_id = i.item_id
    WHERE 1
";

// Apply filters
if ($item_name !== '') {
    $query .= " AND i.item_name LIKE '%" . $conn->real_escape_string($item_name) . "%'";
}
if ($from_date !== '') {
    $query .= " AND rs.sale_date >= '" . $conn->real_escape_string($from_date) . "'";
}
if ($to_date !== '') {
    $query .= " AND rs.sale_date <= '" . $conn->real_escape_string($to_date) . "'";
}
if ($min_price !== '') {
    $query .= " AND rs.selling_price >= " . (float)$min_price;
}
if ($max_price !== '') {
    $query .= " AND rs.selling_price <= " . (float)$max_price;
}

// Count total records
$count_query = str_replace("SELECT rs.remade_sale_id, i.item_name, rs.quantity, rs.selling_price, (rs.quantity * rs.selling_price) AS total, rs.sale_date", "SELECT COUNT(*) AS total_records", $query);
$count_result = $conn->query($count_query);
$total_records = $count_result->fetch_assoc()['total_records'] ?? 0;
$total_pages = ceil($total_records / $limit);

// Apply order and pagination
$query .= " ORDER BY rs.sale_date DESC LIMIT $limit OFFSET $offset";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Remade Sales</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f9fafb;
            margin: 0;
            padding: 40px;
            color: #414141;
        }

        h2 {
            text-align: center;
            color: #1f2937;
            margin-bottom: 30px;
        }

        form.filter-form {
            background-color: #fff;
            width: 90%;
            margin: 0 auto 25px;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
        }

        form.filter-form input, 
        form.filter-form select {
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 14px;
        }

        form.filter-form label {
            font-weight: 500;
            margin-right: 5px;
        }

        form.filter-form button {
            background-color: #3b82f6;
            color: #fff;
            border: none;
            padding: 8px 14px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: 0.2s;
        }

        form.filter-form button:hover {
            background-color: #2563eb;
        }

        table {
            width: 90%;
            margin: 0 auto;
            border-collapse: collapse;
            background-color: #ffffff;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            border-radius: 10px;
            overflow: hidden;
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

        tr:hover {
            background-color: #f1f5f9;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .pagination {
            width: 90%;
            margin: 20px auto;
            text-align: center;
        }

        .pagination a {
            display: inline-block;
            padding: 8px 14px;
            margin: 2px;
            border-radius: 6px;
            border: 1px solid #d1d5db;
            color: #1f2937;
            text-decoration: none;
            font-weight: 500;
        }

        .pagination a.active {
            background-color: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .pagination a:hover {
            background-color: #e5e7eb;
        }

        @media (max-width: 768px) {
            form.filter-form {
                flex-direction: column;
                align-items: stretch;
            }

            table {
                width: 100%;
                font-size: 14px;
            }

            th, td {
                padding: 10px;
            }
        }
        body {
            font-family: Arial, sans-serif;
            padding: 15px;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 15px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: center;
        }
        th {
            background-color: #f2f2f2;
        }
        .filter-box {
            margin-bottom: 15px;
            background: #f8f8f8;
            padding: 10px;
            border-radius: 8px;
        }
        .filter-box input {
            padding: 6px;
            margin-right: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        .filter-box button {
            padding: 6px 12px;
            background-color: #007BFF;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .filter-box button:hover {
            background-color: #0056b3;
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

<h2>All Remade Sales</h2>

<div class="filter-box">
    <form method="GET" action="">
        <input type="text" name="item_name" placeholder="Search by Item Name" value="<?php echo htmlspecialchars($item_name); ?>">
        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>">
        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
        <input type="number" name="min_price" placeholder="Min Price" value="<?php echo htmlspecialchars($min_price); ?>">
        <input type="number" name="max_price" placeholder="Max Price" value="<?php echo htmlspecialchars($max_price); ?>">
        <button type="submit">Filter</button>
        <a href="all_remade_sales.php" style="padding:6px 12px;background:#6c757d;color:white;text-decoration:none;border-radius:4px;">Reset</a>
    </form>
</div>

<table>
    <tr>
        <th>Sale ID</th>
        <th>Item Name</th>
        <th>Quantity</th>
        <th>Selling Price</th>
        <th>Total</th>
        <th>Sale Date</th>
    </tr>
    <?php
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td>{$row['remade_sale_id']}</td>
                    <td>{$row['item_name']}</td>
                    <td>{$row['quantity']}</td>
                    <td>{$row['selling_price']}</td>
                    <td>{$row['total']}</td>
                    <td>{$row['sale_date']}</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='6'>No remade sales recorded yet.</td></tr>";
    }
    ?>
</table>

<div class="pagination">
    <?php
    if ($total_pages > 1) {
        for ($i = 1; $i <= $total_pages; $i++) {
            $active = ($i == $page) ? "active" : "";
            echo "<a class='$active' href='?page=$i&item_name=$item_name&from_date=$from_date&to_date=$to_date&min_price=$min_price&max_price=$max_price'>$i</a>";
        }
    }
    ?>
</div>

</body>
</html>
