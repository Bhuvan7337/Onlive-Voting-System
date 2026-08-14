<?php
/**
 * Voter Dashboard
 */
requireVoter();
$pageTitle = 'Dashboard';
$sidebarRole = 'voter';
require_once __DIR__ . '/../includes/dashboard-header.php';

$voterId = $_SESSION['user_id'];
$pdo = getDB();

// Get voter info
$voter = getUserById($voterId);

// Get stats
$totalElections = $pdo->query("SELECT COUNT(*) as cnt FROM elections")->fetch()['cnt'];
$activeElections = $pdo->query("SELECT COUNT(*) as cnt FROM elections WHERE status = 'active'")->fetch()['cnt'];
$votedCount = $pdo->prepare("SELECT COUNT(*) as cnt FROM votes WHERE voter_id = ?");
$votedCount->execute([$voterId]);
$votedCount = $votedCount->fetch()['cnt'];
$pendingElections = $pdo->prepare("
    SELECT COUNT(*) as cnt 
    FROM elections e
    WHERE e.status = 'active'
    AND NOT EXISTS (SELECT 1 FROM votes v WHERE v.voter_id = ? AND v.election_id = e.id)
");
$pendingElections->execute([$voterId]);
$pendingElections = $pendingElections->fetch()['cnt'];

// Get active elections for the voter
$stmt = $pdo->prepare("
    SELECT e.*, 
           (SELECT COUNT(*) FROM votes v WHERE v.election_id = e.id) as total_votes
    FROM elections e
    WHERE e.status = 'active'
    ORDER BY e.start_date DESC
    LIMIT 3
");
$stmt->execute();
$elections = $stmt->fetchAll();
?>

<h2 class="mb-4"><i class="bi bi-speedometer2 me-2"></i>Voter Dashboard</h2>

<!-- Welcome message -->
<div class="alert alert-primary d-flex align-items-center" role="alert">
    <i class="bi bi-person-check me-3 fs-3"></i>
    <div>
        <strong>Welcome, <?php echo e($voter['name']); ?>!</strong><br>
        <?php echo e($voter['email']); ?>
    </div>
</div>

<!-- Stats Row -->
<div class="row g-4 mb-4">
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
                    <i class="bi bi-check2-circle stat-icon text-danger"></i>
                </div>
                <div>
                    <h3 class="mb-0"><?php echo $votedCount; ?></h3>
                    <span class="text-muted">Votes Cast</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card shadow-sm" style="border-left-color: #f39c12;">
            <div class="card-body d-flex align-items-center">
                <div class="me-3">
                    <i class="bi bi-hourglass-split stat-icon text-warning"></i>
                </div>
                <div>
                    <h3 class="mb-0"><?php echo $pendingElections; ?></h3>
                    <span class="text-muted">Pending Votes</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Active Elections -->
<h4 class="mb-3"><i class="bi bi-calendar-event me-2"></i>Active Elections for You</h4>

<?php if (empty($elections)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>No active elections at the moment. Please check back later.
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($elections as $election): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card election-card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="card-title mb-0"><?php echo e($election['title']); ?></h5>
                            <?php echo statusBadge($election['status']); ?>
                        </div>
                        <p class="card-text text-muted small">
                            <?php echo e(substr($election['description'] ?? 'No description.', 0, 100)); ?>...
                        </p>
                        <?php
                            $hasVoted = hasVoted($election['id'], $voterId);
                            $status = getElectionStatus($election['start_date'], $election['end_date']);
                        ?>
                        <div class="mt-auto">
                            <?php if ($hasVoted): ?>
                                <span class="badge bg-success mb-2"><i class="bi bi-check-circle me-1"></i>You have voted</span>
                            <?php else: ?>
                                <a href="<?php echo BASE_URL; ?>voter/election-details.php?id=<?php echo $election['id']; ?>" class="btn btn-sm btn-primary mb-2">
                                    <i class="bi bi-eye me-1"></i>View & Vote
                                </a>
                            <?php endif; ?>
                            <div class="small text-muted">
                                Ends: <?php echo formatDate($election['end_date']); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="mt-4">
    <a href="<?php echo BASE_URL; ?>voter/elections.php" class="btn btn-outline-primary">
        <i class="bi bi-list-ul me-2"></i>View All Elections
    </a>
</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>