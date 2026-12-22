
<?php

require_once __DIR__ . '/app/helpers/icons.php';

?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Navix logistics management platform. Move smarter and deliver better.">
    <meta name="theme-color" content="#07152B">

    <title>Navix | Move Smarter. Deliver Better.</title>

    <link rel="icon" type="image/jpeg" href="assets/images/logo/dark_logo.jpg">
    <link rel="stylesheet" href="assets/css/main.css">

    <script src="assets/js/theme.js" defer></script>
<script src="assets/js/toast.js" defer></script>
<script src="assets/js/dropdown.js" defer></script>
    <script src="assets/js/main.js" defer></script>
</head>

<body>
<a class="skip-link" href="#home">Skip to content</a>

<header class="site-header">
    <div class="container nav-shell">

        <a href="#home" class="brand" aria-label="Navix home">
            <img
                src="assets/images/logo/light_logo.jpg"
                data-theme-image
                data-light-src="assets/images/logo/light_logo.jpg"
                data-dark-src="assets/images/logo/dark_logo.jpg"
                alt="Navix"
            >
        </a>

        <nav class="nav-links" id="primary-navigation">
            <a href="#home">Home</a>
            <a href="#features">Features</a>
            <a href="#algorithms">Algorithms</a>
            <a href="#workflow">How It Works</a>
            <a href="track.php">Track a Parcel</a>
            <a href="#portals">Portals</a>
            <a href="#about">About</a>

            <!-- Auth actions live inside the collapsed menu on small screens -->
            <div class="nav-auth-mobile">
                <a class="nav-login-link"
                   href="frontend/pages/auth/login.php?role=customer">Log In</a>
                <a class="btn btn-primary btn-nav-auth"
                   href="frontend/pages/auth/register.php">Join Now</a>
            </div>
        </nav>

        <div class="nav-actions">
            <button class="theme-toggle" type="button" data-theme-toggle
                    aria-label="Switch theme" title="Switch theme">
                <span class="theme-icon--moon" aria-hidden="true">
                    <?= navix_icon('theme-moon') ?>
                </span>
                <span class="theme-icon--sun" aria-hidden="true">
                    <?= navix_icon('theme-sun') ?>
                </span>
            </button>

            <a class="nav-login-link nav-auth-desktop"
               href="frontend/pages/auth/login.php?role=customer">Log In</a>

            <a class="btn btn-primary btn-nav-auth nav-auth-desktop"
               href="frontend/pages/auth/register.php">Join Now</a>

            <button class="mobile-menu-toggle" type="button"
                    data-menu-toggle aria-expanded="false"
                    aria-controls="primary-navigation"
                    aria-label="Open navigation">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>
        </div>
    </div>
</header>


<main>

    <!-- HERO -->
    <section class="hero" id="home">

        <img
            class="hero-background"
            src="assets/images/illustrations/light_truck.jpg"
            data-theme-image
            data-light-src="assets/images/illustrations/light_truck.jpg"
            data-dark-src="assets/images/illustrations/dark_truck.jpg"
            alt=""
            aria-hidden="true"
        >

        <div class="hero-overlay"></div>

        <div class="container hero-inner">
            <div class="hero-copy" data-reveal>

                <span class="hero-kicker">
                    AI-Powered Logistics Route Optimization
                </span>

                <h1 class="hero-title">
                    Move Smarter.<br>
                    Deliver <span>Better.</span>
                </h1>

                <p class="hero-description">
                    DHL / FedEx-style delivery planning for Lahore. Book a parcel,
                    let Dijkstra and A* find the shortest road path between every
                    stop, and follow the van live on the map.
                </p>

                <div class="hero-actions">
                    <a href="#features" class="btn btn-primary">
                        Explore Features
                        <?= navix_icon('arrow-right') ?>
                    </a>

                    <button type="button" class="btn btn-secondary"
                            data-modal-open="overview-modal">
                        <?= navix_icon('arrow-up-right') ?>
                        Discover Navix
                    </button>
                </div>

                <div class="hero-stats">
                    <div class="hero-stat">
                        <strong>04</strong>
                        <span>Core Algorithms</span>
                    </div>
                    <div class="hero-stat">
                        <strong>04</strong>
                        <span>Dedicated Portals</span>
                    </div>
                    <div class="hero-stat">
                        <strong>Live</strong>
                        <span>GPS Tracking</span>
                    </div>
                </div>

            </div>
        </div>
    </section>


    <!-- FEATURES -->
    <section class="section feature-section" id="features">
        <div class="container">

            <div class="section-heading" data-reveal>
                <span class="section-label">What Navix Offers</span>
                <h2>Everything Connected.<br>Operations Simplified.</h2>
                <p>
                    Essential logistics activities brought together
                    in one organized management platform.
                </p>
            </div>

            <div class="feature-grid">

                <article class="feature-card" data-reveal>
                    <div class="feature-card-icon"><?= navix_icon('box') ?></div>
                    <h3>Parcel Management</h3>
                    <p>
                        Customers book online with an instant price based on the real road distance.
                    </p>
                </article>

                <article class="feature-card" data-reveal>
                    <div class="feature-card-icon"><?= navix_icon('truck') ?></div>
                    <h3>Driver Management</h3>
                    <p>
                        Drivers get their stops in optimal order and share their location live.
                    </p>
                </article>

                <article class="feature-card" data-reveal>
                    <div class="feature-card-icon"><?= navix_icon('layers') ?></div>
                    <h3>Fleet Coordination</h3>
                    <p>
                        Vans, capacities and maintenance are tracked so routes never overload a vehicle.
                    </p>
                </article>

                <article class="feature-card" data-reveal>
                    <div class="feature-card-icon"><?= navix_icon('settings') ?></div>
                    <h3>Dispatch Planning</h3>
                    <p>
                        Dispatchers select parcels, a driver and a van, and dispatch with one click.
                    </p>
                </article>

                <article class="feature-card" data-reveal>
                    <div class="feature-card-icon"><?= navix_icon('info') ?></div>
                    <h3>Route Optimization</h3>
                    <p>
                        Graph + Min-Heap + Dijkstra / A* compute road paths; 2-opt orders the stops.
                    </p>
                </article>

                <article class="feature-card" data-reveal>
                    <div class="feature-card-icon"><?= navix_icon('map-pin') ?></div>
                    <h3>Delivery Tracking</h3>
                    <p>
                        Customers watch the van move on the map with a live ETA to their door.
                    </p>
                </article>

            </div>
        </div>
    </section>


    <!-- ALGORITHMS -->
    <section class="section algo-section" id="algorithms">
        <div class="container">
            <div class="section-heading" data-reveal>
                <span class="section-label">Under the Hood</span>
                <h2>Four Algorithms. One Fast Delivery Run.</h2>
                <p>Every route Navix plans is computed on a real road graph of 25 Lahore hubs and 47 road links.</p>
            </div>
            <div class="algo-grid">
                <article class="algo-tile" data-reveal="left">
                    <span class="algo-num">01</span>
                    <h3>Graph</h3>
                    <p>Hubs are vertices, roads are weighted edges (km or minutes with live traffic), stored as an adjacency list.</p>
                    <code>O(V + E) memory</code>
                </article>
                <article class="algo-tile" data-reveal="left">
                    <span class="algo-num">02</span>
                    <h3>Min-Heap</h3>
                    <p>A binary priority queue that always hands back the cheapest frontier hub next.</p>
                    <code>push / pop O(log n)</code>
                </article>
                <article class="algo-tile" data-reveal="right">
                    <span class="algo-num">03</span>
                    <h3>Dijkstra</h3>
                    <p>Expands outward by true road cost and guarantees the shortest path between two hubs.</p>
                    <code>O((V + E) log V)</code>
                </article>
                <article class="algo-tile" data-reveal="right">
                    <span class="algo-num">04</span>
                    <h3>A* Search</h3>
                    <p>Adds a straight-line heuristic to aim at the goal: same optimal path, roughly half the hubs explored.</p>
                    <code>f(n) = g(n) + h(n)</code>
                </article>
            </div>
            <div class="algo-flow" data-reveal="zoom">
                <span>Customer books</span><i></i><span>Dispatcher optimises</span><i></i><span>Driver starts route</span><i></i><span>Live GPS on map</span><i></i><span>Delivered</span>
            </div>
        </div>
    </section>

    <!-- WORKFLOW -->
    <section class="section workflow-section" id="workflow">
        <div class="container">

            <div class="section-heading" data-reveal>
                <span class="section-label">How It Works</span>
                <h2>A Simpler Way to Manage Deliveries</h2>
                <p>
                    A structured process connecting parcel creation
                    with dispatch and delivery completion.
                </p>
            </div>

            <div class="workflow-grid">
                <article class="workflow-step" data-reveal>
                    <span class="workflow-number">01</span>
                    <h3>Register Parcels</h3>
                    <p>Add shipment details and create parcel records.</p>
                </article>

                <article class="workflow-step" data-reveal>
                    <span class="workflow-number">02</span>
                    <h3>Plan Deliveries</h3>
                    <p>Organize assignments and prepare delivery routes.</p>
                </article>

                <article class="workflow-step" data-reveal>
                    <span class="workflow-number">03</span>
                    <h3>Dispatch Orders</h3>
                    <p>Assign deliveries to drivers and coordinate dispatch.</p>
                </article>

                <article class="workflow-step" data-reveal>
                    <span class="workflow-number">04</span>
                    <h3>Update Progress</h3>
                    <p>Record delivery outcomes and update parcel status.</p>
                </article>
            </div>
        </div>
    </section>


    <!-- PORTALS -->
    <section class="section portal-section" id="portals">
        <div class="container">

            <div class="section-heading" data-reveal>
                <span class="section-label">Choose Your Workspace</span>
                <h2>One Platform. Four Dedicated Portals.</h2>
                <p>
                    Dedicated entry points for the different roles
                    involved in the logistics workflow.
                </p>
            </div>

            <div class="portal-grid">

                <article class="portal-card" data-reveal>
                    <div class="portal-card-icon"><?= navix_icon('parcel') ?></div>
                    <h3>Admin Portal</h3>
                    <p>
                        Manage users, parcel records, drivers, vehicles
                        and platform operations.
                    </p>
                    <a href="frontend/pages/auth/login.php?role=admin">
                        Enter Admin Portal <?= navix_icon('arrow-right') ?>
                    </a>
                </article>

                <article class="portal-card" data-reveal>
                    <div class="portal-card-icon"><?= navix_icon('settings') ?></div>
                    <h3>Dispatcher Portal</h3>
                    <p>
                        Coordinate parcel assignments, plan routes
                        and manage dispatch activities.
                    </p>
                    <a href="frontend/pages/auth/login.php?role=dispatcher">
                        Enter Dispatcher Portal <?= navix_icon('arrow-right') ?>
                    </a>
                </article>

                <article class="portal-card" data-reveal>
                    <div class="portal-card-icon"><?= navix_icon('truck') ?></div>
                    <h3>Driver Portal</h3>
                    <p>
                        Access assigned deliveries, review stops
                        and record delivery progress.
                    </p>
                    <a href="frontend/pages/auth/login.php?role=driver">
                        Enter Driver Portal <?= navix_icon('arrow-right') ?>
                    </a>
                </article>

                <article class="portal-card" data-reveal>
                    <div class="portal-card-icon">⌂</div>
                    <h3>Customer Portal</h3>
                    <p>
                        Access shipment tracking and review available
                        parcel delivery information.
                    </p>
                    <a href="frontend/pages/auth/login.php?role=customer">
                        Enter Customer Portal <?= navix_icon('arrow-right') ?>
                    </a>
                </article>

            </div>
        </div>
    </section>


    <!-- ABOUT -->
    <section class="section about-section" id="about">
        <div class="container about-grid">

            <div class="about-content" data-reveal>
                <span class="section-label">About Navix</span>
                <h2>Making Logistics<br>More Organized.</h2>

                <p>
                    Navix is designed to bring essential logistics
                    operations into one connected management platform.
                    From parcel records to driver coordination and
                    delivery planning, the goal is to make everyday
                    operations easier to organize and manage.
                </p>

                <ul class="about-points">
                    <li>Organized logistics workflows</li>
                    <li>Dedicated workspaces for different roles</li>
                    <li>Structured delivery and route planning</li>
                </ul>
            </div>

            <div class="about-visual" data-reveal>
                <img
                    src="assets/images/illustrations/light_truck.jpg"
                    data-theme-image
                    data-light-src="assets/images/illustrations/light_truck.jpg"
                    data-dark-src="assets/images/illustrations/dark_truck.jpg"
                    alt="Navix logistics truck"
                    loading="lazy"
                >
            </div>

        </div>
    </section>


    <!-- CTA -->
    <section class="section cta-section">
        <div class="container">
            <div class="cta-content" data-reveal>
                <div>
                    <span class="section-label">Get Started</span>
                    <h2>Ready to Explore a Smarter Workflow?</h2>
                    <p>
                        Choose your workspace and explore the Navix
                        logistics management platform.
                    </p>
                </div>
                <div class="cta-actions">
                    <button type="button" class="btn btn-outline-light"
                            data-modal-open="booking-modal">
                        Book a Demo
                    </button>
                    <a href="#portals" class="btn btn-light">
                        Explore Portals <?= navix_icon('arrow-right') ?>
                    </a>
                </div>
            </div>
        </div>
    </section>

</main>


<!-- FOOTER -->
<footer class="site-footer">
    <div class="container">

        <div class="footer-grid">

            <div class="footer-column">
                <a href="#home" class="footer-brand">
                    <img src="assets/images/logo/dark_logo.jpg" alt="Navix">
                </a>
                <p>
                    A smarter approach to logistics management,
                    delivery coordination and route planning.
                </p>
            </div>

            <div class="footer-column">
                <h4>Explore</h4>
                <a href="#home">Home</a>
                <a href="#features">Features</a>
                <a href="#workflow">How It Works</a>
                <a href="#about">About Navix</a>
            </div>

            <div class="footer-column">
                <h4>Workspaces</h4>
                <a href="frontend/pages/auth/login.php?role=admin">Admin</a>
                <a href="frontend/pages/auth/login.php?role=dispatcher">Dispatcher</a>
                <a href="frontend/pages/auth/login.php?role=driver">Driver</a>
                <a href="frontend/pages/auth/login.php?role=customer">Customer</a>
            </div>

            <div class="footer-column">
                <h4>Platform</h4>
                <a href="#features">Parcel Management</a>
                <a href="#features">Route Planning</a>
                <a href="#features">Delivery Tracking</a>
                <a href="#portals">Choose a Portal</a>
            </div>

        </div>

        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> Navix. All rights reserved.</span>
            <span>Move Smarter. Deliver Better.</span>
        </div>

    </div>
</footer>


<!-- DISCOVER NAVIX MODAL -->
<div class="modal" id="overview-modal" data-modal aria-hidden="true">
    <div class="modal-dialog" role="dialog" aria-modal="true"
         aria-labelledby="overview-title">

        <button class="modal-close" type="button" data-modal-close
                aria-label="Close"><?= navix_icon('close') ?></button>

        <span class="section-label">Platform Overview</span>
        <h2 id="overview-title">Discover Navix</h2>

        <p>
            Navix brings together parcel management, driver and vehicle
            coordination, dispatch planning, route organization and
            delivery updates.
        </p>

        <div class="modal-information">
            <div><strong>01</strong><span>Manage parcels</span></div>
            <div><strong>02</strong><span>Plan deliveries</span></div>
            <div><strong>03</strong><span>Coordinate dispatch</span></div>
            <div><strong>04</strong><span>Record delivery progress</span></div>
        </div>

        <a href="#features" class="btn btn-primary" data-modal-close>
            Explore Features <?= navix_icon('arrow-right') ?>
        </a>
    </div>
</div>


<!-- BOOK A DEMO MODAL -->
<div class="modal" id="booking-modal" data-modal aria-hidden="true">
    <div class="modal-dialog" role="dialog" aria-modal="true"
         aria-labelledby="booking-title">

        <button class="modal-close" type="button" data-modal-close
                aria-label="Close"><?= navix_icon('close') ?></button>

        <span class="section-label">Project Walkthrough</span>
        <h2 id="booking-title">Request a Navix Demo</h2>

        <p>
            Enter your details to preview the demo-request experience.
            This form is currently a front-end demonstration and does
            not send or store your information.
        </p>

        <form class="demo-form" data-demo-form>
            <label for="demo-name">Your Name</label>
            <input id="demo-name" name="name" type="text"
                   placeholder="Enter your name" required>

            <label for="demo-email">Email Address</label>
            <input id="demo-email" name="email" type="email"
                   placeholder="Enter your email" required>

            <label for="demo-role">Workspace of Interest</label>
            <select id="demo-role" name="role" required>
                <option value="">Select a workspace</option>
                <option value="Admin">Admin</option>
                <option value="Dispatcher">Dispatcher</option>
                <option value="Driver">Driver</option>
                <option value="Customer">Customer</option>
            </select>

            <button type="submit" class="btn btn-primary">
                Preview Demo Request
            </button>

            <p class="form-status" data-form-status aria-live="polite"></p>
        </form>

    </div>
</div>

</body>
</html>
