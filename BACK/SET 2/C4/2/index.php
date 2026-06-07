<?php
/*
|--------------------------------------------------------------------------
| CONFIGURASI & SAMBUNGAN DATABASE
|--------------------------------------------------------------------------
*/
$host = "localhost";
$user = "root";
$pass = "";
$db   = "url_shortener_system";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
	die("Sambungan pangkalan data gagal: " . mysqli_connect_error());
}

$error = "";
$success = "";
$search_query = "";

/*
|--------------------------------------------------------------------------
| LOGIK LENCONGAN (REDIRECT ROUTER)
|--------------------------------------------------------------------------
| Apabila pengguna membuka URL seperti XX_C4.php?s=ABC123, sistem akan
| menambah kaunter klik dan melencongkan pengguna ke URL asal.
*/
if (isset($_GET['s'])) {
	$code = mysqli_real_escape_string($conn, trim($_GET['s']));

	$result = mysqli_query($conn, "SELECT * FROM urls WHERE short_code = '$code'");
	if (mysqli_num_rows($result) > 0) {
		$url_data = mysqli_fetch_assoc($result);
		$url_id = $url_data['id'];

		// Tambah kaunter klik (+1)
		mysqli_query($conn, "UPDATE urls SET clicks = clicks + 1 WHERE id = $url_id");

		// Lencongkan ke URL Asal
		header("Location: " . $url_data['original_url']);
		exit();
	} else {
		die("Ralat: Kod pendek URL tidak wujud.");
	}
}

/*
|--------------------------------------------------------------------------
| TINDAKAN: PADAM URL
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete'])) {
	$id = (int)$_GET['delete'];
	mysqli_query($conn, "DELETE FROM urls WHERE id = $id");
	header("Location: " . $_SERVER['PHP_SELF'] . "?msg=URL+berjaya+dipadam");
	exit();
}

/*
|--------------------------------------------------------------------------
| LOGIK CIPTA URL PENDEK
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['shorten'])) {
	$long_url = trim($_POST['long_url']);

	// 1. Validasi Format URL
	if (empty($long_url)) {
		$error = "Sila masukkan URL terlebih dahulu.";
	} elseif (!filter_var($long_url, FILTER_VALIDATE_URL)) {
		$error = "Format URL tidak sah. Pastikan bermula dengan http:// atau https://";
	} else {
		// 2. Jana Kod Rawak 6 Aksara yang Unik (Pastikan tiada duplikasi)
		$characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
		$short_code = '';
		$is_duplicate = true;

		while ($is_duplicate) {
			$short_code = '';
			for ($i = 0; $i < 6; $i++) {
				$short_code .= $characters[rand(0, strlen($characters) - 1)];
			}

			// Semak duplikasi kod di database
			$check_dup = mysqli_query($conn, "SELECT id FROM urls WHERE short_code = '$short_code'");
			if (mysqli_num_rows($check_dup) == 0) {
				$is_duplicate = false; // Keluar loop jika kod benar-benar unik
			}
		}

		// 3. Masukkan ke Database
		$stmt = mysqli_prepare($conn, "INSERT INTO urls (original_url, short_code) VALUES (?, ?)");
		mysqli_stmt_bind_param($stmt, "ss", $long_url, $short_code);

		if (mysqli_stmt_execute($stmt)) {
			$base_url = "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'];
			$success = "URL berjaya dipendekkan! Sila salin pautan ini: <br><strong style='font-size:16px;'>$base_url?s=$short_code</strong>";
		} else {
			$error = "Ralat sistem. Gagal menyimpan URL.";
		}
	}
}

/*
|--------------------------------------------------------------------------
| ANALITIK & PENCARIAN DATA
|--------------------------------------------------------------------------
*/
// Analitik Ringkas
$total_urls_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM urls");
$total_urls = mysqli_fetch_assoc($total_urls_res)['total'];

$total_clicks_res = mysqli_query($conn, "SELECT SUM(clicks) as total FROM urls");
$total_clicks = mysqli_fetch_assoc($total_clicks_res)['total'] ?? 0;

$most_clicked_res = mysqli_query($conn, "SELECT original_url, clicks FROM urls ORDER BY clicks DESC LIMIT 1");
$most_clicked = mysqli_fetch_assoc($most_clicked_res);

// Logik Carian & Paparan Senarai
$where_clause = "";
if (isset($_GET['search']) && !empty($_GET['search'])) {
	$search_query = mysqli_real_escape_string($conn, trim($_GET['search']));
	$where_clause = "WHERE original_url LIKE '%$search_query%'";
}

$urls_list = mysqli_query($conn, "SELECT * FROM urls $where_clause ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="ms">

<head>
	<meta charset="UTF-8">
	<title>URL Shortener Service (C4)</title>
	<style>
		body {
			font-family: Arial, sans-serif;
			background: #f8fafc;
			padding: 30px;
			margin: 0;
			color: #334155;
		}

		.container {
			max-width: 1100px;
			margin: auto;
		}

		.analytics-grid {
			display: flex;
			gap: 20px;
			margin-bottom: 30px;
		}

		.card {
			background: white;
			padding: 20px;
			border-radius: 8px;
			box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
			flex: 1;
			border-top: 4px solid #3b82f6;
		}

		.card h3 {
			margin: 0 0 10px 0;
			font-size: 14px;
			color: #64748b;
			text-transform: uppercase;
		}

		.card p {
			margin: 0;
			font-size: 22px;
			font-weight: bold;
			color: #1e293b;
		}

		.main-box {
			background: white;
			padding: 25px;
			border-radius: 8px;
			box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
			margin-bottom: 30px;
		}

		input[type="text"],
		input[type="url"] {
			width: 100%;
			padding: 12px;
			border: 1px solid #cbd5e1;
			border-radius: 6px;
			box-sizing: border-box;
			font-size: 15px;
		}

		button {
			background: #3b82f6;
			color: white;
			border: none;
			padding: 12px 24px;
			font-weight: bold;
			border-radius: 6px;
			cursor: pointer;
			font-size: 15px;
		}

		button:hover {
			background: #2563eb;
		}

		.error {
			color: #b91c1c;
			background: #fee2e2;
			padding: 15px;
			border-radius: 6px;
			margin-bottom: 20px;
		}

		.success {
			color: #15803d;
			background: #dcfce7;
			padding: 15px;
			border-radius: 6px;
			margin-bottom: 20px;
			border: 1px solid #bbf7d0;
		}

		table {
			width: 100%;
			border-collapse: collapse;
			margin-top: 20px;
		}

		th,
		td {
			border: 1px solid #e2e8f0;
			padding: 12px;
			text-align: left;
			font-size: 14px;
		}

		th {
			background: #f1f5f9;
		}

		.flex-search {
			display: flex;
			gap: 10px;
			margin-bottom: 20px;
		}
	</style>
</head>

<body>

	<div class="container">
		<h1 style="color:#0f172a; margin-bottom: 25px;">✂️ Perkhidmatan Pemendek URL</h1>

		<div class="analytics-grid">
			<div class="card">
				<h3>Total URLs Created</h3>
				<p><?php echo $total_urls; ?></p>
			</div>
			<div class="card">
				<h3>Total Clicks</h3>
				<p><?php echo $total_clicks; ?></p>
			</div>
			<div class="card" style="border-top-color: #10b981;">
				<h3>Most Clicked URL</h3>
				<p style="font-size:14px; word-break: break-all;">
					<?php
					if ($most_clicked) {
						echo htmlspecialchars(substr($most_clicked['original_url'], 0, 50)) . " (" . $most_clicked['clicks'] . " clicks)";
					} else {
						echo "Tiada data";
					}
					?>
				</p>
			</div>
		</div>

		<div class="main-box">
			<h2>Pendekkan URL Panjang Anda</h2>
			<?php if (!empty($error)): ?> <div class="error"><?php echo $error; ?></div> <?php endif; ?>
			<?php if (!empty($success)): ?> <div class="success"><?php echo $success; ?></div> <?php endif; ?>
			<?php if (isset($_GET['msg'])): ?> <div class="success"><?php echo htmlspecialchars($_GET['msg']); ?></div> <?php endif; ?>

			<form method="POST" action="">
				<div style="display:flex; gap:10px;">
					<input type="url" name="long_url" placeholder="Masukkan pautan panjang (Contoh: https://example.com/very/long/path/file.html)" required>
					<button type="submit" name="shorten">Shorten URL</button>
				</div>
			</form>
		</div>

		<div class="main-box">
			<h2>Senarai Pengurusan Pautan</h2>

			<form method="GET" action="" class="flex-search">
				<input type="text" name="search" placeholder="Cari mengikut alamat URL asal..." value="<?php echo htmlspecialchars($search_query); ?>">
				<button type="submit" style="background:#64748b;">Cari</button>
				<?php if (!empty($search_query) || isset($_GET['msg'])): ?>
					<a href="<?php echo $_SERVER['PHP_SELF']; ?>" style="padding:12px; background:#e2e8f0; color:black; text-decoration:none; border-radius:6px; font-size:14px;">Reset</a>
				<?php endif; ?>
			</form>

			<table>
				<thead>
					<tr>
						<th>Original URL (Truncated)</th>
						<th>Short Link</th>
						<th>Clicks</th>
						<th>Created Date</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php if (mysqli_num_rows($urls_list) == 0): ?>
						<tr>
							<td colspan="5" style="text-align:center;">Tiada rekod URL ditemui.</td>
						</tr>
					<?php else: ?>
						<?php
						$base_url = "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'];
						while ($row = mysqli_fetch_assoc($urls_list)):
							// Truncate URL asal jika melebihi 60 aksara
							$truncated_url = strlen($row['original_url']) > 60 ? substr($row['original_url'], 0, 60) . "..." : $row['original_url'];
						?>
							<tr>
								<td><a href="<?php echo htmlspecialchars($row['original_url']); ?>" target="_blank" style="color:#2563eb;"><?php echo htmlspecialchars($truncated_url); ?></a></td>
								<td><a href="<?php echo $base_url . "?s=" . $row['short_code']; ?>" target="_blank" style="font-weight:bold; color:#16a34a;"><?php echo $row['short_code']; ?></a></td>
								<td><strong><?php echo $row['clicks']; ?></strong></td>
								<td><small><?php echo date('d-m-Y', strtotime($row['created_at'])); ?></small></td>
								<td>
									<a href="?delete=<?php echo $row['id']; ?>" style="color:#dc3545; text-decoration:none;" onclick="return confirm('Padam rekod pautan pendek ini?')">Padam</a>
								</td>
							</tr>
						<?php endwhile; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>

</body>

</html>