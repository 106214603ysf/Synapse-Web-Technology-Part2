<?php
/*
filename: manage.php
author: Youssof Hussein
created: November 2026
last modified: December 2026
description: HR manager page (login required). Lets the manager list all EOIs, list them by job reference,
             by first name, last name or both, and by status, choose a sort field, change an EOI's status
             and delete all EOIs for a job reference.
sources: ChatGPT was used as a helping tool; the team reviewed and tested all work.
*/

session_start();

// Only a logged-in manager can see this page (login.php saves the username in the session)
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}
if (isset($_SESSION["role"]) && $_SESSION["role"] != "hr") {
    header("Location: manage_jobs.php");
    exit();
}

require_once "settings.php";  // database connection ($conn)

// Makes a value safe to print. It does not double-escape text that process_eoi.php already escaped.
function safe($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8", false);
}

// Each skill column in the eoi table and the name to show for it
$skill_names = [
    "skill_html5" => "HTML5",
    "skill_css3" => "CSS3",
    "skill_accessibility" => "Accessibility",
    "skill_healthcare" => "Healthcare Technology",
    "skill_uiux" => "UI/UX Design"
];

// ---------- 1. Read the search options (all optional) ----------
$job_ref = trim($_GET["job_ref"] ?? "");
$first_name = trim($_GET["first_name"] ?? "");
$last_name = trim($_GET["last_name"] ?? "");
$status = trim($_GET["status"] ?? "");

$statuses = ["New", "Current", "Final"];
if (!in_array($status, $statuses)) {
    $status = "";
}

// Columns the manager can sort by. Only names from this list are allowed, because a column name
// cannot be sent as a ? in a prepared statement.
$sort_options = [
    "EOInumber" => "EOI number",
    "job_ref" => "Job reference",
    "first_name" => "First name",
    "last_name" => "Last name",
    "dob" => "Date of birth",
    "state" => "State",
    "status" => "Status"
];
$sort = $_GET["sort"] ?? "EOInumber";
if (!array_key_exists($sort, $sort_options)) {
    $sort = "EOInumber";
}
$order = (($_GET["order"] ?? "") == "DESC") ? "DESC" : "ASC";

// ---------- 2. Build the query: each filled-in box adds a condition ----------
$conditions = [];
$values = [];

if ($job_ref != "") {
    $conditions[] = "job_ref = ?";
    $values[] = $job_ref;
}
if ($first_name != "") {
    $conditions[] = "first_name LIKE ?";   // LIKE with % finds names that contain what was typed
    $values[] = "%" . $first_name . "%";
}
if ($last_name != "") {
    $conditions[] = "last_name LIKE ?";
    $values[] = "%" . $last_name . "%";
}
if ($status != "") {
    $conditions[] = "status = ?";
    $values[] = $status;
}

$sql = "SELECT * FROM eoi";
if (count($conditions) > 0) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY $sort $order";

// ---------- 3. Run the queries ----------
$eois = [];        // the applications to show
$job_refs = [];    // job references for the dropdowns
$counts = ["Total" => 0, "New" => 0, "Current" => 0, "Final" => 0];
$error = "";

if (!$conn) {
    $error = "Cannot connect to the database. Please try again later.";
} else {
    // Applications, with a prepared statement (stops SQL injection)
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        if (count($values) > 0) {
            mysqli_stmt_bind_param($stmt, str_repeat("s", count($values)), ...$values);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $eois[] = $row;
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = "Applications could not be loaded. The eoi table may not exist yet.";
    }

    // Job references for the dropdowns
    $result = mysqli_query($conn, "SELECT job_ref FROM jobs ORDER BY job_ref");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $job_refs[] = $row["job_ref"];
        }
    }

    // How many applications have each status (for the summary tiles)
    $result = mysqli_query($conn, "SELECT status, COUNT(*) AS total FROM eoi GROUP BY status");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $counts[$row["status"]] = $row["total"];
            $counts["Total"] += $row["total"];
        }
    }
    mysqli_close($conn);
}

// Message left by update_eoi.php or delete_eoi.php, shown once
$message = $_SESSION["message"] ?? "";
$message_type = $_SESSION["message_type"] ?? "success";
unset($_SESSION["message"], $_SESSION["message_type"]);

// Values used by header.inc, nav.inc and footer.inc
$page = "manage";
$heading = "Manage Applications";
$credits = "";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="HR manager page for viewing and managing expressions of interest.">
    <meta name="author" content="Synapse group, COS10026">
    <title>Manage Applications | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles/style.css?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;display=swap" rel="stylesheet">
</head>

<body class="manage-page">
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php include "header.inc"; ?>

    <main id="main-content">

        <!-- Dashboard: who is logged in, messages, and a count of applications by status -->
        <section aria-labelledby="dashboard-heading">
            <div class="manager-bar">
                <h2 id="dashboard-heading">Welcome, <?php echo safe($_SESSION["username"]); ?></h2>
                <a class="button-link button-secondary" href="logout.php">Log out</a>
            </div>
            <div class="inner">
                <?php if ($message != "") { ?>
                    <p class="alert alert-<?php echo ($message_type == "error") ? "error" : "success"; ?>" role="status">
                        <?php echo safe($message); ?></p>
                <?php } ?>
                <?php if ($error != "") { ?>
                    <p class="alert alert-error" role="alert"><?php echo $error; ?></p>
                <?php } ?>

                <ul class="stats">
                    <li><strong><?php echo $counts["Total"]; ?></strong> Total applications</li>
                    <li><strong><?php echo $counts["New"]; ?></strong> New</li>
                    <li><strong><?php echo $counts["Current"]; ?></strong> Current</li>
                    <li><strong><?php echo $counts["Final"]; ?></strong> Final</li>
                </ul>
            </div>
        </section>

        <!-- Search form: leave everything empty to list all EOIs -->
        <section aria-labelledby="filter-heading">
            <h2 id="filter-heading">Find Applications</h2>
            <div class="inner">
                <form method="get" action="manage.php">
                    <div class="filter-grid">
                        <div>
                            <label for="job_ref">Job reference</label>
                            <select id="job_ref" name="job_ref">
                                <option value="">All jobs</option>
                                <?php foreach ($job_refs as $ref) { ?>
                                    <option value="<?php echo safe($ref); ?>" <?php if ($job_ref == $ref)
                                           echo "selected"; ?>>
                                        <?php echo safe($ref); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div>
                            <label for="first_name">First name</label>
                            <input type="text" id="first_name" name="first_name"
                                value="<?php echo safe($first_name); ?>">
                        </div>
                        <div>
                            <label for="last_name">Last name</label>
                            <input type="text" id="last_name" name="last_name" value="<?php echo safe($last_name); ?>">
                        </div>
                        <div>
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="">All statuses</option>
                                <?php foreach ($statuses as $s) { ?>
                                    <option value="<?php echo $s; ?>" <?php if ($status == $s)
                                           echo "selected"; ?>>
                                        <?php echo $s; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div>
                            <label for="sort">Sort by</label>
                            <select id="sort" name="sort">
                                <?php foreach ($sort_options as $column => $label) { ?>
                                    <option value="<?php echo $column; ?>" <?php if ($sort == $column)
                                           echo "selected"; ?>>
                                        <?php echo $label; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div>
                            <label for="order">Order</label>
                            <select id="order" name="order">
                                <option value="ASC" <?php if ($order == "ASC")
                                    echo "selected"; ?>>A to Z / lowest first
                                </option>
                                <option value="DESC" <?php if ($order == "DESC")
                                    echo "selected"; ?>>Z to A / highest
                                    first</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-actions">
                        <input type="submit" value="Search">
                        <a class="button-link button-secondary" href="manage.php">List all EOIs</a>
                    </div>
                </form>
            </div>
        </section>

        <!-- Results table -->
        <section aria-labelledby="results-heading">
            <h2 id="results-heading">Applications (<?php echo count($eois); ?>)</h2>
            <div class="inner">
                <?php if (count($eois) == 0 && $error == "") { ?>
                    <p>No applications match your search.</p>
                <?php } elseif (count($eois) > 0) { ?>
                    <div class="table-scroll" role="region" aria-label="Applications table" tabindex="0">
                        <table class="manage-table">
                            <caption>Expressions of interest, sorted by <?php echo $sort_options[$sort]; ?></caption>
                            <thead>
                                <tr>
                                    <th scope="col">EOI</th>
                                    <th scope="col">Job</th>
                                    <th scope="col">Applicant</th>
                                    <th scope="col">Date of birth</th>
                                    <th scope="col">Contact</th>
                                    <th scope="col">Address</th>
                                    <th scope="col">Skills</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($eois as $eoi) {
                                    $number = (int) $eoi["EOInumber"]; ?>
                                    <tr>
                                        <td><?php echo $number; ?></td>
                                        <td><?php echo safe($eoi["job_ref"]); ?></td>
                                        <td><?php echo safe($eoi["first_name"] . " " . $eoi["last_name"]); ?><br>
                                            <small><?php echo safe($eoi["gender"]); ?></small>
                                        </td>
                                        <td><?php echo date("d/m/Y", strtotime($eoi["dob"])); ?></td>
                                        <td><?php echo safe($eoi["email"]); ?><br><?php echo safe($eoi["phone"]); ?></td>
                                        <td><?php echo safe($eoi["street"]); ?><br>
                                            <?php echo safe($eoi["suburb"] . " " . $eoi["state"] . " " . $eoi["postcode"]); ?>
                                        </td>
                                        <td><?php
                                        // List the skills whose column is 1 (ticked)
                                        $ticked = [];
                                        foreach ($skill_names as $column => $name) {
                                            if ($eoi[$column] == 1) {
                                                $ticked[] = $name;
                                            }
                                        }
                                        echo implode(", ", $ticked); ?>
                                            <?php if ($eoi["other_skills"] != "") { ?><br><small>Other:
                                                    <?php echo safe($eoi["other_skills"]); ?></small><?php } ?>
                                        </td>
                                        <td><span
                                                class="badge badge-<?php echo strtolower($eoi["status"]); ?>"><?php echo safe($eoi["status"]); ?></span>
                                        </td>
                                        <td>
                                            <!-- Change this EOI's status (handled by update_eoi.php) -->
                                            <form class="row-form" method="post" action="update_eoi.php">
                                                <input type="hidden" name="eoi_number" value="<?php echo $number; ?>">
                                                <label class="visually-hidden" for="status-<?php echo $number; ?>">New status
                                                    for EOI <?php echo $number; ?></label>
                                                <select id="status-<?php echo $number; ?>" name="status">
                                                    <?php foreach ($statuses as $s) { ?>
                                                        <option value="<?php echo $s; ?>" <?php if ($eoi["status"] == $s)
                                                               echo "selected"; ?>><?php echo $s; ?></option>
                                                    <?php } ?>
                                                </select>
                                                <input class="button-small" type="submit" value="Update">
                                            </form>
                                            <!-- Delete just this EOI (handled by delete_eoi.php) -->
                                            <form class="row-form" method="post" action="delete_eoi.php">
                                                <input type="hidden" name="eoi_number" value="<?php echo $number; ?>">
                                                <input class="button-small button-danger" type="submit" value="Delete"
                                                    aria-label="Delete EOI <?php echo $number; ?>">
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

        <!-- Delete all EOIs for one job reference (handled by delete_eoi.php). The tick box makes the
             manager confirm first, because this cannot be undone. -->
        <section aria-labelledby="delete-heading">
            <h2 id="delete-heading">Delete Applications by Job</h2>
            <div class="inner">
                <div class="danger-zone">
                    <h3>Delete every application for one job</h3>
                    <form method="post" action="delete_eoi.php">
                        <div class="inline-fields">
                            <div>
                                <label for="delete_ref">Job reference</label>
                                <select id="delete_ref" name="job_ref">
                                    <?php foreach ($job_refs as $ref) { ?>
                                        <option value="<?php echo safe($ref); ?>"><?php echo safe($ref); ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <label><input type="checkbox" name="confirm" value="yes"> I understand this cannot be
                                undone</label>
                            <input class="button-danger" type="submit" value="Delete all for this job">
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <?php include "footer.inc"; ?>
</body>

</html>