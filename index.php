<?php
/*
filename: index.php
author: Abrar Salahuddin
created: October 2026
last modified: December 2026
description: Home page for Synapse Digital Health (G01): company introduction, job search box and a
             vacancies table that is loaded from the jobs table in the database.
sources: Hero photo "Close up of a Doctor Writing" by Gustavo Fring on Pexels (free licence):
         https://www.pexels.com/photo/close-up-of-a-doctor-writing-6285374/. Logo created by Abrar Salahuddin
         using GIMP. ChatGPT was used as a helping tool; the team reviewed and tested all work.
*/

session_start();              // keeps a logged-in manager logged in while they browse the site
require_once "settings.php";  // database connection ($conn)

// Load the open jobs for the vacancies table, grouped by work type (e.g. Full-time)
$jobs_by_type = [];
$total = 0;

if ($conn) {
    $result = mysqli_query($conn, "SELECT job_ref, title, employment, location, closing_date FROM jobs WHERE status != 'Closed' ORDER BY employment, job_ref");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $jobs_by_type[$row["employment"]][] = $row;
            $total++;
        }
    }
    mysqli_close($conn);
}

// Values used by header.inc, nav.inc and footer.inc
$page = "home";
$heading = "Synapse Digital Health";
$credits = 'Credits: hero photo by <a href="https://www.pexels.com/photo/close-up-of-a-doctor-writing-6285374/">Gustavo Fring on Pexels</a>;
            logo created by Abrar Salahuddin using GIMP. ChatGPT and Claude were used as supporting tools
            for code review and styling. The student team reviewed and tested all work.';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description"
        content="Careers at Synapse Digital Health - build patient platforms, appointment booking and health information websites.">
    <meta name="keywords"
        content="Synapse, digital health, careers, patient platforms, appointment booking, front-end developer, UX designer">
    <meta name="author" content="Synapse group, COS10026">
    <title>Home | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles/style.css?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;display=swap" rel="stylesheet">

    <!-- Embedded CSS: small tweaks that only apply to the home page -->
    <style>
        .home-page .feature-strip li {
            letter-spacing: 0.02em;
        }

        .home-page .search-row button {
            white-space: nowrap;
        }
    </style>
</head>

<body class="home-page">
    <!-- Skip link: lets keyboard and screen-reader users jump past the navigation -->
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php include "header.inc"; ?>

    <main id="main-content">

        <!-- Company introduction: description, flexible-work note, call to action and hero image -->
        <section class="hero" aria-labelledby="intro-heading">
            <div class="intro-layout">
                <div>
                    <h2 id="intro-heading">Build the tools patients use every day.</h2>

                    <p>Synapse is a private healthcare technology company.
                        We develop online patient platforms, appointment booking
                        systems and health information websites.</p>

                    <p>We are expanding our digital services team.
                        Join us to make healthcare easier to find,
                        book and understand.</p>

                    <!-- Inline CSS: one-off highlight bar for the flexible work message -->
                    <p style="border-left: 4px solid #46d7e8; padding-left: 12px;">
                        Our roles support <strong>flexible and remote work</strong>.
                    </p>

                    <a class="button-link" href="jobs.php">View open roles</a>
                </div>

                <figure>
                    <img src="images/hero-photo.jpg"
                        alt="Healthcare worker in a mask and gloves writing beside a computer keyboard" width="480"
                        height="320">
                    <figcaption>Technology designed around patients.</figcaption>
                </figure>
            </div>
        </section>

        <!-- Services strip: short list of what Synapse builds -->
        <ul class="feature-strip">
            <li>Patient Platforms</li>
            <li>Appointment Booking</li>
            <li>Accessible Design</li>
        </ul>

        <!-- Job search: sends the keyword to search.php, which looks it up in the jobs table -->
        <section aria-labelledby="search-heading">
            <h2 id="search-heading">Find a Job</h2>
            <div class="inner">
                <p>Search our open roles by title, reference number or skill.</p>

                <form action="search.php" method="get" role="search">
                    <label for="job-search">Job title or keyword</label>
                    <div class="search-row">
                        <input type="search" id="job-search" name="search" placeholder="For example: developer">
                        <button type="submit">Search Jobs</button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Current vacancies: built from the jobs table. rowspan and colspan merge cells to group the jobs. -->
        <section aria-labelledby="vacancies-heading">
            <h2 id="vacancies-heading">Current Vacancies</h2>
            <div class="inner">
                <div class="table-scroll" role="region" aria-label="Current vacancies table" tabindex="0">
                    <table>
                        <caption>Open Positions at Synapse</caption>
                        <thead>
                            <tr>
                                <th scope="col" rowspan="2">Work Type</th>
                                <th scope="colgroup" colspan="3">Position Details</th>
                                <th scope="col" rowspan="2">Closing Date</th>
                            </tr>
                            <tr>
                                <th scope="col">Reference</th>
                                <th scope="col">Position</th>
                                <th scope="col">Location</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($total == 0) { ?>
                                <tr>
                                    <td colspan="5">No vacancies are available right now.</td>
                                </tr>
                            <?php } ?>

                            <?php foreach ($jobs_by_type as $type => $jobs) { ?>
                                <?php foreach ($jobs as $i => $job) { ?>
                                    <tr>
                                        <?php if ($i == 0) { ?>
                                            <!-- The work type cell spans every job of that type -->
                                            <th scope="rowgroup" rowspan="<?php echo count($jobs); ?>">
                                                <?php echo htmlspecialchars($type); ?></th>
                                        <?php } ?>
                                        <td><?php echo htmlspecialchars($job["job_ref"]); ?></td>
                                        <td><a
                                                href="jobs.php#<?php echo strtolower($job["job_ref"]); ?>"><?php echo htmlspecialchars($job["title"]); ?></a>
                                        </td>
                                        <td><?php echo htmlspecialchars($job["location"]); ?></td>
                                        <td><?php echo date("j M Y", strtotime($job["closing_date"])); ?></td>
                                    </tr>
                                <?php } ?>
                            <?php } ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th scope="row" colspan="4">Total Vacancies</th>
                                <td><?php echo $total; ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <p>Click a position to read its full description, and use the reference number when you apply.</p>
            </div>
        </section>

    </main>

    <?php include "footer.inc"; ?>
</body>

</html>