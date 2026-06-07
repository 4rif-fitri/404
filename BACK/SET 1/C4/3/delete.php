<?php
require "db.php";

$id = $_GET["id"];

mysqli_query(
	$conn,
	"DELETE FROM votes
    WHERE poll_id=$id"
);

mysqli_query(
	$conn,
	"DELETE FROM options
    WHERE poll_id=$id"
);

mysqli_query(
	$conn,
	"DELETE FROM polls
    WHERE id=$id"
);

header("Location:index.php");
exit;
