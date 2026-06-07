<?php
/*
|--------------------------------------------------------------------------
| LOGIK PENJANAAN PDF (SERVER-SIDE)
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['generate_pdf'])) {

	// 1. Ambil data input dan bersihkan (Sanitization)
	$title   = trim($_POST['title']);
	$author  = trim($_POST['author']);
	$content = trim($_POST['content']);

	// Validasi ringkas: Pastikan semua ruangan diisi
	if (!empty($title) && !empty($author) && !empty($content)) {

		// Panggil pustaka FPDF
		require('fpdf.php');

		/*
        |--------------------------------------------------------------------------
        | SUBCLASS FPDF UNTUK HEADER & FOOTER (MEREKOD NOMBOR HALAMAN)
        |--------------------------------------------------------------------------
        */
		class PDF extends FPDF
		{
			// Fungsi Footer Automatik (Keperluan Nombor Halaman)
			function Footer()
			{
				// Kedudukan 1.5 cm dari bawah halaman
				$this->SetY(-15);
				// Tetapkan fon Italic saiz 8
				$this->SetFont('Arial', 'I', 8);
				// Cetak nombor halaman semasa / jumlah keseluruhan halaman
				$this->Cell(0, 10, 'Halaman ' . $this->PageNo() . ' / {nb}', 0, 0, 'C');
			}
		}

		// 2. Mulakan Objek PDF Baru (Saiz A4, Unit mm)
		$pdf = new PDF('P', 'mm', 'A4');
		$pdf->AliasNbPages(); // Membina pembolehubah jumlah halaman {nb}
		$pdf->AddPage();
		$pdf->SetMargins(20, 20, 20); // Set margin kiri, atas, kanan (20mm)

		// 3. Rekabentuk Tajuk Laporan (Title)
		$pdf->SetFont('Arial', 'B', 20);
		$pdf->SetTextColor(33, 43, 54); // Warna kelabu gelap (Pro)
		// MultiCell digunakan supaya tajuk panjang boleh turun ke baris baru automatik
		$pdf->MultiCell(0, 10, $title, 0, 'L');
		$pdf->Ln(3); // Jarak ke bawah (Line break)

		// 4. Rekabentuk Nama Penulis (Author)
		$pdf->SetFont('Arial', 'I', 10);
		$pdf->SetTextColor(100, 116, 139); // Warna kelabu cair
		$pdf->Cell(0, 5, 'Disediakan oleh: ' . $author, 0, 1, 'L');
		$pdf->Cell(0, 5, 'Tarikh: ' . date('d-m-Y'), 0, 1, 'L');

		// Garis pemisah hiasan di bawah tajuk
		$pdf->SetDrawColor(200, 200, 200);
		$pdf->Line(20, $pdf->GetY() + 5, 190, $pdf->GetY() + 5);
		$pdf->Ln(12); // Jarak sebelum masuk kandungan

		// 5. Rekabentuk Kandungan (Formatted Paragraphs)
		$pdf->SetFont('Arial', '', 11);
		$pdf->SetTextColor(51, 51, 51); // Warna teks utama

		// Pecahkan kandungan input berasaskan baris baru (\n) untuk mengekalkan perenggan
		$paragraphs = explode("\n", $content);

		foreach ($paragraphs as $paragraph) {
			$paragraph = trim($paragraph);
			if (!empty($paragraph)) {
				// Cetak perenggan dengan format Justify (Rata kiri kanan)
				// Tinggi baris set kepada 6mm untuk pembacaan yang selesa
				$pdf->MultiCell(0, 6, $paragraph, 0, 'J');
				$pdf->Ln(4); // Jarak antara perenggan
			}
		}

		// 6. Bersihkan sebarang output buffer untuk mengelakkan PDF rosak (corrupted)
		if (ob_get_length()) ob_clean();

		// 7. Hantar PDF ke Pelayar untuk Muat Turun Automatik
		// Parameter 'D' memaksa fail dimuat turun terus dengan nama yang ditetapkan
		$filename = "Laporan_" . date('Ymd_His') . ".pdf";
		$pdf->Output('D', $filename);
		exit();
	}
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>PDF Report Generator</title>
	<style>
		body {
			font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
			background-color: #f8fafc;
			color: #334155;
			padding: 40px 20px;
			margin: 0;
		}

		.container {
			max-width: 600px;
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
			font-size: 22px;
		}

		label {
			display: block;
			margin-bottom: 6px;
			font-weight: 600;
			color: #475569;
			font-size: 14px;
			margin-top: 15px;
		}

		input[type="text"],
		textarea {
			width: 100%;
			padding: 10px;
			border: 1px solid #cbd5e1;
			border-radius: 6px;
			box-sizing: border-box;
			font-size: 15px;
			font-family: inherit;
		}

		input[type="text"]:focus,
		textarea:focus {
			outline: none;
			border-color: #3b82f6;
			box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
		}

		textarea {
			resize: vertical;
		}

		button {
			width: 100%;
			background-color: #0f172a;
			color: white;
			padding: 12px;
			border: none;
			border-radius: 6px;
			font-size: 16px;
			font-weight: bold;
			cursor: pointer;
			margin-top: 25px;
			transition: background-color 0.2s;
		}

		button:hover {
			background-color: #1e293b;
		}
	</style>
</head>

<body>

	<div class="container">
		<h2>📄 Penjana Laporan PDF</h2>

		<form action="" method="POST">
			<label for="title">Tajuk Laporan:</label>
			<input type="text" name="title" id="title" placeholder="Masukkan tajuk laporan..." required>

			<label for="author">Nama Penulis / Pengarang:</label>
			<input type="text" name="author" id="id" placeholder="Nama penuh anda..." required>

			<label for="content">Kandungan Laporan:</label>
			<textarea name="content" id="content" rows="10" placeholder="Tulis atau tampal (paste) kandungan laporan anda di sini. Perenggan baharu akan dikekalkan automatik..." required></textarea>

			<button type="submit" name="generate_pdf">Muat Turun Dokumen PDF</button>
		</form>
	</div>

</body>

</html>