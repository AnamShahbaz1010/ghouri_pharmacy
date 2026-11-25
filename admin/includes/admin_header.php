<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$adminLinks = [
    'dashboard.php'     => 'Dashboard',
    'medicines.php'     => 'Medicines',
    'categories.php'    => 'Categories',
    'orders.php'        => 'Orders',
    'prescriptions.php' => 'Prescriptions',
    'customers.php'     => 'Customers',
];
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
    <link href="/ghouri_pharmacy/assets/css/style.css?v=3" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: var(--dark-green);">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            <i class="fa-solid fa-leaf me-2"></i>Ghouri Admin
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto">
                <?php foreach ($adminLinks as $file => $label): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === $file ? 'active fw-bold' : ''; ?>"
                           href="<?php echo $file; ?>"><?php echo $label; ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <span class="navbar-text me-3">
                <i class="fa-solid fa-user-shield me-1"></i><?php echo htmlspecialchars($_SESSION['admin_username']); ?>
            </span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 py-4">