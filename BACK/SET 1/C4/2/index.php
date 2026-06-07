<?php
// Mulakan sesi untuk mengesan "Vote once per session"
if (session_status() == PHP_SESSION_NONE) {
	session_start();
}

/*
|--------------------------------------------------------------------------
| CONFIGURASI & SAMBUNGAN DATABASE
|--------------------------------------------------------------------------
*/
$host = "localhost";
$user = "root";
$pass = "";
$db   = "polling_system";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
	die("Sambungan pangkalan data gagal: " . mysqli_connect_error());
}

$error = "";
$success = "";

// Ambil Alamat IP Pengguna
$user_ip = $_SERVER['REMOTE_ADDR'];

/*
|--------------------------------------------------------------------------
| ACTION 1: ADMIN - CIPTA UNDIAN BARU (CREATE POLL)
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['create_poll'])) {
	$question = trim($_POST['question']);
	$opt1 = trim($_POST['opt1']);
	$opt2 = trim($_POST['opt2']);
	$opt3 = trim($_POST['opt3']);
	$opt4 = trim($_POST['opt4']);

	if (empty($question) || empty($opt1) || empty($opt2) || empty($opt3) || empty($opt4)) {
		$error = "Soalan dan kesemua 4 pilihan jawapan wajib diisi.";
	} else {
		// Guna Transaction untuk memastikan Poll & Options disimpan serentak
		mysqli_begin_transaction($conn);
		try {
			$stmt = mysqli_prepare($conn, "INSERT INTO polls (question) VALUES (?)");
			mysqli_stmt_bind_param($stmt, "s", $question);
			mysqli_stmt_execute($stmt);
			$poll_id = mysqli_insert_id($conn);
			mysqli_stmt_close($stmt);

			$options = [$opt1, $opt2, $opt3, $opt4];
			$stmt_opt = mysqli_prepare($conn, "INSERT INTO options (poll_id, option_text) VALUES (?, ?)");
			foreach ($options as $opt_text) {
				mysqli_stmt_bind_param($stmt_opt, "is", $poll_id, $opt_text);
				mysqli_stmt_execute($stmt_opt);
			}
			mysqli_stmt_close($stmt_opt);

			mysqli_commit($conn);
			$success = "Undian baru berjaya dicipta!";
		} catch (Exception $e) {
			mysqli_rollback($conn);
			$error = "Ralat sistem: Gagal mencipta undian.";
		}
	}
}

/*
|--------------------------------------------------------------------------
| ACTION 2: ADMIN - PADAM UNDIAN (DELETE POLL)
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete_poll'])) {
	$poll_id = (int)$_GET['delete_poll'];
	$stmt = mysqli_prepare($conn, "DELETE FROM polls WHERE id = ?");
	mysqli_stmt_bind_param($stmt, "i", $poll_id);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_close($stmt);
	header("Location: " . $_SERVER['PHP_SELF'] . "?msg=Undian+berjaya+dipadam");
	exit();
}

/*
|--------------------------------------------------------------------------
| ACTION 3: USER - PROSES PENGUNDIAN (SUBMIT VOTE)
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_vote'])) {
	$poll_id = (int)$_POST['poll_id'];
	$option_id = (int)($_POST['vote_option'] ?? 0);

	if ($option_id === 0) {
		$error = "Sila pilih salah satu opsi sebelum klik butang undi.";
	} else {
		// KESELAMATAN: Check duplicate voting (Session + IP Check)
		$session_key = "voted_poll_" . $poll_id;

		// Semak rekod IP dalam database
		$check_ip_stmt = mysqli_prepare($conn, "SELECT id FROM votes WHERE poll_id = ? AND ip_address = ?");
		mysqli_stmt_bind_param($check_ip_stmt, "is", $poll_id, $user_ip);
		mysqli_stmt_execute($check_ip_stmt);
		mysqli_stmt_store_result($check_ip_stmt);
		$ip_voted = mysqli_stmt_num_rows($check_ip_stmt) > 0;
		mysqli_stmt_close($check_ip_stmt);

		if (isset($_SESSION[$session_key]) || $ip_voted) {
			$error = "Ralat: Anda sudah mengundi untuk poling ini! Setiap peranti/IP hanya dibenarkan mengundi sekali.";
		} else {
			// Jalankan kemas kini undian
			mysqli_begin_transaction($conn);
			try {
				// 1. Tambah kaunter undi pada jadual options
				$update_opt = mysqli_prepare($conn, "UPDATE options SET votes = votes + 1 WHERE id = ? AND poll_id = ?");
				mysqli_stmt_bind_param($update_opt, "ii", $option_id, $poll_id);
				mysqli_stmt_execute($update_opt);
				mysqli_stmt_close($update_opt);

				// 2. Rekod log undian ke jadual votes
				$insert_vote = mysqli_prepare($conn, "INSERT INTO votes (poll_id, option_id, ip_address) VALUES (?, ?, ?)");
				mysqli_stmt_bind_param($insert_vote, "iis", $poll_id, $option_id, $user_ip);
				mysqli_stmt_execute($insert_vote);
				mysqli_stmt_close($insert_vote);

				mysqli_commit($conn);

				// Set penanda Session tanda user dah mengundi
				$_SESSION[$session_key] = true;
				header("Location: " . $_SERVER['PHP_SELF'] . "?view_results=" . $poll_id . "&msg=Undi+anda+diterima!");
				exit();
			} catch (Exception $e) {
				mysqli_rollback($conn);
				$error = "Proses undian gagal akibat ralat dalaman.";
			}
		}
	}
}

// Tukar parameter paparan skrin
$view = "list";
if (isset($_GET['vote'])) $view = "vote";
if (isset($_GET['view_results'])) $view = "results";
if (isset($_GET['admin_panel'])) $view = "admin";
?>

<!DOCTYPE html>
<html lang="ms">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Advanced Polling System (C4)</title>
	<style>
		body {
			font-family: 'Segoe UI', Arial, sans-serif;
			background: #f8fafc;
			color: #334155;
			padding: 40px 20px;
			margin: 0;
		}

		.container {
			max-width: 800px;
			margin: auto;
			background: white;
			padding: 30px;
			border-radius: 10px;
			box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
		}

		h2 {
			margin-top: 0;
			color: #0f172a;
			border-bottom: 2px solid #e2e8f0;
			padding-bottom: 10px;
		}

		nav {
			margin-bottom: 25px;
			background: #0f172a;
			padding: 12px;
			border-radius: 6px;
			display: flex;
			gap: 15px;
		}

		nav a {
			color: white;
			text-decoration: none;
			font-weight: bold;
			font-size: 14px;
		}

		nav a:hover {
			text-decoration: underline;
		}

		.error-alert {
			background: #fee2e2;
			color: #b91c1c;
			padding: 12px;
			border-radius: 6px;
			margin-bottom: 20px;
			font-weight: 500;
			border-left: 4px solid #ef4444;
		}

		.success-alert {
			background: #dcfce7;
			color: #15803d;
			padding: 12px;
			border-radius: 6px;
			margin-bottom: 20px;
			font-weight: 500;
			border-left: 4px solid #10b981;
		}

		.poll-card {
			background: #f1f5f9;
			padding: 15px;
			border-radius: 6px;
			margin-bottom: 15px;
			display: flex;
			justify-content: space-between;
			align-items: center;
		}

		.poll-title {
			font-weight: 600;
			font-size: 16px;
			color: #1e293b;
		}

		.btn {
			padding: 8px 14px;
			border: none;
			border-radius: 4px;
			font-weight: bold;
			cursor: pointer;
			text-decoration: none;
			font-size: 13px;
			display: inline-block;
		}

		.btn-blue {
			background: #2563eb;
			color: white;
		}

		.btn-green {
			background: #16a34a;
			color: white;
		}

		.btn-danger {
			background: #dc3545;
			color: white;
		}

		.btn-dark {
			background: #0f172a;
			color: white;
			width: 100%;
			padding: 12px;
			font-size: 15px;
			border-radius: 6px;
		}

		input[type="text"] {
			width: 100%;
			padding: 10px;
			border: 1px solid #cbd5e1;
			border-radius: 6px;
			box-sizing: border-box;
			margin-bottom: 12px;
			font-size: 14px;
		}

		.radio-group {
			margin: 15px 0 25px 0;
		}

		.radio-option {
			background: #f8fafc;
			padding: 12px;
			border: 1px solid #e2e8f0;
			border-radius: 6px;
			margin-bottom: 10px;
			display: flex;
			align-items: center;
			cursor: pointer;
		}

		.radio-option input {
			margin-right: 12px;
			transform: scale(1.2);
		}

		/* BAR CHART CSS STYLE */
		.chart-row {
			margin-bottom: 20px;
		}

		.chart-label {
			display: flex;
			justify-content: space-between;
			font-weight: 600;
			margin-bottom: 6px;
			font-size: 14px;
		}

		.bar-container {
			background: #e2e8f0;
			border-radius: 20px;
			height: 24px;
			width: 100%;
			overflow: hidden;
			position: relative;
		}

		.bar-fill {
			background: #3b82f6;
			height: 100%;
			border-radius: 20px;
			transition: width 0.5s ease-in-out;
		}

		table {
			width: 100%;
			border-collapse: collapse;
			margin-top: 15px;
			font-size: 14px;
		}

		th,
		td {
			border: 1px solid #e2e8f0;
			padding: 10px;
			text-align: left;
		}

		th {
			background: #f8fafc;
			color: #64748b;
		}
	</style>
</head>

<body>

	<div class="container">
		<nav>
			<a href="?">📊 Senarai Undian</a>
			<a href="?admin_panel=1" style="margin-left: auto;">⚙️ Portal Admin</a>
		</nav>

		<?php if (!empty($error)): ?> <div class="error-alert"><?php echo $error; ?></div> <?php endif; ?>
		<?php if (!empty($success)): ?> <div class="success-alert"><?php echo $success; ?></div> <?php endif; ?>
		<?php if (isset($_GET['msg'])): ?> <div class="success-alert"><?php echo htmlspecialchars($_GET['msg']); ?></div> <?php endif; ?>

		<?php if ($view == "list"): ?>
			<h2>🗳️ Undian Terbuka</h2>
			<?php
			$polls = mysqli_query($conn, "SELECT * FROM polls ORDER BY created_at DESC");
			if (mysqli_num_rows($polls) == 0):
				echo "<p style='color:#64748b;'>Tiada sebarang poling aktif buat masa ini.</p>";
			else:
				while ($p = mysqli_fetch_assoc($polls)):
					// Dapatkan jumlah keseluruhan undian untuk setiap poling
					$p_id = $p['id'];
					$count_res = mysqli_query($conn, "SELECT SUM(votes) as total FROM options WHERE poll_id = $p_id");
					$total_votes = mysqli_fetch_assoc($count_res)['total'] ?? 0;
			?>
					<div class="poll-card">
						<div>
							<span class="poll-title"><?php echo htmlspecialchars($p['question']); ?></span><br>
							<small style="color:#64748b;">Jumlah Undi: <strong><?php echo $total_votes; ?></strong></small>
						</div>
						<div style="display:flex; gap:8px;">
							<a href="?vote=<?php echo $p['id']; ?>" class="btn btn-blue">Mengundi</a>
							<a href="?view_results=<?php echo $p['id']; ?>" class="btn btn-green">Keputusan</a>
						</div>
					</div>
			<?php
				endwhile;
			endif;
			?>

		<?php elseif ($view == "vote" && isset($_GET['vote'])): ?>
			<?php
			$poll_id = (int)$_GET['vote'];
			$p_query = mysqli_query($conn, "SELECT * FROM polls WHERE id = $poll_id");
			$poll = mysqli_fetch_assoc($p_query);

			if (!$poll): echo "<p>Ralat: Undian tidak ditemui.</p>";
			else:
			?>
				<h2>Sila Buat Pilihan Anda</h2>
				<p style="font-size: 18px; font-weight: bold; color: #0f172a; margin-bottom: 5px;"><?php echo htmlspecialchars($poll['question']); ?></p>
				<small style="color: #64748b;">IP Peranti Anda: <code><?php echo $user_ip; ?></code></small>

				<form method="POST" action="">
					<input type="hidden" name="poll_id" value="<?php echo $poll['id']; ?>">
					<div class="radio-group">
						<?php
						$opts = mysqli_query($conn, "SELECT * FROM options WHERE poll_id = $poll_id");
						while ($o = mysqli_fetch_assoc($opts)):
						?>
							<label class="radio-option">
								<input type="radio" name="vote_option" value="<?php echo $o['id']; ?>" required>
								<span><?php echo htmlspecialchars($o['option_text']); ?></span>
							</label>
						<?php endwhile; ?>
					</div>
					<button type="submit" name="submit_vote" class="btn btn-dark">Hantar Undian Saya</button>
				</form>
			<?php endif; ?>

		<?php elseif ($view == "results" && isset($_GET['view_results'])): ?>
			<?php
			$poll_id = (int)$_GET['view_results'];
			$p_query = mysqli_query($conn, "SELECT * FROM polls WHERE id = $poll_id");
			$poll = mysqli_fetch_assoc($p_query);

			if (!$poll): echo "<p>Ralat: Rekod keputusan tidak ditemui.</p>";
			else:
				// Ambil jumlah undian keseluruhan
				$count_res = mysqli_query($conn, "SELECT SUM(votes) as total FROM options WHERE poll_id = $poll_id");
				$total_votes = mysqli_fetch_assoc($count_res)['total'] ?? 0;
			?>
				<h2>📊 Keputusan Semasa Undian</h2>
				<p style="font-size: 20px; font-weight: bold; color: #0f172a; margin-bottom: 25px;"><?php echo htmlspecialchars($poll['question']); ?></p>

				<?php
				$opts = mysqli_query($conn, "SELECT * FROM options WHERE poll_id = $poll_id ORDER BY votes DESC");
				while ($o = mysqli_fetch_assoc($opts)):
					// Kira nilai peratusan (percentage)
					$percent = ($total_votes > 0) ? round(($o['votes'] / $total_votes) * 100, 1) : 0;
				?>
					<div class="chart-row">
						<div class="chart-label">
							<span><?php echo htmlspecialchars($o['option_text']); ?></span>
							<span><strong><?php echo $o['votes']; ?> undi</strong> (<?php echo $percent; ?>%)</span>
						</div>
						<div class="bar-container">
							<div class="bar-fill" style="width: <?php echo $percent; ?>%;"></div>
						</div>
					</div>
				<?php endwhile; ?>

				<p style="margin-top: 30px; font-weight: bold; font-size: 15px; text-align: right; color: #475569;">
					Jumlah Keseluruhan Pengundi: <?php echo $total_votes; ?>
				</p>
				<a href="?" class="btn btn-blue" style="margin-top: 10px;">&larr; Kembali ke Senarai</a>
			<?php endif; ?>

		<?php elseif ($view == "admin"): ?>
			<h2>⚙️ Panel Pentadbir Sistem Poling</h2>

			<div style="background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 35px;">
				<h3 style="margin-top:0;">➕ Cipta Poling Baru</h3>
				<form method="POST" action="">
					<label style="font-weight:600; display:block; margin-bottom:5px;">Soalan Utama Undian:</label>
					<input type="text" name="question" placeholder="Masukkan soalan poling..." required>

					<label style="font-weight:600; display:block; margin-bottom:5px;">Pilihan Jawapan (Wajib 4 Opsi):</label>
					<input type="text" name="opt1" placeholder="Opsi 1" required>
					<input type="text" name="opt2" placeholder="Opsi 2" required>
					<input type="text" name="opt3" placeholder="Opsi 3" required>
					<input type="text" name="opt4" placeholder="Opsi 4" required>

					<button type="submit" name="create_poll" class="btn btn-green" style="font-size:14px; padding:10px 15px;">Terbitkan Poling</button>
				</form>
			</div>

			<h3>🛠️ Pengurusan & Log Semua Undi (All Votes Track)</h3>
			<table>
				<thead>
					<tr>
						<th>Soalan Poling</th>
						<th>Tarikh Dibuat</th>
						<th>Log IP Pengundi</th>
						<th>Tindakan</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$admin_polls = mysqli_query($conn, "SELECT * FROM polls ORDER BY created_at DESC");
					if (mysqli_num_rows($admin_polls) == 0):
						echo "<tr><td colspan='4' style='text-align:center;'>Tiada rekod pengundian disimpan.</td></tr>";
					else:
						while ($ap = mysqli_fetch_assoc($admin_polls)):
							$ap_id = $ap['id'];

							// Tarik log senarai IP yang mengundi poling ini
							$ip_list_res = mysqli_query($conn, "SELECT ip_address, voted_at FROM votes WHERE poll_id = $ap_id ORDER BY voted_at DESC");
							$ips = [];
							while ($v = mysqli_fetch_assoc($ip_list_res)) {
								$ips[] = htmlspecialchars($v['ip_address']) . " <span style='color:#94a3b8; font-size:11px;'>(" . date('d/m', strtotime($v['voted_at'])) . ")</span>";
							}
							$ip_string = !empty($ips) ? implode(", ", $ips) : "<em style='color:#94a3b8;'>Tiada undi lagi</em>";
					?>
							<tr>
								<td><strong><?php echo htmlspecialchars($ap['question']); ?></strong></td>
								<td><small><?php echo date('d-m-Y', strtotime($ap['created_at'])); ?></small></td>
								<td style="max-width: 250px; word-break: break-all; font-size: 13px;"><?php echo $ip_string; ?></td>
								<td>
									<a href="?delete_poll=<?php echo $ap['id']; ?>" class="btn btn-danger" style="padding: 5px 10px; font-size:11px;" onclick="return confirm('Adakah anda pasti mahu memadam poling ini? Semua data pilihan dan log undian berkaitan akan terhapus sepenuhnya!')">Padam</a>
								</td>
							</tr>
					<?php
						endwhile;
					endif;
					?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>

</body>

</html>