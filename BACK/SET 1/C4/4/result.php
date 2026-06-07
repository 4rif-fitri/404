<?php

$conn = mysqli_connect("localhost", "root", "", "asd");

$poll_id = $_GET["poll"];

$poll = mysqli_fetch_assoc(
	mysqli_query(
		$conn,
		"SELECT * FROM polls WHERE id='$poll_id'"
	)
);

$options = mysqli_query(
	$conn,
	"SELECT * FROM options WHERE poll_id='$poll_id'"
);

$total = mysqli_fetch_assoc(
	mysqli_query(
		$conn,
		"SELECT SUM(votes) total
		 FROM options
		 WHERE poll_id='$poll_id'"
	)
)["total"];
$total = $total["total"] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Document</title>
</head>

<body>
	<h2><?= $poll["question"] ?></h2>

	<?php while ($row = mysqli_fetch_assoc($options)): ?>

		<?php
		$percent = 0;

		if ($total > 0) {
			$percent = ($row["votes"] / $total) * 100;
		}
		?>

		<p>
			<?= $row["option_text"] ?>
			(<?= $row["votes"] ?> votes)
			<?= round($percent, 2) ?>%
		</p>

		<div style="
	width:300px;
	background:#ddd;
	height:25px;
">

			<div style="
	width:<?= $percent ?>%;
	background:green;
	height:25px;
"></div>

		</div>

	<?php endwhile ?>

	<h4>Total Votes: <?= $total ?></h4>
</body>

</html>