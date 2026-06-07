<?php

$conn = mysqli_connect("localhost", "root", "", "asd");
if (!$conn) {
	die("FAIL");
}
$polls = "";
$errors = "";


if (isset($_GET["delete"])) {
	$id = $_GET["delete"];
	mysqli_query($conn, "DELETE FROM polls WHERE id = '$id'");
} else if (isset($_GET["result"])) {

	$id = (int)$_GET["result"];

	$poll = mysqli_fetch_assoc(
		mysqli_query(
			$conn,
			"SELECT * FROM polls WHERE id = $id"
		)
	);

	$options = mysqli_query(
		$conn,
		"SELECT * FROM options WHERE poll_id = $id"
	);
} else if (isset($_POST["create"])) {
	$question = trim($_POST["question"]);
	$c1 = trim($_POST["c1"]);
	$c2 = trim($_POST["c2"]);
	$c3 = trim($_POST["c3"]);
	$c4 = trim($_POST["c4"]);

	if (
		empty($question) || empty($c1) ||
		empty($c2) || empty($c3) || empty($c4)
	) {

		$errors = "All fields required!";
	} else {

		mysqli_query(
			$conn,
			"INSERT INTO polls(question)
			VALUES('$question')"
		);

		$poll_id = mysqli_insert_id($conn);

		mysqli_query(
			$conn,
			"INSERT INTO options(poll_id,option_text,votes)
			VALUES
			($poll_id,'$c1',0),
			($poll_id,'$c2',0),
			($poll_id,'$c3',0),
			($poll_id,'$c4',0)"
		);

		header("Location: admin.php");
		exit;
	}
}
$polls = mysqli_query($conn, "SELECT * FROM polls");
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
		}

		body {
			display: flex;
			flex-direction: column;
			gap: 1rem;
		}

		form {
			background-color: lightcyan;
			padding: 1rem;
		}

		article {
			background-color: lightcyan;
			padding: 1rem;
		}
	</style>
</head>

<body>
	<h2>Admin Page</h2>
	<?php if (!empty($errors)) : ?>
		<h5><?= $errors ?></h5>
	<?php endif ?>

	<?php if (isset($poll)): ?>
		<a href="./admin.php">Back</a>
		<h2><?= $poll["question"] ?></h2>

		<?php
		$totalVotes = 0;

		$temp = mysqli_query(
			$conn,
			"SELECT SUM(votes) total
     		FROM options
     		WHERE poll_id = $id"
		);

		$row = mysqli_fetch_assoc($temp);
		$totalVotes = $row["total"];
		?>

		<?php while ($opt = mysqli_fetch_assoc($options)): ?>

			<?php $percent = $totalVotes > 0 ? ($opt["votes"] / $totalVotes) * 100 : 0; ?>

			<p>
				<?= $opt["option_text"] ?>(<?= $opt["votes"] ?> votes)
			</p>

			<div style=" width:300px; background:#ddd; height:20px;">
				<div style=" width:<?= $percent ?>%; background:green; height:20px;"></div>
				<!-- <div style=" width:50%; background:green; height:20px;"></div> -->
			</div>

		<?php endwhile; ?>

	<?php elseif ($polls) : ?>
		<form action="" method="POST">
			<h4>Add Poll</h4>
			<div>
				<label for="question">Question</label>
				<input type="text" name="question">
			</div>
			<div>
				<label for="c1">Option 1</label>
				<input type="text" name="c1">
			</div>
			<div>
				<label for="c2">Option 2</label>
				<input type="text" name="c2">
			</div>
			<div>
				<label for="c3">Option 3</label>
				<input type="text" name="c3">
			</div>
			<div>
				<label for="c4">Option 4</label>
				<input type="text" name="c4">
			</div>
			<button name="create" type="submit">Create Poll</button>
		</form>

		<?php while ($row = mysqli_fetch_assoc($polls)) : ?>
			<article>
				<h4><?= $row["question"] ?></h4>
				<a href="./admin.php?result=<?= $row["id"] ?>">Result</a>
				<a href="./admin.php?delete=<?= $row["id"] ?>">Delete</a>
			</article>
		<?php endwhile ?>

	<?php endif ?>

</body>

</html>