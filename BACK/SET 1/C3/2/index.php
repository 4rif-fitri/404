<?php
/*
|--------------------------------------------------------------------------
| CONFIGURASI & SAMBUNGAN DATABASE
|--------------------------------------------------------------------------
*/
$host = "localhost";
$user = "root";
$pass = "";
$db   = "image_gallery_system";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
	die("Sambungan pangkalan data gagal: " . mysqli_connect_error());
}

define('ORIGINAL_DIR', 'uploads/original/');
define('THUMB_DIR', 'uploads/thumbnails/');

/*
|--------------------------------------------------------------------------
| API ENDPOINT: PROSES MUAT NAIK IMAGES (AJAX HANDLER)
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'upload') {
	header('Content-Type: application/json');

	if (!isset($_FILES['images'])) {
		echo json_encode(['success' => false, 'error' => 'Tiada fail dikesan.']);
		exit;
	}

	$files = $_FILES['images'];
	$uploaded_count = 0;
	$errors = [];

	// Tukar struktur array multiple file PHP kepada format yang mudah di-loop
	$file_count = count($files['name']);
	for ($i = 0; $i < $file_count; $i++) {
		$tmp_name = $files['tmp_name'][$i];
		$orig_name = $files['name'][$i];
		$size = $files['size'][$i];
		$error_code = $files['error'][$i];

		if ($error_code !== UPLOAD_ERR_OK) {
			$errors[] = "$orig_name: Ralat semasa muat naik.";
			continue;
		}

		// 1. Validasi Saiz (Maksimum 2MB per fail = 2,097,152 bytes)
		if ($size > 2 * 1024 * 1024) {
			$errors[] = "$orig_name: Saiz melebihi had 2MB.";
			continue;
		}

		// 2. Validasi Ekstensi & MIME Type
		$ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
		$allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];

		if (!in_array($ext, $allowed_exts)) {
			$errors[] = "$orig_name: Ekstensi fail tidak dibenarkan.";
			continue;
		}

		// Semak MIME type sebenar (Lebih selamat berbanding semak ekstensi sahaja)
		$finfo = finfo_open(FILEINFO_MIME_TYPE);
		$mime_type = finfo_file($finfo, $tmp_name);
		finfo_close($finfo);
		$allowed_mimes = ['image/jpeg', 'image/png', 'image/gif'];

		if (!in_array($mime_type, $allowed_mimes)) {
			$errors[] = "$orig_name: Jenis MIME fail tidak sah.";
			continue;
		}

		// 3. Jana Nama Unik Fail untuk mengelakkan fail bertindih (overwrite)
		$unique_filename = time() . '_' . uniqid() . '.' . $ext;
		$target_original = ORIGINAL_DIR . $unique_filename;
		$target_thumb    = THUMB_DIR . $unique_filename;

		// 4. Alihkan fail asal ke /uploads/original/
		if (move_uploaded_file($tmp_name, $target_original)) {

			// 5. JANA THUMBNAIL (200x200px) MENGGUNAKAN GD LIBRARY WITH ASPECT RATIO
			list($orig_width, $orig_height) = getimagesize($target_original);

			// Logik kekalkan nisbah aspek (Aspect Ratio)
			$max_thumb_size = 200;
			$src_x = 0;
			$src_y = 0;
			$src_w = $orig_width;
			$src_h = $orig_height;

			// Potong imej secara tengah (Center Crop) untuk jamin kotak 200x200 tepat tanpa penyek
			if ($orig_width > $orig_height) {
				$src_w = $orig_height;
				$src_x = floor(($orig_width - $orig_height) / 2);
			} else {
				$src_h = $orig_width;
				$src_y = floor(($orig_height - $orig_width) / 2);
			}

			// Cipta kanvas kosong 200x200
			$thumb_img = imagecreatetruecolors($max_thumb_size, $max_thumb_size);

			// Kekalkan ketelusan (transparency) untuk PNG & GIF
			if ($mime_type === 'image/png' || $mime_type === 'image/gif') {
				imagealphablending($thumb_img, false);
				imagesavealpha($thumb_img, true);
			}

			// Load imej asal berasaskan jenis fail
			switch ($mime_type) {
				case 'image/jpeg':
					$src_img = imagecreatefromjpeg($target_original);
					break;
				case 'image/png':
					$src_img = imagecreatefrompng($target_original);
					break;
				case 'image/gif':
					$src_img = imagecreatefromgif($target_original);
					break;
			}

			// Salin dan ubah saiz imej
			imagecopyresampled($thumb_img, $src_img, 0, 0, $src_x, $src_y, $max_thumb_size, $max_thumb_size, $src_w, $src_h);

			// Simpan imej thumbnail ke folder /uploads/thumbnails/
			switch ($mime_type) {
				case 'image/jpeg':
					imagejpeg($thumb_img, $target_thumb, 85);
					break;
				case 'image/png':
					imagepng($thumb_img, $target_thumb, 8);
					break;
				case 'image/gif':
					imagegif($thumb_img, $target_thumb);
					break;
			}

			imagedestroy($thumb_img);
			imagedestroy($src_img);

			// 6. Simpan Metadata ke Database
			$stmt = mysqli_prepare($conn, "INSERT INTO gallery_images (filename, original_name, mime_type) VALUES (?, ?, ?)");
			mysqli_stmt_bind_param($stmt, "sss", $unique_filename, $orig_name, $mime_type);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);

			$uploaded_count++;
		} else {
			$errors[] = "$orig_name: Gagal dialihkan ke direktori storan.";
		}
	}

	echo json_encode([
		'success' => count($errors) === 0,
		'uploaded_count' => $uploaded_count,
		'errors' => $errors
	]);
	exit;
}

/*
|--------------------------------------------------------------------------
| ACTION: PADAM IMEJ (DELETE IMAGE FROM SERVER & DB)
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete'])) {
	$id = (int)$_GET['delete'];

	$stmt = mysqli_prepare($conn, "SELECT filename FROM gallery_images WHERE id = ?");
	mysqli_stmt_bind_param($stmt, "i", $id);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);

	if ($row = mysqli_fetch_assoc($result)) {
		$file_to_delete = $row['filename'];

		// Buang fail fizikal dari server
		if (file_exists(ORIGINAL_DIR . $file_to_delete)) unlink(ORIGINAL_DIR . $file_to_delete);
		if (file_exists(THUMB_DIR . $file_to_delete)) unlink(THUMB_DIR . $file_to_delete);

		// Buang rekod dari database
		$del_stmt = mysqli_prepare($conn, "DELETE FROM gallery_images WHERE id = ?");
		mysqli_stmt_bind_param($del_stmt, "i", $id);
		mysqli_stmt_execute($del_stmt);
		mysqli_stmt_close($del_stmt);
	}
	mysqli_stmt_close($stmt);
	header("Location: " . $_SERVER['PHP_SELF'] . "?msg=Imej+berjaya+dipadam");
	exit();
}

// Ambil semua data imej untuk dipaparkan di galeri
$gallery_result = mysqli_query($conn, "SELECT * FROM gallery_images ORDER BY uploaded_at DESC");
?>
<!DOCTYPE html>
<html lang="ms">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Advanced Image Gallery with Upload</title>
	<style>
		body {
			font-family: 'Segoe UI', Arial, sans-serif;
			background: #f8fafc;
			color: #1e293b;
			padding: 40px 20px;
			margin: 0;
		}

		.container {
			max-width: 1100px;
			margin: auto;
			background: white;
			padding: 30px;
			border-radius: 10px;
			box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
		}

		h2 {
			margin-top: 0;
			padding-bottom: 10px;
			border-bottom: 2px solid #e2e8f0;
		}

		.upload-box {
			background: #f1f5f9;
			border: 2px dashed #cbd5e1;
			padding: 25px;
			border-radius: 8px;
			text-align: center;
			margin-bottom: 35px;
		}

		.btn {
			background: #2563eb;
			color: white;
			padding: 10px 20px;
			font-weight: bold;
			border: none;
			border-radius: 6px;
			cursor: pointer;
		}

		.btn:hover {
			background: #1d4ed8;
		}

		/* Progress Indicator Style */
		.progress-container {
			width: 100%;
			background: #e2e8f0;
			border-radius: 20px;
			height: 15px;
			margin-top: 15px;
			display: none;
			overflow: hidden;
		}

		.progress-bar {
			height: 100%;
			background: #10b981;
			width: 0%;
			transition: width 0.1s;
		}

		/* Gallery Grid Layout */
		.gallery-grid {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
			gap: 20px;
			margin-top: 20px;
		}

		.gallery-item {
			background: white;
			border: 1px solid #e2e8f0;
			border-radius: 8px;
			overflow: hidden;
			box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
			text-align: center;
			position: relative;
			display: flex;
			flex-direction: column;
		}

		.gallery-item img {
			width: 100%;
			height: 200px;
			object-fit: cover;
			cursor: pointer;
			display: block;
		}

		.image-meta {
			padding: 10px;
			font-size: 12px;
			color: #64748b;
			flex-grow: 1;
			display: flex;
			flex-direction: column;
			justify-content: space-between;
		}

		.image-meta strong {
			color: #334155;
			display: block;
			overflow: hidden;
			text-overflow: ellipsis;
			white-space: nowrap;
		}

		.btn-delete {
			display: block;
			width: 100%;
			background: #fee2e2;
			color: #b91c1c;
			padding: 6px;
			border: none;
			font-size: 12px;
			font-weight: bold;
			cursor: pointer;
			text-decoration: none;
			box-sizing: border-box;
		}

		.btn-delete:hover {
			background: #fca5a5;
		}

		/* Lightbox Fullscreen Modal */
		.lightbox {
			display: none;
			position: fixed;
			top: 0;
			left: 0;
			width: 100%;
			height: 100%;
			background: rgba(0, 0, 0, 0.9);
			z-index: 9999;
			justify-content: center;
			align-items: center;
		}

		.lightbox img {
			max-width: 90px;
			max-height: 85vh;
			border-radius: 4px;
			box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
		}

		@media (min-width: 768px) {
			.lightbox img {
				max-width: 85%;
			}
		}

		.lightbox-close {
			position: absolute;
			top: 20px;
			right: 30px;
			color: white;
			font-size: 40px;
			font-weight: bold;
			cursor: pointer;
		}
	</style>
</head>

<body>

	<div class="container">
		<h2>📸 Galeri Imej & Muat Naik Multi-Fail</h2>

		<div class="upload-box">
			<form id="uploadForm">
				<p style="margin: 0 0 15px 0; color: #64748b;">Pilih satu atau beberapa imej serentak (Format: JPG, PNG, GIF | Had: 2MB per fail)</p>
				<input type="file" id="imageInput" name="images[]" accept="image/*" multiple required style="margin-bottom:15px;"><br>
				<button type="submit" class="btn">Mula Muat Naik</button>
			</form>

			<div class="progress-container" id="progressContainer">
				<div class="progress-bar" id="progressBar"></div>
			</div>
			<div id="uploadStatus" style="margin-top: 10px; font-size: 14px; font-weight: bold;"></div>
		</div>

		<?php if (isset($_GET['msg'])): ?>
			<div style="background:#dcfce7; color:#15803d; padding:10px; border-radius:6px; margin-bottom:20px; font-weight:bold;">
				<?php echo htmlspecialchars($_GET['msg']); ?>
			</div>
		<?php endif; ?>

		<h3>🖼️ Senarai Galeri Gambar</h3>
		<div class="gallery-grid">
			<?php if (mysqli_num_rows($gallery_result) == 0): ?>
				<p style="color: #64748b; grid-column: 1/-1; text-align: center; padding: 40px;">Galeri kosong. Sila muat naik imej baharu.</p>
			<?php else: ?>
				<?php while ($row = mysqli_fetch_assoc($gallery_result)): ?>
					<div class="gallery-item">
						<img src="<?php echo THUMB_DIR . $row['filename']; ?>"
							data-full="<?php echo ORIGINAL_DIR . $row['filename']; ?>"
							alt="<?php echo htmlspecialchars($row['original_name']); ?>"
							onclick="openLightbox(this)">

						<div class="image-meta">
							<strong><?php echo htmlspecialchars($row['original_name']); ?></strong>
							<small><?php echo date('d M Y, h:i A', strtotime($row['uploaded_at'])); ?></small>
						</div>

						<a class="btn-delete" href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Padam imej ini daripada pelayan?')">Padam</a>
					</div>
				<?php endwhile; ?>
			<?php endif; ?>
		</div>
	</div>

	<div class="lightbox" id="lightboxModal" onclick="closeLightbox()">
		<span class="lightbox-close">&times;</span>
		<img id="lightboxImg" src="" alt="Paparan Penuh">
	</div>
<!-- 
	/*
	|--------------------------------------------------------------------------
	| JAVASCRIPT: LOGIK PROGRESS BAR AJAX & LIGHTBOX MODE
	|--------------------------------------------------------------------------
	*/ -->
	<script>
		// 1. Mengendalikan Muat Naik Multi-Fail melalui AJAX dengan Progress Indicator
		document.getElementById('uploadForm').addEventListener('submit', function(e) {
			e.preventDefault();

			const fileInput = document.getElementById('imageInput');
			const formData = new FormData();

			if (fileInput.files.length === 0) return;

			// Masukkan setiap fail yang dipilih ke dalam objek FormData
			for (let i = 0; i < fileInput.files.length; i++) {
				formData.append('images[]', fileInput.files[i]);
			}

			const pContainer = document.getElementById('progressContainer');
			const pBar = document.getElementById('progressBar');
			const statusText = document.getElementById('uploadStatus');

			pContainer.style.display = 'block';
			pBar.style.width = '0%';
			statusText.style.color = '#1e293b';
			statusText.textContent = 'Menghantar data imej...';

			const xhr = new XMLHttpRequest();

			// Pemicu event progress untuk mengira peratusan muat naik fail mentah
			xhr.upload.addEventListener('progress', function(e) {
				if (e.lengthComputable) {
					const percentComplete = Math.round((e.loaded / e.total) * 100);
					pBar.style.width = percentComplete + '%';
					statusText.textContent = `Muat naik: ${percentComplete}%`;
				}
			});

			// Selesai pemprosesan server
			xhr.addEventListener('load', function() {
				if (xhr.status === 200) {
					try {
						const response = JSON.parse(xhr.responseText);
						if (response.success) {
							statusText.style.color = '#16a34a';
							statusText.textContent = `Sukses! ${response.uploaded_count} imej berjaya dimuat naik. Memuat semula...`;
							setTimeout(() => window.location.reload(), 1500);
						} else {
							statusText.style.color = '#dc3545';
							statusText.textContent = 'Ralat: ' + (response.errors.join(' | '));
						}
					} catch (err) {
						statusText.style.color = '#dc3545';
						statusText.textContent = 'Gagal memproses maklum balas pelayan.';
					}
				} else {
					statusText.style.color = '#dc3545';
					statusText.textContent = 'Sambungan ke pelayan terputus.';
				}
			});

			// Hantar data ke fail ini semula dengan query action=upload
			xhr.open('POST', '?action=upload', true);
			xhr.send(formData);
		});

		// 2. Logik Kawalan Fungsi Lightbox (Paparan Penuh Imej)
		function openLightbox(element) {
			const fullSizeUrl = element.getAttribute('data-full');
			document.getElementById('lightboxImg').src = fullSizeUrl;
			document.getElementById('lightboxModal').style.display = 'flex';
		}

		function closeLightbox() {
			document.getElementById('lightboxModal').style.display = 'none';
			document.getElementById('lightboxImg').src = ''; // Bersihkan src
		}
	</script>
</body>

</html>