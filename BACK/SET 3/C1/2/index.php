<?php
/*
|--------------------------------------------------------------------------
| LOGIK PEMROSESAN KALKULATOR
|--------------------------------------------------------------------------
*/
$num1 = "";
$num2 = "";
$operation = "";
$result = "";
$equation = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["calculate"])) {
	// Ambil nilai input dan buang ruang kosong (whitespace)
	$num1 = trim($_POST["num1"]);
	$num2 = trim($_POST["num2"]);
	$operation = $_POST["operation"];

	/*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */
	if ($num1 === "" || $num2 === "") {
		$error = "Sila isi kedua-dua ruangan nombor.";
	} elseif (!is_numeric($num1) || !is_numeric($num2)) {
		$error = "Sila pastikan input yang dimasukkan adalah nombor yang sah.";
	} else {
		// Tukar string input kepada jenis data float/numeric
		$n1 = (float)$num1;
		$n2 = (float)$num2;

		/*
        |--------------------------------------------------------------------------
        | PENGIRAAN MATEMATIK
        |--------------------------------------------------------------------------
        */
		switch ($operation) {
			case "add":
				$result = $n1 + $n2;
				$equation = "$n1 + $n2 = $result";
				break;

			case "subtract":
				$result = $n1 - $n2;
				$equation = "$n1 - $n2 = $result";
				break;

			case "multiply":
				$result = $n1 * $n2;
				$equation = "$n1 × $n2 = $result";
				break;

			case "divide":
				// Handle Division by Zero
				if ($n2 == 0) {
					$error = "Ralat: Pembahagian dengan nombor sifar (0) adalah tidak dibenarkan.";
				} else {
					$result = $n1 / $n2;
					$equation = "$n1 ÷ $n2 = $result";
				}
				break;

			default:
				$error = "Operasi matematik tidak sah.";
		}
	}
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Simple Calculator (C1)</title>
	<style>
		body {
			font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
			background-color: #f1f5f9;
			padding: 50px 20px;
			color: #333;
		}

		.calculator-box {
			max-width: 400px;
			margin: auto;
			background: white;
			padding: 30px;
			border-radius: 12px;
			box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
		}

		h2 {
			margin-top: 0;
			text-align: center;
			color: #1e293b;
			font-size: 24px;
			margin-bottom: 25px;
		}

		label {
			display: block;
			margin-bottom: 6px;
			font-weight: 600;
			color: #475569;
			font-size: 14px;
		}

		input[type="text"],
		select {
			width: 100%;
			padding: 10px;
			margin-bottom: 18px;
			border: 1px solid #cbd5e1;
			border-radius: 6px;
			box-sizing: border-box;
			font-size: 16px;
			transition: border-color 0.2s;
		}

		input[type="text"]:focus,
		select:focus {
			outline: none;
			border-color: #3b82f6;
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
			transition: background-color 0.2s;
		}

		button:hover {
			background-color: #1d4ed8;
		}

		.error-box {
			background-color: #fee2e2;
			color: #b91c1c;
			padding: 12px;
			border-radius: 6px;
			margin-bottom: 20px;
			font-size: 14px;
			font-weight: 500;
			border-left: 4px solid #ef4444;
		}

		.result-box {
			background-color: #f0fdf4;
			color: #16a34a;
			padding: 15px;
			border-radius: 6px;
			margin-top: 25px;
			text-align: center;
			border: 1px solid #bbf7d0;
		}

		.result-box h3 {
			margin: 0 0 5px 0;
			font-size: 14px;
			text-transform: uppercase;
			letter-spacing: 0.5px;
			color: #15803d;
		}

		.equation-text {
			font-size: 20px;
			font-weight: bold;
			margin: 0;
		}
	</style>
</head>

<body>

	<div class="calculator-box">
		<h2>🧮 Kalkulator Server-Side</h2>

		<?php if (!empty($error)): ?>
			<div class="error-box">
				<?php echo htmlspecialchars($error); ?>
			</div>
		<?php endif; ?>

		<form action="" method="POST">
			<label for="num1">Nombor Pertama:</label>
			<input type="text" name="num1" id="num1" value="<?php echo htmlspecialchars($num1); ?>" placeholder="Contoh: 10" required>

			<label for="operation">Operasi:</label>
			<select name="operation" id="operation" required>
				<option value="add" <?php echo ($operation == 'add') ? 'selected' : ''; ?>>Tambah (+)</option>
				<option value="subtract" <?php echo ($operation == 'subtract') ? 'selected' : ''; ?>>Tolak (-)</option>
				<option value="multiply" <?php echo ($operation == 'multiply') ? 'selected' : ''; ?>>Darab (×</option>
				<option value="divide" <?php echo ($operation == 'divide') ? 'selected' : ''; ?>>Bahagi (÷)</option>
			</select>

			<label for="num2">Nombor Kedua:</label>
			<input type="text" name="num2" id="num2" value="<?php echo htmlspecialchars($num2); ?>" placeholder="Contoh: 5" required>

			<button type="submit" name="calculate">Kira Hasil</button>
		</form>

		<?php if ($equation !== ""): ?>
			<div class="result-box">
				<h3>Hasil Pengiraan:</h3>
				<p class="equation-text"><?php echo htmlspecialchars($equation); ?></p>
			</div>
		<?php endif; ?>
	</div>

</body>

</html>