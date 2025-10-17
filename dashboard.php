
<?php
// dashboard.php
include "db_connect.php";

// --- Fetch totals ---
$total_original_stock = $conn->query("SELECT SUM(stock_quantity) as total FROM items")->fetch_assoc()['total'] ?? 0;
$total_remade_stock = $conn->query("SELECT SUM(quantity) as total FROM remade_stock")->fetch_assoc()['total'] ?? 0;
// Fetch total expenses
$total_expenses_result = $conn->query("SELECT SUM(amount) AS total_expenses FROM expenses");
$total_expenses = $total_expenses_result->fetch_assoc()['total_expenses'] ?? 0;
// Count of zero stock items
$zero_stock_count = $conn->query("SELECT COUNT(*) as total FROM items WHERE stock_quantity=0")->fetch_assoc()['total'] ?? 0;

$total_original_sales = $conn->query("SELECT SUM(quantity * selling_price) as total FROM sales")->fetch_assoc()['total'] ?? 0;
$total_remade_sales = $conn->query("SELECT SUM(quantity * selling_price) as total FROM remade_sales")->fetch_assoc()['total'] ?? 0;

$total_income = $total_original_sales + $total_remade_sales;

$total_purchases = $conn->query("SELECT SUM(quantity * purchase_price) as total FROM purchases")->fetch_assoc()['total'] ?? 0;
$closing_stock_value = $conn->query("SELECT SUM(stock_quantity * purchase_price) as total FROM items")->fetch_assoc()['total'] ?? 0;

// --- Profits ---
$trading_profit = $total_income - $total_purchases;
$real_profit = $trading_profit - $total_expenses;

// Get current year and month
$current_year = date('Y');
$current_month = date('m');

// 🧾 Total original sales (this month)
$moriginal_sales_query = "
    SELECT SUM(s.quantity * s.selling_price) AS total
    FROM sales s
    WHERE YEAR(s.sale_date) = $current_year AND MONTH(s.sale_date) = $current_month
";
$mtotal_original_sales = $conn->query($moriginal_sales_query)->fetch_assoc()['total'] ?? 0;

// 🧾 Total remade sales (this month)
$mremade_sales_query = "
    SELECT SUM(r.quantity * r.selling_price) AS total
    FROM remade_sales r
    WHERE YEAR(r.sale_date) = $current_year AND MONTH(r.sale_date) = $current_month
";
$mtotal_remade_sales = $conn->query($mremade_sales_query)->fetch_assoc()['total'] ?? 0;

$mtotal_sales = $mtotal_original_sales + $mtotal_remade_sales;

// 🏷️ Total purchases (this month)
$mpurchases_query = "
    SELECT SUM(p.purchase_price * p.quantity) AS total
    FROM purchases p
    WHERE YEAR(p.purchase_date) = $current_year AND MONTH(p.purchase_date) = $current_month
";
$mtotal_purchases = $conn->query($mpurchases_query)->fetch_assoc()['total'] ?? 0;

// 💸 Total expenses (this month)
$mexpenses_query = "
    SELECT SUM(e.amount) AS total
    FROM expenses e
    WHERE YEAR(e.expense_date) = $current_year AND MONTH(e.expense_date) = $current_month
";
$mtotal_expenses = $conn->query($mexpenses_query)->fetch_assoc()['total'] ?? 0;

// ⚖️ Trading profit (this month)
$mtrading_profit = $mtotal_sales - $mtotal_purchases;

// 🧾 Net profit (this month)
$mnet_profit = $mtrading_profit - $mtotal_expenses;

// --- Profit per day for graph ---
$profit_data_result = $conn->query("
    SELECT sale_date, SUM(profit) AS total_profit FROM (
        SELECT s.sale_date AS sale_date, (s.selling_price - i.purchase_price) * s.quantity AS profit
        FROM sales s
        JOIN items i ON s.item_id = i.item_id
        UNION ALL
        SELECT r.sale_date AS sale_date, (r.selling_price - i.purchase_price) * r.quantity AS profit
        FROM remade_sales r
        JOIN items i ON r.item_id = i.item_id
    ) combined
    GROUP BY sale_date
    ORDER BY sale_date
");

$dates = [];
$profits = [];
while ($row = $profit_data_result->fetch_assoc()) {
    $dates[] = $row['sale_date'];
    $profits[] = $row['total_profit'];
}

// --- Stock tables ---
$original_stock_result = $conn->query("SELECT * FROM items");
$remade_stock_result = $conn->query("SELECT rs.quantity, i.item_name FROM remade_stock rs JOIN items i ON rs.item_id=i.item_id");

// --- Profit per item ---
$profit_per_item_result = $conn->query("
    SELECT item_id, item_name,
        SUM(CASE WHEN type='original' THEN profit ELSE 0 END) AS original_profit,
        SUM(CASE WHEN type='remade' THEN profit ELSE 0 END) AS remade_profit,
        SUM(profit) AS total_profit
    FROM (
        SELECT s.item_id, i.item_name, (s.selling_price - i.purchase_price) * s.quantity AS profit, 'original' AS type
        FROM sales s
        JOIN items i ON s.item_id = i.item_id
        UNION ALL
        SELECT r.item_id, i.item_name, (r.selling_price - i.purchase_price) * r.quantity AS profit, 'remade' AS type
        FROM remade_sales r
        JOIN items i ON r.item_id = i.item_id
    ) combined
    GROUP BY item_id, item_name
    ORDER BY item_name
");

// --- Stock by category for pie chart ---
$stock_category_result = $conn->query("SELECT category, SUM(stock_quantity) as total_stock FROM items GROUP BY category");
$categories = [];
$category_stock = [];
while($row = $stock_category_result->fetch_assoc()){
    $categories[] = $row['category'] ?: 'Uncategorized';
    $category_stock[] = (int)$row['total_stock'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Business Dashboard</title>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* --- Global --- */
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#f5f7fa; color:#333; margin:0; padding:0; }
        h2 { text-align:center; margin:28px 0; color:#222; }

        /* --- Cards --- */
        .highlight-cards, .summary { display:flex; gap:20px; justify-content:center; flex-wrap:wrap; max-width:1200px; margin:20px auto;  }
        .highlight-card, .card { background:#fff; padding:20px 26px; border-radius:14px; box-shadow:0 8px 20px rgba(0,0,0,0.05); text-align:center; min-width:220px;transition: all 0.15s; }
        .highlight-card h3, .card h3 { margin:0 0 8px; font-size:16px; color:#444; }
        .highlight-card p, .card p { font-size:18px; margin:0; font-weight:700; }

        .trading-profit { border-left:6px solid #4caf50; transition: all 0.15s;}
        .real-profit { border-left:6px solid #2196f3;transition: all 0.15s; }
        .zero-stock-card { border-left:6px solid #ef4444; color:#ef4444;transition: all 0.15s; }
        .zero-stock-card:hover { transform: translateY(-8px);  /* Lift up */
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);  /* Stronger shadow */}
     .trading-profit:hover { transform: translateY(-8px);  /* Lift up */
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);}
         .real-profit:hover{ transform: translateY(-8px);  /* Lift up */
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);}
        .card:hover {
    transform: translateY(-8px);  /* Lift up */
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);  /* Stronger shadow */}

        /* --- Charts --- */
        .chart-container { width:90%; max-width:980px; margin:24px auto; background:#fff; padding:18px; border-radius:12px; box-shadow:0 8px 20px rgba(0,0,0,0.04); }

        /* --- Menus --- */
        .menu, .menu2 { text-align:center; margin:22px 0; }
        .menu a, .menu2 a { display:inline-block; margin:6px 8px; padding:10px 16px; border-radius:8px; background:#2196f3; color:#fff; text-decoration:none; transition:transform .15s; }
        .menu2 a { background:#fd7e14; color:#000; }
        .menu a:hover, .menu2 a:hover { transform:translateY(-3px); }

        /* --- Tables --- */
        .tables { width:90%; max-width:1200px; margin:30px auto; display:flex; flex-direction:column; gap:28px; }
        table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; box-shadow:0 6px 18px rgba(0,0,0,0.04); }
        table caption { text-align:left; font-weight:700; padding:12px 16px; }
        thead th { background:#f1f3f6; padding:12px; text-align:center; font-weight:700; }
        tbody td { padding:12px; text-align:center; border-top:1px solid #eee; }
        tr:nth-child(even) td { background:#fafafa; }
        .negative-profit { color:#e53935; font-weight:700; }
        .zero-stock { color:#ef4444; font-weight:700; }

        /* --- Search inputs for tables --- */
        .table-controls { display:flex; gap:12px; justify-content:flex-end; padding:8px 12px; align-items:center; }
        .table-controls input[type="text"] { padding:6px 8px; border-radius:6px; border:1px solid #ccc; }

        /* --- Responsive --- */
        @media(max-width:900px){
            .summary, .highlight-cards { flex-direction:column; align-items:center; }
            .card, .highlight-card { width:85%; }
            .table-controls { justify-content:center; flex-wrap:wrap; }
        }
    </style>
</head>
<body>

<h2>Business Dashboard</h2>

<!-- Highlight Cards -->
<div class="highlight-cards">
    <div class="highlight-card trading-profit">
        <h3>Trading Profit</h3>
        <p>Rs. <?php echo number_format($trading_profit,2); ?></p>
    </div>

    <div class="highlight-card real-profit">
        <h3>Net Profit</h3>
        <p>Rs. <?php echo number_format($real_profit,2); ?></p>
    </div>

    <!-- EXPENSES CARD -->
<div class="highlight-card zero-stock-card" onclick="window.location.href='expenses.php'">
    <h3>Total Expenses</h3>
    <p>Rs. <?php echo number_format($total_expenses, 2); ?></p>
</div>


    <div class="highlight-card zero-stock-card">
        <h3>Out of Stock Items</h3>
        <p><?php echo (int)$zero_stock_count; ?></p>
    </div>
</div>

<!-- Summary Cards -->
<div class="summary">
    <div class="card"><h3>Total Original Stock</h3><p><?php echo number_format($total_original_stock ?: 0); ?></p></div>
    <div class="card"><h3>Total Remade Stock</h3><p><?php echo number_format($total_remade_stock ?: 0); ?></p></div>
    <div class="card"><h3>Total Original Sales</h3><p>Rs. <?php echo number_format($total_original_sales ?: 0,2); ?></p></div>
    <div class="card"><h3>Total Remade Sales</h3><p>Rs. <?php echo number_format($total_remade_sales ?: 0,2); ?></p></div>
    <div class="card"><h3>Total Purchases</h3><p>Rs. <?php echo number_format($total_purchases ?: 0,2); ?></p></div>
    <div class="card"><h3>Closing Stock Value</h3><p>Rs. <?php echo number_format($closing_stock_value ?: 0,2); ?></p></div>
    <div class="card" onclick="window.open('monthly_report.php', '_blank')"><h3>Net Profit (<?php echo date('F Y'); ?>)</h3><p>Rs. <?php echo number_format($mnet_profit, 2); ?></p>
</div>
</div>

<!-- Charts -->
<div class="chart-container">
    <canvas id="profitChart" style="max-height:300px;"></canvas>
</div>
<!--
<div class="chart-container">
    <canvas id="stockPieChart" style="max-height:300px;"></canvas>
</div>
-->
<!-- Menus -->
<div class="menu">
    <a href="add_sales.php" target="_blank">Billing</a>
    <a href="add_customer_return.php" target="_blank">Customer Returns</a>
    <a href="remade_items_received.php" target="_blank">Receive Remade Items</a>
    <a href="remade_sales.php" target="_blank">Remade Sales</a>
    <a href="give_replacement.php" target="_blank">Give Replacement</a>
    <a href="add_supplier.php" target="_blank">Add Suppliers</a>
    <a href="supplier_report.php" target="_blank">View Supplier Report</a>
    <a href="view_customer_sales.php" target="_blank">View Customer Report
</a>

</div>

<div class="menu2">
    <a href="view_items.php" target="_blank">Add/View Items</a>
    <a href="view_purchases.php" target="_blank">Add/View Purchases</a>
    <a href="view_sales.php" target="_blank">View Original Sales</a>
    <a href="view_cutomer_returns.php" target="_blank">View Returns</a>
    <a href="view_remade_items.php" target="_blank">Received Repaired Items</a>
    <a href="view_remade_sales.php" target="_blank">View Remade Sales</a>
    <a href="view_suppliers.php" target="_blank">View Suppliers</a>
    <a href="repaired_item_stock.php" target="_blank">Repaired Item Stock</a>
</div>

<!-- Tables -->
<div class="tables">

    <!-- Profit per Item -->
    <div>
        <div class="table-controls">
            <label>Search Profit Table:</label>
            <input type="text" id="profit-search" placeholder="Item name...">
        </div>
        <table id="profit-table">
            <caption>PROFIT PER ITEM</caption>
            <thead>
                <tr><th>Item Name</th><th>Original Profit (Rs)</th><th>Remade Profit (Rs)</th><th>Total Profit (Rs)</th></tr>
            </thead>
            <tbody>
            <?php
            if($profit_per_item_result->num_rows > 0){
                while($r = $profit_per_item_result->fetch_assoc()){
                    $o_class = ($r['original_profit'] < 0) ? 'negative-profit' : '';
                    $re_class = ($r['remade_profit'] < 0) ? 'negative-profit' : '';
                    $t_class = ($r['total_profit'] < 0) ? 'negative-profit' : '';
                    echo "<tr>";
                    echo "<td>".htmlspecialchars($r['item_name'])."</td>";
                    echo "<td class='{$o_class}'>".number_format($r['original_profit'],2)."</td>";
                    echo "<td class='{$re_class}'>".number_format($r['remade_profit'],2)."</td>";
                    echo "<td class='{$t_class}'>".number_format($r['total_profit'],2)."</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='4'>No profit data available</td></tr>";
            }
            ?>
            </tbody>
        </table>
    </div>

    <!-- Remade Stock -->
    <div>
        <div class="table-controls">
            <label>Search Remade Stock:</label>
            <input type="text" id="remade-search" placeholder="Item name...">
        </div>
        <table id="remade-table">
            <caption>REMADE STOCK</caption>
            <thead>
                <tr><th>Item Name</th><th>Quantity</th></tr>
            </thead>
            <tbody>
            <?php
            if($remade_stock_result->num_rows > 0){
                while($r = $remade_stock_result->fetch_assoc()){
                    $q = (int)$r['quantity'];
                    $q_class = ($q <= 0) ? 'zero-stock' : '';
                    echo "<tr>";
                    echo "<td>".htmlspecialchars($r['item_name'])."</td>";
                    echo "<td class='{$q_class}'>".$q."</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='2'>No remade stock</td></tr>";
            }
            ?>
            </tbody>
        </table>
    </div>

    <!-- Original Stock -->
    <div>
        <div class="table-controls">
            <label>Search Original Stock:</label>
            <input type="text" id="stock-search" placeholder="Item name or category...">
        </div>
        <table id="stock-table">
            <caption>ORIGINAL STOCK</caption>
            <thead>
                <tr><th>Item Name</th><th>Category</th><th>Purchase Price</th><th>Selling Price</th><th>Stock Quantity</th></tr>
            </thead>
            <tbody>
            <?php
            if($original_stock_result->num_rows > 0){
                while($r = $original_stock_result->fetch_assoc()){
                    $stock_q = (int)$r['stock_quantity'];
                    $stock_class = ($stock_q <= 0) ? 'zero-stock' : '';
                    // highlight if selling price < purchase price (loss situation)
                    $loss_class = ($r['selling_price'] < $r['purchase_price']) ? 'negative-profit' : '';
                    echo "<tr>";
                    echo "<td>".htmlspecialchars($r['item_name'])."</td>";
                    echo "<td>".htmlspecialchars($r['category'])."</td>";
                    echo "<td>".number_format($r['purchase_price'],2)."</td>";
                    echo "<td class='{$loss_class}'>".number_format($r['selling_price'],2)."</td>";
                    echo "<td class='{$stock_class}'>".$stock_q."</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='5'>No items in stock</td></tr>";
            }
            ?>
            </tbody>
        </table>
    </div>

</div><!-- .tables -->

<!-- Client-side JS for charts and table search -->
<script>
    // Chart: Daily Profit
    (function(){
        const ctx = document.getElementById('profitChart').getContext('2d');
        const dates = <?php echo json_encode($dates); ?>;
        const profits = <?php echo json_encode($profits); ?>;
        const colors = profits.map(p => p >= 0 ? 'rgba(76,175,80,0.6)' : 'rgba(229,57,53,0.6)');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: dates,
                datasets: [{ label: 'Daily Profit (Rs)', data: profits, backgroundColor: colors, borderColor: colors, borderWidth: 1 }]
            },
            options: { scales: { y: { beginAtZero: true } }, plugins: { legend: { display:false } } }
        });
    })();


    // Simple client-side table search/filter helper
    function setupTableFilter(inputId, tableId, comparator){
        const input = document.getElementById(inputId);
        const table = document.getElementById(tableId);
        if(!input || !table) return;
        input.addEventListener('input', function(){
            const q = this.value.trim().toLowerCase();
            const rows = table.getElementsByTagName('tbody')[0].rows;
            for(let r of rows){
                const text = r.innerText.toLowerCase();
                r.style.display = text.indexOf(q) !== -1 ? '' : 'none';
            }
        });
    }

    setupTableFilter('profit-search','profit-table');
    setupTableFilter('remade-search','remade-table');
    setupTableFilter('stock-search','stock-table');
</script>
</body>
</html>
