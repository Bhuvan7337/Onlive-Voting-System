<?php
/**
 * Voter Elections List Page
 */
requireVoter();
$pageTitle = 'Elections';
$sidebarRole = 'voter';
require_once __DIR__ . '/../includes/dashboard-header.php';

$voterId = $_SESSION['user_id'];
$pdo = getDB();

// Get filter from query string
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

$whereClause = '';
$params = [];

if ($filter !== 'all') {
    $whereClause = 'WHERE e.status = ?';
    $params[] = $filter;
}

// Get all elections with vote counts
$query = "SELECT e.*, 
                 (SELECT COUNT(*) FROM votes v WHERE v.election_id = e.id) as total_votes
          FROM elections e
          $whereClause
          ORDER BY e.start_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$elections = $stmt->fetchAll();
?>

<h2 class="mb-4"><i class="bi bi-calendar-event me-2"></i>Elections</h2>

<!-- Filter buttons -->
<div class="btn-group mb-4">
    <a href="?filter=all" class="btn btn-sm btn-outline-primary <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
    <a href="?filter=active" class="btn btn-sm btn-outline-primary <?php echo $filter === 'active' ? 'active' : ''; ?>">Active</a>
    <a href="?filter=upcoming" class="btn btn-sm btn-outline-primary <?php echo $filter === 'upcoming' ? 'active' : ''; ?>">Upcoming</a>
    <a href="?filter=completed" class="btn btn-sm btn-outline-primary <?php echo $filter === 'completed' ? 'active' : ''; ?>">Completed</a>
</div>

<?php if (empty($elections)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>No elections found in this category.
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped table-hover shadow-sm">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Election</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                    <th>Total Votes</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($elections as $index => $election): 
                    $hasVoted = hasVoted($election['id'], $voterId);
                    $status = getElectionStatus($election['start_date'], $election['end_date']);
                ?>
                <tr>
                    <td><?php echo $index + 1; ?></td>
                    <td>
                        <strong><?php echo e($election['title']); ?></strong><br>
                        <small class="text-muted"><?php echo e(substr($election['description'] ?? '', 0, 50)); ?></small>
                    </td>
                    <td><?php echo formatDate($election['start_date']); ?></td>
                    <td><?php echo formatDate($election['end_date']); ?></td>
                    <td><?php echo statusBadge($status); ?></td>
                    <td><span class="badge bg-info text-dark"><?php echo $election['total_votes']; ?></span></td>
                    <td>
                        <a href="<?php echo BASE_URL; ?>voter/election-details.php?id=<?php echo $election['id']; ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye me-1"></i>View
                        </a>
                        <?php if ($status === 'active' && !$hasVoted): ?>
                            <a href="<?php echo BASE_URL; ?>voter/vote.php?id=<?php echo $election['id']; ?>" class="btn btn-sm btn-success">
                                <i class="bi bi-check2-square me-1"></i>Vote
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>