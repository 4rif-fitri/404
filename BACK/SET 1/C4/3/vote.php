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

$ip = $_SERVER["REMOTE_ADDR"];

if (isset($_POST["vote"])) {

	$optionId = $_POST["option"];

	$check = mysqli_query(
		$conn,
		"SELECT *
        FROM votes
        WHERE poll_id=$pollId
        AND ip_address='$ip'"
	);

	if (
		mysqli_num_rows($check) > 0 ||
		isset($_SESSION["voted_$pollId"])
	) {
		echo "You already voted.";
	} else {

		mysqli_query(
			$conn,
			"INSERT INTO votes
            (poll_id,option_id,ip_address)
            VALUES
            ($pollId,$optionId,'$ip')"
		);

		mysqli_query(
			$conn,
			"UPDATE options
            SET votes=votes+1
            WHERE id=$optionId"
		);

		$_SESSION["voted_$pollId"] = true;

		header(
			"Location:result.php?id=$pollId"
		);
		exit;
	}
}

$options = mysqli_query(
	$conn,
	"SELECT *
    FROM options
    WHERE poll_id=$pollId"
);
?>

<h2>
	<?= $poll["question"] ?>
</h2>

<form method="POST">

	<?php while ($row = mysqli_fetch_assoc($options)): ?>

		<label>

			<input
				type="radio"
				name="option"
				value="<?= $row["id"] ?>"
				required>

			<?= $row["option_text"] ?>

		</label>

		<br>

	<?php endwhile; ?>

	<br>

	<button name="vote">
		Vote
	</button>

</form>