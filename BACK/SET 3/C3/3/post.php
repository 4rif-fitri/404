<?php
$conn = mysqli_connect("localhost", "root", "", "asd");
if (!$conn) {
	die("FAIL!");
}

if(isset($_POST["submit"])){
	$id = trim($_POST["id"]);
	$name = trim($_POST["name"]);
	$email = trim($_POST["email"]);

	if(empty($name) || empty($email)){
		echo "Please Fill All Input!";
	}else{
		$sql = "INSERT INTO "
	}
}

$id = $_GET["id"];
$sql = "SELECT * FROM posts WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$post = $result->fetch_assoc();

$sql = "SELECT * FROM comments WHERE post_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$comments = $result->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Document</title>
	<style>
		form{
			display: flex;
			flex-direction: column;
		}
	</style>
</head>

<body>
	<h2>The Post</h2>
	<h2><?= htmlspecialchars($post["title"]) ?></h2>

	<p><?= nl2br(htmlspecialchars($post["content"])) ?></p>

	<small><?= $post["created_at"] ?></small>


	<form action="" method="post">
		<h4>Comment Here</h4>
		<input type="text" name="id" hidden>
		<input type="text" name="name">
		<input type="email" name="email">
		<textarea name="comment"></textarea>
		<button type="submit" name="submit">Submit</button>
	</form>
</body>

</html>