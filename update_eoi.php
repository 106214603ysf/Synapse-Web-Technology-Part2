<?php
/*
filename: update_eoi.php
author: Abrar Salahuddin
created: November 2026
last modified: December 2026
description: Changes the status of one EOI (New, Current or Final), then goes back to manage.php with a
             message. Manager only, and only works when sent from the form on manage.php.
sources: ChatGPT was used as a helping tool; The team reviewed and tested all work.
*/

session_start();

// Only a logged-in manager can change a status
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}
if (isset($_SESSION["role"]) && $_SESSION["role"] != "hr") {
    header("Location: manage_jobs.php");
    exit();
}

// Cannot be opened directly: it must be sent from the form on manage.php
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: manage.php");
    exit();
}

require_once "settings.php";  // database connection ($conn)

// Check the values: the EOI number must be a whole number above 0, and the status one of the three allowed
$eoi_number = (int) ($_POST["eoi_number"] ?? 0);
$status = $_POST["status"] ?? "";

if ($eoi_number < 1 || !in_array($status, ["New", "Current", "Final"])) {
    $_SESSION["message"] = "That request was not valid. Please try again.";
    $_SESSION["message_type"] = "error";
} elseif (!$conn) {
    $_SESSION["message"] = "Cannot connect to the database. Please try again later.";
    $_SESSION["message_type"] = "error";
} else {
    // Prepared statement: "s" = text (status), "i" = whole number (EOInumber)
    $stmt = mysqli_prepare($conn, "UPDATE eoi SET status = ? WHERE EOInumber = ?");
    mysqli_stmt_bind_param($stmt, "si", $status, $eoi_number);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $_SESSION["message"] = "EOI $eoi_number is now $status.";
    } else {
        $_SESSION["message"] = "No change: EOI $eoi_number was already $status.";
    }
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
}

// Back to the manage page, which shows the message
header("Location: manage.php");
exit();
?>