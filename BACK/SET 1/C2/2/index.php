<?php
/*
|--------------------------------------------------------------------------
| FUNGSI UTAMA MANIPULASI WARNA (COLOR HELPER FUNCTIONS)
|--------------------------------------------------------------------------
*/

// 1. Tukar HEX (#ffffff) kepada array RGB [R, G, B]
function hexToRgb($hex)
{
	$hex = str_replace("#", "", $hex);
	if (strlen($hex) == 3) {
		$r = hexdec(substr($hex, 0, 1) . substr($hex, 0, 1));
		$g = hexdec(substr($hex, 1, 1) . substr($hex, 1, 1));
		$b = hexdec(substr($hex, 2, 1) . substr($hex, 2, 1));
	} else {
		$r = hexdec(substr($hex, 0, 2));
		$g = hexdec(substr($hex, 2, 2));
		$b = hexdec(substr($hex, 4, 2));
	}
	return [$r, $g, $b];
}

// 2. Tukar RGB kepada HEX string
function rgbToHex($r, $g, $b)
{
	return sprintf("#%02x%02x%02x", $r, $g, $b);
}

// 3. Tukar RGB kepada HSL (Hue, Saturation, Lightness)
// Ini diperlukan untuk mengubah nilai kecerahan (brightness) secara tepat.
function rgbToHsl($r, $g, $b)
{
	$r /= 255;
	$g /= 255;
	$b /= 255;
	$max = max($r, $g, $b);
	$min = min($r, $g, $b);
	$h = 0;
	$s = 0;
	$l = ($max + $min) / 2;

	if ($max != $min) {
		$d = $max - $min;
		$s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
		switch ($max) {
			case $r:
				$h = ($g - $b) / $d + ($g < $b ? 6 : 0);
				break;
			case $g:
				$h = ($b - $r) / $d + 2;
				break;
			case $b:
				$h = ($r - $g) / $d + 4;
				break;
		}
		$h /= 6;
	}
	return [$h * 360, $s * 100, $l * 100];
}

// 4. Tukar HSL kembali kepada RGB
function hslToRgb($h, $s, $l)
{
	$h /= 360;
	$s /= 100;
	$l /= 100;
	$r = $l;
	$g = $l;
	$b = $l;

	$v = ($l <= 0.5) ? ($l * (1 + $s)) : ($l + $s - $l * $s);
	if ($v > 0) {
		$m = $l + $l - $v;
		$sv = ($v - $m) / $v;
		$h *= 6;
		$sextant = floor($h);
		$fract = $h - $sextant;
		$vsf = $v * $sv * $fract;
		$mid1 = $m + $vsf;
		$mid2 = $v - $vsf;
		switch ($sextant) {
			case 0:
				$r = $v;
				$g = $mid1;
				$b = $m;
				break;
			case 1:
				$r = $mid2;
				$g = $v;
				$b = $m;
				break;
			case 2:
				$r = $m;
				$g = $v;
				$b = $mid1;
				break;
			case 3:
				$r = $m;
				$g = $mid2;
				$b = $v;
				break;
			case 4:
				$r = $mid1;
				$g = $m;
				$b = $v;
				break;
			case 5:
				$r = $v;
				$g = $m;
				$b = $mid2;
				break;
		}
	}
	return [round($r * 255), round($g * 255), round($b * 255)];
}

/*
|--------------------------------------------------------------------------
| LOGIK GENERATOR PALET WARNA
|--------------------------------------------------------------------------
*/
$base_color = "#3b82f6"; // Warna asal default (Biru)
$palette = [];

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['generate'])) {
	$base_color = $_POST['base_color'];
}

// Proses pembongkaran warna asas
list($r, $g, $b) = hexToRgb($base_color);
list($h, $s, $l) = rgbToHsl($r, $g, $b);

// 1. Original Color
$palette['Original'] = ['hex' => $base_color, 'rgb' => "rgb($r, $g, $b)"];

// 2. Lighter Version (+30% Lightness, maksimum dihadkan pada 100%)
$light_l = min(100, $l + 30);
list($lr, $lg, $lb) = hslToRgb($h, $s, $light_l);
$palette['Lighter (+30%)'] = ['hex' => rgbToHex($lr, $lg, $lb), 'rgb' => "rgb($lr, $lg, $lb)"];

// 3. Darker Version (-30% Lightness, minimum dihadkan pada 0%)
$dark_l = max(0, $l - 30);
list($dr, $dg, $db) = hslToRgb($h, $s, $dark_l);
$palette['Darker (-30%)'] = ['hex' => rgbToHex($dr, $dg, $db), 'rgb' => "rgb($dr, $dg, $db)"];

// 4. Complementary Color (Pusing 180 darjah pada roda warna HUE)
$comp_h = ($h + 180) % 360;
list($cr, $cg, $cb) = hslToRgb($comp_h, $s, $l);
$palette['Complementary'] = ['hex' => rgbToHex($cr, $cg, $cb), 'rgb' => "rgb($cr, $cg, $cb)"];

// 5. Random Accent Color (Menghasilkan nilai RGB rawak dari 0 hingga 255)
$rand_r = rand(0, 255);
$rand_g = rand(0, 255);
$rand_b = rand(0, 255);
$palette['Random Accent'] = ['hex' => rgbToHex($rand_r, $rand_g, $rand_b), 'rgb' => "rgb($rand_r, $rand_g, $rand_b)"];
?>

<!DOCTYPE html>
<html lang="ms">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Color Palette Generator</title>
	<style>
		body {
			font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
			background-color: #f1f5f9;
			color: #334155;
			padding: 50px 20px;
			margin: 0;
		}

		.container {
			max-width: 750px;
			margin: auto;
			background: white;
			padding: 35px;
			border-radius: 12px;
			box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
		}

		h2 {
			margin-top: 0;
			text-align: center;
			color: #0f172a;
			margin-bottom: 25px;
		}

		.input-section {
			display: flex;
			justify-content: center;
			align-items: center;
			gap: 15px;
			margin-bottom: 40px;
			background: #f8fafc;
			padding: 20px;
			border-radius: 8px;
			border: 1px solid #e2e8f0;
		}

		input[type="color"] {
			border: 1px solid #cbd5e1;
			border-radius: 4px;
			width: 60px;
			height: 40px;
			cursor: pointer;
			padding: 0;
			background: none;
		}

		button {
			background-color: #0f172a;
			color: white;
			padding: 10px 20px;
			border: none;
			border-radius: 6px;
			font-size: 15px;
			font-weight: bold;
			cursor: pointer;
			transition: background-color 0.2s;
		}

		button:hover {
			background-color: #1e293b;
		}

		/* BARIS SUSUN ATUR PALET (ROW LAYOUT - FLEXBOX) */
		.palette-row {
			display: flex;
			justify-content: space-between;
			gap: 10px;
			margin-top: 20px;
		}

		.color-card {
			flex: 1;
			text-align: center;
			background: #ffffff;
			border: 1px solid #e2e8f0;
			border-radius: 8px;
			padding: 12px 8px;
			box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
		}

		/* Keperluan saiz swatch: 80px x 80px */
		.swatch {
			width: 80px;
			height: 80px;
			margin: 0 auto 12px auto;
			border-radius: 6px;
			border: 1px solid rgba(0, 0, 0, 0.1);
			box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05);
		}

		.color-name {
			font-size: 12px;
			font-weight: bold;
			color: #64748b;
			text-transform: uppercase;
			margin-bottom: 6px;
		}

		.hex-value {
			font-size: 14px;
			font-weight: bold;
			color: #1e293b;
			margin: 4px 0;
		}

		.rgb-value {
			font-size: 11px;
			color: #94a3b8;
			font-family: monospace;
		}

		@media (max-width: 600px) {
			.palette-row {
				flex-direction: column;
				gap: 15px;
			}

			.swatch {
				width: 100%;
				height: 50px;
			}
		}
	</style>
</head>

<body>

	<div class="container">
		<h2>🎨 Penjana Palet Warna Server-Side</h2>

		<form action="" method="POST" class="input-section">
			<label style="font-weight: 600; font-size: 15px;" for="base_color">Pilih Warna Asas:</label>
			<input type="color" name="base_color" id="base_color" value="<?php echo htmlspecialchars($base_color); ?>">
			<button type="submit" name="generate">Jana Palet</button>
		</form>

		<div class="palette-row">
			<?php foreach ($palette as $label => $info): ?>
				<div class="color-card">
					<div class="color-name"><?php echo $label; ?></div>
					<div class="swatch" style="background-color: <?php echo $info['hex']; ?>;"></div>
					<div class="hex-value"><?php echo strtoupper($info['hex']); ?></div>
					<div class="rgb-value"><?php echo $info['rgb']; ?></div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

</body>

</html>