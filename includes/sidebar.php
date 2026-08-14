<?php
/**
 * Dashboard Sidebar - used in admin and voter dashboards
 * 
 * Expects $sidebarRole to be set to 'admin' or 'voter' before including.
 */
if (!isset($sidebarRole)) {
    $sidebarRole = 'admin';
}
?>
<div class="col-lg-3 col-md-4 mb-4">
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="list-group list-group-flush">
                <?php if ($sidebarRole === 'admin'): ?>
                    <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/voters.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'voters.php' ? 'active' : ''; ?>">
                        <i class="bi bi-people me-2"></i>Voters
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/elections.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'elections.php' ? 'active' : ''; ?>">
                        <i class="bi bi-calendar-event me-2"></i>Elections
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/candidates.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'candidates.php' ? 'active' : ''; ?>">
                        <i class="bi bi-person-badge me-2"></i>Candidates
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/results.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'results.php' ? 'active' : ''; ?>">
                        <i class="bi bi-bar-chart me-2"></i>Results
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/settings.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>">
                        <i class="bi bi-gear me-2"></i>Settings
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/logout.php" class="list-group-item list-group-item-action text-danger">
                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                    </a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>voter/dashboard.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                    </a>
                    <a href="<?php echo BASE_URL; ?>voter/profile.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : ''; ?>">
                        <i class="bi bi-person me-2"></i>My Profile
                    </a>
                    <a href="<?php echo BASE_URL; ?>voter/elections.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'elections.php' ? 'active' : ''; ?>">
                        <i class="bi bi-calendar-event me-2"></i>Elections
                    </a>
                    <a href="<?php echo BASE_URL; ?>voter/results.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'results.php' ? 'active' : ''; ?>">
                        <i class="bi bi-bar-chart me-2"></i>Results
                    </a>
                    <a href="<?php echo BASE_URL; ?>voter/logout.php" class="list-group-item list-group-item-action text-danger">
                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>