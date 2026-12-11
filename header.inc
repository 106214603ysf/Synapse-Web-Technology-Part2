<?php
/*
filename: header.inc
author: Abdullah Maithalouni
created: November 2026
last modified: December 2026
description: Shared page header: logo (links to the home page), the page heading from $heading, the slogan, and the menu (nav.inc).
sources: Claude was used as a helping tool; the team reviewed and tested all work.
*/
?>
    <!-- Header (shared by every page): logo, page heading, slogan and the main menu -->
    <header>
        <a href="index.php" class="logo-link"><img src="images/synapse-logo.png" alt="Synapse Digital Health home" class="brand-logo" width="220" height="73"></a>

        <div class="header-title">
            <h1><?php echo $heading; ?></h1>
            <p class="tagline">Healthcare that fits in your pocket.</p>
        </div>

        <?php include "nav.inc"; ?>
    </header>
