<?php
require "db.php";

$result = mysqli_query(
	$conn,
	"SELECT * FROM polls ORDER BY id DESC"
);
?>

<h1>All Polls</h1>

<a href="admin.php">
	Create Poll
</a>

<hr>

<?php while ($poll = mysqli_fetch_assoc($result)): ?>

	<h3>
		<?= $poll["question"] ?>
	</h3>

	<a href="vote.php?id=<?= $poll["id"] ?>">
		Vote
	</a>

	|

	<a href="result.php?id=<?= $poll["id"] ?>">
		Result
	</a>

	|

	<a href="delete.php?id=<?= $poll["id"] ?>">
		Delete
	</a>

	<hr>

<?php endwhile; ?>