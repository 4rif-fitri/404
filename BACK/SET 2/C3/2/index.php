<?php
/*
|--------------------------------------------------------------------------
| 1. SAMBUNGAN DATABASE & KONFIGURASI
|--------------------------------------------------------------------------
*/
$host = "localhost";
$user = "root";
$pass = "";
$db   = "wsmb_c3";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
	die("Sambungan pangkalan data gagal: " . mysqli_connect_error());
}

$errors = [];
$success_msg = "";
$admin_email = "admin@wsmb2026.com"; // Emel pihak pentadbir/site admin

/*
|--------------------------------------------------------------------------
| 2. TINDAKAN ADMIN: PADAM SUBMISSION
|--------------------------------------------------------------------------
| Menggunakan Prepared Statements untuk menjamin keselamatan daripada SQLi.
*/
if (isset($_GET['delete'])) {
	$delete_id = (int)$_GET['delete'];

	$del_stmt = mysqli_prepare($conn, "DELETE FROM contact_submissions WHERE id = ?");
	mysqli_stmt_bind_param($del_stmt, "i", $delete_id);
	mysqli_stmt_execute($del_stmt);
	mysqli_stmt_close($del_stmt);

	header("Location: " . $_SERVER['PHP_SELF'] . "?msg=Mesej+berjaya+dipadam");
	exit();
}

/*
|--------------------------------------------------------------------------
| 3. LOGIK PENGENDALIAN BORANG (POST METHOD)
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_contact'])) {
	// Ambil input dan buang ruang kosong di awal/akhir baris
	$name    = trim($_POST['name']);
	$email   = trim($_POST['email']);
	$subject = trim($_POST['subject']);
	$message = trim($_POST['message']);

	// --- SERVER-SIDE VALIDATION ---
	if ($name === "" || $email === "" || $subject === "" || $message === "") {
		$errors[] = "Semua ruangan (Name, Email, Subject, Message) wajib diisi.";
	}
	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$errors[] = "Format alamat emel tidak sah.";
	}
	if (strlen($message) < 10) {
		$errors[] = "Mesej mestilah mengandungi sekurang-kurangnya 10 aksara.";
	}

	// --- PROSES SIMPAN DATA & HANTAR EMEL ---
	if (empty($errors)) {

		// FUNGSI EMEL: Bina struktur penghantaran emel ke site admin
		$to = $admin_email;
		$headers = "From: " . $email . "\r\n" .
			"Reply-To: " . $email . "\r\n" .
			"Content-Type: text/plain; charset=UTF-8\r\n" .
			"X-Mailer: PHP/" . phpversion();

		$email_body = "Anda menerima mesej baharu daripada borang hubungan.\n\n" .
			"Nama: $name\n" .
			"Emel: $email\n" .
			"Subjek: $subject\n" .
			"Mesej:\n$message\n";

		// Send email and track status (1 = Success, 0 = Failed)
		// Nota: Di persekitaran localhost XAMPP biasa, fungsi mail() mengembalikan false 
		// jika SMTP tidak dikonfigurasikan di dalam php.ini, tetapi log masuk pangkalan data tetap berjalan.
		$email_sent = mail($to, $subject, $email_body, $headers) ? 1 : 0;

		// --- SECURITY: PREVENT SQL INJECTION (Prepared Statements) ---
		$insert_query = "INSERT INTO contact_submissions (name, email, subject, message, email_sent) VALUES (?, ?, ?, ?, ?)";
		$stmt = mysqli_prepare($conn, $insert_query);

		// "ssssi" bermaksud string, string, string, string, integer
		mysqli_stmt_bind_param($stmt, "ssssi", $name, $email, $subject, $message, $email_sent);

		if (mysqli_stmt_execute($stmt)) {
			$success_msg = "Mesej anda berjaya dihantar!";
			if ($email_sent === 0) {
				$success_msg .= " (Data disimpan ke pangkalan data, namun emel gagal dihantar kerana isu konfigurasi SMTP server tempatan).";
			}
		} else {
			$errors[] = "Ralat sistem: Gagal menyimpan data ke pangkalan data.";
		}
		mysqli_stmt_close($stmt);
	}
}

// Ambil semua data submission untuk dipaparkan pada Admin Panel
$query_all = "SELECT id, name, email, subject, submitted_at, email_sent, message FROM contact_submissions ORDER BY submitted_at DESC";
$submissions = mysqli_query($conn, $query_all);
?>

<!DOCTYPE html>
<html lang="ms">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>WSMB 2026 - Contact Form & Admin Panel</title>
	<style>
		body {
			font-family: 'Segoe UI', Arial, sans-serif;
			background: #f1f5f9;
			padding: 40px 20px;
			color: #1e293b;
			margin: 0;
		}

		.dashboard {
			max-width: 1200px;
			margin: auto;
			display: grid;
			grid-template-columns: 1fr 1.8fr;
			gap: 30px;
		}

		@media (max-width: 900px) {
			.dashboard {
				grid-template-columns: 1fr;
			}
		}

		.panel {
			background: white;
			padding: 30px;
			border-radius: 8px;
			box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
		}

		h2 {
			margin-top: 0;
			color: #0f172a;
			border-bottom: 2px solid #e2e8f0;
			padding-bottom: 10px;
			font-size: 20px;
		}

		label {
			display: block;
			margin-bottom: 6px;
			font-weight: 600;
			color: #475569;
			font-size: 14px;
			margin-top: 10px;
		}

		input[type="text"],
		input[type="email"],
		textarea {
			width: 100%;
			padding: 10px;
			border: 1px solid #cbd5e1;
			border-radius: 6px;
			box-sizing: border-box;
			font-size: 15px;
		}

		textarea {
			resize: vertical;
		}

		button {
			background-color: #2563eb;
			color: white;
			padding: 12px 20px;
			border: none;
			border-radius: 6px;
			font-size: 15px;
			font-weight: bold;
			cursor: pointer;
			width: 100%;
			margin-top: 15px;
		}

		button:hover {
			background-color: #1d4ed8;
		}

		.error-alert {
			color: #b91c1c;
			background: #fee2e2;
			padding: 12px;
			border-radius: 6px;
			margin-bottom: 15px;
			font-size: 14px;
			border-left: 4px solid #ef4444;
		}

		.success-alert {
			color: #15803d;
			background: #dcfce7;
			padding: 12px;
			border-radius: 6px;
			margin-bottom: 15px;
			font-size: 14px;
			border-left: 4px solid #22c55e;
		}

		table {
			width: 100%;
			border-collapse: collapse;
			margin-top: 15px;
		}

		th,
		td {
			border: 1px solid #e2e8f0;
			padding: 12px 10px;
			text-align: left;
			font-size: 14px;
			vertical-align: top;
		}

		th {
			background: #f8fafc;
			color: #64748b;
			font-weight: 600;
		}

		.badge {
			padding: 3px 6px;
			border-radius: 4px;
			font-size: 11px;
			font-weight: bold;
			color: white;
			display: inline-block;
		}

		.badge-success {
			background-color: #16a34a;
		}

		.badge-danger {
			background-color: #dc3545;
		}

		.msg-content {
			font-size: 13px;
			color: #475569;
			background: #f8fafc;
			padding: 8px;
			border-radius: 4px;
			margin-top: 5px;
			white-space: pre-line;
			border-left: 2px solid #cbd5e1;
		}

		.btn-delete {
			color: #dc3545;
			text-decoration: none;
			font-weight: bold;
		}

		.btn-delete:hover {
			text-decoration: underline;
		}
	</style>
</head>

<body>

	<h1 style="text-align: center; color: #0f172a; margin-bottom: 40px; font-size: 28px;">Pertandingan WSMB 2026: Modul C3</h1>

	<div class="dashboard">

		<div class="panel">
			<h2>📩 Borang Hubungi Kami</h2>

			<?php if (!empty($success_msg)): ?>
				<div class="success-alert"><?php echo $success_msg; ?></div>
			<?php endif; ?>

			<?php if (isset($_GET['msg'])): ?>
				<div class="success-alert"><?php echo htmlspecialchars($_GET['msg']); ?></div>
			<?php endif; ?>

			<?php foreach ($errors as $error): ?>
				<div class="error-alert"><?php echo $error; ?></div>
			<?php endforeach; ?>

			<form method="POST" action="">
				<label for="name">Nama Penuh:</label>
				<input type="text" name="name" id="name" placeholder="Masukkan nama anda" required>

				<label for="email">Alamat Emel:</label>
				<input type="email" name="email" id="email" placeholder="contoh@emel.com" required>

				<label for="subject">Subjek:</label>
				<input type="text" name="subject" id="subject" placeholder="Subjek mesej/pertanyaan" required>

				<label for="message">Mesej (Minimum 10 aksara):</label>
				<textarea name="message" id="message" rows="6" placeholder="Tulis mesej anda di sini..." required></textarea>

				<button type="submit" name="submit_contact">Hantar Mesej</button>
			</form>
		</div>

		<div class="panel">
			<h2>⚙️ Panel Pentadbir (Submissions)</h2>

			<div style="overflow-x: auto;">
				<table>
					<thead>
						<tr>
							<th>Pengirim & Mesej</th>
							<th>Subjek</th>
							<th>Tarikh & Status</th>
							<th>Tindakan</th>
						</tr>
					</thead>
					<tbody>
						<?php if (mysqli_num_rows($submissions) == 0): ?>
							<tr>
								<td colspan="4" style="text-align: center; color: #64748b; padding: 20px;">Tiada rekod mesej diterima.</td>
							</tr>
						<?php else: ?>
							<?php while ($row = mysqli_fetch_assoc($submissions)): ?>
								<tr>
									<td>
										<strong><?php echo htmlspecialchars($row['name']); ?></strong><br>
										<small style="color: #64748b;"><?php echo htmlspecialchars($row['email']); ?></small>
										<div class="msg-content">
											<?php echo htmlspecialchars($row['message']); ?>
										</div>
									</td>
									<td><?php echo htmlspecialchars($row['subject']); ?></td>
									<td>
										<small><?php echo date('d-m-Y h:i A', strtotime($row['submitted_at'])); ?></small><br><br>
										<?php if ($row['email_sent'] == 1): ?>
											<span class="badge badge-success">Email Sent</span>
										<?php else: ?>
											<span class="badge badge-danger">Email Failed</span>
										<?php endif; ?>
									</td>
									<td>
										<a class="btn-delete"
											href="?delete=<?php echo $row['id']; ?>"
											onclick="return confirm('Adakah anda pasti mahu memadam rekod mesej daripada <?php echo htmlspecialchars($row['name'], ENT_QUOTES); ?>?')">
											Padam
										</a>
									</td>
								</tr>
							<?php endwhile; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

	</div>

</body>

</html>
