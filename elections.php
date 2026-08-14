<?php
/**
 * Public Elections Listing Page
 */
$pageTitle = 'Elections';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();

// Get filter from query string
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

$whereClause = '';
$params = [];

if ($filter !== 'all') {
    $whereClause = 'WHERE status = ?';
    $params[] = $filter;
}

$stmt = $pdo->prepare("SELECT * FROM elections $whereClause ORDER BY start_date DESC");
$stmt->execute($params);
$elections = $stmt->fetchAll();

// Count votes per election
$voteCounts = [];
foreach ($elections as $election) {
    $voteCounts[$election['id']] = getTotalVotes($election['id']);
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-calendar-event me-2"></i>All Elections</h2>
    <div class="btn-group">
        <a href="?filter=all" class="btn btn-sm btn-outline-primary <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
        <a href="?filter=active" class="btn btn-sm btn-outline-primary <?php echo $filter === 'active' ? 'active' : ''; ?>">Active</a>
        <a href="?filter=upcoming" class="btn btn-sm btn-outline-primary <?php echo $filter === 'upcoming' ? 'active' : ''; ?>">Upcoming</a>
        <a href="?filter=completed" class="btn btn-sm btn-outline-primary <?php echo $filter === 'completed' ? 'active' : ''; ?>">Completed</a>
    </div>
</div>

<?php if (empty($elections)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>No elections found in this category.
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
                        <p class="card-text text-muted small flex-grow-1">
                            <?php echo e(substr($election['description'] ?? 'No description provided.', 0, 130)); ?>
                            <?php if (strlen($election['description'] ?? '') > 130): ?>...<?php endif; ?>
                        </p>
                        <div class="small text-muted mb-2">
                            <i class="bi bi-calendar me-1"></i>
                            <?php echo formatDate($election['start_date']); ?>
                        </div>
                        <div class="small text-muted mb-3">
                            <i class="bi bi-calendar-x me-1"></i>
                            <?php echo formatDate($election['end_date']); ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="badge bg-info text-dark">
                                <i class="bi bi-bar-chart me-1"></i><?php echo $voteCounts[$election['id']]; ?> votes
                            </span>
                            <?php if (isLoggedIn() && isVoter()): ?>
                                <a href="<?php echo BASE_URL; ?>voter/election-details.php?id=<?php echo $election['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="bi bi-eye me-1"></i>View Details
                                </a>
                            <?php else: ?>
                                <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-box-arrow-in-right me-1"></i>Login to View
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>