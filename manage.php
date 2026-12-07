<?php
/*
filename: manage.php
author: Youssof Hussein
created: November 2026
description: Manager page. Lists EOI records with filtering (job reference, name, status)
             and sorting. Access is restricted to logged-in managers.
*/

session_start();

// Access control: only logged-in managers (login.php sets $_SESSION["username"])
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

require_once "settings.php";   // provides $conn

// ---------- Read filters and sorting (GET) ----------
$job_ref    = isset($_GET["job_ref"])    ? trim($_GET["job_ref"])    : "";
$first_name = isset($_GET["first_name"]) ? trim($_GET["first_name"]) : "";
$last_name  = isset($_GET["last_name"])  ? trim($_GET["last_name"])  : "";
$status     = isset($_GET["status"])     ? trim($_GET["status"])     : "";

// Whitelists: column names and direction can't be bound as parameters
$sortable = ["EOInumber", "job_ref", "first_name", "last_name", "dob", "suburb", "state", "status"];
$sort = (isset($_GET["sort"]) && in_array($_GET["sort"], $sortable, true)) ? $_GET["sort"] : "EOInumber";
$dir  = (isset($_GET["dir"]) && strtoupper($_GET["dir"]) === "DESC") ? "DESC" : "ASC";

$valid_status = ["New", "Current", "Final"];
if ($status !== "" && !in_array($status, $valid_status, true)) {
    $status = "";
}

// ---------- Build query (prepared statement) ----------
$where  = [];
$types  = "";
$params = [];

if ($job_ref !== "") {
    $where[]  = "job_ref = ?";
    $types   .= "s";
    $params[] = $job_ref;
}
if ($first_name !== "") {
    $where[]  = "first_name LIKE ?";
    $types   .= "s";
    $params[] = "%" . $first_name . "%";
}
if ($last_name !== "") {
    $where[]  = "last_name LIKE ?";
    $types   .= "s";
    $params[] = "%" . $last_name . "%";
}
if ($status !== "") {
    $where[]  = "status = ?";
    $types   .= "s";
    $params[] = $status;
}

$sql = "SELECT * FROM eoi";
if (count($where) > 0) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY $sort $dir";   // safe: both values come from whitelists

$records = [];
$refs    = [];
$error   = "";

if (!$conn) {
    $error = "Cannot connect to the database.";
} else {
    $stmt = $conn->prepare($sql);
    if ($types !== "") {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = mysqli_fetch_assoc($result)) {
        $records[] = $row;
    }
    $stmt->close();

    // Job references for the filter dropdown
    $r = mysqli_query($conn, "SELECT DISTINCT job_ref FROM jobs ORDER BY job_ref");
    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) {
            $refs[] = $row["job_ref"];
        }
    }
}

// Sortable column header link that keeps the current filters
function sort_link($column, $label, $sort, $dir)
{
    $query = $_GET;
    $query["sort"] = $column;
    $query["dir"]  = ($sort === $column && $dir === "ASC") ? "DESC" : "ASC";
    $arrow = ($sort === $column) ? ($dir === "ASC" ? " ▲" : " ▼") : "";
    return '<a href="manage.php?' . htmlspecialchars(http_build_query($query)) . '">'
         . htmlspecialchars($label) . $arrow . '</a>';
}

// Variables used by header.inc / footer.inc
$page    = "manage";
$heading = "Manage Applications";
$credits = "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manager page for viewing and managing expressions of interest.">
    <title>Manage Applications | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles/style.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <?php include "header.inc"; ?>

    <main id="main-content">
        <section aria-labelledby="filter-heading">
            <h2 id="filter-heading">Filter Applications</h2>
            <div class="inner">
                <p>Logged in as <strong><?php echo htmlspecialchars($_SESSION["username"]); ?></strong>
                   | <a href="logout.php">Log out</a></p>

                <form method="get" action="manage.php">
                    <p><label for="job_ref">Job reference</label>
                    <select id="job_ref" name="job_ref">
                        <option value="">All jobs</option>
                        <?php foreach ($refs as $ref): ?>
                            <option value="<?php echo htmlspecialchars($ref); ?>"
                                <?php echo ($job_ref === $ref) ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($ref); ?>
                            </option>
                        <?php endforeach; ?>
                    </select></p>

                    <p><label for="first_name">First name</label>
                    <input type="text" id="first_name" name="first_name"
                           value="<?php echo htmlspecialchars($first_name); ?>"></p>

                    <p><label for="last_name">Last name</label>
                    <input type="text" id="last_name" name="last_name"
                           value="<?php echo htmlspecialchars($last_name); ?>"></p>

                    <p><label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
                        <?php foreach ($valid_status as $s): ?>
                            <option value="<?php echo $s; ?>" <?php echo ($status === $s) ? "selected" : ""; ?>>
                                <?php echo $s; ?>
                            </option>
                        <?php endforeach; ?>
                    </select></p>

                    <p><label for="sort">Sort by</label>
                    <select id="sort" name="sort">
                        <?php foreach ($sortable as $col): ?>
                            <option value="<?php echo $col; ?>" <?php echo ($sort === $col) ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($col); ?>
                            </option>
                        <?php endforeach; ?>
                    </select></p>

                    <p><label for="dir">Order</label>
                    <select id="dir" name="dir">
                        <option value="ASC"  <?php echo ($dir === "ASC")  ? "selected" : ""; ?>>Ascending</option>
                        <option value="DESC" <?php echo ($dir === "DESC") ? "selected" : ""; ?>>Descending</option>
                    </select></p>

                    <p><input type="submit" value="Apply"> <a href="manage.php">Reset</a></p>
                </form>

                <form method="post" action="delete_eoi.php">
                    <p><label for="delete_ref">Delete all applications for job</label>
                    <select id="delete_ref" name="job_ref">
                        <?php foreach ($refs as $ref): ?>
                            <option value="<?php echo htmlspecialchars($ref); ?>"><?php echo htmlspecialchars($ref); ?></option>
                        <?php endforeach; ?>
                    </select></p>
                    <p><input type="submit" value="Delete all"></p>
                </form>
            </div>
        </section>

        <section aria-labelledby="results-heading">
            <h2 id="results-heading">Applications (<?php echo count($records); ?>)</h2>
            <div class="inner">
                <?php if ($error !== ""): ?>
                    <p role="alert"><strong><?php echo htmlspecialchars($error); ?></strong></p>
                <?php elseif (count($records) === 0): ?>
                    <p>No applications match your filters.</p>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                    <table>
                        <caption>Expressions of interest</caption>
                        <thead>
                            <tr>
                                <th scope="col"><?php echo sort_link("EOInumber", "EOI #", $sort, $dir); ?></th>
                                <th scope="col"><?php echo sort_link("job_ref", "Job", $sort, $dir); ?></th>
                                <th scope="col"><?php echo sort_link("first_name", "First name", $sort, $dir); ?></th>
                                <th scope="col"><?php echo sort_link("last_name", "Last name", $sort, $dir); ?></th>
                                <th scope="col"><?php echo sort_link("dob", "DOB", $sort, $dir); ?></th>
                                <th scope="col">Gender</th>
                                <th scope="col">Address</th>
                                <th scope="col">Email</th>
                                <th scope="col">Phone</th>
                                <th scope="col">Skills</th>
                                <th scope="col">Other skills</th>
                                <th scope="col"><?php echo sort_link("status", "Status", $sort, $dir); ?></th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($records as $e): ?>
                            <tr>
                                <td><?php echo (int)$e["EOInumber"]; ?></td>
                                <td><?php echo htmlspecialchars($e["job_ref"]); ?></td>
                                <td><?php echo htmlspecialchars($e["first_name"]); ?></td>
                                <td><?php echo htmlspecialchars($e["last_name"]); ?></td>
                                <td><?php echo htmlspecialchars($e["dob"]); ?></td>
                                <td><?php echo htmlspecialchars($e["gender"]); ?></td>
                                <td><?php echo htmlspecialchars($e["street"] . ", " . $e["suburb"] . " " . $e["state"] . " " . $e["postcode"]); ?></td>
                                <td><?php echo htmlspecialchars($e["email"]); ?></td>
                                <td><?php echo htmlspecialchars($e["phone"]); ?></td>
                                <td><?php echo htmlspecialchars($e["skills"]); ?></td>
                                <td><?php echo htmlspecialchars((string)$e["other_skills"]); ?></td>
                                <td><?php echo htmlspecialchars($e["status"]); ?></td>
                                <td>
                                    <!-- Handled by Abrar's update_eoi.php and delete_eoi.php -->
                                    <form method="post" action="update_eoi.php">
                                        <input type="hidden" name="EOInumber" value="<?php echo (int)$e["EOInumber"]; ?>">
                                        <label for="st<?php echo (int)$e["EOInumber"]; ?>">Status</label>
                                        <select id="st<?php echo (int)$e["EOInumber"]; ?>" name="status">
                                            <?php foreach ($valid_status as $s): ?>
                                                <option value="<?php echo $s; ?>" <?php echo ($e["status"] === $s) ? "selected" : ""; ?>><?php echo $s; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="submit" value="Update">
                                    </form>
                                    <form method="post" action="delete_eoi.php"
                                          onsubmit="return confirm('Delete this application?');">
                                        <input type="hidden" name="EOInumber" value="<?php echo (int)$e["EOInumber"]; ?>">
                                        <input type="submit" value="Delete">
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include "footer.inc"; ?>
</body>
</html>