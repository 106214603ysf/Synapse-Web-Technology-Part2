<?php
/*
filename: jobs.php
author: Youssof Hussein
created: October 2026
last modified: 28 Nov 2026
description: Job listings (loaded from the jobs table) for Synapse Digital Health, with a working search bar and an inclusion statement aside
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

$jobs    = [];
$closing = "";
$error   = "";

if (!$conn) {
    $error = "Sorry, job listings are unavailable right now. Please try again later.";
} else {
    if ($search !== "") {
        $like = "%" . $search . "%";
        $stmt = $conn->prepare(
            "SELECT * FROM jobs
             WHERE title LIKE ? OR job_ref LIKE ? OR description LIKE ?
                OR responsibilities LIKE ? OR essential LIKE ? OR preferable LIKE ?
             ORDER BY job_ref");
        $stmt->bind_param("ssssss", $like, $like, $like, $like, $like, $like);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = mysqli_query($conn, "SELECT * FROM jobs ORDER BY job_ref");
    }

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $jobs[] = $row;
        }
        mysqli_free_result($result);
    }

    // Earliest closing date across ALL jobs (not affected by the search)
    $c = mysqli_query($conn, "SELECT MIN(closing_date) AS c FROM jobs");
    if ($c && ($crow = mysqli_fetch_assoc($c)) && $crow["c"]) {
        $closing = date("j F Y", strtotime($crow["c"]));
    }
}

// Variables used by header.inc / footer.inc
$page    = "jobs";
$heading = "Careers at Synapse";
$credits = "";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Open roles at Synapse Digital Health, including front-end web developer and UX designer positions.">
    <meta name="keywords" content="Synapse, jobs, front-end web developer, UX designer, healthcare technology, Melbourne">
    <meta name="author" content="Synapse group, COS10026">
    <title>Jobs | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans:ital,opsz,wght@0,17..18,400..700;1,17..18,400..700&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">

    <!-- Page-specific styles for reference numbers and the inclusion heading -->
    <style>
        .job-ref {
            color: #075481;
            font-weight: bold;
        }

        #inclusion-heading {
            border-bottom: 2px solid #20c9f3;
        }

        * {
            font-family: "Inter", sans-serif;
        }
    </style>
</head>

<body class="jobs-page">
    <!-- Skip link: lets keyboard and screen-reader users jump past the navigation -->
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php include "header.inc"; ?>

    <main id="main-content">

        <!-- Overview section: why work here, closing date, search, jump links, inclusion aside -->
        <section aria-labelledby="vacancies-heading">
            <h2 id="vacancies-heading">Job Vacancies</h2>
            <div class="inner">

                <aside aria-labelledby="inclusion-heading">
                    <h3 id="inclusion-heading">Our Commitment to Inclusion</h3>

                    <p>Synapse acknowledges the Wurundjeri Woi Wurrung and Bunurong peoples of the Kulin Nation,
                        the Traditional Custodians of the lands where our Melbourne team works, and pays respect
                        to Elders past and present.</p>

                    <p>Digital health only works when everyone can use it. We encourage applications from
                        Aboriginal and Torres Strait Islander peoples and are committed to culturally safe,
                        inclusive workplaces and to services that are accessible to First Nations communities.</p>
                </aside>

                <h3>Why Work With Us?</h3>
                <p>Synapse builds patient platforms, appointment systems
                    and health information websites. Our Melbourne team
                    supports hybrid work, mentoring and training.</p>

                <?php if ($closing != "") { ?>
                    <p style="border-left:4px solid #20c9f3; padding:10px;">
                        <strong>Applications close on <?php echo htmlspecialchars($closing); ?>.</strong>
                    </p>
                <?php } ?>

                <!-- Search form -->
                <form method="get" action="jobs.php" role="search">
                    <p><label for="search">Search jobs</label>
                       <input type="search" id="search" name="search"
                              placeholder="e.g. developer, FE001, Figma"
                              value="<?php echo htmlspecialchars($search); ?>">
                       <input type="submit" value="Search">
                       <?php if ($search !== "") { ?>
                           <a href="jobs.php">Clear search</a>
                       <?php } ?></p>
                </form>

                <?php if ($error != "") { ?>
                    <p role="alert"><strong><?php echo htmlspecialchars($error); ?></strong></p>
                <?php } ?>

                <?php if (!empty($jobs)) { ?>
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

        <?php if (empty($jobs) && $error == "") { ?>
            <section aria-labelledby="none-heading">
                <h2 id="none-heading"><?php echo ($search !== "") ? "No matching jobs" : "No vacancies right now"; ?></h2>
                <div class="inner">
                    <?php if ($search !== "") { ?>
                        <p>No jobs matched &ldquo;<?php echo htmlspecialchars($search); ?>&rdquo;. Try a different keyword.</p>
                    <?php } else { ?>
                        <p>There are no open positions at the moment. Please check back soon.</p>
                    <?php } ?>
                </div>
            </section>
        <?php } ?>

        <!-- One section per job, built from the database -->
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