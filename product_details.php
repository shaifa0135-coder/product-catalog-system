<?php
include 'db.php';

$id = $_GET['id'];

$product_query = "SELECT * FROM products WHERE id=$id";
$product_result = mysqli_query($conn,$product_query);
$product = mysqli_fetch_assoc($product_result);

$review_query = "SELECT * FROM reviews WHERE product_id=$id";
$reviews = mysqli_query($conn,$review_query);
?>

<!DOCTYPE html>
<html>
<head>
<title>Product Details</title>
</head>

<body>

<h2><?php echo $product['name']; ?></h2>

<img src="<?php echo $product['image']; ?>" width="200">

<p><b>Price:</b> $<?php echo $product['price']; ?></p>

<p><b>Category:</b> <?php echo $product['category']; ?></p>

<p><b>Description:</b> <?php echo $product['description']; ?></p>

<hr>

<h3>Reviews</h3>

<?php
while($review = mysqli_fetch_assoc($reviews)){
?>

<p>
<b><?php echo $review['reviewer_name']; ?></b>
(⭐ <?php echo $review['rating']; ?>/5)
</p>

<p><?php echo $review['comment']; ?></p>

<hr>

<?php } ?>

<h3>Add Review</h3>

<form action="add_review.php" method="POST">

<input type="hidden" name="product_id" value="<?php echo $id; ?>">

<label>Your Name</label><br>
<input type="text" name="reviewer_name"><br><br>

<label>Rating (1-5)</label><br>
<input type="number" name="rating" min="1" max="5"><br><br>

<label>Comment</label><br>
<textarea name="comment"></textarea><br><br>

<button type="submit">Submit Review</button>

</form>

<br>

<a href="index.php">Back to Products</a>

</body>
</html>