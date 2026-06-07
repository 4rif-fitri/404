<?php
/*
|--------------------------------------------------------------------------
| LOGIK PEMROSESAN PEMILAH HURUF (VOWEL & CONSONANT COUNTER)
|--------------------------------------------------------------------------
*/
$input_text = "";
$vowels_count = 0;
$consonants_count = 0;
$letters_count = 0;
$processed = false;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['analyze'])) {
	$input_text = $_POST['text_content'];

	if (trim($input_text) !== "") {
		// 1. Tukar teks kepada huruf kecil untuk pemprosesan Case-Insensitive
		$clean_text = strtolower($input_text);

		// 2. Buang semua aksara bukan huruf (ruang kosong, nombor, simbol, tanda baca)
		// \p{L} sepadan dengan mana-mana huruf dalam mana-mana bahasa (Unicode)
		$only_letters = preg_replace('/[^\p{L}]/u', '', $clean_text);

		// Kira jumlah keseluruhan huruf yang sah
		$letters_count = mb_strlen($only_letters, 'UTF-8');

		if ($letters_count > 0) {
			// 3. Kira jumlah vokal (a, e, i, o, u)
			// preg_match_all memulangkan bilangan padanan yang ditemui
			$vowels_count = preg_match_all('/[aeiou]/u', $only_letters);

			// 4. Kira jumlah konsonan (Semua huruf - Jumlah vokal)
			$consonants_count = $letters_count - $vowels_count;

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
	<title>Vowel & Consonant Counter (C1)</title>
	<style>
		body {
			font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
			background-color: #f1f5f9;
			color: #334155;
			padding: 50px 20px;
			margin: 0;
		}

		.container {
			max-width: 600px;
			margin: auto;
			background: white;
			padding: 35px;
			border-radius: 12px;
			box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
		}

		h2 {
			margin-top: 0;
			color: #0f172a;
			border-bottom: 2px solid #e2e8f0;
			padding-bottom: 10px;
			margin-bottom: 25px;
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
			border-color: #2563eb;
			box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
		}

		button {
			width: 100%;
			background-color: #2563eb;
			color: white;
			padding: 12px;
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

		/* Susun Atur Kad Keputusan (Results Grid) */
		.results-grid {
			display: grid;
			grid-template-columns: repeat(3, 1fr);
			gap: 15px;
			margin-top: 30px;
		}

		.card {
			background: #f8fafc;
			border: 1px solid #e2e8f0;
			padding: 15px;
			text-align: center;
			border-radius: 8px;
		}

		.card-val {
			font-size: 28px;
			font-weight: bold;
			color: #0f172a;
			margin-top: 5px;
		}

		.card-lbl {
			font-size: 12px;
			color: #64748b;
			text-transform: uppercase;
			font-weight: 600;
			letter-spacing: 0.5px;
		}
	</style>
</head>

<body>

	<div class="container">
		<h2>🔤 Penganalisis Huruf Vokal & Konsonan</h2>

		<form action="" method="POST">
			<label style="display:block; margin-bottom:8px; font-weight:600; color:#475569; font-size:14px;" for="text_content">Masukkan Teks Analisis Anda:</label>
			<textarea name="text_content" id="text_content" rows="6" placeholder="Taip atau tampal pautan teks di sini (Contoh: Hello World!)..." required><?php echo htmlspecialchars($input_text); ?></textarea>
			<button type="submit" name="analyze">Mula Analisis Teks</button>
		</form>

		<?php if ($processed): ?>
			<div class="results-grid">
				<div class="card" style="border-top: 4px solid #3b82f6;">
					<div class="card-lbl">Total Vowels</div>
					<div class="card-val"><?php echo $vowels_count; ?></div>
				</div>

				<div class="card" style="border-top: 4px solid #ef4444;">
					<div class="card-lbl">Total Consonants</div>
					<div class="card-val"><?php echo $consonants_count; ?></div>
				</div>

				<div class="card" style="border-top: 4px solid #10b981;">
					<div class="card-lbl">Total Letters</div>
					<div class="card-val"><?php echo $letters_count; ?></div>
				</div>
			</div>
		<?php endif; ?>
	</div>

</body>

</html>