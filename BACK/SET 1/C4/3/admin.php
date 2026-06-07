<?php
require "db.php";

if (isset($_POST["create"])) {

	$question = $_POST["question"];

	mysqli_query(
		$conn,
		"INSERT INTO polls(question)
         VALUES('$question')"
	);

	$pollId = mysqli_insert_id($conn);

	for ($i = 1; $i <= 4; $i++) {

		$option = $_POST["option$i"];

		mysqli_query(
			$conn,
			"INSERT INTO options
            (poll_id, option_text)
            VALUES
            ($pollId,'$option')"
		);
	}

	header("Location:index.php");
	exit;
}
?>

<form method="POST">

	<input
		type="text"
		name="question"
		placeholder="Question"
		required>

	<br><br>

	<input type="text" name="option1" placeholder="Option 1" required><br><br>
	<input type="text" name="option2" placeholder="Option 2" required><br><br>
	<input type="text" name="option3" placeholder="Option 3" required><br><br>
	<input type="text" name="option4" placeholder="Option 4" required><br><br>

	<button name="create">
		Create Poll
	</button>

</form>