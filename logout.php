<?php
/*
filename: logout.php
author: Abdullah Maithalouni
created: November 2026
last modified: December 2026
description: Logs a staff member out (HR manager or jobs admin) by clearing and ending the session,
             then goes back to the login page, which shows "You have logged out."
sources: Claude was used as a helping tool; the team reviewed and tested all work.
*/

session_start();
session_unset();     // remove everything saved in the session
session_destroy();   // end the session

header("Location: login.php?logged_out=1");
exit();
?>