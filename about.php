<?php
/*
filename: about.php
author: Abdullah Maithalouni
created: October 2026
last modified: December 2026
description: About page. Group details (nested list), member contributions for Project 1 and 2 and member
             quotes (loaded from the about and languages tables), group photo and fun facts table.
sources: Quotes chosen by each member. Group photo taken by the team. ChatGPT was used as a helping tool; the team reviewed and tested all work.
*/

session_start();              // keeps a logged-in manager logged in while they browse the site
require_once "settings.php";  // database connection ($conn)

// Load every member's contributions and quote from the about table.
// JOIN adds the language name from the languages table (e.g. ar = Arabic).
$members = [];
if ($conn) {
    $result = mysqli_query($conn, "SELECT about.*, languages.language_name
        FROM about JOIN languages ON about.lang_code = languages.lang_code
        ORDER BY about.id");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $members[] = $row;
        }
    }
    mysqli_close($conn);
}

// Values used by header.inc, nav.inc and footer.inc
$page = "about";
$heading = "About Synapse";
$credits = "Credits: group photo taken by the team; logo created by Abrar Salahuddin using GIMP. ChatGPT and Claude
            were used as supporting tools for code review and styling. The student team reviewed and tested all work.";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description"
        content="Meet the Synapse team: group details, member contributions, quotes and fun facts.">
    <meta name="keywords" content="Synapse, about us, team, group members, COS10026">
    <meta name="author" content="Synapse group, COS10026">
    <title>About Us | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles/style.css?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;display=swap" rel="stylesheet">

    <!-- Embedded CSS: right-align the Arabic and Urdu quotes and colour the student IDs -->
    <style>
        .about-page .quotes dd[dir="rtl"] {
            text-align: right;
        }

        .about-page .student-id {
            color: #075481;
        }
    </style>
</head>

<body class="about-page">
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php include "header.inc"; ?>

    <main id="main-content">

        <!-- Group details: nested list (class times sit inside the "Class times" item) -->
        <section aria-labelledby="group-heading">
            <h2 id="group-heading">About Our Group</h2>
            <div class="inner">
                <ul>
                    <li>Group name: <strong>Synapse</strong></li>
                    <li>Class times:
                        <ul>
                            <li>Sunday: 9:00–10:00 AM</li>
                            <li>Tuesday: 9:00–11:00 AM</li>
                        </ul>
                    </li>
                </ul>
            </div>
        </section>

        <!-- Member contributions from the about table: each member (term) with their Project 1 and 2 work -->
        <section aria-labelledby="contributions-heading">
            <h2 id="contributions-heading">Member Contributions</h2>
            <div class="inner">
                <?php if (count($members) == 0) { ?>
                    <p class="alert alert-error" role="alert">Member details could not be loaded right now. Please try again
                        later.</p>
                <?php } else { ?>
                    <dl>
                        <?php foreach ($members as $member) { ?>
                            <dt><?php echo htmlspecialchars($member["member_name"]); ?>
                                <span class="student-id"><?php echo htmlspecialchars($member["student_id"]); ?></span>
                            </dt>
                            <dd><strong>Project 1:</strong> <?php echo htmlspecialchars($member["part1_contribution"]); ?></dd>
                            <dd><strong>Project 2:</strong> <?php echo htmlspecialchars($member["part2_contribution"]); ?></dd>
                        <?php } ?>
                    </dl>
                <?php } ?>
            </div>
        </section>

        <!-- Quotes from the about table: each quote in the member's first language (lang and dir set for
             screen readers and right-to-left text), followed by an English translation -->
        <section aria-labelledby="quotes-heading">
            <h2 id="quotes-heading">Member Quotes</h2>
            <div class="inner">
                <dl class="quotes">
                    <?php foreach ($members as $member) { ?>
                        <dt><?php echo htmlspecialchars($member["member_name"]); ?>
                            (<?php echo htmlspecialchars($member["language_name"]); ?>)</dt>
                        <dd lang="<?php echo htmlspecialchars($member["lang_code"]); ?>" dir="rtl">
                            <?php echo htmlspecialchars($member["quote"]); ?></dd>
                        <dd><q><?php echo htmlspecialchars($member["translation"]); ?></q></dd>
                    <?php } ?>
                </dl>
            </div>
        </section>

        <!-- Group photo: figure + figcaption (photo under 300KB) -->
        <section aria-labelledby="team-heading">
            <h2 id="team-heading">Our Team</h2>
            <div class="inner">
                <figure>
                    <img src="images/group-photo.jpeg" alt="The four Synapse team members standing side by side"
                        width="500" height="202" loading="lazy">
                    <!-- Inline CSS: bold caption -->
                    <figcaption style="font-weight: bold;">The Synapse Team</figcaption>
                </figure>
            </div>
        </section>

        <!-- Fun facts: table with caption, header row and row headers (scope) for screen readers -->
        <section class="fun-facts" aria-labelledby="facts-heading">
            <h2 id="facts-heading">Fun Facts</h2>
            <div class="inner">
                <table>
                    <caption>Team member interests</caption>
                    <thead>
                        <tr>
                            <th scope="col">Member</th>
                            <th scope="col">Fun fact</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th scope="row">Amani</th>
                            <td>Enjoys table tennis.</td>
                        </tr>
                        <tr>
                            <th scope="row">Abdullah</th>
                            <td>Enjoys indie games.</td>
                        </tr>
                        <tr>
                            <th scope="row">Youssof</th>
                            <td>Professional swimmer.</td>
                        </tr>
                        <tr>
                            <th scope="row">Abrar</th>
                            <td>Aspiring cybersecurity analyst.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <?php include "footer.inc"; ?>
</body>

</html>