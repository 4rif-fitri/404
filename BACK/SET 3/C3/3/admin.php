<?php
$conn = mysqli_connect("localhost","root","","asd");
if(!$conn){ die("ERROR!"); }
$posts = "";

if (isset($_POST["save"])) {
	$title = trim($_POST["title"]);
	$content = trim($_POST["content"]);

	if(empty($title) || empty($content)){
		echo "Please Input All";
	}else{
		$sql = "INSERT INTO posts(title, content) VALUE (?,?)";
		$stmt = $conn->prepare($sql);
		$stmt-> bind_param("ss", $title, $content);
		
		if($stmt->execute()){
			echo "Post Created!";
		}else{
			echo "Fail!";
		}
	}
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Document</title>
	<style>
		* {
			padding: 0;
			margin: 0;
			box-sizing: border-box;
			font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
		}

		form {
			display: flex;
			flex-direction: column;
			width: 300px;
			gap: 0.5rem;
		}
	</style>
</head>

<body>
	<form action="" method="POST">
		<h2>Create Post</h2>
		<input type="text" name="title">
		<textarea rows="7" name="content"></textarea>
		<button name="save" type="submit">Save</button>
	</form>

</body>

</html>