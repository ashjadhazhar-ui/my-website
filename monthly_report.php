<?php
// monthly_report.php
// PROFESSIONAL Monthly Report for MMDistributors
// Requires: vendor/autoload.php (dompdf), Chart.js (CDN), Select2 (CDN + jQuery)

// ----------------- bootstrap -----------------
include "db_connect.php"; // expects $conn
require_once __DIR__ . '/vendor/autoload.php'; // composer dompdf
class_alias('Dompdf\Dompdf', 'DompdfClass'); // avoid `use` inside blocks

// ----------------- helpers -----------------
function esc($v){ return htmlspecialchars((string)$v, ENT_QUOTES); }
function money($n){ return number_format((float)$n,2); }

// ----------------- inputs (date range mandatory) -----------------
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$to_date   = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-t');
$from_date_sql = $conn->real_escape_string($from_date);
$to_date_sql   = $conn->real_escape_string($to_date);

// ----------------- Queries for summary -----------------
// 1) Purchases amount in range (sum quantity * purchase_price)
$purchase_q = $conn->query("
    SELECT SUM(quantity * purchase_price) AS total_purchased
    FROM purchases
    WHERE purchase_date BETWEEN '$from_date_sql' AND '$to_date_sql'
");
$total_purchased = (float)($purchase_q->fetch_assoc()['total_purchased'] ?? 0.0);

// 2) Income (original sales + remade sales) in range (quantity * selling_price)
$orig_income_q = $conn->query("
    SELECT SUM(quantity * selling_price) AS s
    FROM sales
    WHERE sale_date BETWEEN '$from_date_sql' AND '$to_date_sql'
");
$remade_income_q = $conn->query("
    SELECT SUM(quantity * selling_price) AS s
    FROM remade_sales
    WHERE sale_date BETWEEN '$from_date_sql' AND '$to_date_sql'
");
$total_income = (float)($orig_income_q->fetch_assoc()['s'] ?? 0) + (float)($remade_income_q->fetch_assoc()['s'] ?? 0);

// 3) Expenses in range
$expenses_q = $conn->query("
    SELECT SUM(amount) AS total_expenses
    FROM expenses
    WHERE expense_date BETWEEN '$from_date_sql' AND '$to_date_sql'
");
$total_expenses = (float)($expenses_q->fetch_assoc()['total_expenses'] ?? 0.0);

// 4) Trading profit and net profit logic you asked:
// trading_profit = income - purchases
$trading_profit = $total_income - $total_purchased;
// net_profit = trading_profit - expenses
$net_profit = $trading_profit - $total_expenses;
$profit_percentage = $total_purchased > 0 ? ($net_profit / $total_purchased) * 100 : ($total_income>0?($net_profit/$total_income)*100:0);

// ----------------- Supplier totals (table left) -----------------
$suppliers_tot_q = $conn->query("
    SELECT COALESCE(s.supplier_id,0) AS supplier_id, COALESCE(s.supplier_name, p.supplier_name) AS supplier_name,
           SUM(p.quantity * p.purchase_price) AS total_paid
    FROM purchases p
    LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
    WHERE p.purchase_date BETWEEN '$from_date_sql' AND '$to_date_sql'
    GROUP BY supplier_id, supplier_name
    ORDER BY total_paid DESC
");

// ----------------- Customer totals (table right) -----------------
$customers_tot_q = $conn->query("
    SELECT COALESCE(customer_name,'Unknown') AS customer_name,
           SUM(quantity * selling_price) AS total_sales
    FROM sales
    WHERE sale_date BETWEEN '$from_date_sql' AND '$to_date_sql'
    GROUP BY customer_name
    ORDER BY total_sales DESC
");

// ----------------- Items sold summary -----------------
$items_sold_q = $conn->query("
    SELECT i.item_id, i.item_name,
           SUM(s.quantity) AS qty_sold,
           SUM(s.quantity * s.selling_price) AS total_sales
    FROM sales s
    JOIN items i ON s.item_id = i.item_id
    WHERE s.sale_date BETWEEN '$from_date_sql' AND '$to_date_sql'
    GROUP BY i.item_id, i.item_name
    ORDER BY qty_sold DESC
");

// Include remade sales into items sold table (merge)
$remade_items_q = $conn->query("
    SELECT i.item_id, i.item_name,
           SUM(rs.quantity) AS qty_sold,
           SUM(rs.quantity * rs.selling_price) AS total_sales
    FROM remade_sales rs
    JOIN items i ON rs.item_id = i.item_id
    WHERE rs.sale_date BETWEEN '$from_date_sql' AND '$to_date_sql'
    GROUP BY i.item_id, i.item_name
");

// We'll merge PHP arrays for unified items report
$items_map = [];
while($r = $items_sold_q->fetch_assoc()){
    $id = (int)$r['item_id'];
    $items_map[$id] = [
        'item_id'=>$id,
        'item_name'=>$r['item_name'],
        'qty_sold'=> (int)$r['qty_sold'],
        'total_sales'=> (float)$r['total_sales']
    ];
}
while($r = $remade_items_q->fetch_assoc()){
    $id = (int)$r['item_id'];
    if(isset($items_map[$id])){
        $items_map[$id]['qty_sold'] += (int)$r['qty_sold'];
        $items_map[$id]['total_sales'] += (float)$r['total_sales'];
    } else {
        $items_map[$id] = [
            'item_id'=>$id,
            'item_name'=>$r['item_name'],
            'qty_sold'=> (int)$r['qty_sold'],
            'total_sales'=> (float)$r['total_sales']
        ];
    }
}
// turn into list sorted by qty_sold desc
$items_list = array_values($items_map);
usort($items_list, function($a,$b){ return $b['qty_sold'] <=> $a['qty_sold']; });

// ----------------- Top 5 Best Selling & Most Profitable -----------------
// Best selling already available from items_list
$top5_best = array_slice($items_list,0,5);

// PROFIT: we will estimate profit per item by subtracting cost from sales.
// As requested: use purchases table for purchase price reference when possible.
// We'll compute average purchase_price for each item from purchases (in the date range),
// fallback to items.purchase_price if no purchases found.
$avg_purchase_q = $conn->query("
    SELECT item_id, SUM(quantity * purchase_price) AS total_cost, SUM(quantity) AS total_qty
    FROM purchases
    WHERE purchase_date BETWEEN '$from_date_sql' AND '$to_date_sql'
    GROUP BY item_id
");
$avg_cost_map = [];
while($r = $avg_purchase_q->fetch_assoc()){
    $iid = (int)$r['item_id'];
    $tot_cost = (float)$r['total_cost'];
    $tot_qty = (float)$r['total_qty'];
    $avg_cost_map[$iid] = $tot_qty>0 ? ($tot_cost / $tot_qty) : null;
}
// fallback purchase price from remade_items_received for remade items: compute avg if present
$remade_avg_q = $conn->query("
    SELECT item_id, SUM(quantity * remade_price) AS total_cost, SUM(quantity) AS total_qty
    FROM remade_items_received
    WHERE date_received BETWEEN '$from_date_sql' AND '$to_date_sql'
    GROUP BY item_id
");
while($r = $remade_avg_q->fetch_assoc()){
    $iid = (int)$r['item_id'];
    $tot_cost = (float)$r['total_cost'];
    $tot_qty = (float)$r['total_qty'];
    $val = $tot_qty>0 ? ($tot_cost / $tot_qty) : null;
    if(!$avg_cost_map[$iid] ?? true) $avg_cost_map[$iid] = $val;
}
// finally fallback to items table purchase_price
$items_price_q = $conn->query("SELECT item_id, purchase_price FROM items");
$item_purchase_price_map = [];
while($r = $items_price_q->fetch_assoc()){
    $item_purchase_price_map[(int)$r['item_id']] = (float)$r['purchase_price'];
}

// compute profitability per item
$profit_items = [];
foreach($items_list as $it){
    $iid = $it['item_id'];
    $qty = $it['qty_sold'];
    $sales_amt = $it['total_sales'];
    $avg_cost = $avg_cost_map[$iid] ?? $item_purchase_price_map[$iid] ?? 0.0;
    $est_cost = $avg_cost * $qty;
    $profit = $sales_amt - $est_cost;
    $profit_items[] = [
        'item_id'=>$iid,
        'item_name'=>$it['item_name'],
        'qty_sold'=>$qty,
        'sales_amt'=>$sales_amt,
        'cost'=>$est_cost,
        'profit'=>$profit
    ];
}
usort($profit_items, function($a,$b){ return $b['profit'] <=> $a['profit']; });
$top5_profitable = array_slice($profit_items,0,5);

// ----------------- Charts Data -----------------
// 1) Income vs Purchases by day (we will aggregate day totals)
$sales_day_q = $conn->query("
    SELECT sale_date AS day, SUM(quantity * selling_price) AS income
    FROM (
        SELECT sale_date, quantity, selling_price FROM sales WHERE sale_date BETWEEN '$from_date_sql' AND '$to_date_sql'
        UNION ALL
        SELECT sale_date, quantity, selling_price FROM remade_sales WHERE sale_date BETWEEN '$from_date_sql' AND '$to_date_sql'
    ) AS all_sales
    GROUP BY sale_date
    ORDER BY sale_date
");
$income_by_day = [];
while($r = $sales_day_q->fetch_assoc()){
    $income_by_day[$r['day']] = (float)$r['income'];
}
$purchases_day_q = $conn->query("
    SELECT purchase_date AS day, SUM(quantity * purchase_price) AS purchased
    FROM purchases
    WHERE purchase_date BETWEEN '$from_date_sql' AND '$to_date_sql'
    GROUP BY purchase_date
    ORDER BY purchase_date
");
$purchased_by_day = [];
while($r = $purchases_day_q->fetch_assoc()){
    $purchased_by_day[$r['day']] = (float)$r['purchased'];
}
// Build unified day labels from the range
$period = new DatePeriod(new DateTime($from_date), new DateInterval('P1D'), (new DateTime($to_date))->add(new DateInterval('P1D')));
$chart_days = [];
$chart_income = [];
$chart_purchased = [];
foreach($period as $d){
    $day = $d->format('Y-m-d');
    $chart_days[] = $day;
    $chart_income[] = $income_by_day[$day] ?? 0.0;
    $chart_purchased[] = $purchased_by_day[$day] ?? 0.0;
}
// Expenses by category (for pie)
$exp_cat_q = $conn->query("
    SELECT category, SUM(amount) AS total_amount
    FROM expenses
    WHERE expense_date BETWEEN '$from_date_sql' AND '$to_date_sql'
    GROUP BY category
");
$exp_cat_labels = [];
$exp_cat_data = [];
while($r = $exp_cat_q->fetch_assoc()){
    $exp_cat_labels[] = $r['category'] ?: 'Uncategorized';
    $exp_cat_data[] = (float)$r['total_amount'];
}

// ----------------- JSON for JS charts -----------------
$chart_days_json = json_encode($chart_days);
$chart_income_json = json_encode($chart_income);
$chart_purchased_json = json_encode($chart_purchased);
$exp_cat_labels_json = json_encode($exp_cat_labels);
$exp_cat_data_json = json_encode($exp_cat_data);

// ----------------- PDF / Email handlers -----------------
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])){
    $action = $_POST['action'];

    // Grab posted base64 chart images if coming from client
    $img_income_vs_purchase = $_POST['img_income_vs_purchase'] ?? '';
    $img_expenses_pie = $_POST['img_expenses_pie'] ?? '';
    $img_netprofit_bar = $_POST['img_netprofit_bar'] ?? '';

    // Build a clean PDF HTML (include header with logo/author)
    $business_name = "MMDistributors";
    $range_text = "From ".esc($from_date)." to ".esc($to_date);
    $pdf_html = "
    <div style='font-family: Arial, Helvetica, sans-serif;'>
      <div style='display:flex;align-items:center;gap:12px'>
        <div style='width:72px;height:72px;background:#eee;border-radius:12px;display:flex;align-items:center;justify-content:center;font-weight:700;color:#333'>
          ASHEE
        </div>
        <div>
          <h1 style='margin:0;padding:0;font-size:20px;'>".esc($business_name)."</h1>
          <div style='font-size:12px;color:#666;'>Monthly Report — $range_text</div>
        </div>
      </div>

      <hr style='margin:12px 0'>

      <h2>Summary</h2>
      <table style='width:100%;border-collapse:collapse;font-size:13px;'>
        <tr>
          <td style='padding:6px;border:1px solid #eee;'><strong>Purchased</strong><br>Rs. ".money($total_purchased)."</td>
          <td style='padding:6px;border:1px solid #eee;'><strong>Income</strong><br>Rs. ".money($total_income)."</td>
          <td style='padding:6px;border:1px solid #eee;'><strong>Expenses</strong><br>Rs. ".money($total_expenses)."</td>
          <td style='padding:6px;border:1px solid #eee;'><strong>Net Profit</strong><br>Rs. ".money($net_profit)."</td>
          <td style='padding:6px;border:1px solid #eee;'><strong>Profit %</strong><br>".round($profit_percentage,2)." %</td>
        </tr>
      </table>

      <h3 style='margin-top:18px'>Charts</h3>
      <div style='margin-bottom:8px;'><img src='$img_income_vs_purchase' style='width:100%;height:auto'></div>
      <div style='margin-bottom:8px;'><img src='$img_expenses_pie' style='width:48%;height:auto;display:inline-block'></div>
      <div style='margin-bottom:8px;'><img src='$img_netprofit_bar' style='width:48%;height:auto;display:inline-block'></div>
    </div>
    ";

    // Generate PDF
    $dompdf = new DompdfClass();
    $dompdf->loadHtml($pdf_html);
    $dompdf->setPaper('A4','portrait');
    $dompdf->render();
    $pdf_output = $dompdf->output();

    if($action === 'download_pdf'){
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="MMDistributors_report_'.str_replace('/','-',$from_date).'_to_'.str_replace('/','-',$to_date).'.pdf"');
        echo $pdf_output;
        exit;
    }

    if($action === 'send_email'){
        $to = filter_var($_POST['email_to'] ?? '', FILTER_VALIDATE_EMAIL);
        $subject = "MMDistributors - Monthly Report ($range_text)";
        $message = "Please find attached the monthly report for $range_text.";
        if(!$to){
            echo json_encode(['success'=>false,'error'=>'Invalid recipient email']);
            exit;
        }

        // Build email with PDF attachment (simple mail(); may need proper SMTP / PHPMailer)
        $boundary = md5(time());
        $headers = "From: no-reply@yourdomain.com\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n";

        $body = "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
        $body .= $message . "\r\n\r\n";

        $attachment = chunk_split(base64_encode($pdf_output));
        $filename = "MMDistributors_report_".esc($from_date)."_to_".esc($to_date).".pdf";

        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: application/pdf; name=\"{$filename}\"\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n";
        $body .= "Content-Disposition: attachment; filename=\"{$filename}\"\r\n\r\n";
        $body .= $attachment . "\r\n\r\n";
        $body .= "--{$boundary}--";

        $sent = mail($to, $subject, $body, $headers);
        echo json_encode(['success'=>$sent, 'to'=>$to]);
        exit;
    }
}

// ----------------- HTML / UI -----------------
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Monthly Report — MM Distributors</title>

    <!-- Select2 + jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root{
            --bg:#f4f6fb; --card:#ffffff; --accent:#2563eb; --muted:#6b7280;
            --success:#10b981; --danger:#ef4444;
        }
        body{font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; background:linear-gradient(180deg,#eef2ff, #f8fafc); margin:0; color:#111;}
        .container{max-width:1200px;margin:28px auto;padding:20px;}
        header{display:flex;align-items:center;gap:14px;margin-bottom:18px;}
        .logo{width:66px;height:66px;background:linear-gradient(135deg,#7c3aed,#06b6d4);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:18px}
        h1{margin:0;font-size:20px}
        .filters{background:var(--card);padding:14px;border-radius:12px;box-shadow:0 6px 20px rgba(2,6,23,0.06);display:flex;gap:12px;align-items:center;margin-bottom:18px;flex-wrap:wrap}
        .filters input[type=date]{padding:8px;border-radius:8px;border:1px solid #e6e9ef}
        .filters button{background:var(--accent);color:#fff;border:none;padding:8px 12px;border-radius:8px;cursor:pointer}
        .cards{display:flex;gap:14px;flex-wrap:wrap;margin-bottom:18px}
        .card{flex:1;min-width:180px;background:linear-gradient(180deg,#fff,#fbfdff);padding:16px;border-radius:12px;box-shadow:0 8px 22px rgba(2,6,23,0.06);border:1px solid rgba(17,24,39,0.03)}
        .card h3{margin:0;font-size:13px;color:var(--muted);font-weight:600}
        .card p{margin:8px 0 0;font-size:20px;font-weight:700}
        .small-link{font-size:13px;color:var(--accent);cursor:pointer;text-decoration:underline;margin-top:8px;display:inline-block}
        /* 2-column tables */
        .two-cols{display:flex;gap:16px;margin-bottom:18px;flex-wrap:wrap}
        .col{flex:1;min-width:300px;background:var(--card);padding:12px;border-radius:10px}
        table{width:100%;border-collapse:collapse}
        th,td{padding:8px;font-size:13px;border-bottom:1px solid #f1f5f9;text-align:left}
        th{background:#fbfcff;font-weight:700;color:#334155}
        .table-row-link{color:var(--accent);text-decoration:none}
        .right{text-align:right}
        .charts{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:18px}
        .chart-card{background:var(--card);padding:10px;border-radius:10px}
        .section-title{font-size:15px;margin:0 0 8px 0;color:#0f172a}
        .flex-between{display:flex;justify-content:space-between;align-items:center}
        .grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:18px}
        @media(max-width:900px){ .charts{grid-template-columns:1fr} .grid-3{grid-template-columns:1fr} .two-cols{flex-direction:column} }
    </style>
</head>
<body>
<div class="container">
    <header>
        <div class="logo">ASHEE</div>
        <div>
            <h1>MM Distributors — Monthly Report</h1>
            <div style="color:var(--muted);font-size:13px">Select date range to analyze — everything shown is for the selected range.</div>
        </div>
    </header>

    <div class="filters">
        <form id="rangeForm" method="GET" action="" style="display:flex;gap:10px;align-items:center;">
            <label>From: <input type="date" name="from_date" value="<?php echo esc($from_date); ?>" required></label>
            <label>To:&nbsp;&nbsp;<input type="date" name="to_date" value="<?php echo esc($to_date); ?>" required></label>
            <button type="submit">Apply</button>
            <div style="margin-left:10px;color:var(--muted);font-size:13px">Report range: <strong><?php echo esc($from_date)." → ".esc($to_date); ?></strong></div>
        </form>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="cards">
        <div class="card" id="card-purchased">
            <h3>Purchased Amount</h3>
            <p>Rs. <?php echo money($total_purchased); ?></p>
            <a class="small-link" data-show="purchases-detail">View purchases</a>
        </div>

        <div class="card" id="card-income">
            <h3>Income</h3>
            <p>Rs. <?php echo money($total_income); ?></p>
            <a class="small-link" data-show="income-detail">View income</a>
        </div>

        <div class="card" id="card-expenses">
            <h3>Expenses</h3>
            <p>Rs. <?php echo money($total_expenses); ?></p>
            <a class="small-link" data-show="expenses-detail">View expenses</a>
        </div>

        <div class="card" id="card-net">
            <h3>Net Profit</h3>
            <p>Rs. <?php echo money($net_profit); ?></p>
            <a class="small-link" data-show="net-detail">View profit details</a>
        </div>

        <div class="card" id="card-percent">
            <h3>Profit %</h3>
            <p><?php echo round($profit_percentage,2); ?>%</p>
            <a class="small-link" data-show="net-detail">Profit breakdown</a>
        </div>
    </div>

    <!-- supplier & customer tables -->
    <div class="two-cols">
        <div class="col">
            <div class="flex-between"><h4 class="section-title">Suppliers — Total Paid</h4></div>
            <table>
                <thead><tr><th>Supplier</th><th class="right">Total Paid</th></tr></thead>
                <tbody>
                <?php while($r = $suppliers_tot_q->fetch_assoc()): ?>
                    <?php $sid = (int)$r['supplier_id']; $sname = $r['supplier_name'] ?? 'Unknown'; ?>
                    <tr>
                        <td><a class="table-row-link" href="view_purchases.php?supplier_id=<?php echo $sid;?>&from_date=<?php echo esc($from_date);?>&to_date=<?php echo esc($to_date);?>"><?php echo esc($sname ?: 'Unknown'); ?></a></td>
                        <td class="right">Rs. <?php echo money($r['total_paid']); ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="col">
            <div class="flex-between"><h4 class="section-title">Customers — Total Sales</h4></div>
            <table>
                <thead><tr><th>Customer</th><th class="right">Total Sales</th></tr></thead>
                <tbody>
                <?php while($r = $customers_tot_q->fetch_assoc()): ?>
                    <tr>
                        <td><a class="table-row-link" href="view_sales.php?customer_name=<?php echo urlencode($r['customer_name']); ?>&from_date=<?php echo esc($from_date);?>&to_date=<?php echo esc($to_date);?>"><?php echo esc($r['customer_name']); ?></a></td>
                        <td class="right">Rs. <?php echo money($r['total_sales']); ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Items table and Top lists -->
    <div class="grid-3">
        <div class="col" style="grid-column:span 2;">
            <h4 class="section-title">Items sold in range (Item, Qty, Total Sales)</h4>
            <table>
                <thead><tr><th>Item</th><th>Qty Sold</th><th class="right">Total Sales</th></tr></thead>
                <tbody>
                <?php foreach($items_list as $it): ?>
                    <tr>
                        <td><?php echo esc($it['item_name']); ?></td>
                        <td><?php echo (int)$it['qty_sold']; ?></td>
                        <td class="right">Rs. <?php echo money($it['total_sales']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="col">
            <h4 class="section-title">Top 5 Best Selling</h4>
            <table>
                <thead><tr><th>Item</th><th class="right">Qty</th></tr></thead>
                <tbody>
                <?php foreach($top5_best as $b): ?>
                    <tr><td><?php echo esc($b['item_name']);?></td><td class="right"><?php echo (int)$b['qty_sold'];?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <h4 class="section-title" style="margin-top:12px;">Top 5 Most Profitable</h4>
            <table>
                <thead><tr><th>Item</th><th class="right">Profit</th></tr></thead>
                <tbody>
                <?php foreach($top5_profitable as $p): ?>
                    <tr><td><?php echo esc($p['item_name']);?></td><td class="right">Rs. <?php echo money($p['profit']);?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Charts -->
    <div class="charts">
        <div class="chart-card">
            <h4 class="section-title">Income vs Purchases (per day)</h4>
            <canvas id="incomePurchaseChart"></canvas>
        </div>
        <div class="chart-card">
            <h4 class="section-title">Expenses by Category</h4>
            <canvas id="expensesPieChart"></canvas>
        </div>
    </div>

    <!-- action buttons -->
    <div style="display:flex;gap:10px;align-items:center;margin-bottom:30px;">
        <button id="btnDownloadPDF">Download PDF</button>
        <button id="btnSendEmail">Send Email</button>
        <div style="color:var(--muted);font-size:13px;margin-left:8px">Download includes charts & summary for the selected date range.</div>
    </div>

    <!-- hidden detail sections (toggle when clicking card links) -->
    <div id="purchases-detail" style="display:none;background:var(--card);padding:12px;border-radius:10px;margin-bottom:18px">
        <h4>Purchases (detailed)</h4>
        <table><thead><tr><th>Date</th><th>Supplier</th><th>Item</th><th class="right">Qty</th><th class="right">Price</th><th class="right">Amount</th></tr></thead>
        <tbody>
        <?php
        $detailed_pur = $conn->query("
            SELECT p.purchase_date, COALESCE(s.supplier_name,p.supplier_name) AS supplier_name, i.item_name,
                   p.quantity, p.purchase_price, (p.quantity*p.purchase_price) AS amount
            FROM purchases p
            LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
            LEFT JOIN items i ON p.item_id = i.item_id
            WHERE p.purchase_date BETWEEN '$from_date_sql' AND '$to_date_sql'
            ORDER BY p.purchase_date DESC
            LIMIT 500
        ");
        while($r = $detailed_pur->fetch_assoc()){
            echo "<tr><td>".esc($r['purchase_date'])."</td><td>".esc($r['supplier_name'])."</td><td>".esc($r['item_name'])."</td><td class='right'>".(int)$r['quantity']."</td><td class='right'>".money($r['purchase_price'])."</td><td class='right'>".money($r['amount'])."</td></tr>";
        }
        ?>
        </tbody></table>
    </div>

    <div id="income-detail" style="display:none;background:var(--card);padding:12px;border-radius:10px;margin-bottom:18px">
        <h4>Income (detailed)</h4>
        <table><thead><tr><th>Date</th><th>Type</th><th>Item</th><th>Customer</th><th class="right">Qty</th><th class="right">Price</th><th class="right">Amount</th></tr></thead>
        <tbody>
        <?php
        $orig_sales = $conn->query("
            SELECT s.sale_date, 'Original' AS type, i.item_name, s.customer_name, s.quantity, s.selling_price, (s.quantity*s.selling_price) AS amount
            FROM sales s
            JOIN items i ON s.item_id = i.item_id
            WHERE s.sale_date BETWEEN '$from_date_sql' AND '$to_date_sql'
            ORDER BY s.sale_date DESC LIMIT 500
        ");
        while($r = $orig_sales->fetch_assoc()){
            echo "<tr><td>".esc($r['sale_date'])."</td><td>".esc($r['type'])."</td><td>".esc($r['item_name'])."</td><td>".esc($r['customer_name'])."</td><td class='right'>".(int)$r['quantity']."</td><td class='right'>".money($r['selling_price'])."</td><td class='right'>".money($r['amount'])."</td></tr>";
        }
        $rem_sales = $conn->query("
            SELECT rs.sale_date, 'Remade' AS type, i.item_name, rs.customer_name, rs.quantity, rs.selling_price, (rs.quantity*rs.selling_price) AS amount
            FROM remade_sales rs
            JOIN items i ON rs.item_id = i.item_id
            WHERE rs.sale_date BETWEEN '$from_date_sql' AND '$to_date_sql'
            ORDER BY rs.sale_date DESC LIMIT 500
        ");
        while($r = $rem_sales->fetch_assoc()){
            echo "<tr><td>".esc($r['sale_date'])."</td><td>".esc($r['type'])."</td><td>".esc($r['item_name'])."</td><td>".esc($r['customer_name'])."</td><td class='right'>".(int)$r['quantity']."</td><td class='right'>".money($r['selling_price'])."</td><td class='right'>".money($r['amount'])."</td></tr>";
        }
        ?>
        </tbody></table>
    </div>

    <div id="expenses-detail" style="display:none;background:var(--card);padding:12px;border-radius:10px;margin-bottom:18px">
        <h4>Expenses (detailed)</h4>
        <table><thead><tr><th>Date</th><th>Expense</th><th>Category</th><th class="right">Amount</th></tr></thead>
        <tbody>
        <?php
        $ed = $conn->query("SELECT expense_date, expense_name, category, amount FROM expenses WHERE expense_date BETWEEN '$from_date_sql' AND '$to_date_sql' ORDER BY expense_date DESC LIMIT 500");
        while($r = $ed->fetch_assoc()){
            echo "<tr><td>".esc($r['expense_date'])."</td><td>".esc($r['expense_name'])."</td><td>".esc($r['category'])."</td><td class='right'>".money($r['amount'])."</td></tr>";
        }
        ?>
        </tbody></table>
    </div>

    <div id="net-detail" style="display:none;background:var(--card);padding:12px;border-radius:10px;margin-bottom:18px">
        <h4>Profit Breakdown</h4>
        <table><tbody>
            <tr><td>Income</td><td class="right">Rs. <?php echo money($total_income); ?></td></tr>
            <tr><td>Purchased</td><td class="right">Rs. <?php echo money($total_purchased); ?></td></tr>
            <tr><td>Trading Profit (Income - Purchased)</td><td class="right">Rs. <?php echo money($trading_profit); ?></td></tr>
            <tr><td>Expenses</td><td class="right">Rs. <?php echo money($total_expenses); ?></td></tr>
            <tr><td><strong>Net Profit</strong></td><td class="right"><strong>Rs. <?php echo money($net_profit); ?></strong></td></tr>
        </tbody></table>
    </div>

</div> <!-- container -->

<!-- EMAIL MODAL (simple prompt) -->
<div id="emailModal" style="display:none;position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,0.45);align-items:center;justify-content:center;">
    <div style="background:#fff;padding:16px;border-radius:10px;width:420px;margin:auto;">
        <h3 style="margin-top:0">Send Report by Email</h3>
        <label>Recipient email:</label>
        <input id="emailTo" type="email" style="width:100%;padding:8px;margin:8px 0;border-radius:8px;border:1px solid #e6e9ef">
        <div style="display:flex;gap:8px;justify-content:flex-end">
            <button id="cancelEmail" style="background:#f3f4f6;color:#111;padding:8px 12px;border-radius:8px;border:none">Cancel</button>
            <button id="confirmEmail" style="background:var(--accent);color:#fff;padding:8px 12px;border-radius:8px;border:none">Send</button>
        </div>
        <div id="emailStatus" style="margin-top:8px;font-size:13px;color:var(--muted)"></div>
    </div>
</div>

<script>
$(document).ready(function(){
    $('.small-link').on('click', function(){
        var tgt = $(this).data('show');
        $('.container').find('[id$="-detail"]').hide();
        $('#'+tgt).toggle();
        $('html,body').animate({scrollTop: $('#'+tgt).offset().top - 20}, 300);
    });
});

// Initialize charts
const days = <?php echo $chart_days_json; ?>;
const incomeData = <?php echo $chart_income_json; ?>;
const purchaseData = <?php echo $chart_purchased_json; ?>;
const expLabels = <?php echo $exp_cat_labels_json; ?>;
const expData = <?php echo $exp_cat_data_json; ?>;

const ctxIncome = document.getElementById('incomePurchaseChart').getContext('2d');
const incomePurchaseChart = new Chart(ctxIncome, {
    type: 'line',
    data: {
        labels: days,
        datasets: [
            { label:'Income', data: incomeData, borderColor:'#16a34a', backgroundColor:'rgba(16,163,82,0.08)', tension:0.2 },
            { label:'Purchased', data: purchaseData, borderColor:'#ef4444', backgroundColor:'rgba(239,68,68,0.06)', tension:0.2 }
        ]
    },
    options:{ responsive:true, scales:{ x:{ display:true, ticks:{maxRotation:0} } } }
});

const ctxExp = document.getElementById('expensesPieChart').getContext('2d');
const expensesPieChart = new Chart(ctxExp, {
    type:'pie',
    data:{ labels: expLabels, datasets:[{ data: expData, backgroundColor:['#f87171','#fbbf24','#34d399','#60a5fa','#a78bfa','#f472b6'] }]},
    options:{ responsive:true }
});

// net profit single bar
const netProfitVal = <?php echo json_encode((float)$net_profit); ?>;
const ctxNet = document.getElementById('monthlyProfitChart') ? document.getElementById('monthlyProfitChart').getContext('2d') : null;
// if monthlyProfitChart exists from earlier templates (not included here), ignore

// Handle Download PDF
$('#btnDownloadPDF').on('click', function(){
    const img_income = incomePurchaseChart.toBase64Image();
    const img_exp = expensesPieChart.toBase64Image();

    // simple netprofit small canvas
    const canvasNet = document.createElement('canvas');
    canvasNet.width = 600; canvasNet.height = 200;
    const ctx = canvasNet.getContext('2d');
    ctx.fillStyle='#ffffff';
    ctx.fillRect(0,0,canvasNet.width,canvasNet.height);
    ctx.fillStyle='#111'; ctx.font='18px Arial';
    ctx.fillText('Net Profit (Rs): <?php echo money($net_profit); ?>', 10, 40);
    const img_net = canvasNet.toDataURL('image/png');

    // create form and submit (POST) to get pdf
    const form = $('<form method="POST"></form>');
    form.append('<input type="hidden" name="action" value="download_pdf">');
    form.append($('<input>').attr('type','hidden').attr('name','img_income_vs_purchase').val(img_income));
    form.append($('<input>').attr('type','hidden').attr('name','img_expenses_pie').val(img_exp));
    form.append($('<input>').attr('type','hidden').attr('name','img_netprofit_bar').val(img_net));
    $('body').append(form);
    form.submit();
});

// Handle Send Email
$('#btnSendEmail').on('click', function(){ $('#emailModal').show(); $('#emailStatus').text(''); $('#emailTo').val(''); });
$('#cancelEmail').on('click', function(){ $('#emailModal').hide(); });
$('#confirmEmail').on('click', function(){
    const to = $('#emailTo').val().trim();
    if(!to){ $('#emailStatus').text('Please enter recipient email'); return; }
    const img_income = incomePurchaseChart.toBase64Image();
    const img_exp = expensesPieChart.toBase64Image();
    const canvasNet = document.createElement('canvas');
    canvasNet.width = 600; canvasNet.height = 200;
    const ctx = canvasNet.getContext('2d'); ctx.fillStyle='#fff'; ctx.fillRect(0,0,600,200); ctx.fillStyle='#111'; ctx.font='18px Arial';
    ctx.fillText('Net Profit (Rs): <?php echo money($net_profit); ?>', 10, 40);
    const img_net = canvasNet.toDataURL('image/png');

    $('#emailStatus').text('Generating PDF and sending email...');

    $.post('', {
        action:'send_email',
        email_to: to,
        img_income_vs_purchase: img_income,
        img_expenses_pie: img_exp,
        img_netprofit_bar: img_net
    }, function(resp){
        try{
            var j = typeof resp === 'object' ? resp : JSON.parse(resp);
            if(j.success){
                $('#emailStatus').text('Email sent to '+j.to);
            } else {
                $('#emailStatus').text('Failed to send email: '+(j.error || 'unknown'));
            }
        }catch(e){
            $('#emailStatus').text('Server error or invalid response');
        }
    });
});

</script>

</body>
</html>
