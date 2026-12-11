<?php
/*
filename: footer.inc
author: Abdullah Maithalouni
created: November 2026
last modified: December 2026
description: Shared footer: Acknowledgement of Country, project links (Jira, GitHub, live site, email), staff links
             that change when logged in, Instagram link, credits ($credits) and the Tawk.to live chat.
sources: Claude was used as a helping tool; the team reviewed and tested all work.
*/
?>
    <!-- Footer (shared by every page): Acknowledgement of Country, project links, social media and credits -->
    <footer>
        <p>Synapse acknowledges the Wurundjeri Woi Wurrung and Bunurong peoples of the Kulin Nation,
            the Traditional Custodians of the lands on which our Melbourne team works,
            and pays respect to Elders past and present.</p>

        <p>
            <a href="https://synapse2026.atlassian.net/jira/software/projects/SCRUM/boards/1/backlog">Jira</a> |
            <a href="https://github.com/106214603ysf/Synapse-Web-Technology-Part2">GitHub Repository</a> |
            <!-- GitHub Pages cannot run PHP, so the live site is the Part 1 (HTML) version -->
            <a href="https://106214603ysf.github.io/Synpase-Web-Technology-Project/">Live Site (Part 1)</a> |
            <a href="mailto:info@synapse-health.com">Email</a> |
            <?php if (isset($_SESSION["username"])) { ?>
                <!-- A logged-in manager sees links back to the manage page and to log out -->
                <?php if (isset($_SESSION["role"]) && $_SESSION["role"] == "jobs") { ?>
                    <a href="manage_jobs.php">Manage Jobs</a> |
                <?php } else { ?>
                    <a href="manage.php">Manage Applications</a> |
                <?php } ?>
                <a href="logout.php">Log out (<?php echo htmlspecialchars($_SESSION["username"]); ?>)</a>
            <?php } else { ?>
                <a href="login.php">Manager Login</a>
            <?php } ?>
        </p>

        <!-- Social media (Part 2 improvement) -->
        <p class="social">Follow us on Instagram:
            <a href="https://www.instagram.com/synapsedigitalhealth/">@synapsedigitalhealth</a></p>

        <p>&copy; 2026 Synapse Digital Health</p>
        <?php if ($credits != "") { ?>
            <p class="credits"><small><?php echo $credits; ?></small></p>
        <?php } ?>
    </footer>

    <!-- Live chat assistant (Part 2 improvement). Uses the Tawk.to chat API, which is allowed for extra
         features only. The website works fully without it. -->
    <script>
        var Tawk_API = Tawk_API || {}, Tawk_LoadStart = new Date();
        (function () {
            var s1 = document.createElement("script"), s0 = document.getElementsByTagName("script")[0];
            s1.async = true;
            s1.src = "https://embed.tawk.to/6b16945df535e541cf2e4c13/1k98373sm";
            s1.charset = "UTF-8";
            s1.setAttribute("crossorigin", "*");
            s0.parentNode.insertBefore(s1, s0);
        })();
    </script>
