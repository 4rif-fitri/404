<?php

$conn = new mysqli("localhost", "root", "", "_modul_a_s3_c4");

if (!$conn) {
	die("Error Database");
}else{
	echo "OK";
}
