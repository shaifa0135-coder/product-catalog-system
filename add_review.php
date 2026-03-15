<?php

include 'db.php';

$product_id = $_POST['product_id'];
$reviewer_name = $_POST['reviewer_name'];
$rating = $_POST['rating'];
$comment = $_POST['comment'];

$query = "INSERT INTO reviews(product_id,reviewer_name,rating,comment)
VALUES('$product_id','$reviewer_name','$rating','$comment')";

mysqli_query($conn,$query);

header("Location:product_details.php?id=$product_id");

?>