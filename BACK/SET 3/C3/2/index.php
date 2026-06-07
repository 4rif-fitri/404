<?php
/*
|--------------------------------------------------------------------------
| CONFIGURASI & SAMBUNGAN DATABASE
|--------------------------------------------------------------------------
*/
$host = "localhost";
$user = "root";
$pass = "";
$db   = "blog_system";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
	die("Sambungan pangkalan data gagal: " . mysqli_connect_error());
}

$errors = [];
$msg = "";

/*
|--------------------------------------------------------------------------
| ACTION: TINDAKAN ADMIN (DELETE POST / DELETE COMMENT)
|--------------------------------------------------------------------------
*/
// Padam Post
if (isset($_GET['action']) && $_GET['action'] == 'delete_post' && isset($_GET['id'])) {
	$post_id = (int)$_GET['id'];
	mysqli_query($conn, "DELETE FROM posts WHERE id = $post_id");
	header("Location: " . $_SERVER['PHP_SELF'] . "?view=admin&msg=Post+berjaya+dipadam");
	exit();
}

// Padam Komen
if (isset($_GET['action']) && $_GET['action'] == 'delete_comment' && isset($_GET['id']) && isset($_GET['post_id'])) {
	$comment_id = (int)$_GET['id'];
	$p_id = (int)$_GET['post_id'];
	mysqli_query($conn, "DELETE FROM comments WHERE id = $comment_id");
	header("Location: " . $_SERVER['PHP_SELF'] . "?view=single&id=" . $p_id . "&msg=Komen+berjaya+dipadam");
	exit();
}

/*
|--------------------------------------------------------------------------
| ACTION: TAMBAH POST BARU (ADMIN)
|--------------------------------------------------------------------------
*/
if (isset($_POST['create_post'])) {
	$title = trim($_POST['title']);
	$content = trim($_POST['content']);

	if (empty($title) || empty($content)) {
		$errors[] = "Semua ruangan post wajib diisi.";
	}

	if (empty($errors)) {
		$stmt = mysqli_prepare($conn, "INSERT INTO posts (title, content) VALUES (?, ?)");
		mysqli_stmt_bind_param($stmt, "ss", $title, $content);
		mysqli_stmt_execute($stmt);
		header("Location: " . $_SERVER['PHP_SELF'] . "?view=admin&msg=Post+baru+berjaya+diterbitkan");
		exit();
	}
}

/*
|--------------------------------------------------------------------------
| ACTION: TAMBAH KOMEN BARU (USER)
|--------------------------------------------------------------------------
*/
if (isset($_POST['add_comment'])) {
	$post_id = (int)$_POST['post_id'];
	$name = trim($_POST['name']);
	$email = trim($_POST['email']);
	$comment_text = trim($_POST['comment_text']);

	if (empty($name) || empty($email) || empty($comment_text)) {
		$errors[] = "Semua ruangan komen wajib diisi.";
	}
	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$errors[] = "Format emel tidak sah.";
	}
	if (strlen($comment_text) < 10) {
		$errors[] = "Teks komen mestilah sekurang-kurangnya 10 aksara.";
	}

	if (empty($errors)) {
		$stmt = mysqli_prepare($conn, "INSERT INTO comments (post_id, name, email, comment_text) VALUES (?, ?, ?, ?)");
		mysqli_stmt_bind_param($stmt, "isss", $post_id, $name, $email, $comment_text);
		mysqli_stmt_execute($stmt);
		header("Location: " . $_SERVER['PHP_SELF'] . "?view=single&id=" . $post_id . "&msg=Komen+ditambah");
		exit();
	}
}

// Semak mesej dari redirect URL
if (isset($_GET['msg'])) {
	$msg = $_GET['msg'];
}

// Tentukan halaman mana nak dipaparkan (?view=...)
$view = isset($_GET['view']) ? $_GET['view'] : 'list';
?>

<!DOCTYPE html>
<html lang="ms">

<head>
	<meta charset="UTF-8">
	<title>Sistem Blog C3</title>
	<style>
		body {
			font-family: Arial, sans-serif;
			line-height: 1.6;
			background: #f4f4f4;
			padding: 20px;
			color: #333;
		}

		.container {
			max-width: 900px;
			margin: auto;
			background: #fff;
			padding: 30px;
			border-radius: 8px;
			box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
		}

		nav {
			margin-bottom: 30px;
			padding-bottom: 10px;
			border-bottom: 2px solid #eee;
		}

		nav a {
			margin-right: 15px;
			text-decoration: none;
			color: #007BFF;
			font-weight: bold;
		}

		.post-item {
			margin-bottom: 30px;
			padding-bottom: 20px;
			border-bottom: 1px solid #ddd;
		}

		.post-meta {
			color: #777;
			font-size: 0.9em;
			margin-bottom: 10px;
		}

		.error {
			color: red;
			font-weight: bold;
			background: #f8d7da;
			padding: 10px;
			border-radius: 4px;
		}

		.success {
			color: green;
			font-weight: bold;
			background: #d4edda;
			padding: 10px;
			border-radius: 4px;
		}

		input[type="text"],
		input[type="email"],
		textarea {
			width: 100%;
			padding: 10px;
			margin-bottom: 15px;
			border: 1px solid #ccc;
			border-radius: 4px;
			box-sizing: border-box;
		}

		button {
			background: #333;
			color: #fff;
			padding: 10px 20px;
			border: none;
			border-radius: 4px;
			cursor: pointer;
		}

		button:hover {
			background: #555;
		}

		.comment-box {
			background: #f9f9f9;
			padding: 15px;
			border-radius: 5px;
			margin-bottom: 15px;
			border-left: 4px solid #007BFF;
		}

		.comment-meta {
			font-size: 0.85em;
			color: #666;
			font-weight: bold;
		}

		table {
			width: 100%;
			border-collapse: collapse;
			margin-top: 15px;
		}

		th,
		td {
			border: 1px solid #ddd;
			padding: 10px;
			text-align: left;
		}

		th {
			background: #f2f2f2;
		}

		.btn-danger {
			color: red;
			text-decoration: none;
			font-weight: bold;
		}
	</style>
</head>

<body>

	<div class="container">
		<nav>
			<a href="?view=list">🏠 Laman Utama Blog</a> |
			<a href="?view=admin">⚙️ Ruang Admin</a>
		</nav>

		<?php if (!empty($msg)): ?>
			<p class="success"><?php echo htmlspecialchars($msg); ?></p>
		<?php endif; ?>

		<?php foreach ($errors as $e): ?>
			<p class="error"><?php echo htmlspecialchars($e); ?></p>
		<?php endforeach; ?>

		<?php if ($view == 'list'): ?>
			<h2>Semua Artikel</h2>
			<?php
			$query = "SELECT p.*, COUNT(c.id) AS total_comments 
                  FROM posts p 
                  LEFT JOIN comments c ON p.id = c.post_id 
                  GROUP BY p.id 
                  ORDER BY p.created_at DESC";
			$result = mysqli_query($conn, $query);

			if (mysqli_num_rows($result) == 0):
				echo "<p>Tiada artikel lagi buat masa ini.</p>";
			else:
				while ($post = mysqli_fetch_assoc($result)):
					// Ambil excerpt (100 aksara pertama)
					$excerpt = substr(strip_tags($post['content']), 0, 100);
					if (strlen($post['content']) > 100) $excerpt .= "...";
			?>
					<div class="post-item">
						<h3><?php echo htmlspecialchars($post['title']); ?></h3>
						<div class="post-meta">
							Diterbitkan pada: <?php echo date('d M Y', strtotime($post['created_at'])); ?> |
							💬 <?php echo $post['total_comments']; ?> Komen
						</div>
						<p><?php echo htmlspecialchars($excerpt); ?></p>
						<a href="?view=single&id=<?php echo $post['id']; ?>">Baca Selengkapnya &rarr;</a>
					</div>
			<?php
				endwhile;
			endif;
			?>

		<?php elseif ($view == 'single' && isset($_GET['id'])): ?>
			<?php
			$post_id = (int)$_GET['id'];

			// Ambil data post tunggal
			$p_query = mysqli_query($conn, "SELECT * FROM posts WHERE id = $post_id");
			$post = mysqli_fetch_assoc($p_query);

			if (!$post):
				echo "<h2>Post tidak ditemui.</h2>";
			else:
				// Ambil kira jumlah komen
				$c_count_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM comments WHERE post_id = $post_id");
				$c_count = mysqli_fetch_assoc($c_count_query)['total'];
			?>
				<h2><?php echo htmlspecialchars($post['title']); ?></h2>
				<div class="post-meta">Diterbitkan pada: <?php echo date('d M Y, h:i A', strtotime($post['created_at'])); ?></div>

				<p style="white-space: pre-line; font-size: 1.1em; margin-bottom: 40px;">
					<?php echo htmlspecialchars($post['content']); ?>
				</p>

				<hr>
				<h3>💬 Seksyen Komen (<?php echo $c_count; ?>)</h3>

				<?php
				$comments = mysqli_query($conn, "SELECT * FROM comments WHERE post_id = $post_id ORDER BY created_at DESC");
				if (mysqli_num_rows($comments) == 0):
					echo "<p style='color:#777;'>Tiada komen lagi. Jadilah yang pertama meninggalkan komen!</p>";
				else:
					while ($c = mysqli_fetch_assoc($comments)):
				?>
						<div class="comment-box">
							<div class="comment-meta">
								👤 <?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['email']); ?>)
								<span style="font-weight:normal; color:#999; float:right;">
									<?php echo date('d M Y, h:i A', strtotime($c['created_at'])); ?>
									| <a class="btn-danger" href="?action=delete_comment&id=<?php echo $c['id']; ?>&post_id=<?php echo $post_id; ?>" onclick="return confirm('Padam komen ini?')">Padam</a>
								</span>
							</div>
							<p style="margin: 5px 0 0 0;"><?php echo htmlspecialchars($c['comment_text']); ?></p>
						</div>
				<?php
					endwhile;
				endif;
				?>

				<br>
				<form method="POST" style="background: #f4f4f4; padding: 20px; border-radius: 5px;">
					<h4>Tinggalkan Komen Anda</h4>
					<input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">

					<input type="text" name="name" placeholder="Nama Anda" required>
					<input type="email" name="email" placeholder="Emel Anda (Format: nama@emel.com)" required>
					<textarea name="comment_text" rows="4" placeholder="Tulis komen anda di sini (Minimum 10 aksara)..." required></textarea>

					<button type="submit" name="add_comment">Hantar Komen</button>
				</form>
			<?php
			endif;
			?>

		<?php elseif ($view == 'admin'): ?>
			<h2>⚙️ Ruang Kawalan Admin</h2>

			<div style="background: #f9f9f9; padding: 20px; border-radius: 5px; margin-bottom: 30px; border: 1px solid #ddd;">
				<h3>Tulis Artikel Baru</h3>
				<form method="POST">
					<input type="text" name="title" placeholder="Tajuk Artikel" required>
					<textarea name="content" rows="6" placeholder="Kandungan penuh artikel blog..." required></textarea>
					<button type="submit" name="create_post">Terbitkan Artikel</button>
				</form>
			</div>

			<h3>Urus Artikel Sedia Ada</h3>
			<table>
				<thead>
					<tr>
						<th>Tajuk Artikel</th>
						<th>Tarikh Dibuat</th>
						<th>Tindakan</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$admin_posts = mysqli_query($conn, "SELECT * FROM posts ORDER BY created_at DESC");
					if (mysqli_num_rows($admin_posts) == 0):
						echo "<tr><td colspan='3'>Tiada rekod artikel.</td></tr>";
					else:
						while ($ap = mysqli_fetch_assoc($admin_posts)):
					?>
							<tr>
								<td>
									<a href="?view=single&id=<?php echo $ap['id']; ?>" target="_blank">
										<strong><?php echo htmlspecialchars($ap['title']); ?></strong>
									</a>
								</td>
								<td><?php echo date('d-m-Y', strtotime($ap['created_at'])); ?></td>
								<td>
									<a class="btn-danger" href="?action=delete_post&id=<?php echo $ap['id']; ?>" onclick="return confirm('Adakah anda pasti mahu memadam artikel ini bersama semua komen di dalamnya?')">Padam</a>
								</td>
							</tr>
					<?php
						endwhile;
					endif;
					?>
				</tbody>
			</table>
		<?php endif; ?>

	</div>

</body>

</html>