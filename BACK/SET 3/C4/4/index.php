<?php
$conn = mysqli_connect("localhost", "root", "", "asd");
if (!$conn) {
	die("FAIL");
}

$selectedDate = $_GET["date"] ?? "";
$bookedSlots = [];

if (!empty($selectedDate)) {

	$sql = "
    SELECT booking_time
    FROM bookings
    WHERE booking_date = ?
    AND status='Booked'
    ";

	$stmt = $conn->prepare($sql);
	$stmt->bind_param("s", $selectedDate);
	$stmt->execute();

	$result = $stmt->get_result();

	while ($row = $result->fetch_assoc()) {
		$bookedSlots[] = $row["booking_time"];
	}
}



if (isset($_POST["submit"])) {
	$service = trim($_POST["service"] ?? "");
	$date = trim($_POST["date"] ?? "");
	$time = trim($_POST["time"] ?? "");
	$name = trim($_POST["name"] ?? "");
	$email = trim($_POST["email"] ?? "");
	$tel = trim($_POST["tel"] ?? "");

	// print_r($_POST);
	if (
		empty($service) || empty($date) ||
		empty($time)	|| empty($name) ||
		empty($email)  || empty($tel)
	) {
		echo "All Input Must Not Null!";
	} else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		echo "INVALID EMAIL!";
	} else if ($date < date("Y-m-d")) {
		echo "Date cannot be in the past.";
	} else {


		$sql = " 	
		SELECT *
			FROM bookings
			WHERE booking_date = ?
			AND booking_time = ?
			AND status = 'Booked'
			";
		$stmt = $conn->prepare($sql);
		$stmt->bind_param("ss", $date, $time);
		$stmt->execute();
		$result = $stmt->get_result();

		if ($result->num_rows > 0) {
			echo "Sorry, time slot already booked.";
		} else {

			$sql = "
				INSERT INTO bookings	
					(service_id, customer_name,
					customer_email, customer_phone,
					booking_date, booking_time, status )
					VALUES (?,?,?,?,?,?,'Booked')
				";

			$stmt = $conn->prepare($sql);

			$stmt->bind_param(
				"isssss",
				$service,
				$name,
				$email,
				$tel,
				$date,
				$time
			);

			$stmt->execute();

			header("Location: index.php");
			exit;
		}
	}
}
if (isset($_POST["cancel"])) {

	$id = $_POST["id"];

	$sql = "	UPDATE bookings
    			SET status='Cancelled'
    			WHERE id=?
    		";

	$stmt = $conn->prepare($sql);
	$stmt->bind_param("i", $id);
	$stmt->execute();

	header("Location: index.php");
	exit;
}

$sql = "SELECT * FROM services";
$stmt = $conn->prepare($sql);
$stmt->execute();
$servies = $stmt->get_result();

$filterDate = $_GET["filterDate"] ?? "";
$filterService = $_GET["filterService"] ?? "";

$sql = "
	SELECT
    	bookings.*,
    	services.name AS service_name
	FROM bookings
	JOIN services
	ON bookings.service_id = services.id
	WHERE 1=1
";

if (!empty($filterDate)) {
	$sql .= " AND booking_date = '$filterDate'";
}

if (!empty($filterService)) {
	$sql .= " AND service_id = '$filterService'";
}
$stmt = $conn->prepare($sql);
$stmt->execute();
$bookings = $stmt->get_result();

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

		form {
			padding: 1rem;
			display: flex;
			flex-direction: column;
			gap: 0.5rem;
			width: 250px;
		}

		form input,
		form select {
			width: 100%;
		}

		table {
			width: 100%;
			border-collapse: collapse;
		}

		table th,
		table td {
			padding: 0.2rem;
		}
	</style>
</head>

<body>
	<form action="" method="POST">
		<label for="service">Service
			<select name="service" id="service">
				<option selected disabled value="">Select Service</option>
				<?php while ($row = $servies->fetch_assoc()) : ?>
					<option value="<?= $row["id"] ?>"><?= $row["name"] ?></option>
				<?php endwhile ?>
			</select>
		</label>

		<label for="date">Date
			<input id="date" type="date" name="date" min="<?= date('Y-m-d') ?>" onchange="this.form.submit()">
		</label>

		<label for="time">Time Slot
			<select id="time" name="time">
				<option selected disabled value="">time slot</option>
				<option value="09:00:00">9 AM</option>
				<option value="10:00:00">10 AM</option>
				<option value="11:00:00">11 AM</option>
				<option value="12:00:00">12 PM</option>
				<option value="13:00:00">1 PM</option>
				<option value="14:00:00">2 PM</option>
				<option value="15:00:00">3 PM</option>
				<option value="16:00:00">4 PM</option>
				<option value="17:00:00">5 PM</option>
			</select>
		</label>

		<label for="name">Name
			<input type="text" id="name" name="name">
		</label>
		<label for="email">Email
			<input type="email" id="email" name="email">
		</label>
		<label for="tel">Phone Number
			<input type="tel" id="tel" name="tel">
		</label>
		<button name="submit" type="submit">Add Booking</button>
	</form>
	<form method="GET">

		<input
			type="date"
			name="filterDate"
			value="<?= $filterDate ?>">

		<select name="filterService">

			<option value="">All Services</option>

			<?php
			$serviceFilter = mysqli_query(
				$conn,
				"SELECT * FROM services"
			);

			while ($s = mysqli_fetch_assoc($serviceFilter)):
			?>

				<option
					value="<?= $s["id"] ?>"
					<?= $filterService == $s["id"] ? "selected" : "" ?>>
					<?= $s["name"] ?>
				</option>

			<?php endwhile; ?>

		</select>

		<button type="submit">
			Filter
		</button>

	</form>
	<table border="1">
		<thead>
			<th>Date</th>
			<th>Time</th>
			<th>Service</th>
			<th>Customer</th>
			<th>Status</th>
			<th>Action</th>
		</thead>
		<tbody>
			<?php while ($row =  $bookings->fetch_assoc()) : ?>
				<tr <?= $row["booking_date"] == date("Y-m-d") ? 'style="background-color:yellow;"' : '' ?>>
					<td><?= $row["booking_date"] ?></td>
					<td><?= $row["booking_time"] ?></td>
					<td><?= $row["service_name"] ?></td>
					<td>
						<?= $row["customer_name"] ?><br>
						<?= $row["customer_email"] ?>
					</td>
					<td><?= $row["status"] ?></td>
					<td>
						<?php if ($row["status"] == "Booked"): ?>
							<form action="" method="POST">
								<input type="hidden" name="id" value="<?= $row["id"] ?>">
								<button name="cancel">Cancel</button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endwhile ?>
		</tbody>
	</table>

</body>

</html>