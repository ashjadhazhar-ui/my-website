<?php
$host = "localhost"; // server
$user = "root";      // default MySQL username
$pass = "";          // default password is empty
$db = "business"; // your database name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "Connected successfully!";
?>
