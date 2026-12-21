<?php
	$host = 'localhost';
	$username = 'root';
	$pass = '';
	$db = 'amaclone';

	mysqli_report(MYSQLI_REPORT_OFF);
	$conn = mysqli_connect($host, $username, $pass, $db);

	if (!$conn) {
		http_response_code(500);
		die('Service momentanément indisponible.');
	}
	// Échanges en UTF-8 complet avec la base (accents, symboles).
	mysqli_set_charset($conn, 'utf8mb4');
