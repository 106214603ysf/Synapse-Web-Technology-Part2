<?php
/*
filename: login.php
author: Abdullah Maithalouni
created: November 2026
last modified: December 2026
description: HR manager login. Checks the username and password against the users table (passwords are
             stored as hashes). After 3 wrong attempts, logging in is blocked for 5 minutes.
             A manager who is already logged in is sent straight to manage.php.
sources: ChatGPT was used as a helping tool; the team reviewed and tested all work.
*/

session_start();

// Already logged in? Go straight to the manage page, so the session is never "lost"
if (isset($_SESSION["username"])) {
    if (isset($_SESSION["role"]) && $_SESSION["role"] == "jobs") {
        header("Location: manage_jobs.php");
    } else {
        header("Location: manage.php");
    }
    exit();
}

require_once "settings.php";  // database connection ($conn)

$error = "";
$max_attempts = 3;      // wrong passwords allowed before a lockout
$lock_minutes = 5;      // how long the lockout lasts

// Count wrong attempts in the session (starts at 0)
if (!isset($_SESSION["login_attempts"])) {
    $_SESSION["login_attempts"] = 0;
}

// Is the user still locked out?
$locked = isset($_SESSION["lock_until"]) && time() < $_SESSION["lock_until"];
if ($locked) {
    $minutes_left = ceil(($_SESSION["lock_until"] - time()) / 60);
    $error = "Too many failed attempts. Please try again in $minutes_left minute(s).";
}

// The form was submitted and the user is not locked out
if ($_SERVER["REQUEST_METHOD"] == "POST" && !$locked) {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username == "" || $password == "") {
        $error = "Please enter both your username and password.";
    } elseif (!$conn) {
        $error = "Sorry, login is unavailable right now. Please try again later.";
    } else {
        // Prepared statement: find the stored password hash for this username
        $stmt = mysqli_prepare($conn, "SELECT password_hash, role FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        // password_verify compares the typed password with the stored hash
        if ($user && password_verify($password, $user["password_hash"])) {
            session_regenerate_id(true);           // new session id after login (stops session hijacking)
            $_SESSION["username"] = $username;
            $_SESSION["role"] = $user["role"];
            unset($_SESSION["login_attempts"], $_SESSION["lock_until"]);
            if ($user["role"] == "jobs") {
                header("Location: manage_jobs.php");
            } else {
                header("Location: manage.php");
            }
            exit();
        } else {
            // Wrong details: count the attempt, and lock the login after too many
            $_SESSION["login_attempts"]++;
            if ($_SESSION["login_attempts"] >= $max_attempts) {
                $_SESSION["lock_until"] = time() + $lock_minutes * 60;
                $_SESSION["login_attempts"] = 0;
                $error = "Too many failed attempts. Please try again in $lock_minutes minutes.";
            } else {
                $tries_left = $max_attempts - $_SESSION["login_attempts"];
                // The same message for a wrong username or password, so attackers cannot guess usernames
                $error = "Incorrect username or password. $tries_left attempt(s) left.";
            }
        }
    }
}
if ($conn) {
    mysqli_close($conn);
}

// Shown after logout.php sends the user back here
$logged_out = isset($_GET["logged_out"]);

// Values used by header.inc, nav.inc and footer.inc
$page = "login";
$heading = "Staff Login";
$credits = "";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Secure login for Synapse HR managers.">
    <meta name="author" content="Synapse group, COS10026">
    <title>Staff Login | Synapse Digital Health</title>
    <link rel="stylesheet" href="styles/style.css?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;display=swap" rel="stylesheet">
</head>

<body class="login-page">
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php include "header.inc"; ?>

    <main id="main-content">
        <!-- Two-panel login card: welcome panel (left) and login form (right) -->
        <div class="login-card">
            <div class="login-welcome">
                <span class="login-badge">HR Portal</span>
                <h2>Welcome back</h2>
                <p>Sign in to manage job applications for Synapse Digital Health.</p>
                <ul>
                    <li>View and search every application</li>
                    <li>Update application status</li>
                    <li>Remove applications for a job</li>
                </ul>
            </div>

            <div class="login-form">
                <h3>HR Manager Login</h3>

                <?php if ($logged_out) { ?>
                    <p class="alert alert-success" role="status">You have logged out.</p>
                <?php } ?>

                <?php if ($error != "") { ?>
                    <p class="alert alert-error" role="alert"><?php echo $error; ?></p>
                <?php } ?>

                <form method="post" action="login.php">
                    <div class="form-row">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" autocomplete="username"
                            value="<?php echo htmlspecialchars($_POST["username"] ?? ""); ?>">
                    </div>
                    <div class="form-row">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" autocomplete="current-password">
                    </div>
                    <input type="submit" value="Log in">
                </form>

                <p class="login-note">For staff only. You stay logged in while you browse the site until you log out.
                </p>
            </div>
        </div>
    </main>

    <?php include "footer.inc"; ?>
</body>

</html>