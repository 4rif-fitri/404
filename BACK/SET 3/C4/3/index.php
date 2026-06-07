```php
<?php

$conn = mysqli_connect("localhost", "root", "", "asd");

if (!$conn) {
	die("Connection Failed");
}

$message = "";

$timeSlots = [
	"09:00:00",
	"10:00:00",
	"11:00:00",
	"12:00:00",
	"13:00:00",
	"14:00:00",
	"15:00:00",
	"16:00:00",
	"17:00:00"
];

/* ==========================
   CANCEL BOOKING (ADMIN)
========================== */
if (isset($_POST["cancel"])) {

	$id = $_POST["booking_id"];

	$stmt = $conn->prepare("
        UPDATE bookings
        SET status='Cancelled'
        WHERE id=?
    ");

	$stmt->bind_param("i", $id);
	$stmt->execute();

	header("Location: " . $_SERVER["PHP_SELF"]);
	exit;
}

/* ==========================
   ADD BOOKING
========================== */
if (isset($_POST["book"])) {

	$service_id = $_POST["service_id"];
	$name = trim($_POST["customer_name"]);
	$email = trim($_POST["customer_email"]);
	$phone = trim($_POST["customer_phone"]);
	$date = $_POST["booking_date"];
	$time = $_POST["booking_time"];

	if (
		empty($service_id) ||
		empty($name) ||
		empty($email) ||
		empty($phone) ||
		empty($date) ||
		empty($time)
	) {
		$message = "All fields are required.";
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$message = "Invalid email.";
	} elseif (strtotime($date) < strtotime(date("Y-m-d"))) {
		$message = "Date cannot be in the past.";
	} else {

		$stmt = $conn->prepare("
            SELECT id
            FROM bookings
            WHERE booking_date=?
            AND booking_time=?
            AND status='Booked'
        ");

		$stmt->bind_param("ss", $date, $time);
		$stmt->execute();
		$result = $stmt->get_result();

		if ($result->num_rows > 0) {

			$message = "Time slot already booked.";
		} else {

			$stmt = $conn->prepare("
                INSERT INTO bookings
                (
                    service_id,
                    customer_name,
                    customer_email,
                    customer_phone,
                    booking_date,
                    booking_time
                )
                VALUES (?,?,?,?,?,?)
            ");

			$stmt->bind_param(
				"isssss",
				$service_id,
				$name,
				$email,
				$phone,
				$date,
				$time
			);

			$stmt->execute();

			$message = "Booking Successful!";
		}
	}
}

/* ==========================
   FILTERS
========================== */
$filterDate = $_GET["filter_date"] ?? "";
$filterService = $_GET["filter_service"] ?? "";

$sql = "
SELECT
b.*,
s.name AS service_name
FROM bookings b
JOIN services s
ON b.service_id = s.id
WHERE 1=1
";

$params = [];
$types = "";

if ($filterDate != "") {
	$sql .= " AND booking_date=?";
	$params[] = $filterDate;
	$types .= "s";
}

if ($filterService != "") {
	$sql .= " AND service_id=?";
	$params[] = $filterService;
	$types .= "i";
}

$sql .= "
ORDER BY booking_date,
booking_time
";

$stmt = $conn->prepare($sql);

if (count($params) > 0) {
	$stmt->bind_param($types, ...$params);
}

$stmt->execute();
$bookings = $stmt->get_result();

$services = mysqli_query($conn, "SELECT * FROM services");

?>
<!DOCTYPE html>
<html>

<head>
	<meta charset="UTF-8">
	<title>Appointment Booking System</title>

	<style>
		body {
			font-family: Arial;
			max-width: 1000px;
			margin: auto;
		}

		form {
			margin: 20px 0;
		}

		input,
		select {
			width: 100%;
			padding: 8px;
			margin: 5px 0;
		}

		table {
			width: 100%;
			border-collapse: collapse;
		}

		td,
		th {
			border: 1px solid #ccc;
			padding: 10px;
		}

		.today {
			background: yellow;
		}
	</style>

	<script>
		function loadAvailability() {

			let date =
				document.getElementById("booking_date").value;

			let select =
				document.getElementById("booking_time");

			let xhr = new XMLHttpRequest();

			xhr.onreadystatechange = function() {

				if (this.readyState == 4 && this.status == 200) {

					let booked =
						JSON.parse(this.responseText);

					for (let option of select.options) {

						option.disabled =
							booked.includes(option.value);
					}
				}
			};

			xhr.open(
				"GET",
				"?availability=1&date=" + date,
				true
			);

			xhr.send();
		}
	</script>

</head>

<body>

	<h2>Appointment Booking System</h2>

	<p><?= $message ?></p>

	<h3>Book Appointment</h3>

	<form method="POST">

		<select name="service_id" required>

			<option value="">Select Service</option>

			<?php
			$services2 =
				mysqli_query(
					$conn,
					"SELECT * FROM services"
				);

			while ($s = mysqli_fetch_assoc($services2)):
			?>

				<option value="<?= $s["id"] ?>">
					<?= $s["name"] ?>
					(RM<?= $s["price"] ?>)
				</option>

			<?php endwhile; ?>

		</select>

		<input
			type="text"
			name="customer_name"
			placeholder="Name"
			required>

		<input
			type="email"
			name="customer_email"
			placeholder="Email"
			required>

		<input
			type="text"
			name="customer_phone"
			placeholder="Phone"
			required>

		<input
			type="date"
			id="booking_date"
			name="booking_date"
			onchange="loadAvailability()"
			required>

		<select
			id="booking_time"
			name="booking_time"
			required>

			<option value="">Select Time</option>

			<?php foreach ($timeSlots as $slot): ?>

				<option value="<?= $slot ?>">
					<?= date("g A", strtotime($slot)) ?>
				</option>

			<?php endforeach; ?>

		</select>

		<button
			type="submit"
			name="book">
			Book Appointment
		</button>

	</form>

	<hr>

	<h3>Filters</h3>

	<form method="GET">

		<input
			type="date"
			name="filter_date"
			value="<?= $filterDate ?>">

		<select name="filter_service">

			<option value="">
				All Services
			</option>

			<?php
			$services3 =
				mysqli_query(
					$conn,
					"SELECT * FROM services"
				);

			while ($s = mysqli_fetch_assoc($services3)):
			?>

				<option
					value="<?= $s["id"] ?>"
					<?= $filterService == $s["id"] ? "selected" : "" ?>>

					<?= $s["name"] ?>

				</option>

			<?php endwhile; ?>

		</select>

		<button>
			Filter
		</button>

	</form>

	<h3>Bookings</h3>

	<table>

		<tr>
			<th>Date</th>
			<th>Time</th>
			<th>Service</th>
			<th>Customer</th>
			<th>Status</th>
			<th>Action</th>
		</tr>

		<?php while ($row = $bookings->fetch_assoc()): ?>

			<tr class="<?= $row["booking_date"] == date("Y-m-d") ? "today" : "" ?>">

				<td><?= $row["booking_date"] ?></td>

				<td>
					<?= date(
						"g A",
						strtotime($row["booking_time"])
					) ?>
				</td>

				<td><?= $row["service_name"] ?></td>

				<td>
					<?= $row["customer_name"] ?><br>
					<?= $row["customer_email"] ?><br>
					<?= $row["customer_phone"] ?>
				</td>

				<td><?= $row["status"] ?></td>

				<td>

					<?php if ($row["status"] == "Booked"): ?>

						<form method="POST">

							<input
								type="hidden"
								name="booking_id"
								value="<?= $row["id"] ?>">

							<button
								type="submit"
								name="cancel">

								Cancel

							</button>

						</form>

					<?php endif; ?>

				</td>

			</tr>

		<?php endwhile; ?>

	</table>

</body>

</html>

<?php

if (isset($_GET["availability"])) {

	$date = $_GET["date"];

	$stmt = $conn->prepare("
        SELECT booking_time
        FROM bookings
        WHERE booking_date=?
        AND status='Booked'
    ");

	$stmt->bind_param("s", $date);
	$stmt->execute();

	$result = $stmt->get_result();

	$booked = [];

	while ($row = $result->fetch_assoc()) {
		$booked[] = $row["booking_time"];
	}

	header("Content-Type: application/json");
	echo json_encode($booked);
	exit;
}
?>
```