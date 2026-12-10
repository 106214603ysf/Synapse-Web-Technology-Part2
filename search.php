<?php
/*
filename: search.php
author: Youssof Hussein
created: December 2026
last modified: December 2026
description: Job search page. Looks the keyword up in the jobs table (title, reference, description) and
             in job_list_items (responsibilities and requirements), and shows the matching jobs.
sources: ChatGPT was used as a helping tool; The team reviewed and tested all work.
*/

session_start();              // keeps a logged-in manager logged in while they browse the site
require_once "settings.php";  // database connection ($conn)

// The keyword comes from the search box (GET, so a search can be bookmarked or shared)
$search = trim($_GET["search"] ?? "");

$jobs = [];
$error = "";

if ($search != "") {
    if (!$conn) {
        $error = "Sorry, job search is unavailable right now. Please try again later.";
    } else {
        // % on both sides means "contains the keyword anywhere"
        $like = "%" . $search . "%";

        // Prepared statement: the keyword is sent separately from the SQL, which stops SQL injection
        // Matches the title, reference or description, or any responsibility or requirement
        // of the job (those are stored in the job_list_items table)
        $stmt = mysqli_prepare($conn, "SELECT * FROM jobs
            WHERE status != 'Closed'
              AND (title LIKE ? OR job_ref LIKE ? OR description LIKE ?
               OR job_ref IN (SELECT job_ref FROM job_list_items WHERE item_text LIKE ?))
            ORDER BY RIGHT(job_ref, 3)");

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $like, $like);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $jobs[] = $row;
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = "Sorry, something went wrong while searching. Please try again.";
        }
    }
}
if ($conn) {
    mysqli_close($conn);
}

// Values used by header.inc, nav.inc and footer.inc ("jobs" highlights the Jobs menu link)
$page = "jobs";
$heading = "Search Jobs at Synapse";
$credits = "";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description"
        content="Search open roles at Synapse Digital Health by keyword, title, reference number or skill.">
    <meta name="keywords" content="Synapse, search jobs, front-end web developer, UX designer, healthcare technology">
    <meta name="author" content="Synapse group, COS10026">
    <title>Search Jobs | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles/style.css?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;display=swap" rel="stylesheet">
</head>

<body class="jobs-page">
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php include "header.inc"; ?>

    <main id="main-content">
        <section aria-labelledby="search-heading">
            <h2 id="search-heading">Search Job Vacancies</h2>
            <div class="inner">
                <!-- Search form: keeps the last keyword in the box -->
                <form action="search.php" method="get" role="search">
                    <label for="job-search">Search by title, reference number or skill</label>
                    <div class="search-row">
                        <input type="search" id="job-search" name="search"
                            placeholder="For example: developer, FE001, Figma"
                            value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit">Search Jobs</button>
                    </div>
                </form>

                <?php if ($error != "") { ?>
                    <p class="alert alert-error" role="alert"><?php echo $error; ?></p>

                <?php } elseif ($search == "") { ?>
                    <p>Type a keyword above to search, or <a href="jobs.php">view all job vacancies</a>.</p>

                <?php } elseif (count($jobs) == 0) { ?>
                    <p role="status">No jobs matched “<?php echo htmlspecialchars($search); ?>”.
                        Try another keyword or <a href="jobs.php">view all job vacancies</a>.</p>

                <?php } else { ?>
                    <p role="status"><strong><?php echo count($jobs); ?></strong> matching
                        <?php echo (count($jobs) == 1) ? "job" : "jobs"; ?> for “<?php echo htmlspecialchars($search); ?>”.
                        <a href="jobs.php">View all jobs</a>
                    </p>

                    <!-- One card per matching job -->
                    <ul class="job-cards">
                        <?php foreach ($jobs as $job) { ?>
                            <li class="job-card">
                                <h3><?php echo htmlspecialchars($job["title"]); ?></h3>
                                <p class="job-meta"><span
                                        class="job-ref"><?php echo htmlspecialchars($job["job_ref"]); ?></span> ·
                                    <?php echo htmlspecialchars($job["location"]); ?> ·
                                    <?php echo htmlspecialchars($job["employment"]); ?>
                                </p>
                                <p><?php echo htmlspecialchars($job["description"]); ?></p>
                                <p>$<?php echo number_format($job["salary_min"]); ?>–$<?php echo number_format($job["salary_max"]); ?>
                                    plus superannuation</p>
                                <p><a href="jobs.php#<?php echo strtolower($job["job_ref"]); ?>">Read the full description</a>
                                </p>
                                <a class="button-link" href="apply.php?job=<?php echo urlencode($job["job_ref"]); ?>">Apply for
                                    <?php echo htmlspecialchars($job["job_ref"]); ?></a>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            </div>
        </section>
    </main>

    <?php include "footer.inc"; ?>
</body>

</html>