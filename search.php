<?php
/*
filename: search.php
author: Youssof Hussein
created: 5 Dec 2026
last modified: 5 Dec 2026
description: Standalone job search page (queries the jobs table) for Synapse Digital Health
sources: Logo created by Abrar Salahuddin using GIMP. Job content written by the team. ChatGPT was used for code review and styling suggestions; the team reviewed and tested all work.
*/

require_once "settings.php";   // Abdullah's DB connection ($conn)

// Splits a multiline database field into a clean array of list items
function lines_to_array($text) {
    $items = preg_split('/\R/', (string)$text);
    return array_filter(array_map('trim', $items), 'strlen');
}

// ---------- Search (GET, so results can be bookmarked) ----------
$search = trim($_GET["search"] ?? "");

$jobs  = [];
$error = "";

if ($search !== "") {
    if (!$conn) {
        $error = "Sorry, job search is unavailable right now. Please try again later.";
    } else {
        $like = "%" . $search . "%";
        $stmt = $conn->prepare(
            "SELECT * FROM jobs
             WHERE title LIKE ? OR job_ref LIKE ? OR description LIKE ?
                OR responsibilities LIKE ? OR essential LIKE ? OR preferable LIKE ?
             ORDER BY job_ref"
        );

        if ($stmt) {
            $stmt->bind_param("ssssss", $like, $like, $like, $like, $like, $like);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $jobs[] = $row;
                }
                mysqli_free_result($result);
            }
            $stmt->close();
        } else {
            $error = "Sorry, something went wrong while searching. Please try again.";
        }
    }
}

// Variables used by header.inc / footer.inc
$page    = "search";
$heading = "Search Jobs at Synapse";
$credits = "";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Search open roles at Synapse Digital Health by keyword, title, reference number, or skill.">
    <meta name="keywords" content="Synapse, search jobs, front-end web developer, UX designer, healthcare technology, Melbourne">
    <meta name="author" content="Synapse group, COS10026">
    <title>Search Jobs | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans:ital,opsz,wght@0,17..18,400..700;1,17..18,400..700&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">

    <!-- Page-specific styles for reference numbers -->
    <style>
        .job-ref {
            color: #075481;
            font-weight: bold;
        }

        body {
            font-family: "Inter", sans-serif;
        }
    </style>
</head>

<body class="jobs-page search-page">
    <!-- Skip link: lets keyboard and screen-reader users jump past the navigation -->
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php include "header.inc"; ?>

    <main id="main-content">

        <section aria-labelledby="search-heading">
            <h2 id="search-heading">Search Job Vacancies</h2>
            <div class="inner">
                <p>Search open roles by title, reference number, description, or required skills.</p>

                <!-- Search form -->
                <form method="get" action="search.php" role="search">
                    <p>
                        <label for="search">Search jobs</label>
                        <input type="search" id="search" name="search"
                               placeholder="e.g. developer, FE001, Figma"
                               value="<?php echo htmlspecialchars($search); ?>">
                        <input type="submit" value="Search">
                        <?php if ($search !== "") { ?>
                            <a href="search.php">Clear search</a>
                        <?php } ?>
                    </p>
                </form>

                <p><a href="jobs.php">View all job vacancies</a></p>

                <?php if ($error !== "") { ?>
                    <p role="alert"><strong><?php echo htmlspecialchars($error); ?></strong></p>
                <?php } ?>

                <?php if ($search !== "" && $error === "" && !empty($jobs)) { ?>
                    <p><strong><?php echo count($jobs); ?></strong> matching <?php echo (count($jobs) === 1) ? "job" : "jobs"; ?> found for &ldquo;<?php echo htmlspecialchars($search); ?>&rdquo;:</p>
                    <ul>
                        <?php foreach ($jobs as $job) { ?>
                            <li>
                                <a href="#<?php echo strtolower(htmlspecialchars($job['job_ref'])); ?>">
                                    <?php echo htmlspecialchars($job['title']); ?>
                                    (<?php echo htmlspecialchars($job['job_ref']); ?>)
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            </div>
        </section>

        <?php if ($search !== "" && $error === "" && empty($jobs)) { ?>
            <section aria-labelledby="none-heading">
                <h2 id="none-heading">No matching jobs</h2>
                <div class="inner">
                    <p>No jobs matched &ldquo;<?php echo htmlspecialchars($search); ?>&rdquo;. Try a different keyword or <a href="jobs.php">browse all open positions</a>.</p>
                </div>
            </section>
        <?php } ?>

        <!-- Matching jobs from the database -->
        <?php foreach ($jobs as $job) {
            $ref = htmlspecialchars($job['job_ref']);
            $id  = strtolower($ref);
        ?>
            <section id="<?php echo $id; ?>" aria-labelledby="<?php echo $id; ?>-heading">
                <h2 id="<?php echo $id; ?>-heading"><?php echo htmlspecialchars($job['title']); ?></h2>
                <div class="inner">
                    <p><?php echo htmlspecialchars($job['description']); ?></p>

                    <dl>
                        <dt>Reference number</dt>
                        <dd class="job-ref"><?php echo $ref; ?></dd>
                        <dt>Salary</dt>
                        <dd>$<?php echo number_format($job['salary_min']); ?>–$<?php echo number_format($job['salary_max']); ?> plus superannuation</dd>
                        <dt>Reports to</dt>
                        <dd><?php echo htmlspecialchars($job['reports_to']); ?></dd>
                        <dt>Location</dt>
                        <dd><?php echo htmlspecialchars($job['location']); ?></dd>
                        <dt>Employment</dt>
                        <dd><?php echo htmlspecialchars($job['employment']); ?></dd>
                    </dl>

                    <h3>Key Responsibilities</h3>
                    <ol>
                        <?php foreach (lines_to_array($job['responsibilities']) as $item) { ?>
                            <li><?php echo htmlspecialchars($item); ?></li>
                        <?php } ?>
                    </ol>

                    <h3>Essential Requirements</h3>
                    <ul>
                        <?php foreach (lines_to_array($job['essential']) as $item) { ?>
                            <li><?php echo htmlspecialchars($item); ?></li>
                        <?php } ?>
                    </ul>

                    <?php $preferable = lines_to_array($job['preferable']); ?>
                    <?php if (!empty($preferable)) { ?>
                        <h3>Preferable Requirements</h3>
                        <ul>
                            <?php foreach ($preferable as $item) { ?>
                                <li><?php echo htmlspecialchars($item); ?></li>
                            <?php } ?>
                        </ul>
                    <?php } ?>

                    <a class="button-link" href="apply.php?job=<?php echo urlencode($job['job_ref']); ?>#form-heading">Apply for <?php echo $ref; ?></a>
                </div>
            </section>
        <?php } ?>
    </main>

    <?php include "footer.inc"; ?>
</body>

</html>