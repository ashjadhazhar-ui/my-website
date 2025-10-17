<?php
include "db_connect.php";

if(isset($_POST['submit'])){
    $name = $conn->real_escape_string($_POST['supplier_name']);
    $contact = $conn->real_escape_string($_POST['contact_number']);
    $address = $conn->real_escape_string($_POST['address']);
    $type = $_POST['type'];

    $sql = "INSERT INTO suppliers (supplier_name, contact_number, address, type)
            VALUES ('$name', '$contact', '$address', '$type')";
    if($conn->query($sql)){
        $msg = "Supplier added successfully!";
    } else {
        $msg = "Error: ".$conn->error;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Supplier</title>
    <style>
        body{font-family:sans-serif; background:#f5f7fa; color:#333;}
        form{width:90%; max-width:600px; margin:50px auto; background:#fff; padding:25px; border-radius:15px; box-shadow:0 5px 20px rgba(0,0,0,0.05);}
        h2{text-align:center; margin-bottom:20px;}
        input, select, textarea{width:95%; padding:8px; margin:10px 0; border-radius:6px; border:1px solid #ccc;}
        input[type="submit"]{background:#2196f3; color:#fff; border:none; cursor:pointer; padding:10px 20px; border-radius:8px;}
        input[type="submit"]:hover{background:#1976d2;}
        p{background:#e8f5e9; border-left:6px solid #4caf50; padding:10px; margin-top:10px;}
    </style>
</head>
<body>

<h2>Add Supplier</h2>

<?php if(isset($msg)) echo "<p>$msg</p>"; ?>

<form method="post">
    <label>Supplier Name *</label>
    <input type="text" name="supplier_name" required>

    <label>Contact Number</label>
    <input type="text" name="contact_number">

    <label>Address</label>
    <textarea name="address" rows="3"></textarea>

    <label>Type</label>
    <select name="type">
        <option value="permanent">Permanent</option>
        <option value="temporary">Temporary</option>
    </select>

    <input type="submit" name="submit" value="Add Supplier">
</form>

</body>
</html>
