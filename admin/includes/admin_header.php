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
    <link href="/ghouri_pharmacy/assets/css/style.css?v=6" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-xl navbar-dark admin-nav">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold me-4" href="dashboard.php">
            <i class="fa-solid fa-leaf me-2"></i>Ghouri Admin
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto gap-xl-1 py-2 py-xl-0">
                <?php foreach ($adminLinks as $file => $info): ?>
                    <li class="nav-item">
                        <a class="nav-link admin-link <?php echo $activePage === $file ? 'active' : ''; ?>"
                           href="<?php echo $file; ?>">
                            <i class="fa-solid <?php echo $info[1]; ?> me-2"></i><?php echo $info[0]; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex align-items-center gap-3 pb-2 pb-xl-0">
                <span class="text-white-50 small">
                    <i class="fa-solid fa-user-shield me-1"></i><?php echo htmlspecialchars($_SESSION['admin_username']); ?>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill px-3">Logout</a>
            </div>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 py-4">