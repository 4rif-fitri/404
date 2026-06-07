<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "asd");
if (!$conn) {
	die("FAIL");
}


$polls = "";

if (isset($_GET["poll"])) {
	$poll_id = $_GET["poll"];

	$polls = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM polls WHERE id = '$poll_id'"));
	$options = mysqli_query($conn, "SELECT * FROM options WHERE poll_id = '$poll_id'");
} else {
	$polls = mysqli_query($conn, "SELECT * FROM polls");
}

if (isset($_POST["vote"])) {

	$poll_id = $_POST["poll_id"];
	$option_id = $_POST["option"] ?? "";

	if (empty($option_id)) {
		echo "Please select an option";
	} else {
		$ip = $_SERVER["REMOTE_ADDR"];

		$check = mysqli_query($conn,
			"SELECT * FROM votes
     		WHERE poll_id='$poll_id'
     		AND ip_address='$ip'");

		if (mysqli_num_rows($check) > 0) {
			echo "You already voted.";
		}else{
			mysqli_query(
				$conn,
				"UPDATE options 
				SET votes = votes + 1
				WHERE id = '$option_id'"
			);
	
	
			mysqli_query(
				$conn,
				"INSERT INTO votes
				    (poll_id, option_id, ip_address, voted_at)
				    VALUES ('$poll_id','$option_id','$ip',NOW())
				"
			);
			
			$_SESSION["voted_$poll_id"] = true;

			if (
				isset($_SESSION["voted_$poll_id"]) ||
				mysqli_num_rows($check) > 0
			) {
				echo "You already voted.";
			}

			header("Location: result.php?poll=$poll_id");
			exit;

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
</head>

<body>
	<?php if (isset($_GET["poll"])) : ?>

		<form method="POST">
			<h2><?= $polls["question"] ?></h2>
			<input type="hidden" name="poll_id" value="<?= $poll_id ?>">

			<?php while ($row = mysqli_fetch_assoc($options)) : ?>
				<label for=""><?= $row["option_text"] ?>
					<input type="radio" name="option" value="<?= $row["id"] ?>">
					<br>
				</label>
			<?php endwhile ?>
			<button name="vote" type="submit">Vote</button>
		</form>

	<?php else : ?>
		<h1>All Polls</h1>
		<hr>
		<?php while ($row = mysqli_fetch_assoc($polls)) : ?>
			<h3><?= $row["question"] ?></h3>
			<a href="./index.php?poll=<?= $row["id"] ?>">Vote</a>
		<?php endwhile ?>
	<?php endif ?>
</body>

</html>