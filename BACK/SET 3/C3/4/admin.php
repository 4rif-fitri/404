<?php
$conn = mysqli_connect("localhost", "root", "", "asd");
if (!$conn) die("FAIL");

$AllPost = null;
$post = null;
$comments = null;

/* =========================
   HANDLE DELETE COMMENT
========================= */
if (isset($_POST["deleteComment"])) {

	$comment_id = $_POST["id"];

	// ambil post_id dulu (untuk redirect balik)
	$stmt = $conn->prepare("SELECT post_id FROM comments WHERE id = ?");
	$stmt->bind_param("i", $comment_id);
	$stmt->execute();
	$result = $stmt->get_result();
	$row = $result->fetch_assoc();
	$post_id = $row["post_id"] ?? null;

	// delete comment
	$stmt = $conn->prepare("DELETE FROM comments WHERE id = ?");
	$stmt->bind_param("i", $comment_id);
	$stmt->execute();

	header("Location: admin.php?id=" . $post_id);
	exit;
}

/* =========================
   HANDLE DELETE POST
========================= */
if (isset($_POST["deletePost"])) {

	$id = $_POST["id"];

	$stmt = $conn->prepare("DELETE FROM posts WHERE id = ?");
	$stmt->bind_param("i", $id);
	$stmt->execute();

	header("Location: admin.php");
	exit;
}

/* =========================
   HANDLE ADD POST
========================= */
if (isset($_POST["add"])) {

	$title = trim($_POST["title"]);
	$content = trim($_POST["content"]);

	$stmt = $conn->prepare("INSERT INTO posts (title, content) VALUES (?, ?)");
	$stmt->bind_param("ss", $title, $content);
	$stmt->execute();

	header("Location: admin.php");
	exit;
}

/* =========================
   VIEW SINGLE POST
========================= */
if (isset($_GET["id"])) {

	$id = $_GET["id"];

	// post
	$stmt = $conn->prepare("SELECT * FROM posts WHERE id = ?");
	$stmt->bind_param("i", $id);
	$stmt->execute();
	$post = $stmt->get_result()->fetch_assoc();

	// comments
	$stmt = $conn->prepare("SELECT * FROM comments WHERE post_id = ?");
	$stmt->bind_param("i", $id);
	$stmt->execute();
	$comments = $stmt->get_result();

	/* =========================
   LIST ALL POSTS
========================= */
} else {

	$sql = "
        SELECT posts.*, COUNT(comments.id) AS total_comments
        FROM posts
        LEFT JOIN comments ON posts.id = comments.post_id
        GROUP BY posts.id, posts.title, posts.content, posts.created_at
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
	<title>Admin</title>
	<style>
		body>form {
			background: gray;
			padding: 10px;
			margin: 10px 0;
			display: flex;
			flex-direction: column;
			gap: 5px;
			border-radius: 10px;
		}

		section {
			background: lightgoldenrodyellow;
			padding: 10px;
			margin: 10px 0;
			border-radius: 10px;
		}

		article {
			background: lightblue;
			padding: 10px;
			margin: 10px 0;
			border-radius: 10px;
		}
	</style>
</head>

<body>

	<?php if (!isset($_GET["id"])): ?>

		<!-- ADD POST -->
		<form method="POST">
			<input type="text" name="title" placeholder="Title" required>
			<textarea name="content" placeholder="Content" required></textarea>
			<button type="submit" name="add">Add Post</button>
		</form>

		<!-- LIST POSTS -->
		<?php while ($row = $AllPost->fetch_assoc()): ?>
			<article>
				<h3><?= $row["title"] ?></h3>
				<p><?= substr($row["content"], 0, 100) ?></p>
				<p>Comments: <?= $row["total_comments"] ?></p>
				<small><?= $row["created_at"] ?></small>

				<br>

				<a href="admin.php?id=<?= $row["id"] ?>">Read more</a>

				<form method="POST">
					<input type="hidden" name="id" value="<?= $row["id"] ?>">
					<button type="submit" name="deletePost">Delete Post</button>
				</form>
			</article>
		<?php endwhile; ?>

	<?php else: ?>

		<!-- SINGLE POST -->
		<section>
			<h2><?= $post["title"] ?></h2>
			<p><?= $post["content"] ?></p>
			<small><?= $post["created_at"] ?></small>
		</section>

		<!-- COMMENTS -->
		<?php while ($row = $comments->fetch_assoc()): ?>
			<article>
				<h4><?= $row["name"] ?></h4>
				<p><?= $row["comment_text"] ?></p>
				<small><?= $row["email"] ?></small>

				<form method="POST">
					<input type="hidden" name="id" value="<?= $row["id"] ?>">
					<button type="submit" name="deleteComment">Delete</button>
				</form>
			</article>
		<?php endwhile; ?>

	<?php endif; ?>

</body>

</html>