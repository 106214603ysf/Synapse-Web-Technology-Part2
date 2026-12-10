<?php
/*
filename: jobs.php
author: Youssof Hussein
created: October 2026
last modified: December 2026
description: Jobs page. Every job and all its details are loaded from the database (jobs table, plus the
             job_list_items table for responsibilities and requirements). Shows a short
             summary of each job at the top, then the full description of each job, with a search bar.
sources: Job content written by the team. ChatGPT was used as a helping tool; the team reviewed and tested all work.
*/

session_start();              // keeps a logged-in manager logged in while they browse the site
require_once "settings.php";  // database connection ($conn)

// Load every job from the jobs table
$jobs = [];
$lists = [];
$error = "";

if (!$conn) {
    $error = "Sorry, job listings are unavailable right now. Please try again later.";
} else {
    // RIGHT(job_ref, 3) sorts by the last 3 digits, so jobs show in the order they were added (001, 002, 003)
    $result = mysqli_query($conn, "SELECT * FROM jobs WHERE status != 'Closed' ORDER BY RIGHT(job_ref, 3)");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $jobs[] = $row;
        }
    } else {
        $error = "Sorry, job listings are unavailable right now. Please try again later.";
    }

    // Load each job's responsibilities and requirements from job_list_items, one item per row.
    // They are grouped like $lists["FE001"]["essential"] = [item, item, ...]
    $result = mysqli_query($conn, "SELECT job_ref, list_type, item_text FROM job_list_items ORDER BY item_id");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $lists[$row["job_ref"]][$row["list_type"]][] = $row["item_text"];
        }
    }
    mysqli_close($conn);
}

// Values used by header.inc, nav.inc and footer.inc
$page = "jobs";
$heading = "Careers at Synapse";
$credits = "Credits: logo created by Abrar Salahuddin using GIMP. ChatGPT and Claude were used as supporting tools
            for code review and styling. The student team reviewed and tested all work.";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description"
        content="Open roles at Synapse Digital Health, including front-end web developer and UX designer positions.">
    <meta name="keywords"
        content="Synapse, jobs, front-end web developer, UX designer, healthcare technology, Melbourne">
    <meta name="author" content="Synapse group, COS10026">
    <title>Jobs | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles/style.css?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;display=swap" rel="stylesheet">

    <!-- Embedded CSS: underline for the inclusion heading on this page -->
    <style>
        #inclusion-heading {
            border-bottom: 2px solid #20c9f3;
        }
    </style>
</head>

<body class="jobs-page">
    <!-- Skip link: lets keyboard and screen-reader users jump past the navigation -->
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php include "header.inc"; ?>

    <main id="main-content">

        <!-- Overview: inclusion aside, why work here, search bar and a short summary of every job -->
        <section aria-labelledby="vacancies-heading">
            <h2 id="vacancies-heading">Job Vacancies</h2>
            <div class="inner">

                <!-- Aside (floated right by style.css): inclusion statement for Aboriginal and Torres Strait Islander peoples -->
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
                <p>Your work here reaches real patients. Every page we build helps someone book a doctor, check
                    their health information or find care without waiting on hold. You will work in a small team
                    where your ideas are heard and your code goes live.</p>

                <!-- Unordered list: the benefits of working at Synapse (order does not matter) -->
                <ul>
                    <li><strong>Hybrid work:</strong> two days a week in our Melbourne office, the rest from home.</li>
                    <li><strong>Flexible hours:</strong> plan your day around study, family and appointments.</li>
                    <li><strong>Learning budget:</strong> $2,000 a year for courses, conferences and certifications.
                    </li>
                    <li><strong>Mentoring:</strong> every new starter is paired with a senior team member for their
                        first six months.</li>
                    <li><strong>Wellbeing:</strong> five extra wellbeing days a year and free, confidential counselling.
                    </li>
                    <li><strong>Career growth:</strong> clear steps from junior to senior, reviewed with you every six
                        months.</li>
                </ul>

                <!-- Search bar: search.php looks the keyword up in the jobs table -->
                <form action="search.php" method="get" role="search">
                    <label for="job-search">Search jobs</label>
                    <div class="search-row">
                        <input type="search" id="job-search" name="search"
                            placeholder="For example: developer, FE001, Figma">
                        <button type="submit">Search Jobs</button>
                    </div>
                </form>

                <?php if ($error != "") { ?>
                    <p class="alert alert-error" role="alert"><?php echo $error; ?></p>
                <?php } elseif (count($jobs) == 0) { ?>
                    <p>There are no open positions at the moment. Please check back soon.</p>
                <?php } ?>

                <!-- Short description of each job at the top (Part 1 feedback), linking to its full details below -->
                <ul class="job-cards">
                    <?php foreach ($jobs as $job) { ?>
                        <li class="job-card">
                            <h3><a
                                    href="#<?php echo strtolower($job["job_ref"]); ?>"><?php echo htmlspecialchars($job["title"]); ?></a>
                            </h3>
                            <p class="job-meta"><span
                                    class="job-ref"><?php echo htmlspecialchars($job["job_ref"]); ?></span> ·
                                <?php echo htmlspecialchars($job["location"]); ?>
                            </p>
                            <?php if ($job["status"] == "Limited spaces") { ?>
                                <p><span class="badge badge-limited">Limited spaces</span></p>
                            <?php } ?>
                            <p><?php echo htmlspecialchars($job["description"]); ?></p>
                            <!-- Inline CSS: closing date shown in a softer colour -->
                            <p style="color: #3f5d70;">Closes <?php echo date("j F Y", strtotime($job["closing_date"])); ?>
                            </p>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        </section>

        <!-- Full description of each job, one section per row of the jobs table -->
        <?php foreach ($jobs as $job) {
            $id = strtolower($job["job_ref"]);
            ?>
            <section id="<?php echo $id; ?>" aria-labelledby="<?php echo $id; ?>-heading">
                <h2 id="<?php echo $id; ?>-heading"><?php echo htmlspecialchars($job["title"]); ?></h2>
                <div class="inner">
                    <p><?php echo htmlspecialchars($job["description"]); ?></p>

                    <!-- Key facts as a description list -->
                    <dl>
                        <dt>Reference number</dt>
                        <dd class="job-ref"><?php echo htmlspecialchars($job["job_ref"]); ?></dd>
                        <dt>Salary</dt>
                        <dd>$<?php echo number_format($job["salary_min"]); ?>–$<?php echo number_format($job["salary_max"]); ?>
                            plus superannuation</dd>
                        <dt>Reports to</dt>
                        <dd><?php echo htmlspecialchars($job["reports_to"]); ?></dd>
                        <dt>Location</dt>
                        <dd><?php echo htmlspecialchars($job["location"]); ?></dd>
                        <dt>Employment</dt>
                        <dd><?php echo htmlspecialchars($job["employment"]); ?></dd>
                        <dt>Closing date</dt>
                        <dd><?php echo date("j F Y", strtotime($job["closing_date"])); ?></dd>
                        <dt>Availability</dt>
                        <dd><?php echo htmlspecialchars($job["status"]); ?></dd>
                    </dl>

                    <!-- Ordered list: responsibilities -->
                    <h3>Key Responsibilities</h3>
                    <ol>
                        <?php foreach ($lists[$job["job_ref"]]["responsibility"] ?? [] as $item) { ?>
                            <li><?php echo htmlspecialchars($item); ?></li>
                        <?php } ?>
                    </ol>

                    <!-- Unordered lists: essential and preferable requirements -->
                    <h3>Essential Requirements</h3>
                    <ul>
                        <?php foreach ($lists[$job["job_ref"]]["essential"] ?? [] as $item) { ?>
                            <li><?php echo htmlspecialchars($item); ?></li>
                        <?php } ?>
                    </ul>

                    <h3>Preferable Requirements</h3>
                    <ul>
                        <?php foreach ($lists[$job["job_ref"]]["preferable"] ?? [] as $item) { ?>
                            <li><?php echo htmlspecialchars($item); ?></li>
                        <?php } ?>
                    </ul>

                    <!-- Opens the apply form with this job's reference already filled in -->
                    <a class="button-link" href="apply.php?job=<?php echo urlencode($job["job_ref"]); ?>">Apply for
                        <?php echo htmlspecialchars($job["job_ref"]); ?></a>
                </div>
            </section>
        <?php } ?>
    </main>

    <?php include "footer.inc"; ?>
</body>

</html>