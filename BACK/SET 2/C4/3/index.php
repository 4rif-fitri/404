<?php

$conn = mysqli_connect("localhost", "root", "", "asd");

if (!$conn) {
	die("Connection failed");
}

/*
-------------------------------------------------
REDIRECT
XX_C4.php?s=ABC123
-------------------------------------------------
*/
if (isset($_GET["s"])) {

	$code = $_GET["s"];

	$stmt = mysqli_prepare($conn, "SELECT * FROM urls WHERE short_code = ?");
	mysqli_stmt_bind_param($stmt, "s", $code);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);

	if ($row = mysqli_fetch_assoc($result)) {

		$update = mysqli_prepare($conn, "UPDATE urls SET clicks = clicks + 1 WHERE id = ?");
		mysqli_stmt_bind_param($update, "i", $row["id"]);
		mysqli_stmt_execute($update);

		header("Location: " . $row["original_url"]);
		exit();
	}

	die("Short URL not found");
}

/*
-------------------------------------------------
GENERATE UNIQUE CODE
-------------------------------------------------
*/
function generateShortCode($conn)
{
	do {

		$code = substr(
			str_shuffle(
				"abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789"
			),
			0,
			6
		);

		$stmt = mysqli_prepare($conn, "SELECT id FROM urls WHERE short_code = ?");
		mysqli_stmt_bind_param($stmt, "s", $code);
		mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
	} while (mysqli_num_rows($result) > 0);

	return $code;
}

/*
-------------------------------------------------
DELETE
-------------------------------------------------
*/
if (
	$_SERVER["REQUEST_METHOD"] == "POST"
	&& isset($_POST["delete"])
) {

	$id = (int)$_POST["id"];

	$stmt = mysqli_prepare($conn, "DELETE FROM urls WHERE id=?");
	mysqli_stmt_bind_param($stmt, "i", $id);
	mysqli_stmt_execute($stmt);

	header("Location: " . $_SERVER["PHP_SELF"]);
	exit();
}

/*
-------------------------------------------------
CREATE SHORT URL
-------------------------------------------------
*/
$error = "";

if (
	$_SERVER["REQUEST_METHOD"] == "POST"
	&& isset($_POST["create"])
) {

	$url = trim($_POST["url"]);

	if (!filter_var($url, FILTER_VALIDATE_URL)) {

		$error = "Invalid URL";
	} else {

		$shortCode = generateShortCode($conn);

		$stmt = mysqli_prepare(
			$conn,
			"INSERT INTO urls
            	(original_url, short_code)
            	VALUES (?, ?)"
		);
		mysqli_stmt_bind_param($stmt, "ss", $url, $shortCode);
		mysqli_stmt_execute($stmt);

		header("Location: " . $_SERVER["PHP_SELF"]);
		exit();
	}
}

/*
-------------------------------------------------
SEARCH
-------------------------------------------------
*/
$search = "";

if (isset($_GET["search"])) {

	$search = trim($_GET["search"]);

	$keyword = "%$search%";
	$stmt = mysqli_prepare(
		$conn,
		"SELECT *
         	FROM urls
         	WHERE original_url LIKE ?
         	ORDER BY id DESC"
	);
	mysqli_stmt_bind_param($stmt, "s", $keyword);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);
} else {

	$result = mysqli_query(
		$conn,
		"SELECT *
         FROM urls
         ORDER BY id DESC"
	);
}

/*
-------------------------------------------------
ANALYTICS
-------------------------------------------------
*/
$totalUrls = mysqli_fetch_assoc(
	mysqli_query(
		$conn,
		"SELECT COUNT(*) total
         	FROM urls"
	)
)["total"];

$totalClicks = mysqli_fetch_assoc(
	mysqli_query(
		$conn,
		"SELECT IFNULL(SUM(clicks),0) total
         FROM urls"
	)
)["total"];

$mostClicked = mysqli_query(
	$conn,
	"SELECT *
     FROM urls
     ORDER BY clicks DESC
     LIMIT 1"
);

$topUrl = mysqli_fetch_assoc($mostClicked);

?>

<!DOCTYPE html>
<html>

<head>
	<title>C4 URL Shortener</title>
</head>

<body>

	<h2>URL Shortener</h2>

	<?php if ($error): ?>
		<p><?= htmlspecialchars($error) ?></p>
	<?php endif; ?>

	<form method="POST">
		<input
			type="text"
			name="url"
			placeholder="https://example.com"
			required>

		<button
			type="submit"
			name="create">
			Shorten
		</button>
	</form>

	<hr>

	<h3>Analytics</h3>

	<p>Total URLs: <?= $totalUrls ?></p>

	<p>Total Clicks: <?= $totalClicks ?></p>

	<p>
		Most Clicked:
		<?= $topUrl ? htmlspecialchars($topUrl["short_code"]) : "-" ?>
	</p>

	<hr>

	<form method="GET">

		<input
			type="text"
			name="search"
			value="<?= htmlspecialchars($search) ?>"
			placeholder="Search URL">

		<button type="submit">
			Search
		</button>

	</form>

	<hr>

	<table border="1" cellpadding="10">

		<tr>
			<th>ID</th>
			<th>Original URL</th>
			<th>Short URL</th>
			<th>Clicks</th>
			<th>Date</th>
			<th>Delete</th>
		</tr>

		<?php while ($row = mysqli_fetch_assoc($result)): ?>

			<tr>

				<td>
					<?= $row["id"] ?>
				</td>

				<td>
					<?= htmlspecialchars(substr($row["original_url"], 0, 50)) ?>
				</td>

				<td>
					<a href="?s=<?= $row["short_code"] ?>">
						<?= $row["short_code"] ?>
					</a>
				</td>

				<td>
					<?= $row["clicks"] ?>
				</td>

				<td>
					<?= $row["created_at"] ?>
				</td>

				<td>

					<form method="POST">

						<input
							type="hidden"
							name="id"
							value="<?= $row["id"] ?>">

						<button
							type="submit"
							name="delete">
							Delete
						</button>

					</form>

				</td>

			</tr>

		<?php endwhile; ?>

	</table>

</body>

</html>