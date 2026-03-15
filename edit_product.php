<?php
include 'db.php';

$id = $_GET['id'];

$query = "SELECT * FROM products WHERE id=$id";
$result = mysqli_query($conn,$query);

$row = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Product</title>
</head>

<body>

<h2>Edit Product</h2>

<form action="update_product.php" method="POST">

<input type="hidden" name="id" value="<?php echo $row['id']; ?>">

<label>Product Name</label><br>
<input type="text" name="name" value="<?php echo $row['name']; ?>"><br><br>

<label>Price</label><br>
<input type="number" name="price" value="<?php echo $row['price']; ?>"><br><br>

<label>Category</label><br>
<input type="text" name="category" value="<?php echo $row['category']; ?>"><br><br>

<label>Description</label><br>
<textarea name="description"><?php echo $row['description']; ?></textarea><br><br>

<label>Image URL</label><br>
<input type="text" name="image" value="<?php echo $row['image']; ?>"><br><br>

<button type="submit">Update Product</button>

</form>

<br>
<a href="index.php">Back</a>

</body>
</html>