<?php
include "db_connect.php";

// --- Handle Delete (POST method for security) ---
if(isset($_POST['delete_id'])){
    $id = (int)$_POST['delete_id'];
    $stmt = $conn->prepare("DELETE FROM items WHERE item_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: view_items.php");
    exit;
}

// --- Handle Search & Category Filter ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';

// Build SQL dynamically using prepared statements
$sql = "SELECT * FROM items WHERE 1";
$params = [];
$types = "";

if($search !== ''){
    $sql .= " AND item_name LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

if($category !== '' && $category !== 'all'){
    $sql .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}

$sql .= " ORDER BY item_name ASC";

$stmt = $conn->prepare($sql);
if(!empty($params)){
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// --- Get all categories for the filter dropdown ---
$cat_result = $conn->query("SELECT DISTINCT category FROM items ORDER BY category ASC");
$categories = [];
while($cat = $cat_result->fetch_assoc()){
    $categories[] = $cat['category'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Items</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f5f7fa; color: #333; margin:0; padding:0; }
        h2 { text-align: center; margin: 30px 0 20px; }
        .table-container { width:90%; max-width:1200px; margin:0 auto 50px; background:#fff; padding:20px; border-radius:20px; box-shadow:0 8px 25px rgba(0,0,0,0.05); overflow-x:auto; }
        table { width:100%; border-collapse: collapse; }
        th, td { padding:12px 15px; text-align:center; }
        th { background-color:#f1f3f6; color:#555; font-weight:600; }
        tr:nth-child(even) td { background-color:#fafafa; }
        .action-btn { padding:6px 12px; border-radius:8px; text-decoration:none; font-size:14px; transition:0.2s; }
        .edit-btn { background-color:#4caf50; color:white; }
        .edit-btn:hover { background-color:#388e3c; transform:translateY(-2px); }
        .delete-btn { background-color:#f44336; color:white; }
        .delete-btn:hover { background-color:#d32f2f; transform:translateY(-2px); }
        .add-btn { display:inline-block; margin:0 auto 20px; padding:10px 20px; background-color:#2196f3; color:white; text-decoration:none; border-radius:10px; transition:0.3s; }
        .add-btn:hover { background-color:#1976d2; transform:translateY(-2px); }
        form.filter-form { width:90%; max-width:1000px; margin:0 auto 20px; display:flex; justify-content:flex-start; gap:10px; flex-wrap:wrap; }
        form input[type="text"], form select { padding:8px 10px; border-radius:8px; border:1px solid #ccc; font-size:14px; outline:none; }
        form input[type="submit"] { background-color:#2196f3; color:white; border:none; border-radius:8px; padding:8px 15px; cursor:pointer; }
        form input[type="submit"]:hover { background-color:#1976d2; }
        .stock-low { color:red; font-weight:bold; }
        @media(max-width:800px){ th, td{ padding:10px 8px; } form.filter-form{ flex-direction:column; } }
    </style>
</head>
<body>

<h2>All Products</h2>

<div class="table-container">
    <a href="add_item.php" class="add-btn">Add New Item</a>

    <!-- Search & Category Filter Form -->
    <form method="get" class="filter-form">
        <input type="text" name="search" placeholder="Search by Name..." value="<?php echo htmlspecialchars($search); ?>">
        <select name="category">
            <option value="all">All Categories</option>
            <?php foreach($categories as $cat): 
                $selected = ($category == $cat) ? "selected" : "";
            ?>
                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $selected; ?>>
                    <?php echo htmlspecialchars($cat); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="submit" value="Filter">
    </form>

    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Category</th>
            <th>Purchase Price</th>
            <th>Selling Price</th>
            <th>Stock</th>
            <th>Actions</th>
        </tr>

        <?php if($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['item_id']; ?></td>
                    <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['category']); ?></td>
                    <td><?php echo number_format($row['purchase_price'],2); ?></td>
                    <td><?php echo number_format($row['selling_price'],2); ?></td>
                    <td class="<?php echo ($row['stock_quantity'] == 0) ? 'stock-low' : ''; ?>">
                        <?php echo $row['stock_quantity']; ?>
                    </td>
                    <td>
                        <a href="edit_item.php?id=<?php echo $row['item_id']; ?>" class="action-btn edit-btn">Edit</a>
                        <form method="post" style="display:inline-block;" onsubmit="return confirm('Are you sure you want to delete this item?');">
                            <input type="hidden" name="delete_id" value="<?php echo $row['item_id']; ?>">
                            <input type="submit" value="Delete" class="action-btn delete-btn">
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="7">No items found.</td></tr>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
<?php
$stmt->close();
$conn->close();
?>
