<?php
$page = "home";
$heading = "Synapse Digital Health";
$credits = 'Credits: hero photo by <a
                href="https://www.pexels.com/photo/close-up-of-a-doctor-writing-6285374/">Gustavo Fring on Pexels</a>;
            logo created by Abrar Salahuddin using GIMP. ChatGPT was used as a supporting tool
            for code review and styling. The student team reviewed and tested all work.';
            require_once "settings.php";

$jobs = [];
$total = 0;
if ($conn) {
    $result = mysqli_query($conn, "SELECT job_ref, title, employment, location, closing_date FROM jobs ORDER BY employment, title");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $jobs[$row['employment']][] = $row;
            $total++;
        }
    }
    mysqli_close($conn);
}
?>
<!DOCTYPE html>
<!--
filename: index.php
author: Abrar Salahuddin
created: October 2026
last modified: 29 Nov 2026
description: Home page for Synapse Digital Health (G01) - company intro, job search box and vacancies table
sources: Hero photo "Close up of a Doctor Writing" by Gustavo Fring on Pexels (free licence): https://www.pexels.com/photo/close-up-of-a-doctor-writing-6285374/. Logo created by Abrar Salahuddin using GIMP. ChatGPT was used for code review and styling suggestions; the team reviewed and tested all work.
-->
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
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Internal CSS: page-specific tweaks that only apply to the home page -->
    <style>
        .home-page .feature-strip li {
            letter-spacing: 0.02em;
        }

        .home-page .search-row button {
            white-space: nowrap;
        }
        * {
  font-family: "Inter", sans-serif;
}
    </style>
</head>

<body class="home-page">
    <!-- Skip link: lets keyboard and screen-reader users jump past the navigation -->
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <!-- Header: logo, company name, slogan and the main navigation shared by all pages -->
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

                    <a class="button-link" href="jobs.php#vacancies-heading">View open roles</a>
                </div>

                <!-- Hero image with caption; width/height set to stop layout shift while loading -->
                <figure>
                    <img src="images/hero-photo.jpg"
                        alt="Healthcare worker in a mask and gloves writing beside a computer keyboard" width="480"
                        height="303">
                    <figcaption>Technology designed around patients.</figcaption>
                </figure>
            </div>
        </section>

        <!-- Services strip: short list of what Synapse builds -->
        <ul class="feature-strip" aria-label="Our services">
            <li>Patient Platforms</li>
            <li>Appointment Booking</li>
            <li>Accessible Design</li>
        </ul>

        <!-- Job search: GET form sends the keyword (search) to jobs.php -->
        <section aria-labelledby="search-heading">
            <h2 id="search-heading">Find a Job</h2>
            <div class="inner">
                <p>Enter a job keyword, then continue to the Jobs page
                    to review our open positions.</p>

                <form action="jobs.php" method="get" role="search">
                    <label for="job-search">Job title or keyword</label>
                    <div class="search-row">
                        <input type="search" id="job-search" name="search" placeholder="For example: developer" required>
                        <button type="submit">Search Jobs</button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Current vacancies: table uses rowspan and colspan (merged cells) to group positions by team -->
        <section aria-labelledby="vacancies-heading">
            <h2 id="vacancies-heading">Current Vacancies</h2>
            <div class="inner">
                <!-- Scroll wrapper keeps the table usable on small screens; tabindex lets keyboard users scroll it -->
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
<?php if (empty($jobs)): ?>
    <tr><td colspan="5">No vacancies are available right now.</td></tr>
<?php endif; ?>
<?php foreach ($jobs as $type => $rows): ?>
    <?php foreach ($rows as $i => $job): ?>
    <tr>
        <?php if ($i === 0): ?>
        <th scope="rowgroup" rowspan="<?= count($rows) ?>"><?= htmlspecialchars($type) ?></th>
        <?php endif; ?>
        <td><?= htmlspecialchars($job['job_ref']) ?></td>
        <td><?= htmlspecialchars($job['title']) ?></td>
        <td><?= htmlspecialchars($job['location']) ?></td>
        <td><?= htmlspecialchars(date('j M Y', strtotime($job['closing_date']))) ?></td>
    </tr>
    <?php endforeach; ?>
<?php endforeach; ?>
</tbody>
<tfoot>
    <tr>
        <th scope="row" colspan="4">Total Vacancies</th>
        <td><?= $total ?></td>
    </tr>
</tfoot>
                    </table>
                </div>
                <p>Read the full descriptions for the <a href="jobs.php#frontend">Front-End Web Developer</a>
                    and <a href="jobs.php#ux">UX Designer</a> roles and use the reference number when applying.</p>
            </div>
        </section>

    </main>

    <!-- Footer: Acknowledgement of Country, project links (Jira, GitHub, live site, email) and credits -->
    <?php include "footer.inc"; ?>
</body>

</html>