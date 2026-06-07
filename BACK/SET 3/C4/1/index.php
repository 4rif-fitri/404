<?php

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

$host = "localhost";
$user = "root";
$pass = "";
$db = "_modul_a_s3_c4";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database connection failed");
}

/*
|--------------------------------------------------------------------------
| ASYNC JSON ENDPOINT: FETCH BOOKED SLOTS (CRITICAL FIX)
|--------------------------------------------------------------------------
| This block captures JavaScript events immediately and kills further 
| script execution to prevent HTML syntax mixing.
*/
if (isset($_GET["check_date"])) {
    // Clear any preceding whitespaces or hidden include strings
    if (ob_get_length()) ob_clean();

    header("Content-Type: application/json");

    $check_date = mysqli_real_escape_string($conn, $_GET["check_date"]);

    // Note: Checking for 'active' status based on your schema logic
    $query = "SELECT booking_time FROM bookings WHERE booking_date = '$check_date' AND status = 'active'";
    $result = mysqli_query($conn, $query);

    $booked_slots = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Strip out seconds to map clean 24hr strings like "09:00"
        $booked_slots[] = date("H:i", strtotime($row["booking_time"]));
    }

    echo json_encode($booked_slots);
    exit(); // Terminate cleanly here!
}

/*
|--------------------------------------------------------------------------
| CANCEL BOOKING (ADMIN)
|--------------------------------------------------------------------------
*/

if (isset($_GET["cancel"])) {

    $id = (int)$_GET["cancel"];

    mysqli_query($conn, "
        UPDATE bookings
        SET status = 'cancelled'
        WHERE id = $id
    ");

    header("Location: " . $_SERVER["PHP_SELF"]);
    exit();
}

/*
|--------------------------------------------------------------------------
| CREATE BOOKING
|--------------------------------------------------------------------------
*/

$errors = [];

if (isset($_POST["book"])) {

    $service_id = (int)$_POST["service_id"];
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $date = $_POST["date"];
    $time = $_POST["time"];

    $today = date("Y-m-d");

    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */

    if ($name == "" || $email == "" || $phone == "" || $date == "" || $time == "") {
        $errors[] = "All fields are required";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }

    if ($date < $today) {
        $errors[] = "Date cannot be in the past";
    }

    /*
    |--------------------------------------------------------------------------
    | CHECK AVAILABILITY (RACE-CONDITION SUBMISSION SAFETY)
    |--------------------------------------------------------------------------
    */

    $check = mysqli_query($conn, "
        SELECT * FROM bookings
        WHERE booking_date = '$date'
        AND booking_time = '$time'
        AND status = 'active'
    ");

    if (mysqli_num_rows($check) > 0) {
        $errors[] = "Time slot already booked";
    }

    /*
    |--------------------------------------------------------------------------
    | INSERT BOOKING
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {

        $stmt = mysqli_prepare($conn, "
            INSERT INTO bookings
            (service_id, customer_name, customer_email, customer_phone, booking_date, booking_time, status)
            VALUES (?, ?, ?, ?, ?, ?, 'active')
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "isssss",
            $service_id,
            $name,
            $email,
            $phone,
            $date,
            $time
        );

        mysqli_stmt_execute($stmt);

        header("Location: " . $_SERVER["PHP_SELF"]);
        exit();
    }
}

/*
|--------------------------------------------------------------------------
| FILTER
|--------------------------------------------------------------------------
*/

$where = "WHERE 1=1";

if (!empty($_GET["filter_date"])) {
    $fd = mysqli_real_escape_string($conn, $_GET["filter_date"]);
    $where .= " AND booking_date = '$fd'";
}

if (!empty($_GET["filter_service"])) {
    $fs = (int)$_GET["filter_service"];
    $where .= " AND service_id = $fs";
}

/*
|--------------------------------------------------------------------------
| SERVICES
|--------------------------------------------------------------------------
*/

$services = mysqli_query($conn, "SELECT * FROM services");

/*
|--------------------------------------------------------------------------
| BOOKINGS
|--------------------------------------------------------------------------
*/

$bookings = mysqli_query($conn, "
    SELECT b.*, s.name as service_name
    FROM bookings b
    JOIN services s ON b.service_id = s.id
    $where
    ORDER BY booking_date ASC, booking_time ASC
");

$today = date("Y-m-d");

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Appointment System</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f2f2;
            padding: 30px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        input,
        select {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            box-sizing: border-box;
        }

        button {
            padding: 10px 15px;
            background: #222;
            color: white;
            border: none;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: left;
        }

        th {
            background: #eee;
        }

        .today {
            background: #fff3cd;
            font-weight: bold;
        }

        .cancel {
            color: red;
            text-decoration: none;
        }

        .error {
            color: red;
            font-weight: bold;
        }

        .filter {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            margin-bottom: 20px;
            background: #f9f9f9;
            padding: 15px;
            border-radius: 6px;
        }
    </style>

</head>

<body>

    <div class="container">

        <h1>Appointment Booking System</h1>

        <?php foreach ($errors as $e): ?>
            <p class="error"><?php echo htmlspecialchars($e); ?></p>
        <?php endforeach; ?>

        <form method="POST">

            <select name="service_id" required>
                <option value="">Select Service</option>
                <?php while ($s = mysqli_fetch_assoc($services)): ?>
                    <option value="<?php echo $s["id"]; ?>">
                        <?php echo htmlspecialchars($s["name"]); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <input type="text" name="name" placeholder="Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="phone" placeholder="Phone" required>

            <input type="date" name="date" id="booking_date" min="<?php echo $today; ?>" required>

            <select name="time" id="booking_time" required disabled>
                <option value="">Select a Date First</option>
            </select>

            <button name="book">Book Appointment</button>

        </form>

        <hr>

        <form method="GET" class="filter">
            <input type="date" name="filter_date" value="<?php echo isset($_GET['filter_date']) ? htmlspecialchars($_GET['filter_date']) : ''; ?>">
            <select name="filter_service">
                <option value="">All Services</option>
                <?php
                $services2 = mysqli_query($conn, "SELECT * FROM services");
                while ($s = mysqli_fetch_assoc($services2)):
                ?>
                    <option value="<?php echo $s["id"]; ?>" <?php echo (isset($_GET['filter_service']) && $_GET['filter_service'] == $s['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($s["name"]); ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit">Filter</button>
            <a href="<?php echo $_SERVER['PHP_SELF']; ?>" style="padding: 10px; background: #ccc; color: black; text-decoration: none; font-size: 13.5px; border-radius: 2px;">Reset</a>
        </form>

        <table>
            <tr>
                <th>Service</th>
                <th>Name</th>
                <th>Email</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php if (mysqli_num_rows($bookings) == 0): ?>
                <tr>
                    <td colspan="7" style="text-align: center;">No appointments scheduled.</td>
                </tr>
            <?php else: ?>
                <?php while ($b = mysqli_fetch_assoc($bookings)): ?>
                    <tr class="<?php echo ($b["booking_date"] == $today) ? 'today' : ''; ?>">
                        <td><?php echo htmlspecialchars($b["service_name"]); ?></td>
                        <td><?php echo htmlspecialchars($b["customer_name"]); ?></td>
                        <td><?php echo htmlspecialchars($b["customer_email"]); ?></td>
                        <td><?php echo htmlspecialchars($b["booking_date"]); ?></td>
                        <td><?php echo htmlspecialchars(date("h:i A", strtotime($b["booking_time"]))); ?></td>
                        <td><?php echo htmlspecialchars($b["status"]); ?></td>
                        <td>
                            <?php if ($b["status"] == "active"): ?>
                                <a class="cancel"
                                    href="?cancel=<?php echo $b["id"]; ?>"
                                    onclick="return confirm('Cancel booking?')">
                                    Cancel
                                </a>
                            <?php else: ?>
                                <span style="color: gray; font-style: italic;">Cancelled</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </table>
    </div>

    <script>
        document.getElementById('booking_date').addEventListener('change', async function() {
            const selectedDate = this.value;
            const timeSelect = document.getElementById('booking_time');

            if (!selectedDate) {
                timeSelect.disabled = true;
                return;
            }

            try {
                // Send request back to our early-intercept API condition
                const response = await fetch(`?check_date=${selectedDate}`);

                if (!response.ok) throw new Error('Network response failure.');

                const bookedSlots = await response.json();

                // Build out slots dynamically on selection change 
                timeSelect.innerHTML = '<option value="">Select Time</option>';

                // Loop matching your server generation strategy (09:00 to 17:00)
                for (let h = 9; h <= 17; h++) {
                    const hourString = String(h).padStart(2, '0') + ':00';

                    // Human readable transform format
                    const period = h >= 12 ? 'PM' : 'AM';
                    const displayHour = h > 12 ? h - 12 : h;
                    const displayString = String(displayHour).padStart(2, '0') + `:00 ${period}`;

                    const option = document.createElement('option');
                    option.value = hourString;
                    option.textContent = displayString;

                    if (bookedSlots.includes(hourString)) {
                        option.disabled = true;
                        option.textContent += ' (Booked)';
                    }

                    timeSelect.appendChild(option);
                }

                timeSelect.disabled = false;

            } catch (err) {
                console.error("Critical error parsing availability data:", err);
                alert("Error running background availability check. Check console log details.");
            }
        });
    </script>
</body>

</html>