<?php
require_once 'config/db.php';
session_start();

$categories = mysqli_query($conn, "SELECT id, name FROM categories ORDER BY name");

$latest = mysqli_query($conn,
    "SELECT id, name, price, stock_quantity, requires_prescription, image
     FROM medicines
     WHERE stock_quantity > 0
     ORDER BY created_at DESC, id DESC
     LIMIT 4");

$pageTitle = 'Home';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<!-- Hero -->
<section class="hero">
    <i class="fa-solid fa-leaf leaf leaf-1"></i>
    <i class="fa-solid fa-leaf leaf leaf-2"></i>
    <i class="fa-solid fa-leaf leaf leaf-3"></i>

    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <span class="hero-badge"><i class="fa-solid fa-shield-heart me-2"></i>Trusted Online Pharmacy</span>
                <h1 class="display-5 fw-bold mt-3">Your Health, <br><span>Delivered to Your Door</span></h1>
                <p class="hero-sub">Order genuine medicines and healthcare products online, with prescription support.</p>

                <form action="medicines.php" method="GET" class="hero-search mb-4">
                    <input type="text" name="q" class="form-control" placeholder="Search medicines by name...">
                    <button type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>

                <a href="medicines.php" class="btn btn-green rounded-pill px-4 me-2">Shop Medicines</a>
                <?php if (!isset($_SESSION['customer_id'])): ?>
                    <a href="register.php" class="btn btn-outline-green rounded-pill px-4">Join Now</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Features -->
<div class="container feature-row">
    <div class="row g-3">
        <div class="col-md-4">
            <div class="feature-card">
                <div class="feature-icon"><i class="fa-solid fa-shield-heart"></i></div>
                <div>
                    <h6>Genuine Medicines</h6>
                    <p>Quality products you can trust.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-card">
                <div class="feature-icon"><i class="fa-solid fa-file-prescription"></i></div>
                <div>
                    <h6>Prescription Support</h6>
                    <p>Upload at checkout, we review it.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-card">
                <div class="feature-icon"><i class="fa-solid fa-truck-fast"></i></div>
                <div>
                    <h6>Home Delivery</h6>
                    <p>Fast delivery to your door.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Categories -->
<div class="container mt-5">
    <h4 class="section-title">Shop by Category</h4>
    <div class="d-flex flex-wrap gap-2">
        <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
            <a href="medicines.php?category=<?php echo $cat['id']; ?>" class="btn btn-outline-green rounded-pill px-4">
                <?php echo htmlspecialchars($cat['name']); ?>
            </a>
        <?php endwhile; ?>
    </div>
</div>

<!-- Latest medicines -->
<div class="container mt-5 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="section-title mb-0">Latest Medicines</h4>
        <a href="medicines.php" class="fw-semibold text-decoration-none">View all &rarr;</a>
    </div>

    <div class="row">
        <?php if (mysqli_num_rows($latest) === 0): ?>
            <div class="col-12"><div class="alert alert-info">No medicines available yet.</div></div>
        <?php endif; ?>

        <?php while ($med = mysqli_fetch_assoc($latest)): ?>
            <div class="col-6 col-md-4 col-lg-3 mb-4">
                <div class="card med-card h-100 shadow-sm border-0">
                    <?php if (!empty($med['image'])): ?>
                        <img src="/ghouri_pharmacy/uploads/medicines/<?php echo htmlspecialchars($med['image']); ?>"
                             class="card-img-top med-img" alt="<?php echo htmlspecialchars($med['name']); ?>">
                    <?php else: ?>
                        <div class="bg-light-green text-center py-5">
                            <i class="fa-solid fa-pills fa-3x" style="color: var(--primary-green);"></i>
                        </div>
                    <?php endif; ?>

                    <div class="card-body">
                        <h6 class="card-title"><?php echo htmlspecialchars($med['name']); ?></h6>
                        <p class="fw-bold mb-2" style="color: var(--primary-green);">
                            Rs. <?php echo number_format($med['price'], 2); ?>
                        </p>
                        <?php if ($med['requires_prescription']): ?>
                            <span class="badge bg-warning text-dark">Rx Required</span>
                        <?php endif; ?>
                    </div>

                    <div class="card-footer bg-white border-0">
                        <a href="medicine_detail.php?id=<?php echo $med['id']; ?>"
                           class="btn btn-outline-green btn-sm w-100 mb-2">View Details</a>
                        <a href="add_to_cart.php?id=<?php echo $med['id']; ?>&qty=1"
                           class="btn btn-green btn-sm w-100">Add to Cart</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>