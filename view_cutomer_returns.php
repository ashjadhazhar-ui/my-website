<?php
include "db_connect.php";

// Handle filters
$where = "WHERE 1=1";

if (!empty($_GET['item_name'])) {
    $item_name = $conn->real_escape_string($_GET['item_name']);
    $where .= " AND i.item_name LIKE '%$item_name%'";
}

if (!empty($_GET['customer_name'])) {
    $customer_name = $conn->real_escape_string($_GET['customer_name']);
    $where .= " AND cr.customer_name LIKE '%$customer_name%'";
}

if (isset($_GET['replacement_given']) && $_GET['replacement_given'] !== '') {
    $replacement = $_GET['replacement_given'] == '1' ? 1 : 0;
    $where .= " AND cr.replacement_given = $replacement";
}

if (!empty($_GET['start_date']) && !empty($_GET['end_date'])) {
    $start = $_GET['start_date'];
    $end = $_GET['end_date'];
    $where .= " AND cr.return_date BETWEEN '$start' AND '$end'";
}

// Pagination setup
$limit = 50; // results per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Get total count
$total_query = $conn->query("SELECT COUNT(*) AS total 
                             FROM customer_returns cr
                             JOIN items i ON cr.item_id = i.item_id
                             $where");
$total = $total_query->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Fetch paginated data
$result = $conn->query("
    SELECT cr.*, i.item_name 
    FROM customer_returns cr
    JOIN items i ON cr.item_id = i.item_id
    $where
    ORDER BY cr.return_date DESC
    LIMIT $limit OFFSET $offset
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Customer Returns</title>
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
    </style>
</head>
<body>
    <h2>All Customer Returns</h2>

    <!-- Filter Form -->
    <form method="get" class="filter-form">
        <div>
            <label>Item:</label>
            <input type="text" name="item_name" value="<?php echo isset($_GET['item_name']) ? htmlspecialchars($_GET['item_name']) : ''; ?>" placeholder="Search item">
        </div>
        <div>
            <label>Customer:</label>
            <input type="text" name="customer_name" value="<?php echo isset($_GET['customer_name']) ? htmlspecialchars($_GET['customer_name']) : ''; ?>" placeholder="Customer name">
        </div>
        <div>
            <label>Replacement:</label>
            <select name="replacement_given">
                <option value="">All</option>
                <option value="1" <?php if(isset($_GET['replacement_given']) && $_GET['replacement_given']=='1') echo 'selected'; ?>>Yes</option>
                <option value="0" <?php if(isset($_GET['replacement_given']) && $_GET['replacement_given']=='0') echo 'selected'; ?>>No</option>
            </select>
        </div>
        <div>
            <label>Date From:</label>
            <input type="date" name="start_date" value="<?php echo isset($_GET['start_date']) ? $_GET['start_date'] : ''; ?>">
        </div>
        <div>
            <label>To:</label>
            <input type="date" name="end_date" value="<?php echo isset($_GET['end_date']) ? $_GET['end_date'] : ''; ?>">
        </div>
        <div>
            <button type="submit">Filter</button>
        </div>
        <div>
            <button type="button" onclick="window.location='customer_returns_view.php'">Reset</button>
        </div>
    </form>

    <!-- Data Table -->
    <table>
        <tr>
            <th>Item</th>
            <th>Quantity</th>
            <th>Customer Name</th>
            <th>Return Date</th>
            <th>Replacement Given</th>
        </tr>
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                    <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['return_date']); ?></td>
                    <td><?php echo $row['replacement_given'] ? "Yes" : "No"; ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="5" style="text-align:center;">No results found</td></tr>
        <?php endif; ?>
    </table>

    <!-- Pagination -->
    <div class="pagination">
        <?php for($i=1; $i<=$total_pages; $i++): ?>
            <a class="<?php if($i==$page) echo 'active'; ?>" href="?<?php 
                $query = $_GET;
                $query['page'] = $i;
                echo http_build_query($query);
            ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
    </div>
</body>
</html>
