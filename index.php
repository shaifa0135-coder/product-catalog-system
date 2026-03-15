<?php
include 'db.php';
?>

<!DOCTYPE html>
<html>
<head>
<title>Product Catalog</title>
</head>

<body>

<h1>Smart Product Catalog</h1>

<a href="add_product.php">Add New Product</a>

<br><br>

<table border="1">

<tr>
<th>ID</th>
<th>Name</th>
<th>Price</th>
<th>Category</th>
<th>Action</th>
</tr>

<?php

$query = "SELECT * FROM products";
$result = mysqli_query($conn,$query);

while($row = mysqli_fetch_assoc($result)){

?>

<tr>

<td><?php echo $row['id']; ?></td>

<td>
<a href="product_details.php?id=<?php echo $row['id']; ?>">
<?php echo $row['name']; ?>
</a>
</td>

<td><?php echo $row['price']; ?></td>

<td><?php echo $row['category']; ?></td>

<td>

<a href="edit_product.php?id=<?php echo $row['id']; ?>">Edit</a>

|

<a href="delete_product.php?id=<?php echo $row['id']; ?>">Delete</a>

</td>

</tr>

<?php } ?>

</table>

</body>
</html>