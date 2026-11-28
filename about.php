<?php
session_start();
$php_version = phpversion();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style/style.css?v=18">
    <title>About | Kuching Bites</title>
</head>
<body>
    <header class="navbar">
        <h1 class="logo">Kuching Bites</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="main_menu.php">Explore</a>
            <a href="profile.php">Profile</a>
            <?php if (($_SESSION["logged_in"] ?? false) === true): ?>
                <span class="nav-user">Logged in</span>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="registration.php">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main>
        <section class="registration-page">
            <div class="registration-card">
                <p class="section-label">KUCHING BITES</p>
                <h2>Assignment Progress Report</h2>
                <p class="registration-intro">A brief reflection on the development of the Kuching Bites website.</p>
                <div class="about-content">
                    <h3>What tasks have you not attempted or not completed?</h3>
                    <ul>
                        <li>I did not attempt external image-recognition or AI integration. The Smart Feature uses a database-based search of approved entries and displays their images and downloadable PDF descriptions.</li>
                    </ul>
                    <h3>Which parts did you have the most trouble with?</h3>
                    <ul>
                        <li>Connecting the PHP pages to the database and keeping related records consistent, especially linking activity registrations to the selected activities.</li>
                        <li>Handling profile and contribution uploads safely while keeping the file paths and database records in sync.</li>
                    </ul>
                    <h3>What would you do better next time?</h3>
                    <ul>
                        <li>Plan the database relationships and page flows before building the pages, then test each workflow incrementally.</li>
                        <li>Test each workflow as both a regular user and an administrator, including form validation, uploads, and different screen sizes.</li>
                    </ul>
                    <h3>What extension features or extra challenges did you attempt?</h3>
                    <ul>
                        <li>A Smart Feature that searches approved food entries and presents matching information and available downloads.</li>
                        <li>Admin tools for managing user accounts, community contributions, Smart Feature entries, activity registrations, and catalogue order enquiries.</li>
                        <li>Users can submit community photos for administrator review; approved contributions then appear in the public showcase.</li>
                        <li>Catalogue requests are stored as order enquiries. Administrators can manage their status, and logged-in users can review their own enquiry history.</li>
                    </ul>
                    <h3>Video presentation</h3>
                    <ul>
                        <li><a href="https://youtu.be/mW_GROQqXso" target="_blank" rel="noopener noreferrer">Watch the Kuching Bites video presentation</a></li>
                    </ul>
                    <h3>PHP version</h3>
                    <ul><li><?= htmlspecialchars($php_version, ENT_QUOTES, "UTF-8") ?></li></ul>
                    <div class="registration-actions">
                        <a href="index.php" class="btn btn-primary">Back to Home</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer><a href="about.php">About Kuching Bites</a></footer>
</body>
</html>
