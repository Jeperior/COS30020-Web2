<?php
// Allow access only to logged-in administrators.
require_once "auth.php";
requireLogin("admin");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style/style.css?v=8">
    <title>Kuching Bites - Admin Dashboard</title>
</head>
<body>

    <!-- Admin Navigation Bar -->
    <header class="navbar admin-navbar">

        <h1 class="logo">
            Kuching Bites
        </h1>

        <nav>

            <a href="index.php">Home</a>
            <a href="main_menu_admin.php">Admin Dashboard</a>
            <span class="nav-user">Admin Logged In</span>
            <a href="logout.php">Logout</a>

        </nav>

    </header>

    <main>

        <!-- Admin Dashboard Introduction -->
        <section class="menu-header">

            <p class="menu-label">ADMINISTRATION PANEL</p>
            <h2>Welcome to the Admin Dashboard.</h2>
            <p>
                Manage user accounts, review community contributions
                and oversee activity registrations.
            </p>

        </section>

        <!-- Admin Management Options -->
        <section class="menu-cards">

            <!-- Manage User Accounts -->
            <div class="menu-card admin-menu-card">
                <div>
                    <div class="card-icon">
                        <img src="image/icon_community.svg" alt="Manage User Accounts">
                    </div>
                    <p class="card-number">01</p>
                    <h3>Manage User Accounts</h3>
                    <p>
                        View, add, update and delete registered user
                        accounts in Kuching Bites.
                    </p>
                </div>
                <div class="admin-links">
                    <a href="manage_accounts.php">Manage Accounts &rarr;</a>
                </div>
            </div>

            <!-- Manage Contributions and Activities -->
            <div class="menu-card admin-menu-card">
                <div>
                    <div class="card-icon">
                        <img src="image/icon_activities.svg" alt="Manage Activities">
                    </div>
                    <p class="card-number">02</p>
                    <h3>Manage Contributions &amp; Activities</h3>
                    <p>
                        Review community contributions and activity
                        registrations, and follow up on local catalogue
                        order enquiries.
                    </p>
                </div>
                <div class="admin-links">
                    <a href="manage_community.php">Manage Community &rarr;</a>
                    <a href="manage_activities.php">Manage Activities &rarr;</a>
                    <a href="manage_orders.php">View Order Enquiries &rarr;</a>
                </div>
            </div>

            <!-- Manage Smart Feature — full-width bottom card -->
            <div class="menu-card admin-menu-card menu-card-wide">
                <div>
                    <div class="card-icon">
                        <img src="image/icon_search.svg" alt="Manage Smart Feature">
                    </div>
                    <p class="card-number">03</p>
                    <h3>Manage Smart Feature</h3>
                    <p>
                        Review community-submitted food items waiting for approval.
                        Approve entries to make them visible in the Food Finder,
                        or reject and delete invalid submissions.
                    </p>
                </div>
                <div class="admin-links">
                    <a href="manage_smart_feature.php">Manage Food Finder &rarr;</a>
                </div>
            </div>

        </section>

        <!-- Admin Menu Actions -->
        <section class="menu-actions">

            <a href="index.php" class="btn btn-secondary">
                ← Home
            </a>
            <a href="logout.php" class="btn btn-primary">
                Logout
            </a>

        </section>

    </main>

    <footer>
        <a href="about.php">About Kuching Bites</a>
    </footer>

</body>
</html>
