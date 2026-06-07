<?php
$conn = mysqli_connect("localhost", "root", "", "asd");
if (!$conn) {
	die("Fail!");
}

$sql = "SELECT * FROM posts";
$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Document</title>
	<style>
		*{padding: 0;margin: 0;box-sizing: border-box;}
		article{
			background-color: #eee;
			padding: 0.5rem;
			border-radius: 10px;
		}
	</style>
</head>

<body>
	<?php include("./header.php"); ?>

	<h2>All Post</h2>
	<?php while ($row = $result->fetch_assoc()) : ?>
		<article>
			<h3>Title: <?= $row['title'] ?></h3>
			<p>Content: <?= substr($row['content'],0,100) ?></p>
			<small>Create at <?= $row['created_at'] ?></small>
			<br>
			<a href="post.php?id=<?= $row['id'] ?>">Read More</a>
		</article>
	<?php endwhile ?>
</body>

</html>