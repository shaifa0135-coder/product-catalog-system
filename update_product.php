<?php

include 'db.php';

$id = $_POST['id'];
$name = $_POST['name'];
$price = $_POST['price'];
$category = $_POST['category'];
$description = $_POST['description'];
$image = $_POST['image'];

$query = "UPDATE products SET 
name='$name',
price='$price',
category='$category',
description='$description',
image='$image'
WHERE id=$id";

mysqli_query($conn,$query);

header("Location:index.php");

?>