<?php
/**
 * Admin Dashboard
 */
requireAdmin();
$pageTitle = 'Dashboard';
$sidebarRole = 'admin';
require_once __DIR__ . '/../includes/dashboard-header.php';

$pdo = getDB();

// Get all stats
$totalVoters = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'voter'")->fetch()['cnt'];
$activeVoters = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'voter' AND status = 'active'")->fetch()['cnt'];
$totalElections = $pdo->query('SELECT COUNT(*) as cnt FROM elections')->fetch()['cnt'];
$activeElections = $pdo->query("SELECT COUNT(*) as cnt FROM elections WHERE status = 'active'")->fetch()['cnt'];
$upcomingElections = $pdo->query("SELECT COUNT(*) as cnt FROM elections WHERE status = 'upcoming'")->fetch()['cnt'];
$completedElections = $pdo->query("SELECT COUNT(*) as cnt FROM elections WHERE status = 'completed'")->fetch()['cnt'];
$totalCandidates = $pdo->query('SELECT COUNT(*) as cnt FROM candidates')->fetch()['cnt'];
$totalVotes = $pdo->query('SELECT COUNT(*) as cnt FROM votes')->fetch()['cnt'];

// Get election vote data for chart
$chartQuery = $pdo->query("
    SELECT e.title, COUNT(v.id) as votes
    FROM elections e
    LEFT JOIN votes v ON v.election_id = e.id
    GROUP BY e.id, e.title
    ORDER BY e.start_date DESC
    LIMIT 5
");
$chartData = $chartQuery->fetchAll();

// Get recent voters
$recentVoters = $pdo->query("SELECT * FROM users WHERE role = 'voter' ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Get recent elections
$recentElections = $pdo->query("SELECT * FROM elections ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>

<h2 class="mb-4"><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</h2>

<!-- Stats Row -->
<div class="row g-4 mb-4">
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-0"><?php echo $totalVoters; ?></h3>
                        <span class="text-muted">Voters</span>
                    </div>
                    <i class="bi bi-people stat-icon text-primary"></i>
                </div>
                <small class="text-success"><i class="bi bi-person-check me-1"></i><?php echo $activeVoters; ?> active</small>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card stat-card shadow-sm h-100" style="border-left-color: var(--success);">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-0"><?php echo $totalElections; ?></h3>
                        <span class="text-muted">Elections</span>
                    </div>
                    <i class="bi bi-calendar-event stat-icon text-success"></i>
                </div>
                <small class="text-primary"><i class="bi bi-play-circle me-1"></i><?php echo $activeElections; ?> active</small>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card stat-card shadow-sm h-100" style="border-left-color: var(--accent);">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-0"><?php echo $totalCandidates; ?></h3>
                        <span class="text-muted">Candidates</span>
                    </div>
                    <i class="bi bi-person-badge stat-icon text-danger"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card stat-card shadow-sm h-100" style="border-left-color: #f39c12;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-0"><?php echo $totalVotes; ?></h3>
                        <span class="text-muted">Votes Cast</span>
                    </div>
                    <i class="bi bi-bar-chart stat-icon text-warning"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card stat-card shadow-sm h-100" style="border-left-color: #17a2b8;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-0"><?php echo $upcomingElections; ?></h3>
                        <span class="text-muted">Upcoming</span>
                    </div>
                    <i class="bi bi-clock stat-icon text-info"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card stat-card shadow-sm h-100" style="border-left-color: #6c757d;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-0"><?php echo $completedElections; ?></h3>
                        <span class="text-muted">Completed</span>
                    </div>
                    <i class="bi bi-check-all stat-icon text-secondary"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Votes chart -->
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-bar-chart me-2"></i>Votes by Election
            </div>
            <div class="card-body">
                <?php if (empty($chartData)): ?>
                    <p class="text-muted mb-0">No voting data available yet.</p>
                <?php else: ?>
                    <div class="mb-3">
                        <?php
                        $maxVotes = max(array_column($chartData, 'votes'));
                        $maxVotes = $maxVotes > 0 ? $maxVotes : 1;
                        ?>
                        <?php foreach ($chartData as $item): ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <small><?php echo e($item['title']); ?></small>
                                    <small class="text-muted"><?php echo $item['votes']; ?> votes</small>
                                </div>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar" role="progressbar" 
                                         style="width: <?php echo ($item['votes'] / $maxVotes) * 100; ?>%">
                                        <?php echo $item['votes']; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>admin/results.php" class="btn btn-sm btn-outline-primary mt-2">
                    <i class="bi bi-bar-chart-steps me-1"></i>View Detailed Results
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Elections -->
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-calendar-event me-2"></i>Recent Elections
            </div>
            <div class="card-body">
                <?php if (empty($recentElections)): ?>
                    <p class="text-muted mb-0">No elections created yet.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recentElections as $election): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo e($election['title']); ?></strong><br>
                                        <small class="text-muted"><?php echo formatDate($election['start_date']); ?></small>
                                    </div>
                                    <?php echo statusBadge($election['status']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>admin/elections.php" class="btn btn-sm btn-outline-primary mt-2">
                    <i class="bi bi-list-ul me-1"></i>Manage Elections
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Voters -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-people me-2"></i>Recent Voters
            </div>
            <div class="card-body">
                <?php if (empty($recentVoters)): ?>
                    <p class="text-muted mb-0">No voters registered yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th>Registered</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentVoters as $voter): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo e($voter['name']); ?></strong>
                                        </td>
                                        <td><?php echo e($voter['email']); ?></td>
                                        <td><?php echo e($voter['phone']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $voter['status'] === 'active' ? 'success' : 'danger'; ?>">
                                                <?php echo e(ucfirst($voter['status'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatDate($voter['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>admin/voters.php" class="btn btn-sm btn-outline-primary mt-2">
                    <i class="bi bi-people me-1"></i>Manage Voters
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>