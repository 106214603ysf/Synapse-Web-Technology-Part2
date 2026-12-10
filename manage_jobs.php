<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}
if (!isset($_SESSION["role"]) || $_SESSION["role"] != "jobs") {
    header("Location: manage.php");
    exit();
}

require_once "settings.php";

$statuses = ["Open", "Limited spaces", "Closed"];
$work_types = ["Full-time", "Part-time", "Contract", "Casual"];

$errors = [];
$error = "";

$message = $_SESSION["jobs_message"] ?? "";
$message_type = $_SESSION["jobs_message_type"] ?? "success";
unset($_SESSION["jobs_message"], $_SESSION["jobs_message_type"]);

$form = [
    "job_ref" => "",
    "title" => "",
    "description" => "",
    "salary_min" => "",
    "salary_max" => "",
    "reports_to" => "",
    "location" => "",
    "employment" => "Full-time",
    "closing_date" => "",
    "status" => "Open",
    "responsibility" => "",
    "essential" => "",
    "preferable" => ""
];
$editing = false;

function lines_to_list($text)
{
    $items = [];
    $lines = explode("\n", str_replace("\r", "", $text));
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line != "") {
            $items[] = $line;
        }
    }
    return $items;
}

function save_lists($conn, $job_ref, $form)
{
    $stmt = mysqli_prepare($conn, "DELETE FROM job_list_items WHERE job_ref = ?");
    mysqli_stmt_bind_param($stmt, "s", $job_ref);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $insert = mysqli_prepare($conn, "INSERT INTO job_list_items (job_ref, list_type, item_text) VALUES (?, ?, ?)");
    foreach (["responsibility", "essential", "preferable"] as $type) {
        foreach (lines_to_list($form[$type]) as $item) {
            mysqli_stmt_bind_param($insert, "sss", $job_ref, $type, $item);
            mysqli_stmt_execute($insert);
        }
    }
    mysqli_stmt_close($insert);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $action = $_POST["action"] ?? "";

    if (!$conn) {
        $error = "Cannot connect to the database right now. Please try again later.";

    } elseif ($action == "add" || $action == "edit") {

        foreach ($form as $key => $value) {
            $form[$key] = trim($_POST[$key] ?? "");
        }
        $form["job_ref"] = strtoupper($form["job_ref"]);
        if ($action == "edit") {
            $editing = true;
        }

        if (!preg_match("/^[A-Z0-9]{5}$/", $form["job_ref"])) {
            $errors[] = "The job reference must be exactly 5 letters or numbers, like FE004.";
        }
        if ($form["title"] == "" || strlen($form["title"]) > 100) {
            $errors[] = "Enter a job title (up to 100 characters).";
        }
        if ($form["description"] == "") {
            $errors[] = "Enter a short description of the job.";
        }
        if (!preg_match("/^\d+$/", $form["salary_min"]) || !preg_match("/^\d+$/", $form["salary_max"])) {
            $errors[] = "Salaries must be whole numbers, with no \$ sign or commas.";
        } elseif ((int) $form["salary_min"] > (int) $form["salary_max"]) {
            $errors[] = "The lowest salary can't be more than the highest salary.";
        }
        if ($form["reports_to"] == "" || strlen($form["reports_to"]) > 100) {
            $errors[] = "Enter who the job reports to (up to 100 characters).";
        }
        if ($form["location"] == "" || strlen($form["location"]) > 100) {
            $errors[] = "Enter the location (up to 100 characters).";
        }
        if (!in_array($form["employment"], $work_types)) {
            $errors[] = "Choose the type of work.";
        }
        if (!preg_match("/^(\d{4})-(\d{2})-(\d{2})$/", $form["closing_date"], $parts) || !checkdate($parts[2], $parts[3], $parts[1])) {
            $errors[] = "Choose a valid closing date.";
        }
        if (!in_array($form["status"], $statuses)) {
            $errors[] = "Choose the availability.";
        }
        foreach (["responsibility" => "responsibilities", "essential" => "essential requirements", "preferable" => "preferable requirements"] as $type => $name) {
            foreach (lines_to_list($form[$type]) as $item) {
                if (strlen($item) > 255) {
                    $errors[] = "Each line in the $name must be 255 characters or less.";
                    break;
                }
            }
        }
        if (count(lines_to_list($form["responsibility"])) == 0) {
            $errors[] = "Add at least one responsibility.";
        }
        if (count(lines_to_list($form["essential"])) == 0) {
            $errors[] = "Add at least one essential requirement.";
        }

        if (count($errors) == 0) {
            $stmt = mysqli_prepare($conn, "SELECT job_ref FROM jobs WHERE job_ref = ?");
            mysqli_stmt_bind_param($stmt, "s", $form["job_ref"]);
            mysqli_stmt_execute($stmt);
            $found = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if ($action == "add" && $found) {
                $errors[] = "There is already a job with the reference " . $form["job_ref"] . ". Pick a different one.";
            }
            if ($action == "edit" && !$found) {
                $errors[] = "That job doesn't exist any more.";
            }
        }

        if (count($errors) == 0) {
            $min = (int) $form["salary_min"];
            $max = (int) $form["salary_max"];

            if ($action == "add") {
                $stmt = mysqli_prepare($conn, "INSERT INTO jobs (job_ref, title, description, salary_min, salary_max, reports_to, location, employment, closing_date, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sssiisssss", $form["job_ref"], $form["title"], $form["description"], $min, $max,
                    $form["reports_to"], $form["location"], $form["employment"], $form["closing_date"], $form["status"]);
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE jobs SET title = ?, description = ?, salary_min = ?, salary_max = ?, reports_to = ?,
                    location = ?, employment = ?, closing_date = ?, status = ? WHERE job_ref = ?");
                mysqli_stmt_bind_param($stmt, "ssiissssss", $form["title"], $form["description"], $min, $max, $form["reports_to"],
                    $form["location"], $form["employment"], $form["closing_date"], $form["status"], $form["job_ref"]);
            }

            if (mysqli_stmt_execute($stmt)) {
                save_lists($conn, $form["job_ref"], $form);
                if ($action == "add") {
                    $_SESSION["jobs_message"] = "Job " . $form["job_ref"] . " was added.";
                } else {
                    $_SESSION["jobs_message"] = "Job " . $form["job_ref"] . " was updated.";
                }
                $_SESSION["jobs_message_type"] = "success";
                mysqli_stmt_close($stmt);
                mysqli_close($conn);
                header("Location: manage_jobs.php");
                exit();
            } else {
                $errors[] = "The job could not be saved. Please try again.";
                mysqli_stmt_close($stmt);
            }
        }

    } elseif ($action == "status") {
        $ref = strtoupper(trim($_POST["job_ref"] ?? ""));
        $new_status = $_POST["status"] ?? "";

        if (!preg_match("/^[A-Z0-9]{5}$/", $ref) || !in_array($new_status, $statuses)) {
            $_SESSION["jobs_message"] = "That request was not valid.";
            $_SESSION["jobs_message_type"] = "error";
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE jobs SET status = ? WHERE job_ref = ?");
            mysqli_stmt_bind_param($stmt, "ss", $new_status, $ref);
            mysqli_stmt_execute($stmt);
            if (mysqli_stmt_affected_rows($stmt) > 0) {
                $_SESSION["jobs_message"] = "$ref is now $new_status.";
            } else {
                $_SESSION["jobs_message"] = "$ref was already $new_status.";
            }
            $_SESSION["jobs_message_type"] = "success";
            mysqli_stmt_close($stmt);
        }
        mysqli_close($conn);
        header("Location: manage_jobs.php");
        exit();

    } elseif ($action == "delete") {
        $ref = strtoupper(trim($_POST["job_ref"] ?? ""));

        if (!preg_match("/^[A-Z0-9]{5}$/", $ref)) {
            $_SESSION["jobs_message"] = "That request was not valid.";
            $_SESSION["jobs_message_type"] = "error";
        } else {
            $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM eoi WHERE job_ref = ?");
            mysqli_stmt_bind_param($stmt, "s", $ref);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            $applications = (int) $row["total"];

            if ($applications > 0) {
                $_SESSION["jobs_message"] = "$ref has $applications application(s), so it can't be deleted. Set it to Closed instead.";
                $_SESSION["jobs_message_type"] = "error";
            } else {
                $stmt = mysqli_prepare($conn, "DELETE FROM jobs WHERE job_ref = ?");
                mysqli_stmt_bind_param($stmt, "s", $ref);
                mysqli_stmt_execute($stmt);
                if (mysqli_stmt_affected_rows($stmt) > 0) {
                    $_SESSION["jobs_message"] = "Job $ref was deleted.";
                    $_SESSION["jobs_message_type"] = "success";
                } else {
                    $_SESSION["jobs_message"] = "Job $ref was not found.";
                    $_SESSION["jobs_message_type"] = "error";
                }
                mysqli_stmt_close($stmt);
            }
        }
        mysqli_close($conn);
        header("Location: manage_jobs.php");
        exit();
    }
}

if ($_SERVER["REQUEST_METHOD"] != "POST" && isset($_GET["edit"]) && $conn) {
    $ref = strtoupper(trim($_GET["edit"]));
    $stmt = mysqli_prepare($conn, "SELECT * FROM jobs WHERE job_ref = ?");
    mysqli_stmt_bind_param($stmt, "s", $ref);
    mysqli_stmt_execute($stmt);
    $job = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($job) {
        $editing = true;
        foreach ($job as $key => $value) {
            if (isset($form[$key])) {
                $form[$key] = $value;
            }
        }
        $stmt = mysqli_prepare($conn, "SELECT list_type, item_text FROM job_list_items WHERE job_ref = ? ORDER BY item_id");
        mysqli_stmt_bind_param($stmt, "s", $ref);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $lists = ["responsibility" => [], "essential" => [], "preferable" => []];
        while ($row = mysqli_fetch_assoc($result)) {
            $lists[$row["list_type"]][] = $row["item_text"];
        }
        mysqli_stmt_close($stmt);
        $form["responsibility"] = implode("\n", $lists["responsibility"]);
        $form["essential"] = implode("\n", $lists["essential"]);
        $form["preferable"] = implode("\n", $lists["preferable"]);
    } else {
        $message = "There is no job with the reference " . $ref . ".";
        $message_type = "error";
    }
}

$jobs = [];
$counts = ["Open" => 0, "Limited spaces" => 0, "Closed" => 0];
if ($conn) {
    $result = mysqli_query($conn, "SELECT jobs.job_ref, jobs.title, jobs.employment, jobs.closing_date, jobs.status,
        COUNT(eoi.EOInumber) AS applications
        FROM jobs LEFT JOIN eoi ON jobs.job_ref = eoi.job_ref
        GROUP BY jobs.job_ref, jobs.title, jobs.employment, jobs.closing_date, jobs.status
        ORDER BY RIGHT(jobs.job_ref, 3), jobs.job_ref");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $jobs[] = $row;
            if (isset($counts[$row["status"]])) {
                $counts[$row["status"]]++;
            }
        }
    } else {
        $error = "The jobs could not be loaded. Did you run jobs_admin_update.sql in phpMyAdmin?";
    }
    mysqli_close($conn);
} elseif ($error == "") {
    $error = "Cannot connect to the database right now. Please try again later.";
}

function status_class($status)
{
    if ($status == "Limited spaces") {
        return "badge-limited";
    }
    return "badge-" . strtolower($status);
}

$page = "manage";
$heading = "Manage Jobs";
$credits = "";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Jobs admin page for adding, editing, closing and deleting Synapse job vacancies.">
    <meta name="author" content="Synapse group, COS10026">
    <title>Manage Jobs | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles/style.css?v=4">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;display=swap" rel="stylesheet">
</head>

<body class="manage-page">
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php include "header.inc"; ?>

    <main id="main-content">

        <section aria-labelledby="dashboard-heading">
            <div class="manager-bar">
                <h2 id="dashboard-heading">Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?></h2>
                <a class="button-link button-secondary" href="logout.php">Log out</a>
            </div>
            <div class="inner">
                <?php if ($message != "") { ?>
                    <p class="alert alert-<?php echo ($message_type == "error") ? "error" : "success"; ?>" role="status">
                        <?php echo htmlspecialchars($message); ?></p>
                <?php } ?>
                <?php if ($error != "") { ?>
                    <p class="alert alert-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
                <?php } ?>

                <ul class="stats">
                    <li><strong><?php echo count($jobs); ?></strong> Total jobs</li>
                    <li><strong><?php echo $counts["Open"]; ?></strong> Open</li>
                    <li><strong><?php echo $counts["Limited spaces"]; ?></strong> Limited spaces</li>
                    <li><strong><?php echo $counts["Closed"]; ?></strong> Closed (hidden on the Jobs page)</li>
                </ul>
            </div>
        </section>

        <section aria-labelledby="jobs-heading">
            <h2 id="jobs-heading">All Jobs (<?php echo count($jobs); ?>)</h2>
            <div class="inner">
                <?php if (count($jobs) == 0 && $error == "") { ?>
                    <p>There are no jobs yet. Add one with the form below.</p>
                <?php } elseif (count($jobs) > 0) { ?>
                    <div class="table-scroll" role="region" aria-label="Jobs table" tabindex="0">
                        <table class="manage-table">
                            <caption>All jobs, including closed jobs</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Ref</th>
                                    <th scope="col">Title</th>
                                    <th scope="col">Type</th>
                                    <th scope="col">Closes</th>
                                    <th scope="col">Applications</th>
                                    <th scope="col">Availability</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jobs as $job) {
                                    $ref = htmlspecialchars($job["job_ref"]); ?>
                                    <tr>
                                        <td><?php echo $ref; ?></td>
                                        <td><?php echo htmlspecialchars($job["title"]); ?></td>
                                        <td><?php echo htmlspecialchars($job["employment"]); ?></td>
                                        <td><?php echo date("d/m/Y", strtotime($job["closing_date"])); ?></td>
                                        <td><?php echo (int) $job["applications"]; ?></td>
                                        <td><span class="badge <?php echo status_class($job["status"]); ?>"><?php echo htmlspecialchars($job["status"]); ?></span></td>
                                        <td>
                                            <form class="row-form" method="post" action="manage_jobs.php">
                                                <input type="hidden" name="action" value="status">
                                                <input type="hidden" name="job_ref" value="<?php echo $ref; ?>">
                                                <label class="visually-hidden" for="status-<?php echo $ref; ?>">Availability for <?php echo $ref; ?></label>
                                                <select id="status-<?php echo $ref; ?>" name="status">
                                                    <?php foreach ($statuses as $s) { ?>
                                                        <option value="<?php echo $s; ?>" <?php if ($job["status"] == $s) echo "selected"; ?>><?php echo $s; ?></option>
                                                    <?php } ?>
                                                </select>
                                                <input class="button-small" type="submit" value="Update">
                                            </form>
                                            <a class="button-link button-secondary button-small" href="manage_jobs.php?edit=<?php echo urlencode($job["job_ref"]); ?>#job-form-heading">Edit</a>
                                            <form class="row-form" method="post" action="manage_jobs.php">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="job_ref" value="<?php echo $ref; ?>">
                                                <input class="button-small button-danger" type="submit" value="Delete"
                                                    aria-label="Delete job <?php echo $ref; ?>">
                                            </form>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            </div>
        </section>

        <section aria-labelledby="job-form-heading">
            <h2 id="job-form-heading"><?php echo $editing ? "Edit Job " . htmlspecialchars($form["job_ref"]) : "Add a New Job"; ?></h2>
            <div class="inner">
                <?php if (count($errors) > 0) { ?>
                    <div class="alert alert-error" role="alert">
                        <p><strong>Please fix the following:</strong></p>
                        <ul>
                            <?php foreach ($errors as $e) { ?>
                                <li><?php echo htmlspecialchars($e); ?></li>
                            <?php } ?>
                        </ul>
                    </div>
                <?php } ?>

                <form method="post" action="manage_jobs.php" novalidate="novalidate">
                    <input type="hidden" name="action" value="<?php echo $editing ? "edit" : "add"; ?>">

                    <div class="job-form-grid">
                        <div>
                            <label for="job_ref">Job reference (5 letters/numbers)</label>
                            <?php if ($editing) { ?>
                                <input type="hidden" name="job_ref" value="<?php echo htmlspecialchars($form["job_ref"]); ?>">
                                <input type="text" id="job_ref" value="<?php echo htmlspecialchars($form["job_ref"]); ?>" disabled>
                            <?php } else { ?>
                                <input type="text" id="job_ref" name="job_ref" maxlength="5" placeholder="e.g. FE004"
                                    value="<?php echo htmlspecialchars($form["job_ref"]); ?>">
                            <?php } ?>
                        </div>
                        <div>
                            <label for="title">Job title</label>
                            <input type="text" id="title" name="title" maxlength="100" value="<?php echo htmlspecialchars($form["title"]); ?>">
                        </div>
                        <div>
                            <label for="salary_min">Lowest salary ($)</label>
                            <input type="number" id="salary_min" name="salary_min" min="0" value="<?php echo htmlspecialchars($form["salary_min"]); ?>">
                        </div>
                        <div>
                            <label for="salary_max">Highest salary ($)</label>
                            <input type="number" id="salary_max" name="salary_max" min="0" value="<?php echo htmlspecialchars($form["salary_max"]); ?>">
                        </div>
                        <div>
                            <label for="reports_to">Reports to</label>
                            <input type="text" id="reports_to" name="reports_to" maxlength="100" value="<?php echo htmlspecialchars($form["reports_to"]); ?>">
                        </div>
                        <div>
                            <label for="location">Location</label>
                            <input type="text" id="location" name="location" maxlength="100" value="<?php echo htmlspecialchars($form["location"]); ?>">
                        </div>
                        <div>
                            <label for="employment">Type of work</label>
                            <select id="employment" name="employment">
                                <?php foreach ($work_types as $w) { ?>
                                    <option value="<?php echo $w; ?>" <?php if ($form["employment"] == $w) echo "selected"; ?>><?php echo $w; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div>
                            <label for="closing_date">Closing date</label>
                            <input type="date" id="closing_date" name="closing_date" value="<?php echo htmlspecialchars($form["closing_date"]); ?>">
                        </div>
                        <div>
                            <label for="status">Availability</label>
                            <select id="status" name="status">
                                <?php foreach ($statuses as $s) { ?>
                                    <option value="<?php echo $s; ?>" <?php if ($form["status"] == $s) echo "selected"; ?>><?php echo $s; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row job-lists">
                        <label for="description">Short description</label>
                        <textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($form["description"]); ?></textarea>
                    </div>

                    <p class="form-help">For the three lists below, put each item on its own line.</p>
                    <div class="form-row job-lists">
                        <label for="responsibility">Key responsibilities</label>
                        <textarea id="responsibility" name="responsibility"><?php echo htmlspecialchars($form["responsibility"]); ?></textarea>
                    </div>
                    <div class="form-row job-lists">
                        <label for="essential">Essential requirements</label>
                        <textarea id="essential" name="essential"><?php echo htmlspecialchars($form["essential"]); ?></textarea>
                    </div>
                    <div class="form-row job-lists">
                        <label for="preferable">Preferable requirements (optional)</label>
                        <textarea id="preferable" name="preferable"><?php echo htmlspecialchars($form["preferable"]); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <input type="submit" value="<?php echo $editing ? "Save Changes" : "Add Job"; ?>">
                        <?php if ($editing) { ?>
                            <a class="button-link button-secondary" href="manage_jobs.php">Cancel</a>
                        <?php } ?>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <?php include "footer.inc"; ?>
</body>

</html>
