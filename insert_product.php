<?php

include 'db.php';

$name = $_POST['name'];
$price = $_POST['price'];
$category = $_POST['category'];
$description = $_POST['description'];
$image = $_POST['image'];

$query = "INSERT INTO products(name,price,category,description,image)
VALUES('$name','$price','$category','$description','$image')";

mysqli_query($conn,$query);

header("Location:index.php");

?>