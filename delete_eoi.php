<?php
/*
filename: delete_eoi.php
author: Abrar Salahuddin
created: November 2026
description: Deletes one EOI record, or all EOI records for a job reference. Manager only. Accepts POST requests from manage.php.
*/

session_start();

// Access control: only logged-in managers
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

// Cannot be opened directly: anything other than a POST goes back to the manage page
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage.php");
    exit();
}

require_once "settings.php";   // provides $conn

$id      = filter_var($_POST["EOInumber"] ?? "", FILTER_VALIDATE_INT);
$job_ref = trim($_POST["job_ref"] ?? "");

$message = "";
$ok = false;

if (!$conn) {
    $message = "Cannot connect to the database.";
} elseif (preg_match("/^[A-Za-z0-9]{5}$/", $job_ref)) {
    $stmt = $conn->prepare("DELETE FROM eoi WHERE job_ref = ?");
    $stmt->bind_param("s", $job_ref);
    if ($stmt->execute()) {
        $ok = true;
        $message = $stmt->affected_rows . " application(s) for " . $job_ref . " were deleted.";
    } else {
        $message = "The delete failed. Please try again.";
    }
    $stmt->close();
} elseif ($id !== false && $id >= 1) {
    $stmt = $conn->prepare("DELETE FROM eoi WHERE EOInumber = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $ok = true;
            $message = "EOI #" . $id . " was deleted.";
        } else {
            $message = "No record deleted. EOI #" . $id . " does not exist.";
        }
    } else {
        $message = "The delete failed. Please try again.";
    }
    $stmt->close();
} else {
    $message = "Invalid request: no valid job reference or EOI number was given.";
}

// Variables used by header.inc / footer.inc
$page    = "manage";
$heading = "Delete Application";
$credits = "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Result of deleting an EOI record.">
    <title>Delete Application | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles/style.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <?php include "header.inc"; ?>

    <main id="main-content">
        <section aria-labelledby="result-heading">
            <h2 id="result-heading">Delete Result</h2>
            <div class="inner">
                <p role="<?php echo $ok ? 'status' : 'alert'; ?>">
                    <strong><?php echo htmlspecialchars($message); ?></strong>
                </p>
                <p><a class="button-link" href="manage.php">Back to Manage Applications</a></p>
            </div>
        </section>
    </main>

    <?php include "footer.inc"; ?>
</body>
</html>