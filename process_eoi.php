<?php
/*
filename: process_eoi.php
author: Amani Aly
created: November 2026
last modified: December 2026
description: Checks the application from apply.php on the server (real open job, valid email, postcode
             that matches the state, age 15 to 80, and more), creates the eoi table if it does not exist,
             saves the application and shows the new EOInumber. If anything is wrong, it sends the user
             back to apply.php with a list of what to fix. Cannot be opened directly.
sources: Claude was used as a helping tool; the team reviewed and tested all work.
*/

session_start();  // used to send error messages and typed answers back to apply.php

// 1. Block direct access: if the form was not submitted, send the user back to apply.php
if (!isset($_POST["job_ref"])) {
    header("Location: apply.php");
    exit();
}

// 2. Sanitise: remove spaces at the ends, remove backslashes, and turn < > & " into safe text
function clean_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

$job_ref = strtoupper(clean_input($_POST["job_ref"]));   // fe001 becomes FE001
$first_name = clean_input($_POST["first_name"] ?? "");
$last_name = clean_input($_POST["last_name"] ?? "");
$dob = clean_input($_POST["dob"] ?? "");
$gender = clean_input($_POST["gender"] ?? "");
$street = clean_input($_POST["street"] ?? "");
$suburb = clean_input($_POST["suburb"] ?? "");
$state = clean_input($_POST["state"] ?? "");
$postcode = clean_input($_POST["postcode"] ?? "");
$email = clean_input($_POST["email"] ?? "");
$phone = clean_input($_POST["phone"] ?? "");
$other_skills = clean_input($_POST["other_skills"] ?? "");

// The skill checkboxes arrive as a list, so clean each one
$skills = [];
if (isset($_POST["skills"]) && is_array($_POST["skills"])) {
    foreach ($_POST["skills"] as $skill) {
        $skills[] = clean_input($skill);
    }
}

// 3. Validate every field with the Part 1 rules (regular expressions). Every problem is added to $errors.
$errors = [];

if (!preg_match("/^[A-Z0-9]{5}$/", $job_ref)) {
    $errors[] = "Job reference number must be exactly 5 letters or numbers.";
}
if (!preg_match("/^[A-Za-z]{1,20}$/", $first_name)) {
    $errors[] = "First name is required: letters only, up to 20 characters.";
}
if (!preg_match("/^[A-Za-z ]{1,20}$/", $last_name)) {
    $errors[] = "Last name is required: letters only, up to 20 characters.";
}
// dd/mm/yyyy, and checkdate() makes sure it is a real date (31/02/2000 is rejected)
if (!preg_match("/^(\d{2})\/(\d{2})\/(\d{4})$/", $dob, $parts) || !checkdate($parts[2], $parts[1], $parts[3])) {
    $errors[] = "Date of birth is required and must be a real date in dd/mm/yyyy format.";
} else {
    // Work out the age from the date of birth. Applicants must be between 15 and 80 years old.
    // A birth date in the future is also rejected.
    $birth = new DateTime("$parts[3]-$parts[2]-$parts[1]");
    $today = new DateTime("today");
    $age = $birth->diff($today)->y;
    if ($birth > $today || $age < 15 || $age > 80) {
        $errors[] = "Applicants must be between 15 and 80 years old. Please check your date of birth.";
    }
}
if (!in_array($gender, ["Male", "Female"])) {
    $errors[] = "Please select a gender: Male or Female.";
}
if ($street == "" || strlen($street) > 40) {
    $errors[] = "Street address is required: up to 40 characters.";
}
if ($suburb == "" || strlen($suburb) > 40) {
    $errors[] = "Suburb/town is required: up to 40 characters.";
}
if (!in_array($state, ["VIC", "NSW", "QLD", "NT", "WA", "SA", "TAS", "ACT"])) {
    $errors[] = "Please select a state.";
}
if (!preg_match("/^\d{4}$/", $postcode)) {
    $errors[] = "Postcode is required: exactly 4 digits.";
} else {
    // The postcode must belong to the chosen state. Each state has its own first digits
    // (for example VIC postcodes start with 3 or 8, so 2000 is not a VIC postcode).
    // ACT allows 0 or 2 because Canberra postcodes are 2600 to 2618.
    $state_digits = [
        "VIC" => "38",
        "NSW" => "12",
        "QLD" => "49",
        "NT" => "0",
        "WA" => "6",
        "SA" => "5",
        "TAS" => "7",
        "ACT" => "02"
    ];
    if (isset($state_digits[$state]) && strpos($state_digits[$state], $postcode[0]) === false) {
        $errors[] = "Postcode $postcode does not match the state $state.";
    }
}
// Email checked with a regular expression (Part 1 feedback): name@domain.ending
// - the name part can have dots, but not at the start or end, and not two in a row
// - the domain is one or more words joined by dots (example.com, mail.example.com.au)
// - the ending must be at least 2 letters (.com, .au)
if (
    strlen($email) > 100 ||
    !preg_match("/^[A-Za-z0-9_%+-]+(\.[A-Za-z0-9_%+-]+)*@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/", $email)
) {
    $errors[] = "Email address is required and must be in a valid format, for example name@example.com.";
}
if (!preg_match("/^\d{8,12}$/", $phone)) {
    $errors[] = "Phone number is required: 8 to 12 digits.";
}
// Turn the ticked skills into a yes (1) or no (0) for each skill column in the eoi table
$skill_html5 = in_array("HTML5", $skills) ? 1 : 0;
$skill_css3 = in_array("CSS3", $skills) ? 1 : 0;
$skill_accessibility = in_array("Accessibility", $skills) ? 1 : 0;
$skill_healthcare = in_array("Healthcare Technology", $skills) ? 1 : 0;
$skill_uiux = in_array("UI/UX Design", $skills) ? 1 : 0;

if ($skill_html5 + $skill_css3 + $skill_accessibility + $skill_healthcare + $skill_uiux == 0) {
    $errors[] = "Please select at least one skill.";
}

// 4. Connect to the database (settings.php gives us $conn)
require_once "settings.php";

// The job reference must belong to a real job in the jobs table, and that job must still be open
if (count($errors) == 0 && $conn) {
    $stmt = mysqli_prepare($conn, "SELECT closing_date, status FROM jobs WHERE job_ref = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $job_ref);
        mysqli_stmt_execute($stmt);
        $job = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$job) {
            $errors[] = "There is no job with the reference number $job_ref. Please check the Jobs page.";
        } elseif ($job["closing_date"] < date("Y-m-d")) {
            // The job is real but its closing date has passed
            $errors[] = "Applications for job $job_ref closed on " . date("d/m/Y", strtotime($job["closing_date"])) . ".";
        } elseif ($job["status"] == "Closed") {
            $errors[] = "Job $job_ref is closed and is not taking applications any more.";
        }
        mysqli_stmt_close($stmt);
    }
}

// 5. If anything is wrong, go back to the form with the errors and the answers already typed
if (count($errors) > 0) {
    $_SESSION["eoi_errors"] = $errors;
    $_SESSION["eoi_old"] = [
        "job_ref" => $job_ref,
        "first_name" => $first_name,
        "last_name" => $last_name,
        "dob" => $dob,
        "gender" => $gender,
        "street" => $street,
        "suburb" => $suburb,
        "state" => $state,
        "postcode" => $postcode,
        "email" => $email,
        "phone" => $phone,
        "skills" => $skills,
        "other_skills" => $other_skills
    ];
    header("Location: apply.php#form-heading");
    exit();
}

// 6. Everything is valid: save the application
$eoi_number = null;
$db_error = false;

if (!$conn) {
    $db_error = true;
} else {
    // Create the eoi table if it does not exist yet (same design as in synapse_db.sql)
    $create_table = "CREATE TABLE IF NOT EXISTS eoi (
        EOInumber    INT AUTO_INCREMENT PRIMARY KEY,
        job_ref      VARCHAR(5)   NOT NULL,
        first_name   VARCHAR(20)  NOT NULL,
        last_name    VARCHAR(20)  NOT NULL,
        dob          DATE         NOT NULL,
        gender       ENUM('Male', 'Female') NOT NULL,
        street       VARCHAR(40)  NOT NULL,
        suburb       VARCHAR(40)  NOT NULL,
        state        VARCHAR(3)   NOT NULL,
        postcode     CHAR(4)      NOT NULL,
        email        VARCHAR(100) NOT NULL,
        phone        VARCHAR(12)  NOT NULL,
        skill_html5          TINYINT(1) NOT NULL DEFAULT 0,
        skill_css3           TINYINT(1) NOT NULL DEFAULT 0,
        skill_accessibility  TINYINT(1) NOT NULL DEFAULT 0,
        skill_healthcare     TINYINT(1) NOT NULL DEFAULT 0,
        skill_uiux           TINYINT(1) NOT NULL DEFAULT 0,
        other_skills TEXT,
        status       ENUM('New', 'Current', 'Final') NOT NULL DEFAULT 'New',
        FOREIGN KEY (job_ref) REFERENCES jobs (job_ref) ON UPDATE CASCADE
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    mysqli_query($conn, $create_table);

    // MySQL stores dates as yyyy-mm-dd, so 15/03/2005 becomes 2005-03-15
    $dob_for_db = $parts[3] . "-" . $parts[2] . "-" . $parts[1];

    // Prepared statement: the ? values are sent separately from the SQL, which stops SQL injection
    $stmt = mysqli_prepare($conn, "INSERT INTO eoi
        (job_ref, first_name, last_name, dob, gender, street, suburb, state, postcode, email, phone,
         skill_html5, skill_css3, skill_accessibility, skill_healthcare, skill_uiux, other_skills)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    if ($stmt) {
        // "s" = text, "i" = whole number: 11 text values, 5 skill numbers (1 or 0), then other skills
        mysqli_stmt_bind_param(
            $stmt,
            "sssssssssssiiiiis",
            $job_ref,
            $first_name,
            $last_name,
            $dob_for_db,
            $gender,
            $street,
            $suburb,
            $state,
            $postcode,
            $email,
            $phone,
            $skill_html5,
            $skill_css3,
            $skill_accessibility,
            $skill_healthcare,
            $skill_uiux,
            $other_skills
        );

        if (mysqli_stmt_execute($stmt)) {
            $eoi_number = mysqli_insert_id($conn);   // the EOInumber MySQL just created
        } else {
            $db_error = true;
        }
        mysqli_stmt_close($stmt);
    } else {
        $db_error = true;
    }
    mysqli_close($conn);
}

// 7. Show the confirmation (or a friendly message if the database is not working)
$page = "apply";
$heading = "Apply at Synapse";
$credits = "";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Application result for Synapse Digital Health.">
    <meta name="author" content="Synapse group, COS10026">
    <title>Application Result | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles/style.css?v=4">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;display=swap" rel="stylesheet">
</head>

<body class="apply-page">
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php include "header.inc"; ?>

    <main id="main-content">
        <section aria-labelledby="result-heading">
            <?php if ($db_error) { ?>
                <h2 id="result-heading">Something went wrong</h2>
                <div class="inner">
                    <p class="alert alert-error" role="alert">Sorry, we could not save your application. Please try again
                        later.</p>
                    <a class="button-link" href="apply.php">Back to the form</a>
                </div>
            <?php } else { ?>
                <h2 id="result-heading">Application received</h2>
                <div class="inner">
                    <p class="alert alert-success" role="status">Thank you, <?php echo $first_name; ?>. Your application for
                        job
                        <?php echo $job_ref; ?> has been received.
                    </p>
                    <p>Your Expression of Interest number is <strong><?php echo $eoi_number; ?></strong>.
                        Please keep it for your records.</p>
                    <a class="button-link" href="jobs.php">Back to Jobs</a>
                </div>
            <?php } ?>
        </section>
    </main>

    <?php include "footer.inc"; ?>
</body>

</html>