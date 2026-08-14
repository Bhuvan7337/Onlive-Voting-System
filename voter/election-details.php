<?php
/**
 * Voter Election Details Page
 */
requireVoter();
$pageTitle = 'Election Details';
$sidebarRole = 'voter';
require_once __DIR__ . '/../includes/dashboard-header.php';

$voterId = $_SESSION['user_id'];

// Get election ID from query string
$electionId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($electionId <= 0) {
    setFlash('error', 'Invalid election.');
    redirect(BASE_URL . 'voter/elections.php');
}

$pdo = getDB();

// Get election
$election = getElectionById($electionId);
if (!$election) {
    setFlash('error', 'Election not found.');
    redirect(BASE_URL . 'voter/elections.php');
}

// Get candidates
$candidates = getCandidatesByElection($electionId);

// Check voter status
$hasVoted = hasVoted($electionId, $voterId);
$status = getElectionStatus($election['start_date'], $election['end_date']);
$totalVotes = getTotalVotes($electionId);

// Results published?
$resultsPublished = (bool)$election['results_published'];
$winner = $resultsPublished ? getElectionWinner($electionId) : null;
?>

<h2 class="mb-4"><i class="bi bi-calendar-event me-2"></i><?php echo e($election['title']); ?></h2>

<!-- Election info card -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-8">
                <h5 class="mb-3"><?php echo e($election['title']); ?></h5>
                <p class="text-muted"><?php echo e($election['description'] ?? 'No description provided.'); ?></p>
                <div class="d-flex flex-wrap gap-4">
                    <div class="text-muted small">
                        <i class="bi bi-calendar me-1"></i>
                        Starts: <?php echo formatDate($election['start_date']); ?>
                    </div>
                    <div class="text-muted small">
                        <i class="bi bi-calendar-x me-1"></i>
                        Ends: <?php echo formatDate($election['end_date']); ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex flex-column gap-2">
                    <div>
                        <strong>Status:</strong> <?php echo statusBadge($status); ?>
                    </div>
                    <div>
                        <strong>Total Votes:</strong>
                        <span class="badge bg-info text-dark"><?php echo $totalVotes; ?></span>
                    </div>
                    <?php if ($hasVoted): ?>
                        <span class="badge bg-success p-2">
                            <i class="bi bi-check-circle me-1"></i>You have voted in this election
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Voting status alerts -->
<?php if ($status === 'upcoming'): ?>
    <div class="alert alert-warning">
        <i class="bi bi-alarm me-2"></i>Voting has not started yet. It will begin on <?php echo formatDate($election['start_date']); ?>.
    </div>
<?php elseif ($status === 'completed'): ?>
    <div class="alert alert-secondary">
        <i class="bi bi-calendar-x me-2"></i>This election has ended.
    </div>
<?php elseif ($hasVoted): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle me-2"></i>You have already cast your vote in this election. Thank you for participating!
        <?php
        $choice = getVoterChoice($electionId, $voterId);
        if ($choice):
        ?>
        <div class="mt-2">
            <strong>You voted for:</strong> <?php echo e($choice['name']); ?> (<?php echo e($choice['party']); ?>)
        </div>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>You are eligible to vote in this election. Review the candidates below and click "Vote" to cast your vote.
    </div>
<?php endif; ?>

<!-- Candidates Section -->
<h4 class="mb-3"><i class="bi bi-person-badge me-2"></i>Candidates</h4>

<?php if (empty($candidates)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>No candidates have been assigned to this election yet.
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($candidates as $candidate): 
            $candidateVotes = getCandidateVotes($candidate['id']);
            $percentage = $totalVotes > 0 ? round(($candidateVotes / $totalVotes) * 100, 1) : 0;
            $isWinner = $resultsPublished && $winner && $winner['id'] == $candidate['id'];
        ?>
        <div class="col-md-6 col-lg-4">
            <div class="card candidate-card shadow-sm h-100 <?php echo $isWinner ? 'selected' : ''; ?>">
                <?php if ($isWinner): ?>
                    <div class="winner-badge"><i class="bi bi-trophy me-1"></i>Winner</div>
                <?php endif; ?>
                <div class="card-body text-center">
                    <img src="<?php echo candidatePhoto($candidate['photo']); ?>" alt="<?php echo e($candidate['name']); ?>" class="candidate-photo mb-3">
                    <h5 class="card-title mb-1"><?php echo e($candidate['name']); ?></h5>
                    <p class="text-muted mb-2">
                        <span class="badge bg-secondary"><?php echo e($candidate['party']); ?></span>
                        <?php if ($candidate['symbol']): ?>
                            <span class="badge bg-light text-dark"><i class="bi bi-bullseye me-1"></i><?php echo e($candidate['symbol']); ?></span>
                        <?php endif; ?>
                    </p>
                    <p class="card-text small text-muted"><?php echo e($candidate['description'] ?? ''); ?></p>

                    <?php if ($resultsPublished): ?>
                        <div class="mt-2">
                            <div class="progress vote-progress">
                                <div class="progress-bar" role="progressbar" style="width: <?php echo $percentage; ?>%">
                                    <?php echo $percentage; ?>%
                                </div>
                            </div>
                            <small class="text-muted"><?php echo $candidateVotes; ?> votes</small>
                        </div>
                    <?php endif; ?>

                    <?php if ($status === 'active' && !$hasVoted): ?>
                        <a href="<?php echo BASE_URL; ?>voter/vote.php?id=<?php echo $electionId; ?>" class="btn btn-success btn-sm mt-3">
                            <i class="bi bi-check2-square me-1"></i>Vote for <?php echo e($candidate['name']); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Winner display if published -->
<?php if ($resultsPublished && $winner): ?>
    <div class="card mt-4 shadow-sm border-success">
        <div class="card-body text-center p-4">
            <i class="bi bi-trophy display-4 text-warning d-block mb-2"></i>
            <h4 class="mb-1">Winner: <?php echo e($winner['name']); ?></h4>
            <p class="text-muted mb-0">
                <?php echo e($winner['party']); ?> with <?php echo $winner['votes']; ?> votes
            </p>
            <a href="<?php echo BASE_URL; ?>voter/results.php?id=<?php echo $electionId; ?>" class="btn btn-primary mt-3">
                <i class="bi bi-bar-chart me-2"></i>View Full Results
            </a>
        </div>
    </div>
<?php elseif ($resultsPublished): ?>
    <div class="card mt-4 shadow-sm">
        <div class="card-body text-center p-4">
            <h4 class="mb-1">Results Published</h4>
            <a href="<?php echo BASE_URL; ?>voter/results.php?id=<?php echo $electionId; ?>" class="btn btn-primary mt-3">
                <i class="bi bi-bar-chart me-2"></i>View Full Results
            </a>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>