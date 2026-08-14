<?php
/**
 * About Page
 */
$pageTitle = 'About';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-5">
                <h1 class="mb-4">About the Online Voting System</h1>
                <p class="lead">
                    A modern, secure, and transparent digital voting platform designed to make the electoral
                    process accessible, efficient, and trustworthy.
                </p>

                <hr class="my-4">

                <h5 class="text-primary mb-3"><i class="bi bi-bullseye me-2"></i>Our Mission</h5>
                <p>
                    To provide a reliable and user-friendly platform where registered voters can participate
                    in elections securely, ensuring that every vote counts and every voice is heard.
                </p>

                <h5 class="text-primary mb-3 mt-4"><i class="bi bi-shield-lock me-2"></i>Security & Integrity</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Passwords are securely hashed using modern cryptographic algorithms.</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>SQL injection protection through prepared statements.</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Cross-Site Request Forgery (CSRF) protection on all forms.</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>One vote per voter per election, enforced at the database level.</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Role-based access control separates admin and voter capabilities.</li>
                </ul>

                <h5 class="text-primary mb-3 mt-4"><i class="bi bi-star me-2"></i>Key Features</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="bi bi-person-plus text-success me-2"></i>Online voter registration and login</li>
                    <li class="mb-2"><i class="bi bi-calendar-event text-success me-2"></i>Multiple elections with configurable dates</li>
                    <li class="mb-2"><i class="bi bi-person-badge text-success me-2"></i>Candidate management with photo uploads</li>
                    <li class="mb-2"><i class="bi bi-check2-square text-success me-2"></i>Secure one-time voting with confirmation</li>
                    <li class="mb-2"><i class="bi bi-bar-chart text-success me-2"></i>Transparent results with live vote counts</li>
                    <li class="mb-2"><i class="bi bi-phone text-success me-2"></i>Fully responsive design for all devices</li>
                </ul>

                <h5 class="text-primary mb-3 mt-4"><i class="bi bi-gear me-2"></i>Technology Stack</h5>
                <p>
                    This system is built using industry-standard web technologies:
                </p>
                <div class="row text-center g-3">
                    <div class="col-3">
                        <div class="p-3 bg-light rounded">
                            <i class="bi bi-filetype-html display-5 text-primary d-block mb-2"></i>
                            <strong>HTML5</strong>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-3 bg-light rounded">
                            <i class="bi bi-filetype-css display-5 text-primary d-block mb-2"></i>
                            <strong>CSS3</strong>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-3 bg-light rounded">
                            <i class="bi bi-filetype-js display-5 text-primary d-block mb-2"></i>
                            <strong>JavaScript</strong>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-3 bg-light rounded">
                            <i class="bi bi-database display-5 text-primary d-block mb-2"></i>
                            <strong>MySQL</strong>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <h5 class="text-primary mb-3"><i class="bi bi-person-check me-2"></i>How to Get Started</h5>
                <ol>
                    <li>Register a new voter account using the registration form.</li>
                    <li>Log in with your credentials to access the voter dashboard.</li>
                    <li>Browse active elections and review candidate information.</li>
                    <li>Cast your vote securely - you can only vote once per election.</li>
                    <li>Check the results once the admin publishes them.</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>