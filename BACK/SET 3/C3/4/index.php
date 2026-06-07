<?php

$conn = mysqli_connect("localhost", "root", "", "asd");
if (!$conn) {
	die("FAIL");
}
$AllPost = "";
$post = "";
$commenets = "";

if (isset($_POST["submit"])) {

	$id = $_POST["id"];
	$name = trim($_POST["name"]);
	$email =  trim($_POST["email"]);
	$comment_text = trim($_POST["comment_text"]);

	if (empty($name) || empty($email) || empty($comment_text)) {
		echo "Plase Fill All Inpus!";
	}else if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
		echo "INVALID EMAIL!";
	}
	else if (strlen($comment_text) < 10) {
		echo "MORE COMMENT PLEASE!";
	}
	else {

		$sql = "	INSERT INTO comments 
				(post_id, name, email, comment_text)
		 		VALUES (?,?,?,?)";

		$stmet = $conn->prepare($sql);
		$stmet->bind_param("isss", $id, $name, $email, $comment_text);
		$stmet->execute();

		header("Location: index.php?id=" . $id);
		exit;
		}
} else if (isset($_GET["id"])) {

	$id = $_GET["id"];

	$sql = "SELECT * FROM posts WHERE id = ?";
	$stmt = $conn->prepare($sql);
	$stmt->bind_param("i", $id);
	$stmt->execute();
	$post = $stmt->get_result();
	$post = $post->fetch_assoc();

	$sql = "SELECT * FROM comments WHERE post_id = ?";
	$stmt = $conn->prepare($sql);
	$stmt->bind_param("i", $id);
	$stmt->execute();
	$commenets = $stmt->get_result();
} else {

	$sql = "
		SELECT posts.*, COUNT(comments.id) AS total_comments
		FROM posts LEFT JOIN comments
		ON posts.id = comments.post_id
		GROUP BY posts.id
	";
	$stmt = $conn->prepare($sql);
	$stmt->execute();
	$AllPost = $stmt->get_result();
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Document</title>
	<style>
		form {
			background-color: gray;
			padding: 0.5rem;
			border-radius: 10px;
			margin: 0.5rem 0;
			display: flex;
			flex-direction: column;
			gap: 0.5rem;
		}

		section {
			background-color: lightgoldenrodyellow;
			padding: 0.5rem;
			border-radius: 10px;
			margin: 0.5rem 0;
		}

		article {
			background-color: lightblue;
			padding: 0.5rem;
			border-radius: 10px;
			margin: 0.5rem 0;
		}
	</style>

</head>

<body>
	<a href="./admin.php">Admin</a>
	<?php if (!empty($AllPost)) : ?>

		<?php while ($row = $AllPost->fetch_assoc()) : ?>
			<article>	
				<h3>Title: <?= $row["title"] ?></h3>
				<p>Content: <?= substr($row["content"], 0, 100) ?></p>
				<p>comment Count: <?= $row["total_comments"] ?></p>
				<small>Create at <?= $row["created_at"] ?></small>
				<br>
				<a href="./index.php?id=<?= $row["id"] ?>">Read more</a>
			</article>
		<?php endwhile ?>

	<?php elseif (!empty($post)) : ?>

		<section>
			<h3>Title: <?= $post["title"] ?></h3>
			<p>Content: <?= $post["content"] ?></p>
			<small>Create at <?= $post["created_at"] ?></small>
		</section>

		<form action="" method="post">
			<h3>Add Comment</h3>
			<input hidden type="text" name="id" value="<?= $id ?>">
			<input type="text" name="name">
			<input type="email" name="email">
			<textarea name="comment_text"></textarea>
			<button type="submit" name="submit">Add Comment</button>
		</form>

		<?php while ($row = $commenets->fetch_assoc()) : ?>
			<article>
				<h4>Name: <?= $row["name"] ?></h4>
				<p>Comment <?= $row["comment_text"] ?></p>
				<small>Email: <?= $row["email"] ?></small>
			</article>
		<?php endwhile ?>

	<?php endif ?>
</body>

</html>