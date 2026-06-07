<?php
include "conn.php";

// 1. Fetch services for the dropdown
$sql = "SELECT * FROM services";
$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();

// Define our master list of hourly time slots
$master_slots = ["09:00", "10:00", "11:00", "12:00", "13:00", "14:00", "15:00", "16:00", "17:00"];
$booked_slots = [];
$selected_date = "";

// 2. AJAX Endpoint: If the page is requested via JavaScript to fetch booked slots
if (isset($_GET['check_date'])) {
	$check_date = $_GET['check_date'];
	$check_sql = "SELECT booking_time FROM bookings WHERE booking_date = ? AND status = 'confirmed'";
	$check_stmt = $conn->prepare($check_sql);
	$check_stmt->bind_param("s", $check_date);
	$check_stmt->execute();
	$check_res = $check_stmt->get_result();

	$booked = [];
	while ($row = $check_res->fetch_assoc()) {
		// Format to HH:MM to match our array
		$booked[] = date("H:i", strtotime($row['booking_time']));
	}
	echo json_encode($booked);
	exit; // Stop further execution for AJAX requests
}

// 3. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_date'])) {
	$service_id     = $_POST['service_id'];
	$booking_date   = $_POST['booking_date'];
	$booking_time   = $_POST['booking_time'];
	$customer_name  = trim($_POST['customer_name']);
	$customer_email = trim($_POST['customer_email']);
	$customer_phone = trim($_POST['customer_phone']);

	// Validations
	if ($booking_date < date("Y-m-d")) {
		die("Error: Date cannot be in the past.");
	}
	if (!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
		die("Error: Invalid email format.");
	}

	// Double-booking check (Race condition protection)
	$dup_sql = "SELECT id FROM bookings WHERE booking_date = ? AND booking_time = ? AND status = 'confirmed'";
	$dup_stmt = $conn->prepare($dup_sql);
	$dup_stmt->bind_param("ss", $booking_date, $booking_time);
	$dup_stmt->execute();
	if ($dup_stmt->get_result()->num_rows > 0) {
		die("Error: This time slot was just booked by someone else! Please try again.");
	}

	// Insert into Database
	$insert_sql = "INSERT INTO bookings (service_id, customer_name, customer_email, customer_phone, booking_date, booking_time, status) VALUES (?, ?, ?, ?, ?, ?, 'confirmed')";
	$insert_stmt = $conn->prepare($insert_sql);
	$insert_stmt->bind_param("isssss", $service_id, $customer_name, $customer_email, $customer_phone, $booking_date, $booking_time);

	if ($insert_stmt->execute()) {
		echo "<script>alert('Booking successful!'); window.location.href=window.location.href;</script>";
	} else {
		echo "Error saving booking: " . $conn->error;
	}
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Appointment Booking System</title>
	<style>
		body {
			font-family: sans-serif;
			margin: 40px;
			background: #f9f9f9;
		}

		form {
			background: white;
			padding: 20px;
			border-radius: 8px;
			max-width: 400px;
			box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
		}

		select,
		input,
		button {
			width: 100%;
			padding: 10px;
			margin-bottom: 15px;
			border: 1px solid #ccc;
			border-radius: 4px;
			box-sizing: border-box;
		}

		button {
			background: #007BFF;
			color: white;
			border: none;
			font-size: 16px;
			cursor: pointer;
		}

		button:hover {
			background: #0056b3;
		}
	</style>
</head>

<body>

	<h2>Book an Appointment</h2>
	<form method="POST" id="bookingForm">

		<label>Select Service:</label>
		<select name="service_id" required>
			<option disabled selected value="">-- Choose Service --</option>
			<?php while ($row = $result->fetch_assoc()) : ?>
				<option value="<?= $row["id"] ?>"><?= htmlspecialchars($row["name"]) ?></option>
			<?php endwhile ?>
		</select>

		<label>Choose Date:</label>
		<input type="date" name="booking_date" id="booking_date" min="<?= date('Y-m-d') ?>" required>

		<label>Available Slots:</label>
		<select name="booking_time" id="booking_time" required disabled>
			<option value="">-- Select a date first --</option>
		</select>

		<label>Customer Details:</label>
		<input type="text" name="customer_name" placeholder="Full Name" required>
		<input type="email" name="customer_email" placeholder="Email Address" required>
		<input type="text" name="customer_phone" placeholder="Phone Number" required>

		<button type="submit">Book Appointment</button>
	</form>

	<script>
		document.getElementById('booking_date').addEventListener('change', async function() {
			const selectedDate = this.value;
			const timeSelect = document.getElementById('booking_time');

			if (!selectedDate) {
				timeSelect.disabled = true;
				return;
			}

			// Master list of operational hourly slots
			const masterSlots = ["09:00", "10:00", "11:00", "12:00", "13:00", "14:00", "15:00", "16:00", "17:00"];

			try {
				// 1. Wait for the fetch request to complete
				const response = await fetch(`?check_date=${selectedDate}`);

				// 2. Wait for the response JSON parsing to finish
				const bookedSlots = await response.json();

				// Clear old options and add placeholder
				timeSelect.innerHTML = '<option disabled selected value="">-- Select Time --</option>';

				// 3. Loop through slots and build dropdown options
				masterSlots.forEach(slot => {
					const option = document.createElement('option');
					option.value = slot;
					option.textContent = slot;

					// Disable slot if it's already in the booked array
					if (bookedSlots.includes(slot)) {
						option.disabled = true;
						option.textContent += ' (Booked)';
					}

					timeSelect.appendChild(option);
				});

				// Re-enable the dropdown menu for the user
				timeSelect.disabled = false;

			} catch (err) {
				console.error("Error loading time slots:", err);
				alert("Failed to fetch available time slots. Please try again.");
			}
		});
	</script>
</body>

</html>