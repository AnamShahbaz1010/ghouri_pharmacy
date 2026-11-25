<?php
require_once 'includes/auth.php';
require_once '../config/db.php';

$pageTitle = 'Dashboard';
include 'includes/admin_header.php';
?>

<h2 class="mb-3">Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></h2>
<p class="text-muted">Stock alerts and the sales report will appear here on Day 7.</p>

<?php include 'includes/admin_footer.php'; ?>