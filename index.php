<?php
/**
 * Home Page
 */
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();

// Get stats for display
$totalElections = $pdo->query('SELECT COUNT(*) as cnt FROM elections')->fetch()['cnt'];
$activeElections = $pdo->query("SELECT COUNT(*) as cnt FROM elections WHERE status = 'active'")->fetch()['cnt'];
$totalVoters = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'voter'")->fetch()['cnt'];
$totalVotes = $pdo->query('SELECT COUNT(*) as cnt FROM votes')->fetch()['cnt'];

// Get latest active elections
$stmt = $pdo->query("SELECT * FROM elections WHERE status = 'active' ORDER BY start_date DESC LIMIT 3");
$latestElections = $stmt->fetchAll();
?>

<!-- Hero Section -->
<div class="hero-section text-center">
    <h1 class="display-4 fw-bold mb-3"><i class="bi bi-check2-circle me-2"></i>Online Voting System</h1>
    <p class="lead mb-4">A secure, transparent, and modern platform for digital elections.</p>
    <?php if (!isLoggedIn()): ?>
        <div class="d-flex justify-content-center gap-3">
            <a href="<?php echo BASE_URL; ?>register.php" class="btn btn-light btn-lg">
                <i class="bi bi-person-plus me-2"></i>Register as Voter
            </a>
            <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-outline-light btn-lg">
                <i class="bi bi-box-arrow-in-right me-2"></i>Login
            </a>
        </div>
    <?php else: ?>
        <a href="<?php echo isAdmin() ? BASE_URL . 'admin/dashboard.php' : BASE_URL . 'voter/dashboard.php'; ?>" class="btn btn-light btn-lg">
            <i class="bi bi-speedometer2 me-2"></i>Go to Dashboard
        </a>
    <?php endif; ?>
</div>

<!-- Stats Section -->
<div class="row mt-5 g-4">
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card shadow-sm">
            <div class="card-body d-flex align-items-center">
                <div class="me-3">
                    <i class="bi bi-calendar-event stat-icon text-primary"></i>
                </div>
                <div>
                    <h3 class="mb-0"><?php echo $totalElections; ?></h3>
                    <span class="text-muted">Total Elections</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card shadow-sm" style="border-left-color: var(--success);">
            <div class="card-body d-flex align-items-center">
                <div class="me-3">
                    <i class="bi bi-play-circle stat-icon text-success"></i>
                </div>
                <div>
                    <h3 class="mb-0"><?php echo $activeElections; ?></h3>
                    <span class="text-muted">Active Elections</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card shadow-sm" style="border-left-color: var(--accent);">
            <div class="card-body d-flex align-items-center">
                <div class="me-3">
                    <i class="bi bi-people stat-icon text-danger"></i>
                </div>
                <div>
                    <h3 class="mb-0"><?php echo $totalVoters; ?></h3>
                    <span class="text-muted">Registered Voters</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card shadow-sm" style="border-left-color: #f39c12;">
            <div class="card-body d-flex align-items-center">
                <div class="me-3">
                    <i class="bi bi-bar-chart stat-icon text-warning"></i>
                </div>
                <div>
                    <h3 class="mb-0"><?php echo $totalVotes; ?></h3>
                    <span class="text-muted">Total Votes Cast</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Latest Elections -->
<div class="mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="bi bi-calendar-event me-2"></i>Active Elections</h4>
        <a href="<?php echo BASE_URL; ?>elections.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="row g-4">
        <?php if (empty($latestElections)): ?>
            <div class="col-12">
                <div class="alert alert-info">No active elections at the moment. Please check back later.</div>
            </div>
        <?php else: ?>
            <?php foreach ($latestElections as $election): ?>
                <div class="col-md-4">
                    <div class="card election-card shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title mb-0"><?php echo e($election['title']); ?></h5>
                                <?php echo statusBadge($election['status']); ?>
                            </div>
                            <p class="card-text text-muted small">
                                <?php echo e(substr($election['description'], 0, 120)); ?>...
                            </p>
                            <div class="small text-muted mb-3">
                                <i class="bi bi-calendar me-1"></i>
                                <?php echo formatDate($election['start_date']); ?> - <?php echo formatDate($election['end_date']); ?>
                            </div>
                            <a href="<?php echo BASE_URL; ?>elections.php" class="btn btn-sm btn-primary">
                                <i class="bi bi-eye me-1"></i>View Details
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Features Section -->
<div class="row mt-5 g-4">
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center p-4">
                <i class="bi bi-shield-lock display-4 text-primary mb-3 d-block"></i>
                <h5>Secure Voting</h5>
                <p class="text-muted mb-0">Your vote is protected with secure authentication, encrypted passwords, and database-level duplicate vote prevention.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center p-4">
                <i class="bi bi-phone display-4 text-success mb-3 d-block"></i>
                <h5>Fully Responsive</h5>
                <p class="text-muted mb-0">Vote from any device - desktop, laptop, tablet, or mobile. The interface adapts to your screen.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center p-4">
                <i class="bi bi-graph-up display-4 text-warning mb-3 d-block"></i>
                <h5>Transparent Results</h5>
                <p class="text-muted mb-0">Live vote counts, percentages, and winners displayed clearly once results are published.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>