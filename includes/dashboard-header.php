<?php
/**
 * Dashboard Header - includes head, navbar, and opens a row with sidebar
 * 
 * Usage:
 *   $pageTitle = 'X';
 *   $sidebarRole = 'voter'; // or 'admin'
 *   require_once __DIR__ . '/../includes/dashboard-header.php';
 */
require_once __DIR__ . '/functions.php';
startSecureSession();
// Sidebar role must be set before including this file
if (!isset($sidebarRole)) {
    $sidebarRole = 'voter';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? e($pageTitle) . ' | ' : ''; ?>Online Voting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php require_once __DIR__ . '/navbar.php'; ?>
<main class="container py-4">
    <div class="row">
        <?php require_once __DIR__ . '/sidebar.php'; ?>
        <div class="col-lg-9 col-md-8">
            <?php displayFlash(); ?>