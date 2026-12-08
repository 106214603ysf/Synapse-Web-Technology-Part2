<?php
/*
filename: settings.php
author: Abdullah Maithalouni
description: Database settings used by every page that needs the database.
             No password is set, as the assignment requires.
*/

$host   = "localhost";
$user   = "root";
$pwd    = "";
$sql_db = "synapse_db";

// Turn off PHP's automatic database errors so each page can show its own friendly message
mysqli_report(MYSQLI_REPORT_OFF);

// Connect to the database. The @ hides the technical warning (it shows file paths to visitors).
// If the connection fails, $conn is false and each page checks for that.
$conn = @mysqli_connect($host, $user, $pwd, $sql_db);

// Use utf8mb4 so the Arabic and Urdu quotes on the About page display correctly
if ($conn) {
    mysqli_set_charset($conn, "utf8mb4");
}
?>
