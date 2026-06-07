<?php
/*
|--------------------------------------------------------------------------
| LOGIK PEMROSESAN & VALIDASI FAIL CSV
|--------------------------------------------------------------------------
*/
$errors = [];
$table_html = "";
$file_name = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["csv_file"])) {
	$file = $_FILES["csv_file"];
	$file_name = htmlspecialchars($file["name"]);
	$file_size = $file["size"];
	$file_tmp  = $file["tmp_name"];

	// 1. Validasi: Semak jika tiada fail yang dipilih
	if ($file["error"] == UPLOAD_ERR_NO_FILE) {
		$errors[] = "Sila pilih satu fail CSV untuk dimuat naik.";
	} else {
		// 2. Validasi: Semak saiz fail (Maksimum 1MB = 1,048,576 bytes)
		$max_size = 1 * 1024 * 1024;
		if ($file_size > $max_size) {
			$errors[] = "Saiz fail terlalu besar. Maksimum saiz yang dibenarkan adalah 1MB.";
		}

		// 3. Validasi: Semak format/ekstensi fail (.csv)
		$file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
		if ($file_ext !== "csv") {
			$errors[] = "Format fail tidak sah. Sila muat naik fail dalam format .csv sahaja.";
		}
	}

	/*
    |--------------------------------------------------------------------------
    | PARSING CSV KEPADA JADUAL HTML
    |--------------------------------------------------------------------------
    */
	if (empty($errors)) {
		// Buka fail untuk dibaca ("r")
		if (($handle = fopen($file_tmp, "r")) !== FALSE) {

			$table_html .= "<table>";
			$is_first_row = true;

			// Baca setiap baris fail CSV menggunakan fgetcsv
			while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {

				// Abaikan baris kosong dalam fail CSV
				if (count($row) == 1 && $row[0] === null) {
					continue;
				}

				$table_html .= "<tr>";

				foreach ($row as $cell) {
					// Tukar karakter khas kepada entiti HTML untuk mengelakkan serangan XSS
					$clean_cell = htmlspecialchars($cell);

					if ($is_first_row) {
						// Baris pertama dijadikan Table Header (<th>)
						$table_html .= "<th>" . $clean_cell . "</th>";
					} else {
						// Baris seterusnya dijadikan Data Biasa (<td>)
						$table_html .= "<td>" . $clean_cell . "</td>";
					}
				}

				$table_html .= "</tr>";
				$is_first_row = false; // Set kepada false selepas baris pertama selesai
			}

			$table_html .= "</table>";
			fclose($handle); // Tutup fail selepas selesai proses
		} else {
			$errors[] = "Gagal membuka dan membaca fail tersebut.";
		}
	}
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>CSV to HTML Table Converter</title>
	<style>
		body {
			font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
			background-color: #f4f7f6;
			padding: 40px 20px;
			color: #333;
		}

		.container {
			max-width: 850px;
			margin: auto;
			background: white;
			padding: 30px;
			border-radius: 8px;
			box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
		}

		h2 {
			margin-top: 0;
			color: #2c3e50;
			border-bottom: 2px solid #ecf0f1;
			padding-bottom: 10px;
		}

		.upload-section {
			background: #f8f9fa;
			padding: 20px;
			border: 2px dashed #cbd5e1;
			border-radius: 6px;
			margin-bottom: 30px;
			text-align: center;
		}

		input[type="file"] {
			margin-bottom: 15px;
			font-size: 15px;
		}

		button {
			background-color: #2563eb;
			color: white;
			padding: 10px 20px;
			border: none;
			border-radius: 4px;
			font-size: 15px;
			cursor: pointer;
			font-weight: bold;
			transition: background 0.2s;
		}

		button:hover {
			background-color: #1d4ed8;
		}

		.error-msg {
			color: #b91c1c;
			background-color: #fee2e2;
			padding: 12px;
			border-radius: 4px;
			margin-bottom: 20px;
			font-weight: 500;
		}

		.success-title {
			color: #16a34a;
			margin-top: 20px;
			font-size: 1.1em;
		}

		/* Styling untuk Jadual HTML mengikut keperluan soalan */
		table {
			width: 100%;
			border-collapse: collapse;
			/* Garisan border bercantum rapi */
			margin-top: 15px;
			box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
		}

		th,
		td {
			border: 1px solid #e2e8f0;
			/* Border sekeliling cell */
			padding: 12px 15px;
			text-align: left;
		}

		th {
			background-color: #0f172a;
			/* Warna gelap untuk Header */
			color: white;
			font-weight: 600;
		}

		/* Striped rows - menukarkan warna baris berselang-seli */
		tr:nth-child(even) {
			background-color: #f8fafc;
		}

		tr:hover {
			background-color: #f1f5f9;
			/* Efektif visual semasa mouse hover */
		}
	</style>
</head>

<body>

	<div class="container">
		<h2>📊 Penukar Fail CSV kepada Jadual HTML</h2>

		<form action="" method="POST" enctype="multipart/form-data" class="upload-section">
			<p style="margin-top:0; color: #64748b;">Pilih fail CSV dari komputer anda (Maksimum saiz: 1MB)</p>
			<input type="file" name="csv_file" accept=".csv" required><br>
			<button type="submit">Tukar Sekarang</button>
		</form>

		<?php if (!empty($errors)): ?>
			<div class="error-msg">
				<strong>Ralat:</strong>
				<ul style="margin: 5px 0 0 0; padding-left: 20px;">
					<?php foreach ($errors as $error): ?>
						<li><?php echo $error; ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<?php if (!empty($table_html)): ?>
			<p class="success-title"><strong>📋 Menaparkan Data Fail:</strong> <em><?php echo $file_name; ?></em></p>
			<div style="overflow-x: auto;"> <?php echo $table_html; ?>
			</div>
		<?php endif; ?>
	</div>

</body>

</html>