<?php
/*
filename: logout.php
author: Abdullah Maithalouni
description: Logs the manager out by clearing and ending the session, then goes back to the login page.
*/

session_start();
session_unset();     // remove everything saved in the session
session_destroy();   // end the session

header("Location: login.php?logged_out=1");
exit();
?>
