<?php
include "db_connect.php";

// Initialize filters
$customer_name = isset($_GET['customer_name']) ? $_GET['customer_name'] : '';
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';

// Fetch all customers (distinct)
$customers = $conn->query("SELECT DISTINCT customer_name FROM sales ORDER BY customer_name ASC");

// Fetch filtered sales
$sales = [];
if (!empty($customer_name)) {
    $query = "
        SELECT s.sale_id, i.item_name, s.quantity, s.selling_price, 
               (s.quantity * s.selling_price) AS total_amount, s.sale_date
        FROM sales s
        JOIN items i ON s.item_id = i.item_id
        WHERE s.customer_name = '$customer_name'
    ";

    if (!empty($from_date) && !empty($to_date)) {
        $query .= " AND s.sale_date BETWEEN '$from_date' AND '$to_date'";
    } elseif (!empty($from_date)) {
        $query .= " AND s.sale_date >= '$from_date'";
    } elseif (!empty($to_date)) {
        $query .= " AND s.sale_date <= '$to_date'";
    }

    $query .= " ORDER BY s.sale_date DESC";
    $sales = $conn->query($query);
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Customer Sales Report</title>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f6f8;
            padding: 20px;
        }
        h2 {
            text-align: center;
            color: #222;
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
    </style>
</head>
<body>

<h2>Customer Sales Report</h2>

<form method="GET">
    <select name="customer_name" class="customer-select" >
        <option value="">Select Customer</option>
        <?php while($row = $customers->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($row['customer_name']); ?>" 
                <?= ($customer_name == $row['customer_name']) ? 'selected' : ''; ?>>
                <?= htmlspecialchars($row['customer_name']); ?>
            </option>
        <?php endwhile; ?>
    </select>

    <input type="date" name="from_date" value="<?= $from_date; ?>">
    <input type="date" name="to_date" value="<?= $to_date; ?>">
    <button type="submit">Filter</button>
</form>

<?php if (!empty($customer_name)): ?>
    <h3 style="text-align:center;">Sales History for <?= htmlspecialchars($customer_name); ?></h3>

    <?php if ($sales->num_rows > 0): ?>
        <table>
            <tr>
                <th>Sale ID</th>
                <th>Item Name</th>
                <th>Quantity</th>
                <th>Selling Price (Rs.)</th>
                <th>Total (Rs.)</th>
                <th>Sale Date</th>
            </tr>
            <?php 
            $grand_total = 0;
            while($row = $sales->fetch_assoc()):
                $grand_total += $row['total_amount'];
            ?>
                <tr>
                    <td><?= $row['sale_id']; ?></td>
                    <td><?= htmlspecialchars($row['item_name']); ?></td>
                    <td><?= $row['quantity']; ?></td>
                    <td><?= number_format($row['selling_price'], 2); ?></td>
                    <td><?= number_format($row['total_amount'], 2); ?></td>
                    <td><?= $row['sale_date']; ?></td>
                </tr>
            <?php endwhile; ?>
            <tr>
                <td colspan="4" class="total">Grand Total</td>
                <td colspan="2"><strong><?= number_format($grand_total, 2); ?></strong></td>
            </tr>
        </table>
    <?php else: ?>
        <div class="no-data">No sales found for this customer in the selected period.</div>
    <?php endif; ?>
<?php endif; ?>

<script>
$(document).ready(function() {
    $('.customer-select').select2({
        placeholder: "Search or select a customer",
        width: '250px'
    });
});
</script>

</body>
</html>
