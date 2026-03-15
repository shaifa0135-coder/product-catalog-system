<!DOCTYPE html>
<html>
<head>
<title>Add Product</title>
</head>

<body>

<h2>Add New Product</h2>

<form action="insert_product.php" method="POST">

<label>Product Name</label><br>
<input type="text" name="name" required><br><br>

<label>Price</label><br>
<input type="number" name="price" required><br><br>

<label>Category</label><br>
<input type="text" name="category"><br><br>

<label>Description</label><br>
<textarea name="description"></textarea><br><br>

<label>Image URL</label><br>
<input type="text" name="image"><br><br>

<button type="submit">Add Product</button>

</form>

<br>

<a href="index.php">Back to Home</a>

</body>
</html>