<?php
/**
 * Vote Casting Page - Voter selects a candidate
 */
requireVoter();
$pageTitle = 'Cast Your Vote';
$sidebarRole = 'voter';
require_once __DIR__ . '/../includes/dashboard-header.php';

$voterId = $_SESSION['user_id'];

// Get election ID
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

// Determine actual status based on dates (not stored value)
$status = getElectionStatus($election['start_date'], $election['end_date']);

// Check if voting is allowed
if ($status === 'upcoming') {
    setFlash('warning', 'Voting has not started yet. It begins on ' . formatDate($election['start_date']) . '.');
    redirect(BASE_URL . 'voter/election-details.php?id=' . $electionId);
}

if ($status === 'completed') {
    setFlash('error', 'This election has ended. Voting is no longer available.');
    redirect(BASE_URL . 'voter/election-details.php?id=' . $electionId);
}

// Check if voter has already voted
if (hasVoted($electionId, $voterId)) {
    setFlash('warning', 'You have already voted in this election. Voting is only allowed once.');
    redirect(BASE_URL . 'voter/election-details.php?id=' . $electionId);
}

// Get candidates
$candidates = getCandidatesByElection($electionId);
if (empty($candidates)) {
    setFlash('warning', 'No candidates are available for this election yet.');
    redirect(BASE_URL . 'voter/election-details.php?id=' . $electionId);
}
?>

<h2 class="mb-4"><i class="bi bi-check2-square me-2"></i>Cast Your Vote</h2>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h5 class="mb-0"><?php echo e($election['title']); ?></h5>
        <p class="text-muted mb-0">
            <i class="bi bi-calendar me-1"></i>
            Voting window: <?php echo formatDate($election['start_date']); ?> - <?php echo formatDate($election['end_date']); ?>
        </p>
        <div class="mt-2">
            <span class="badge bg-danger"><i class="bi bi-shield-lock me-1"></i>Your vote is final and cannot be changed</span>
        </div>
    </div>
</div>

<div class="alert alert-info">
    <i class="bi bi-info-circle me-2"></i>
    Select exactly <strong>one candidate</strong> from the list below, then click the <strong>Vote</strong> button to confirm your choice.
</div>

<form method="POST" action="<?php echo BASE_URL; ?>voter/vote-confirmation.php" id="voteForm">
    <?php echo csrfField(); ?>
    <input type="hidden" name="election_id" value="<?php echo $electionId; ?>">

    <div class="row g-4">
        <?php foreach ($candidates as $candidate): ?>
            <div class="col-md-6 col-lg-4">
                <label class="candidate-card card shadow-sm h-100 w-100 text-center p-0 mb-0" style="cursor: pointer;">
                    <input type="radio" name="candidate_id" value="<?php echo $candidate['id']; ?>" class="d-none" onchange="selectCandidate(this)" required>
                    <div class="card-body">
                        <img src="<?php echo candidatePhoto($candidate['photo']); ?>" alt="<?php echo e($candidate['name']); ?>" class="candidate-photo mb-3">
                        <h5 class="card-title mb-1"><?php echo e($candidate['name']); ?></h5>
                        <p class="text-muted mb-2">
                            <span class="badge bg-secondary"><?php echo e($candidate['party']); ?></span>
                            <?php if ($candidate['symbol']): ?>
                                <span class="badge bg-light text-dark"><i class="bi bi-bullseye me-1"></i><?php echo e($candidate['symbol']); ?></span>
                            <?php endif; ?>
                        </p>
                        <p class="card-text small text-muted"><?php echo e($candidate['description'] ?? ''); ?></p>
                        <span class="btn btn-outline-success btn-sm mt-2 selection-indicator">
                            <i class="bi bi-check-circle me-1"></i>Select
                        </span>
                    </div>
                </label>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="text-center mt-4">
        <a href="<?php echo BASE_URL; ?>voter/election-details.php?id=<?php echo $electionId; ?>" class="btn btn-outline-secondary btn-lg me-2">
            <i class="bi bi-arrow-left me-2"></i>Back
        </a>
        <button type="submit" class="btn btn-success btn-lg">
            <i class="bi bi-check2-square me-2"></i>Proceed to Confirm Vote
        </button>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>