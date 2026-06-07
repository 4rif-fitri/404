<?php
$errors = [];
$fopen = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["csv_file"])) {
	$file = $_FILES["csv_file"];
	$file_size = $file["size"];
	$file_name = htmlspecialchars($file["name"]);
	$file_temp = $file["tmp_name"];

	if ($file["error"] == UPLOAD_ERR_NO_FILE) {
		$errors = "asd";
		echo "Sila Pilih satu fail CSV untuk dimuat naik";
	} else {
		$max_size = 1 * 1024 * 1024;
		if ($file_size > $max_size) {
			$errors = "asd";
			echo "File too big la";
		}

		$file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
		if ($file_ext != "csv") {
			$errors = "asd";
			echo "Not csv la";
		}
	}

	if (empty($errors)) {
		$file = $_FILES["csv_file"];
		$fopen = fopen($file_temp, "r");
	}
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Document</title>
	<style>
		table {
			font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
			border-collapse: collapse;
		}

		table tr:nth-child(even) {
			background-color: #dbdbdb;
		}

		table th,
		table td {
			padding: 0.5rem;
			border: 2px solid black;
		}

		table th {
			background-color: #000;
			color: #fff;
		}
	</style>
</head>

<body>

	<form action="" method="POST" enctype="multipart/form-data">
		<input type="file" name="csv_file">
		<!-- <input accept=".csv" type="file" name="csv_file"> -->
		<button type="submit" name="Submit">Submit</button>
	</form>

	<table border="1">

		<?php if (!empty($fopen)) {
			$index = 0;
			$temp = "";
			while ($row = fgets($fopen)) {
				$data = trim($row);
				$data = explode(",", $data);

				if ($index == 0) {
					$index = 1;
					echo "<thead>
						<th>$data[0]</th>
						<th>$data[1]</th>
						<th>$data[2]</th>
						</thead>";
				} else {
					$temp .=
						"<tr>
							<td>$data[0]</td>
							<td>$data[1]</td>
							<td>$data[2]</td>
						</tr>";
				}
			}
			echo "<tbody>" . $temp . "</tbody>";
		}
		?>

	</table>

</body>

</html>