<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

$conn = mysqli_connect("localhost", "root", "", "asd");
if (!$conn) {
	die("Fail!");
}

$errors = [];
$success = "";
$admin_email = "dopymonster@gmail.com";

if(
	$_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["delete"])
){
	echo $_POST["id"];
	$id = (int)$_POST["id"];

	$stmt = mysqli_prepare($conn, "
        DELETE FROM contact_submissions
        WHERE id = ?
    ");

	mysqli_stmt_bind_param($stmt, "i", $id);

	mysqli_stmt_execute($stmt);

	header("Location: " . $_SERVER["PHP_SELF"]);
	exit();
}

if (
	$_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["submit"])
) {
	$name = trim($_POST["name"]);
	$email = trim($_POST["email"]);
	$subject = trim($_POST["subject"]);
	$message = trim($_POST["message"]);

	if ((empty($name)) || empty($email) || empty($subject) || empty($message)) {
		$errors[] = "Semua input mesti di isi";
		echo "Semua input mesti di isi";
	}
	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$errors[] = "Format email tidak sah";
		echo "Format email tidak sah";
	}
	if (strlen($message) < 10) {
		$errors[] = "Message mestilah lebih 10 aksara";
		echo "Message mestilah lebih 10 aksara";
	}

	if (empty($errors)) {

		$emailBody = "
			Name: $name

			Email: $email

			Subject: $subject

			Message:
			$message
		";

		$mail = new PHPMailer(true);

		$mail->isSMTP();
		$mail->Host = "smtp.gmail.com";
		$mail->SMTPAuth = true;
		$mail->Username = "dopymonster@gmail.com";
		$mail->Password = "sssssssssssssss";
		$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
		$mail->Port = 587;

		$mail->setFrom("dopymonster@gmail.com", "Contact Form");
		$mail->addReplyTo($email, $name);
		$mail->addAddress($admin_email);

		$mail->Subject = $subject;
		$mail->Body = $emailBody;

		$email_sent = 0;
		try {
			$mail->send();
			$email_sent = 1;
			echo "Email berjaya dihantar";
		} catch (Exception $e) {
			echo "Error: " . $mail->ErrorInfo;
		}
		$stmt = mysqli_prepare($conn, "
					INSERT INTO contact_submissions
					(name, email, subject, message, email_sent)
					VALUE (?,?,?,?,?)
				");

		mysqli_stmt_bind_param(
			$stmt,
			"ssssi",
			$name,
			$email,
			$subject,
			$message,
			$email_sent
		);

		mysqli_stmt_execute($stmt);
	}
}

$result = mysqli_query($conn, " SELECT * FROM contact_submissions ");
// var_dump($result);
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Document</title>
	<style>
		form {
			display: flex;
			flex-direction: column;
			gap: 0.5rem;
			width: 300px;
		}

		form>* {
			padding: 0.5rem;
		}
	</style>
</head>

<body>
	<form action="" method="POST">
		<input type="text" placeholder="Name" name="name" id="name" required>
		<input type="email" placeholder="Email" name="email" id="email" required>
		<input type="text" placeholder="Subject" name="subject" id="subject" reqrequireduire>
		<input min="10" type="text" placeholder="Message" name="message" id="message" required>
		<button name="submit" type="submit">Submit</button>
	</form>

	<table>
		<thead>
			<th>Name</th>
			<th>Email</th>
			<th>Subject</th>
			<th>Date</th>
			<th>Action</th>
		</thead>
		<tbody>
			<?php while ($row = mysqli_fetch_assoc($result)) : ?>

				<tr>
					<td><?= htmlspecialchars($row["name"]) ?></td>
					<td><?= htmlspecialchars($row["email"]) ?></td>
					<td><?= htmlspecialchars($row["subject"]) ?></td>
					<td><?= htmlspecialchars($row["submitted_at"]) ?></td>
					<td>
						<form action="" method="POST">
							<input hidden type="text" name="id" id="id" value="<?= $row["id"] ?>">
							<button name="delete" type="submit">Delete</button>
						</form>
					</td>
				</tr>

			<?php endwhile ?>
		</tbody>
	</table>
</body>

</html>