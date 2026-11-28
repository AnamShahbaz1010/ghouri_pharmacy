<?php
$cartCount = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
$currentPage = basename($_SERVER['PHP_SELF']);

// Pages that belong under a menu item
$activeMap = [
    'medicine_detail.php' => 'medicines.php',
    'order_detail.php'    => 'my_orders.php',
    'order_success.php'   => 'my_orders.php',
    'checkout.php'        => 'cart.php',
];
$activePage = $activeMap[$currentPage] ?? $currentPage;

$storeLinks = [
    'index.php'     => ['Home',      'fa-house'],
    'medicines.php' => ['Medicines', 'fa-pills'],
];
if (isset($_SESSION['customer_id'])) {
    $storeLinks['my_orders.php'] = ['My Orders', 'fa-box'];
    $storeLinks['profile.php']   = ['Profile',   'fa-user'];
}
?>

<div class="top-bar d-none d-md-block">
    <div class="container d-flex justify-content-between align-items-center">
        <span><i class="fa-solid fa-phone me-2"></i>+92 300 0000000</span>
        <span><i class="fa-solid fa-truck-fast me-2"></i>Fast home delivery on all orders</span>
        <span><i class="fa-regular fa-clock me-2"></i>Open daily 9 AM - 11 PM</span>
    </div>
</div>

<nav class="navbar navbar-expand-lg navbar-dark store-nav sticky-top">
    <div class="container">
        <a class="navbar-brand store-brand" href="/ghouri_pharmacy/index.php">
            <span class="store-brand-icon"><i class="fa-solid fa-leaf"></i></span>
            <span><strong>Ghouri</strong> Pharmacy</span>
        </a>

        <div class="d-flex align-items-center gap-3 ms-auto ms-lg-0 order-lg-3">
            <a href="/ghouri_pharmacy/cart.php" class="store-cart" aria-label="Cart">
                <i class="fa-solid fa-cart-shopping"></i>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-badge"><?php echo $cartCount; ?></span>
                <?php endif; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#storeMenu" aria-controls="storeMenu" aria-label="Open menu">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="offcanvas offcanvas-end store-offcanvas" tabindex="-1" id="storeMenu">
            <div class="offcanvas-header">
                <span class="fw-bold text-white"><i class="fa-solid fa-leaf me-2"></i>Menu</span>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body align-items-lg-center">
                <ul class="navbar-nav mx-lg-auto gap-lg-1">
                    <?php foreach ($storeLinks as $file => $info): ?>
                        <li class="nav-item">
                            <a class="nav-link store-link <?php echo $activePage === $file ? 'active' : ''; ?>"
                               href="/ghouri_pharmacy/<?php echo $file; ?>">
                                <i class="fa-solid <?php echo $info[1]; ?>"></i><?php echo $info[0]; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2 mt-3 mt-lg-0">
                    <?php if (isset($_SESSION['customer_id'])): ?>
                        <span class="store-greet">Hi, <?php echo htmlspecialchars($_SESSION['customer_name']); ?></span>
                        <a href="/ghouri_pharmacy/logout.php" class="btn btn-outline-light btn-sm rounded-pill px-3">Logout</a>
                    <?php else: ?>
                        <a href="/ghouri_pharmacy/login.php" class="btn btn-outline-light btn-sm rounded-pill px-3">Login</a>
                        <a href="/ghouri_pharmacy/register.php" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</nav>