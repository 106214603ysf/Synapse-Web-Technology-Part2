<?php
/*
filename: delete_eoi.php
author: Abrar Salahuddin
created: November 2026
last modified: December 2026
description: Deletes all EOIs for one job reference (the manager must tick the confirm box first), or one
             single EOI. Then goes back to manage.php with a message. Manager only, and only works when
             sent from a form on manage.php.
sources: ChatGPT was used as a helping tool; the team reviewed and tested all work.
*/

session_start();

// Only a logged-in manager can delete
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}
if (isset($_SESSION["role"]) && $_SESSION["role"] != "hr") {
    header("Location: manage_jobs.php");
    exit();
}

// Cannot be opened directly: it must be sent from a form on manage.php
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: manage.php");
    exit();
}

require_once "settings.php";  // database connection ($conn)

$job_ref = trim($_POST["job_ref"] ?? "");
$eoi_number = (int) ($_POST["eoi_number"] ?? 0);

if (!$conn) {
    $_SESSION["message"] = "Cannot connect to the database. Please try again later.";
    $_SESSION["message_type"] = "error";

} elseif ($job_ref != "") {
    // Delete ALL EOIs for a job reference (from the "Delete Applications by Job" form)
    if (!preg_match("/^[A-Za-z0-9]{5}$/", $job_ref)) {
        $_SESSION["message"] = "That job reference is not valid.";
        $_SESSION["message_type"] = "error";
    } elseif (($_POST["confirm"] ?? "") != "yes") {
        $_SESSION["message"] = "Nothing was deleted. Tick the confirm box to delete all applications for $job_ref.";
        $_SESSION["message_type"] = "error";
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM eoi WHERE job_ref = ?");
        mysqli_stmt_bind_param($stmt, "s", $job_ref);
        mysqli_stmt_execute($stmt);
        $deleted = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION["message"] = "$deleted application(s) for $job_ref were deleted.";
    }

} elseif ($eoi_number > 0) {
    // Delete ONE EOI (from the Delete button in the table)
    $stmt = mysqli_prepare($conn, "DELETE FROM eoi WHERE EOInumber = ?");
    mysqli_stmt_bind_param($stmt, "i", $eoi_number);
    mysqli_stmt_execute($stmt);
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $_SESSION["message"] = "EOI $eoi_number was deleted.";
    } else {
        $_SESSION["message"] = "EOI $eoi_number does not exist.";
        $_SESSION["message_type"] = "error";
    }
    mysqli_stmt_close($stmt);

} else {
    $_SESSION["message"] = "That request was not valid. Please try again.";
    $_SESSION["message_type"] = "error";
}

if ($conn) {
    mysqli_close($conn);
}

// Back to the manage page, which shows the message
header("Location: manage.php");
exit();
?>