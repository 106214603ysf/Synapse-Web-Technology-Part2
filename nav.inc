<?php
/*
filename: nav.inc
author: Abdullah Maithalouni
created: November 2026
last modified: December 2026
description: Shared main menu. $page marks the current page with aria-current. When someone is logged in, a Manage link
             (HR) or Manage Jobs link (jobs admin) is added, so the session is kept while browsing.
sources: Claude was used as a helping tool; the team reviewed and tested all work.
*/
?>
        <!-- Main menu (shared by every page). aria-current marks the page the user is on. -->
        <nav aria-label="Main navigation">
            <ul>
                <li><a href="index.php"<?php if ($page == "home") echo ' aria-current="page"'; ?>>Home</a></li>
                <li><a href="jobs.php"<?php if ($page == "jobs") echo ' aria-current="page"'; ?>>Jobs</a></li>
                <li><a href="apply.php"<?php if ($page == "apply") echo ' aria-current="page"'; ?>>Apply</a></li>
                <li><a href="about.php"<?php if ($page == "about") echo ' aria-current="page"'; ?>>About Us</a></li>
                <?php if (isset($_SESSION["username"])) { ?>
                    <!-- Only shown while a manager is logged in, so they can get back to the manage page from anywhere -->
                    <?php if (isset($_SESSION["role"]) && $_SESSION["role"] == "jobs") { ?>
                        <li><a href="manage_jobs.php" class="nav-manage"<?php if ($page == "manage") echo ' aria-current="page"'; ?>>Manage Jobs</a></li>
                    <?php } else { ?>
                        <li><a href="manage.php" class="nav-manage"<?php if ($page == "manage") echo ' aria-current="page"'; ?>>Manage</a></li>
                    <?php } ?>
                <?php } ?>
            </ul>
        </nav>
