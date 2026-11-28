<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$adminLinks = [
    'dashboard.php'     => ['Dashboard',     'fa-gauge'],
    'medicines.php'     => ['Medicines',     'fa-pills'],
    'categories.php'    => ['Categories',    'fa-layer-group'],
    'orders.php'        => ['Orders',        'fa-box'],
    'prescriptions.php' => ['Prescriptions', 'fa-file-prescription'],
    'customers.php'     => ['Customers',     'fa-users'],
];

// Pages that belong under a menu item
$activeMap = ['medicine_form.php' => 'medicines.php'];
$activePage = $activeMap[$currentPage] ?? $currentPage;

// Pending prescription count for the sidebar badge
$rxBadge = 0;
if (isset($conn)) {
    $r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM orders WHERE prescription_status = 'pending'");
    if ($r) {
        $rxBadge = (int)mysqli_fetch_assoc($r)['c'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' | ' : ''; ?>Admin | Ghouri Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="/ghouri_pharmacy/assets/css/style.css?v=8" rel="stylesheet">
</head>
<body class="admin-body">

<aside class="admin-sidebar" id="adminSidebar">
    <a href="dashboard.php" class="sidebar-brand">
        <span class="sidebar-brand-icon"><i class="fa-solid fa-leaf"></i></span>
        <span class="lh-sm">Ghouri Pharmacy<small>Admin Panel</small></span>
    </a>

    <nav class="sidebar-nav">
        <?php foreach ($adminLinks as $file => $info): ?>
            <a class="sidebar-link <?php echo $activePage === $file ? 'active' : ''; ?>" href="<?php echo $file; ?>">
                <i class="fa-solid <?php echo $info[1]; ?>"></i>
                <span><?php echo $info[0]; ?></span>
                <?php if ($file === 'prescriptions.php' && $rxBadge > 0): ?>
                    <span class="badge rounded-pill bg-warning text-dark ms-auto"><?php echo $rxBadge; ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <a class="sidebar-link" href="/ghouri_pharmacy/index.php" target="_blank">
            <i class="fa-solid fa-store"></i><span>View Store</span>
        </a>
        <div class="sidebar-user">
            <i class="fa-solid fa-user-shield me-2"></i><?php echo htmlspecialchars($_SESSION['admin_username']); ?>
        </div>
        <a href="logout.php" class="btn btn-outline-light btn-sm w-100 rounded-pill">Logout</a>
    </div>
</aside>
<div class="admin-overlay" id="adminOverlay"></div>

<div class="admin-main">
    <header class="admin-topbar d-lg-none">
        <button type="button" id="sidebarToggle" class="btn btn-link text-white fs-4 p-0" aria-label="Open menu">
            <i class="fa-solid fa-bars"></i>
        </button>
        <span class="fw-semibold">Ghouri Admin</span>
    </header>

    <div class="admin-content">