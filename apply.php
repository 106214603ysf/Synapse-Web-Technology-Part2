<?php
/*
filename: apply.php
author: Amani Aly
created: October 2026
last modified: December 2026
description: Job application form. Sends the answers to process_eoi.php, which checks everything on the
             server. Browser validation is turned off (novalidate) as the assignment requires.
             If there were mistakes, this page shows them and keeps what the user already typed.
sources: Logo created by Abrar Salahuddin using GIMP. ChatGPT was used for code review as a helping tool; the team reviewed and tested all work.
*/

session_start();  // used to bring back error messages and typed answers from process_eoi.php

// If process_eoi.php found mistakes, it saved them in the session. Read them, then clear them
// so they disappear when the page is refreshed.
$errors = $_SESSION["eoi_errors"] ?? [];
$old = $_SESSION["eoi_old"] ?? [];
unset($_SESSION["eoi_errors"], $_SESSION["eoi_old"]);

// The "Apply for FE001" buttons open apply.php?job=FE001, so put that reference in the box.
// htmlspecialchars makes it safe to print.
if (isset($_GET["job"]) && !isset($old["job_ref"])) {
    $old["job_ref"] = htmlspecialchars(trim($_GET["job"]));
}

// Load the jobs that are still open, so the form can show the real reference numbers.
// If the database is down, $open_jobs stays empty and the form still works (process_eoi.php checks the reference).
require_once "settings.php";
$open_jobs = [];
if ($conn) {
    $result = mysqli_query($conn, "SELECT job_ref, title FROM jobs WHERE closing_date >= CURDATE() AND status != 'Closed' ORDER BY RIGHT(job_ref, 3)");
    if ($result) {
        $open_jobs = mysqli_fetch_all($result, MYSQLI_ASSOC);
    }
}

// Returns what the user typed last time for a field (already cleaned by process_eoi.php)
function old($field)
{
    global $old;
    return $old[$field] ?? "";
}

// Values used by header.inc, nav.inc and footer.inc
$page = "apply";
$heading = "Apply at Synapse";
$credits = "Credits: logo created by Abrar Salahuddin using GIMP. ChatGPT and Claude were used as supporting tools
            for code review and converting the form to PHP. The student team reviewed and tested all work.";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Apply for a job at Synapse Digital Health using our online application form.">
    <meta name="keywords" content="Synapse, apply, job application, healthcare technology jobs">
    <meta name="author" content="Synapse group, COS10026">
    <title>Apply | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles/style.css?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;display=swap" rel="stylesheet">

    <!-- Embedded CSS: page-specific form styles (wide fields and focus border colour) -->
    <style>
        .apply-page .field-wide {
            grid-column: 1 / -1;
        }

        .apply-page .form-help {
            font-size: 0.9rem;
        }

        .apply-page input:focus,
        .apply-page select:focus,
        .apply-page textarea:focus {
            border-color: #159dd1;
        }
    </style>
</head>

<body class="apply-page">
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php include "header.inc"; ?>

    <main id="main-content">
        <!-- Instructions: where to find the reference number and what * means -->
        <section aria-labelledby="apply-heading">
            <h2 id="apply-heading">Apply for a Position</h2>
            <div class="inner">
                <p>Read the <a href="jobs.php">Job Descriptions</a> and enter the five-character reference number
                    of the job you want.</p>
                <!-- Open jobs, read from the jobs table (so new jobs appear here automatically) -->
                <?php if (count($open_jobs) > 0) { ?>
                    <p class="form-help">Open jobs:
                        <?php foreach ($open_jobs as $i => $job) {
                            echo ($i > 0 ? ", " : "") . "<strong>" . $job["job_ref"] . "</strong> (" . htmlspecialchars($job["title"]) . ")";
                        } ?>.</p>
                <?php } ?>
                <!-- The star is decoration; aria-required tells screen readers which fields are required -->
                <p class="form-help">Fields marked <span class="required-star" aria-hidden="true">*</span> are required.</p>
            </div>
        </section>

        <section aria-labelledby="form-heading">
            <!-- Inline CSS: one-off underline for the form heading -->
            <h2 id="form-heading" style="border-bottom: 2px solid #20c9f3; padding-bottom: 8px;">Job Application Form</h2>

            <div class="inner">
                <!-- Error list from process_eoi.php (only shown if there were mistakes).
                     role="alert" makes screen readers read it out straight away. -->
                <?php if (count($errors) > 0) { ?>
                    <div class="alert alert-error" role="alert">
                        Please fix the following and submit again:
                        <ul>
                            <?php foreach ($errors as $error) { ?>
                                <li><?php echo $error; ?></li>
                            <?php } ?>
                        </ul>
                    </div>
                <?php } ?>

                <!-- novalidate turns off all browser validation, so every check is done in process_eoi.php -->
                <form action="process_eoi.php" method="post" novalidate>

                    <fieldset>
                        <legend>Job Information</legend>
                        <label for="job-ref">Job Reference Number <span class="required-star" aria-hidden="true">*</span></label>
                        <!-- list="job-refs" suggests the real reference numbers as the user types (plain HTML, no JavaScript) -->
                        <input type="text" id="job-ref" name="job_ref" value="<?php echo old("job_ref"); ?>"
                            list="job-refs" aria-required="true">
                        <datalist id="job-refs">
                            <?php foreach ($open_jobs as $job) { ?>
                                <option value="<?php echo $job["job_ref"]; ?>"><?php echo htmlspecialchars($job["title"]); ?></option>
                            <?php } ?>
                        </datalist>
                    </fieldset>

                    <fieldset>
                        <legend>Personal Information</legend>

                        <!-- Two-column CSS Grid (one column on phones) -->
                        <div class="fields-grid">
                            <div>
                                <label for="first-name">First Name <span class="required-star" aria-hidden="true">*</span></label>
                                <input type="text" id="first-name" name="first_name" value="<?php echo old("first_name"); ?>"
                                    autocomplete="given-name" aria-required="true">
                            </div>

                            <div>
                                <label for="last-name">Last Name <span class="required-star" aria-hidden="true">*</span></label>
                                <input type="text" id="last-name" name="last_name" value="<?php echo old("last_name"); ?>"
                                    autocomplete="family-name" aria-required="true">
                            </div>

                            <div>
                                <label for="dob">Date of Birth (dd/mm/yyyy) <span class="required-star" aria-hidden="true">*</span></label>
                                <input type="text" id="dob" name="dob" value="<?php echo old("dob"); ?>"
                                    placeholder="dd/mm/yyyy" aria-required="true">
                            </div>

                            <!-- Radio buttons grouped with fieldset + legend so screen readers announce the question -->
                            <fieldset class="field-wide">
                                <legend>Gender <span class="required-star" aria-hidden="true">*</span></legend>
                                <div class="choice-grid">
                                    <?php foreach (["Male", "Female"] as $option) { ?>
                                        <label><input type="radio" name="gender" value="<?php echo $option; ?>"
                                            <?php if (old("gender") == $option) echo "checked"; ?>> <?php echo $option; ?></label>
                                    <?php } ?>
                                </div>
                            </fieldset>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Address</legend>

                        <div class="fields-grid">
                            <div>
                                <label for="street">Street Address <span class="required-star" aria-hidden="true">*</span></label>
                                <input type="text" id="street" name="street" value="<?php echo old("street"); ?>"
                                    autocomplete="address-line1" aria-required="true">
                            </div>

                            <div>
                                <label for="suburb">Suburb/Town <span class="required-star" aria-hidden="true">*</span></label>
                                <input type="text" id="suburb" name="suburb" value="<?php echo old("suburb"); ?>"
                                    autocomplete="address-level2" aria-required="true">
                            </div>

                            <div>
                                <label for="state">State <span class="required-star" aria-hidden="true">*</span></label>
                                <select id="state" name="state" aria-required="true">
                                    <option value="">Select state</option>
                                    <?php foreach (["VIC", "NSW", "QLD", "NT", "WA", "SA", "TAS", "ACT"] as $state) { ?>
                                        <option value="<?php echo $state; ?>" <?php if (old("state") == $state) echo "selected"; ?>><?php echo $state; ?></option>
                                    <?php } ?>
                                </select>
                            </div>

                            <div>
                                <label for="postcode">Postcode <span class="required-star" aria-hidden="true">*</span></label>
                                <input type="text" id="postcode" name="postcode" value="<?php echo old("postcode"); ?>"
                                    autocomplete="postal-code" aria-required="true">
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Contact Details</legend>

                        <div class="fields-grid">
                            <div>
                                <label for="email">Email Address <span class="required-star" aria-hidden="true">*</span></label>
                                <input type="email" id="email" name="email" value="<?php echo old("email"); ?>"
                                    autocomplete="email" aria-required="true">
                            </div>

                            <div>
                                <label for="phone">Phone Number <span class="required-star" aria-hidden="true">*</span></label>
                                <input type="tel" id="phone" name="phone" value="<?php echo old("phone"); ?>"
                                    autocomplete="tel" aria-required="true">
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Skills <span class="required-star" aria-hidden="true">*</span></legend>
                        <p>Select the skills you have (at least one):</p>

                        <!-- skills[] sends every ticked box to PHP as a list -->
                        <div class="choice-grid">
                            <?php
                            $ticked = $old["skills"] ?? [];
                            foreach (["HTML5", "CSS3", "Accessibility", "Healthcare Technology", "UI/UX Design"] as $skill) { ?>
                                <label><input type="checkbox" name="skills[]" value="<?php echo $skill; ?>"
                                    <?php if (in_array($skill, $ticked)) echo "checked"; ?>> <?php echo $skill; ?></label>
                            <?php } ?>
                        </div>

                        <p><label for="other-skills">Other Skills</label></p>
                        <!-- Only field that is not required, as the assignment says -->
                        <textarea id="other-skills" name="other_skills" rows="4"><?php echo old("other_skills"); ?></textarea>
                    </fieldset>

                    <!-- Flexbox row for the submit and reset buttons -->
                    <div class="form-actions">
                        <input type="submit" value="Submit Application">
                        <a class="button-link button-secondary" href="apply.php">Reset Form</a>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <?php include "footer.inc"; ?>
</body>

</html>
