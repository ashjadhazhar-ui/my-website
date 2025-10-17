<?php
// supplier_report.php
include 'db_connect.php'; // make sure you have your connection file here

// Initialize variables
$supplier_id = '';
$report_date = '';
$purchases = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier_id = $_POST['supplier_id'];
    $report_date = $_POST['report_date'];

    // Build dynamic WHERE clause
    $where = [];
    if(!empty($supplier_id)) {
        $where[] = "p.supplier_id = '$supplier_id'";
    }
    if(!empty($report_date)) {
        $where[] = "p.purchase_date = '$report_date'";
    }

    $where_sql = '';
    if(!empty($where)) {
        $where_sql = "WHERE " . implode(" AND ", $where);
    }

    // Fetch purchases with optional filters
    $query = "
        SELECT 
            p.purchase_id, 
            i.item_name, 
            p.quantity, 
            p.purchase_price, 
            (p.quantity * p.purchase_price) AS total_amount,
            s.supplier_name
        FROM purchases p
        JOIN items i ON p.item_id = i.item_id
        JOIN suppliers s ON p.supplier_id = s.supplier_id
        $where_sql
        ORDER BY p.purchase_id DESC
    ";

    $result = mysqli_query($conn, $query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $purchases[] = $row;
        }
    }
}

// Fetch suppliers for dropdown
$suppliers = mysqli_query($conn, "SELECT supplier_id, supplier_name, type FROM suppliers ORDER BY supplier_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Supplier Purchase Report</title>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f6f8;
            margin: 0;
            padding: 20px;
        }
        h2 {
            text-align: center;
            color: #222;
            margin-bottom: 30px;
        }
        form {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        select, input[type="date"], button {
            padding: 10px 14px;
            font-size: 15px;
            border-radius: 6px;
            border: 1px solid #ccc;
            outline: none;
        }
        button {
            background-color: #0078D7;
            color: white;
            cursor: pointer;
            font-weight: 600;
        }
        button:hover {
            background-color: #005fa3;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: center;
        }
        th {
            background-color: #0078D7;
            color: white;
        }
        tr:hover {
            background-color: #f1f1f1;
        }
        .total {
            font-weight: bold;
            text-align: right;
            padding-right: 30px;
            background: #f9fafc;
        }
        .no-data {
            text-align: center;
            padding: 20px;
            color: #666;
        }
        .report-header {
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<h2>Supplier Purchase Report</h2>

<form method="POST">
    <select name="supplier_id" class="select2">
        <option value="">All Suppliers</option>
        <?php while ($row = mysqli_fetch_assoc($suppliers)): ?>
            <option value="<?= $row['supplier_id']; ?>" <?= ($supplier_id == $row['supplier_id']) ? 'selected' : ''; ?>>
                <?= htmlspecialchars($row['supplier_name']); ?> (<?= $row['type']; ?>)
            </option>
        <?php endwhile; ?>
    </select>

    <input type="date" name="report_date" value="<?= htmlspecialchars($report_date); ?>">

    <button type="submit">Show Report</button>
</form>

<?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
    <?php if (!empty($purchases)): ?>
        <div class="report-header">
            <h3>
                <?php
                if(!empty($supplier_id)) {
                    echo htmlspecialchars($purchases[0]['supplier_name']);
                } else {
                    echo "All Suppliers";
                }
                ?> — Purchases
                <?php if(!empty($report_date)) echo "on " . htmlspecialchars($report_date); ?>
            </h3>
        </div>

        <table>
            <tr>
                <th>Purchase ID</th>
                <th>Item Name</th>
                <th>Quantity</th>
                <th>Purchase Price (Rs.)</th>
                <th>Total Amount (Rs.)</th>
            </tr>
            <?php
            $grand_total = 0;
            foreach ($purchases as $purchase):
                $grand_total += $purchase['total_amount'];
            ?>
                <tr>
                    <td><?= $purchase['purchase_id']; ?></td>
                    <td><?= htmlspecialchars($purchase['item_name']); ?></td>
                    <td><?= $purchase['quantity']; ?></td>
                    <td><?= number_format($purchase['purchase_price'], 2); ?></td>
                    <td><?= number_format($purchase['total_amount'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="4" class="total">Grand Total</td>
                <td><strong><?= number_format($grand_total, 2); ?></strong></td>
            </tr>
        </table>
    <?php else: ?>
        <div class="no-data">No purchases found for the selected filters.</div>
    <?php endif; ?>
<?php endif; ?>

<script>
    $(document).ready(function() {
        $('.select2').select2({ width: '200px' });
    });
</script>

</body>
</html>
