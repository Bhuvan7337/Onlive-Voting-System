<?php
/**
 * Admin - Results Page
 * Shows live vote counts, results, percentages, winner, and CSV export
 */
requireAdmin();
$pageTitle = 'Results';
$sidebarRole = 'admin';
require_once __DIR__ . '/../includes/dashboard-header.php';

$pdo = getDB();

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $electionId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    // Get election details
    $election = $electionId > 0 ? getElectionById($electionId) : null;
    if (!$election) {
        setFlash('error', 'Invalid election for export.');
        redirect(BASE_URL . 'admin/results.php');
    }

    // Get results
    $candidates = getCandidatesByElection($electionId);
    $totalVotes = getTotalVotes($electionId);

    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="results_' . $electionId . '_' . date('Ymd') . '.csv"');

    // Open output stream
    $output = fopen('php://output', 'w');

    // CSV headers
    fputcsv($output, ['Election: ' . $election['title']]);
    fputcsv($output, ['', '', '', '']);
    fputcsv($output, ['Rank', 'Candidate', 'Party', 'Votes', 'Percentage']);

    // Calculate results and sort
    $results = [];
    foreach ($candidates as $candidate) {
        $votes = getCandidateVotes($candidate['id']);
        $percentage = $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 1) : 0;
        $results[] = ['candidate' => $candidate, 'votes' => $votes, 'percentage' => $percentage];
    }
    usort($results, function($a, $b) { return $b['votes'] - $a['votes']; });

    // Output results
    foreach ($results as $index => $result) {
        fputcsv($output, [
            $index + 1,
            $result['candidate']['name'],
            $result['candidate']['party'],
            $result['votes'],
            $result['percentage'] . '%'
        ]);
    }
    fputcsv($output, ['', '', '', '', '']);
    fputcsv($output, ['Total Votes', $totalVotes]);
    exit;
}

// Get election filter
$electionId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get all elections
$elections = $pdo->query('SELECT * FROM elections ORDER BY start_date DESC')->fetchAll();

// If no election selected, use the first one
if ($electionId <= 0 && !empty($elections)) {
    $electionId = $elections[0]['id'];
}

// Get selected election
$election = null;
foreach ($elections as $e) {
    if ($e['id'] == $electionId) {
        $election = $e;
        break;
    }
}
?>

<h2 class="mb-4"><i class="bi bi-bar-chart me-2"></i>Results Management</h2>

<!-- Election selector -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row align-items-center g-3">
            <div class="col-md-6">
                <select name="id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($elections as $e): ?>
                        <option value="<?php echo $e['id']; ?>" <?php echo $e['id'] == $electionId ? 'selected' : ''; ?>>
                            <?php echo e($e['title']); ?> (<?php echo e(ucfirst(getElectionStatus($e['start_date'], $e['end_date']))); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-filter me-2"></i>View Results
                </button>
            </div>
            <div class="col-md-3">
                <?php if ($election): ?>
                    <a href="?export=csv&id=<?php echo $electionId; ?>" class="btn btn-success w-100">
                        <i class="bi bi-download me-2"></i>Export CSV
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if (!$election): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>No elections available.
    </div>
<?php else: ?>
    <?php
    // Calculate results
    $candidates = getCandidatesByElection($election['id']);
    $totalVotes = getTotalVotes($election['id']);
    $winner = $totalVotes > 0 ? getElectionWinner($election['id']) : null;
    $status = getElectionStatus($election['start_date'], $election['end_date']);
    $resultsPublished = (bool)$election['results_published'];

    // Calculate results array
    $results = [];
    foreach ($candidates as $candidate) {
        $votes = getCandidateVotes($candidate['id']);
        $percentage = $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 1) : 0;
        $results[] = [
            'candidate' => $candidate,
            'votes' => $votes,
            'percentage' => $percentage,
        ];
    }
    usort($results, function($a, $b) { return $b['votes'] - $a['votes']; });
    ?>

    <!-- Summary -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card stat-card shadow-sm">
                <div class="card-body">
                    <h3 class="mb-0"><?php echo $totalVotes; ?></h3>
                    <span class="text-muted">Total Votes</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card shadow-sm" style="border-left-color: var(--success);">
                <div class="card-body">
                    <h3 class="mb-0"><?php echo $status; ?></h3>
                    <span class="text-muted">Status</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card shadow-sm" style="border-left-color: var(--accent);">
                <div class="card-body">
                    <h3 class="mb-0"><?php echo count($candidates); ?></h3>
                    <span class="text-muted">Candidates</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card shadow-sm" style="border-left-color: #f39c12;">
                <div class="card-body">
                    <small class="text-muted d-block">Results</small>
                    <?php if ($resultsPublished): ?>
                        <h4 class="mb-0 text-success"><i class="bi bi-eye me-1"></i>Published</h4>
                    <?php else: ?>
                        <h4 class="mb-0 text-secondary"><i class="bi bi-eye-slash me-1"></i>Hidden</h4>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Publish/Hide actions -->
    <div class="mb-4">
        <?php if (!$resultsPublished): ?>
            <a href="<?php echo BASE_URL; ?>admin/elections.php?action=publish&id=<?php echo $electionId; ?>&csrf_token=<?php echo generateCSRFToken(); ?>" 
               class="btn btn-success"
               data-confirm="Publish results for this election? Voters will be able to see them.">
                <i class="bi bi-eye me-2"></i>Publish Results
            </a>
        <?php else: ?>
            <a href="<?php echo BASE_URL; ?>admin/elections.php?action=hide&id=<?php echo $electionId; ?>&csrf_token=<?php echo generateCSRFToken(); ?>" 
               class="btn btn-warning"
               data-confirm="Hide results for this election?">
                <i class="bi bi-eye-slash me-2"></i>Hide Results
            </a>
        <?php endif; ?>
    </div>

    <!-- Winner banner -->
    <?php if ($winner): ?>
        <div class="card shadow-sm mb-4 border-success">
            <div class="card-body text-center">
                <i class="bi bi-trophy display-4 text-warning d-block mb-2"></i>
                <h4 class="mb-1">
                    Winner: <?php echo e($winner['name']); ?>
                    (<?php echo e($winner['party']); ?>)
                </h4>
                <p class="text-muted mb-0">
                    <?php echo $winner['votes']; ?> votes
                    (<?php echo $totalVotes > 0 ? round(($winner['votes'] / $totalVotes) * 100, 1) : 0; ?>%)
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Results table -->
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <i class="bi bi-trophy me-2"></i>Results - <?php echo e($election['title']); ?>
        </div>
        <div class="card-body">
            <?php if (empty($results)): ?>
                <p class="text-muted mb-0">No candidates in this election.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Candidate</th>
                                <th>Party</th>
                                <th>Votes</th>
                                <th class="w-50">Percentage</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $index => $result): 
                                $isWinner = $winner && $result['candidate']['id'] == $winner['id'];
                            ?>
                            <tr class="<?php echo $isWinner ? 'table-success' : ''; ?>">
                                <td>
                                    <?php echo $index + 1; ?>
                                    <?php if ($isWinner): ?>
                                        <i class="bi bi-trophy-fill text-warning ms-1"></i>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo candidatePhoto($result['candidate']['photo']); ?>" 
                                             alt="<?php echo e($result['candidate']['name']); ?>" 
                                             style="width: 40px; height: 40px; object-fit: cover; border-radius: 50%; margin-right: 10px;">
                                        <div>
                                            <strong><?php echo e($result['candidate']['name']); ?></strong>
                                            <?php if ($result['candidate']['symbol']): ?>
                                                <small class="text-muted d-block">Symbol: <?php echo e($result['candidate']['symbol']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo e($result['candidate']['party']); ?></td>
                                <td><strong><?php echo $result['votes']; ?></strong></td>
                                <td>
                                    <div class="progress">
                                        <div class="progress-bar <?php echo $isWinner ? 'bg-success' : ''; ?>" 
                                             role="progressbar" 
                                             style="width: <?php echo $result['percentage']; ?>%">
                                            <?php echo $result['percentage']; ?>%
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($isWinner): ?>
                                        <span class="badge bg-success"><i class="bi bi-trophy me-1"></i>Winner</span>
                                    <?php elseif ($index + 1 == 2): ?>
                                        <span class="badge bg-info text-dark">Runner Up</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>