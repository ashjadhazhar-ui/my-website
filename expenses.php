<?php
include "db_connect.php";

// ------------------ ADD EXPENSE ------------------
if (isset($_POST['add_expense'])) {
    $expense_name = $_POST['expense_name'];
    $category = $_POST['category'];
    $amount = $_POST['amount'];
    $expense_date = $_POST['expense_date'];
    $notes = $_POST['notes'];

    $conn->query("INSERT INTO expenses (expense_name, category, amount, expense_date, notes)
                  VALUES ('$expense_name', '$category', '$amount', '$expense_date', '$notes')");
    header("Location: expenses.php?msg=Expense Added Successfully");
    exit;
}

// ------------------ UPDATE EXPENSE ------------------
if (isset($_POST['update_expense'])) {
    $id = $_POST['expense_id'];
    $expense_name = $_POST['expense_name'];
    $category = $_POST['category'];
    $amount = $_POST['amount'];
    $expense_date = $_POST['expense_date'];
    $notes = $_POST['notes'];

    $conn->query("UPDATE expenses SET 
        expense_name='$expense_name', 
        category='$category', 
        amount='$amount', 
        expense_date='$expense_date', 
        notes='$notes' 
        WHERE expense_id=$id");

    header("Location: expenses.php?msg=Expense Updated Successfully");
    exit;
}

// ------------------ DELETE EXPENSE ------------------
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM expenses WHERE expense_id=$id");
    header("Location: expenses.php?msg=Expense Deleted Successfully");
    exit;
}

// ------------------ FILTERS ------------------
$filter_category = isset($_GET['category']) ? $_GET['category'] : '';
$filter_name = isset($_GET['expense_name']) ? $_GET['expense_name'] : '';
$filter_from = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$filter_to = isset($_GET['to_date']) ? $_GET['to_date'] : '';

$where = [];
if ($filter_category != '') $where[] = "category LIKE '%$filter_category%'";
if ($filter_name != '') $where[] = "expense_name LIKE '%$filter_name%'";
if ($filter_from != '' && $filter_to != '') $where[] = "expense_date BETWEEN '$filter_from' AND '$filter_to'";
elseif ($filter_from != '') $where[] = "expense_date >= '$filter_from'";
elseif ($filter_to != '') $where[] = "expense_date <= '$filter_to'";

$where_clause = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// ------------------ PAGINATION ------------------
$limit = 50;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$total_query = $conn->query("SELECT COUNT(*) AS total FROM expenses $where_clause");
$total_records = $total_query->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);

$result = $conn->query("SELECT * FROM expenses $where_clause ORDER BY expense_date DESC LIMIT $limit OFFSET $offset");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Expenses Management</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
            margin: 0;
            padding: 30px;
        }

        h2 {
            text-align: center;
            color: #1f2937;
            margin-bottom: 30px;
        }

        .form-container, .filter-container {
            background: #fff;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            width: 90%;
            max-width: 900px;
            margin: 0 auto 40px;
        }

        .form-container h3, .filter-container h3 {
            margin-top: 0;
            color: #444;
        }

        input, select, textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 10px;
            border: 1px solid #ccc;
            font-size: 14px;
            outline: none;
        }

        input:focus, select:focus, textarea:focus {
            border-color: #2196f3;
            box-shadow: 0 0 6px rgba(33,150,243,0.3);
        }

        input[type="submit"], .btn {
            background-color: #4caf50;
            color: #fff;
            border: none;
            font-size: 15px;
            cursor: pointer;
            transition: 0.3s;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
        }

        input[type="submit"]:hover, .btn:hover {
            background-color: #388e3c;
        }

        .btn-edit {
            background-color: #0284c7;
        }

        .btn-edit:hover {
            background-color: #0369a1;
        }

        .btn-delete {
            background-color: #dc2626;
        }

        .btn-delete:hover {
            background-color: #b91c1c;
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
            padding: 12px 10px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background-color: #f1f4f8;
            color: #444;
            font-weight: 600;
        }

        tr:hover {
            background-color: #f9f9f9;
        }

        .pagination {
            text-align: center;
            margin-top: 25px;
        }

        .pagination a {
            color: #2196f3;
            padding: 8px 12px;
            border: 1px solid #ddd;
            margin: 0 3px;
            text-decoration: none;
            border-radius: 5px;
            transition: 0.2s;
        }

        .pagination a:hover, .pagination a.active {
            background-color: #2196f3;
            color: white;
        }

        .msg {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 10px;
            border-left: 5px solid #4caf50;
            width: 90%;
            margin: 0 auto 20px;
            border-radius: 8px;
        }

        .action-buttons {
            display: flex;
            gap: 6px;
        }

        .edit-modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: white;
            padding: 25px;
            border-radius: 10px;
            width: 400px;
        }
    </style>
</head>
<body>

<h2>Expenses Management</h2>

<?php if(isset($_GET['msg'])) echo "<div class='msg'>".$_GET['msg']."</div>"; ?>

<div class="form-container">
    <h3>Add New Expense</h3>
    <form method="POST">
        <label>Expense Name:</label>
        <input type="text" name="expense_name" required>

        <label>Category:</label>
        <select name="category" required>
            <option value="">-- Select Category --</option>
            <option value="Utility">Utility</option>
            <option value="Maintenance">Maintenance</option>
            <option value="Transport">Transport</option>
            <option value="Salary">Salary</option>
            <option value="Other">Other</option>
        </select>

        <label>Amount (LKR):</label>
        <input type="number" step="0.01" name="amount" required>

        <label>Expense Date:</label>
        <input type="date" name="expense_date" required>

        <label>Notes:</label>
        <textarea name="notes" rows="3"></textarea>

        <input type="submit" name="add_expense" value="Add Expense">
    </form>
</div>

<div class="filter-container">
    <h3>Filter Expenses</h3>
    <form method="GET">
        <label>Expense Name:</label>
        <input type="text" name="expense_name" value="<?php echo $filter_name; ?>">

        <label>Category:</label>
        <select name="category">
            <option value="">-- All Categories --</option>
            <option value="Utility" <?php if($filter_category=='Utility') echo 'selected'; ?>>Utility</option>
            <option value="Maintenance" <?php if($filter_category=='Maintenance') echo 'selected'; ?>>Maintenance</option>
            <option value="Transport" <?php if($filter_category=='Transport') echo 'selected'; ?>>Transport</option>
            <option value="Salary" <?php if($filter_category=='Salary') echo 'selected'; ?>>Salary</option>
            <option value="Other" <?php if($filter_category=='Other') echo 'selected'; ?>>Other</option>
        </select>

        <label>Date Range:</label>
        <input type="date" name="from_date" value="<?php echo $filter_from; ?>"> to 
        <input type="date" name="to_date" value="<?php echo $filter_to; ?>">

        <input type="submit" value="Apply Filters">
    </form>
</div>

<table>
    <tr>
        <th>Expense Name</th>
        <th>Category</th>
        <th>Amount (LKR)</th>
        <th>Date</th>
        <th>Notes</th>
        <th>Action</th>
    </tr>
    <?php if($result->num_rows > 0){
        while($row = $result->fetch_assoc()){ ?>
        <tr>
            <td><?php echo htmlspecialchars($row['expense_name']); ?></td>
            <td><?php echo htmlspecialchars($row['category']); ?></td>
            <td><?php echo number_format($row['amount'], 2); ?></td>
            <td><?php echo $row['expense_date']; ?></td>
            <td><?php echo htmlspecialchars($row['notes']); ?></td>
            <td class="action-buttons">
                <a href="#" class="btn btn-edit" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($row)); ?>)">Edit</a>
                <a href="?delete=<?php echo $row['expense_id']; ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this expense?')">Delete</a>
            </td>
        </tr>
    <?php } } else { ?>
        <tr><td colspan="6" style="text-align:center;">No expenses found.</td></tr>
    <?php } ?>
</table>

<div class="pagination">
    <?php
    for($i = 1; $i <= $total_pages; $i++){
        $active = ($i == $page) ? 'active' : '';
        echo "<a class='$active' href='?page=$i&expense_name=$filter_name&category=$filter_category&from_date=$filter_from&to_date=$filter_to'>$i</a>";
    }
    ?>
</div>

<!-- Edit Modal -->
<div class="edit-modal" id="editModal">
    <div class="modal-content">
        <h3>Edit Expense</h3>
        <form method="POST">
            <input type="hidden" name="expense_id" id="edit_id">

            <label>Expense Name:</label>
            <input type="text" name="expense_name" id="edit_name" required>

            <label>Category:</label>
            <select name="category" id="edit_category" required>
                <option value="Utility">Utility</option>
                <option value="Maintenance">Maintenance</option>
                <option value="Transport">Transport</option>
                <option value="Salary">Salary</option>
                <option value="Other">Other</option>
            </select>

            <label>Amount:</label>
            <input type="number" step="0.01" name="amount" id="edit_amount" required>

            <label>Date:</label>
            <input type="date" name="expense_date" id="edit_date" required>

            <label>Notes:</label>
            <textarea name="notes" id="edit_notes"></textarea>

            <input type="submit" name="update_expense" value="Update Expense">
        </form>
    </div>
</div>

<script>
function openEditModal(data) {
    document.getElementById('editModal').style.display = 'flex';
    document.getElementById('edit_id').value = data.expense_id;
    document.getElementById('edit_name').value = data.expense_name;
    document.getElementById('edit_category').value = data.category;
    document.getElementById('edit_amount').value = data.amount;
    document.getElementById('edit_date').value = data.expense_date;
    document.getElementById('edit_notes').value = data.notes;
}

window.onclick = function(event) {
    if (event.target == document.getElementById('editModal')) {
        document.getElementById('editModal').style.display = 'none';
    }
}
</script>

</body>
</html>
