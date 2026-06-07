<?php
session_start();

$conn = mysqli_connect(
	"localhost",
	"root",
	"",
	"asd"
);

if (!$conn) {
	die("Connection Failed");
}
