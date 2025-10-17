<?php
include "db_connect.php"; // Connect to database

// Delete supplier if delete_id is set
if(isset($_GET['delete_id'])){
    $id = $_GET['delete_id'];
    $conn->query("DELETE FROM suppliers WHERE supplier_id=$id");
    header("Location: view_suppliers.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Suppliers</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f9fafb;
            color: #333;
            margin: 0;
            padding: 40px;
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #1f2937;
        }

        a.add-btn {
            display: inline-block;
            padding: 10px 20px;
            font-size: 16px;
            font-weight: 500;
            text-decoration: none;
            color: #fff;
            background-color: #28a745; /* green button */
            border-radius: 5px;
            transition: background-color 0.3s, transform 0.2s;
            margin-bottom: 20px;
        }

        a.add-btn:hover {
            background-color: #218838;
            transform: translateY(-2px);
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
            padding: 12px 15px;
            text-align: left;
            font-size: 15px;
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

        td a {
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 500;
            margin-right: 5px;
        }

        .edit-btn {
            background-color: #f59e0b; /* amber orange */
            color: #111; /* dark text for contrast */
        }

        .edit-btn:hover {
            background-color: #d97706;
        }

        .delete-btn {
            background-color: #ef4444; /* red */
            color: #fff;
        }

        .delete-btn:hover {
            background-color: #b91c1c;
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
    <h2>All Suppliers</h2>
    <a href="add_supplier.php" class="add-btn">Add Supplier</a><br><br>
    <table border="1" cellpadding="10">
        <tr>
            <th>ID</th>
            <th>Supplier Name</th>
            <th>Type</th>
            <th>Contact Number</th>
            <th>Address</th>
            <th>Actions</th>
        </tr>

        <?php
        $result = $conn->query("SELECT * FROM suppliers ORDER BY created_at DESC");

        while($row = $result->fetch_assoc()){
            echo "<tr>";
            echo "<td>".$row['supplier_id']."</td>";
            echo "<td>".$row['supplier_name']."</td>";
            echo "<td>".$row['type']."</td>";
            echo "<td>".$row['contact_number']."</td>";
            echo "<td>".$row['address']."</td>";
            echo "<td>
                    <a href='add_supplier.php?edit_id=".$row['supplier_id']."' class='edit-btn'>Edit</a>
                    <a href='view_suppliers.php?delete_id=".$row['supplier_id']."' onclick=\"return confirm('Are you sure?')\" class='delete-btn'>Delete</a>
                  </td>";
            echo "</tr>";
        }
        ?>
    </table>
</body>
</html>
