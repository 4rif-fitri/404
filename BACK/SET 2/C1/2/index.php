<?php
/*
|--------------------------------------------------------------------------
| LOGIK PEMROSESAN FREKUENSI PERKATAAN
|--------------------------------------------------------------------------
*/
$input_text = "";
$total_words = 0;
$word_frequencies = [];
$top_10_words = [];
$processed = false;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['process_text'])) {
	$input_text = $_POST['text_content'];

	if (trim($input_text) !== "") {
		// 1. Bersihkan teks: Tukar kepada huruf kecil semua (Case-Insensitive)
		$clean_text = strtolower($input_text);

		// 2. Buang tanda baca (punctuation) supaya tidak dikira sebagai sebahagian daripada perkataan
		// Menggunakan RegExp untuk mengekalkan huruf dan nombor sahaja
		$clean_text = preg_replace('/[^\w\s]/u', '', $clean_text);

		// 3. Pecahkan teks kepada array berdasarkan ruang kosong (space/newline)
		// preg_split digunakan bagi mengendalikan pelbagai jenis ruang kosong berturutan
		$words_array = preg_split('/\s+/', trim($clean_text));

		// Kira jumlah keseluruhan perkataan
		$total_words = count($words_array);

		if ($total_words > 0 && $words_array[0] !== "") {
			// 4. Kira frekuensi perkataan unik menggunakan fungsi array_count_values()
			$word_frequencies = array_count_values($words_array);

			// 5. Susun perkataan berdasarkan frekuensi: Tertinggi ke Terendah (arsort)
			arsort($word_frequencies);

			// 6. Ambil 10 perkataan teratas yang paling kerap muncul
			$top_10_words = array_slice($word_frequencies, 0, 10, true);

			$processed = true;
		}
	}
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Word Frequency Counter (C1)</title>
	<style>
		body {
			font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
			background-color: #f8fafc;
			color: #334155;
			padding: 40px 20px;
			margin: 0;
		}

		.container {
			max-width: 800px;
			margin: auto;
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
		}

		textarea {
			width: 100%;
			padding: 12px;
			border: 1px solid #cbd5e1;
			border-radius: 6px;
			box-sizing: border-box;
			font-size: 15px;
			font-family: inherit;
			resize: vertical;
		}

		textarea:focus {
			outline: none;
			border-color: #3b82f6;
			box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
		}

		button {
			background-color: #2563eb;
			color: white;
			padding: 12px 24px;
			border: none;
			border-radius: 6px;
			font-size: 16px;
			font-weight: bold;
			cursor: pointer;
			margin-top: 15px;
			transition: background-color 0.2s;
		}

		button:hover {
			background-color: #1d4ed8;
		}

		.stats-grid {
			display: grid;
			grid-template-columns: 1fr 1fr;
			gap: 20px;
			margin-top: 30px;
		}

		@media (max-width: 600px) {
			.stats-grid {
				grid-template-columns: 1fr;
			}
		}

		.result-box {
			background: #f1f5f9;
			padding: 20px;
			border-radius: 6px;
			border: 1px solid #e2e8f0;
		}

		.result-box h3 {
			margin-top: 0;
			color: #1e293b;
			border-bottom: 1px solid #cbd5e1;
			padding-bottom: 5px;
			font-size: 16px;
		}

		.badge {
			background: #3b82f6;
			color: white;
			padding: 2px 8px;
			border-radius: 12px;
			font-size: 12px;
			font-weight: bold;
			float: right;
		}

		ul {
			list-style: none;
			padding: 0;
			margin: 0;
		}

		li {
			padding: 8px 0;
			border-bottom: 1px dashed #e2e8f0;
			font-size: 14px;
		}

		li:last-child {
			border-bottom: none;
		}

		.total-counter {
			font-size: 20px;
			font-weight: bold;
			color: #16a34a;
			margin-bottom: 20px;
		}
	</style>
</head>

<body>

	<div class="container">
		<h2>📝 Penghitung Frekuensi Perkataan</h2>

		<form action="" method="POST">
			<label style="display:block; margin-bottom:8px; font-weight:600;" for="text_content">Masukkan Teks Analisis Anda:</label>
			<textarea name="text_content" id="text_content" rows="8" placeholder="Taip atau tampal (paste) perenggan teks di sini..." required><?php echo htmlspecialchars($input_text); ?></textarea>
			<button type="submit" name="process_text">Analisis Teks</button>
		</form>

		<?php if ($processed): ?>
			<hr style="margin-top: 30px; border: 0; border-top: 1px solid #e2e8f0;">

			<p class="total-counter">📊 Jumlah Keseluruhan Perkataan: <?php echo $total_words; ?></p>

			<div class="stats-grid">
				<div class="result-box" style="border-left: 4px solid #16a34a;">
					<h3>🔥 Top 10 Perkataan Paling Kerap</h3>
					<ul>
						<?php foreach ($top_10_words as $word => $freq): ?>
							<li>
								<strong><?php echo htmlspecialchars($word); ?></strong>
								<span class="badge" style="background-color: #16a34a;"><?php echo $freq; ?> kali</span>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>

				<div class="result-box" style="border-left: 4px solid #3b82f6;">
					<h3>📋 Semua Perkataan Unik (Isihan Tertinggi &rarr; Terendah)</h3>
					<div style="max-height: 400px; overflow-y: auto; padding-right: 5px;">
						<ul>
							<?php foreach ($word_frequencies as $word => $freq): ?>
								<li>
									<?php echo htmlspecialchars($word); ?>
									<span class="badge"><?php echo $freq; ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
			</div>
		<?php endif; ?>
	</div>

</body>

</html>