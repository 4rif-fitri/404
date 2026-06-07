<?php
require "db.php";

$pollId = $_GET["id"];

$poll = mysqli_fetch_assoc(
	mysqli_query(
		$conn,
		"SELECT * FROM polls
        WHERE id=$pollId"
	)
);

$options = mysqli_query(
	$conn,
	"SELECT *
    FROM options
    WHERE poll_id=$pollId"
);

$totalVotes = 0;

$temp = mysqli_query(
	$conn,
	"SELECT *
    FROM options
    WHERE poll_id=$pollId"
);

while ($row = mysqli_fetch_assoc($temp)) {
	$totalVotes += $row["votes"];
}
?>

<h2>
	<?= $poll["question"] ?>
</h2>

<p>
	Total Votes:
	<?= $totalVotes ?>
</p>

<?php while ($row = mysqli_fetch_assoc($options)): ?>

	<?php
	$percentage = 0;

	if ($totalVotes > 0) {
		$percentage =
			($row["votes"] / $totalVotes) * 100;
	}
	?>

	<p>

		<?= $row["option_text"] ?>

		-
		<?= $row["votes"] ?>

		votes

		(
		<?= round($percentage, 2) ?>%
		)

	</p>

	<div
		style="
height:20px;
width:<?= $percentage ?>%;
background:blue;
margin-bottom:10px;
">
	</div>

<?php endwhile; ?>