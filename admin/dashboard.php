<?php
require_once 'includes/auth.php';
require_once '../config/db.php';

$lowStockThreshold = 10;   // alert when stock is below this number
$expiryDays = 30;          // alert when expiring within this many days

// ---------- Summary cards ----------
$totals = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS total_orders, COALESCE(SUM(total_amount), 0) AS total_revenue
     FROM orders
     WHERE prescription_status <> 'rejected'"));

$pendingOrders = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS c FROM orders WHERE status = 'pending' AND prescription_status IN ('not_required', 'approved')"))['c'];

$pendingRx = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS c FROM orders WHERE prescription_status = 'pending'"))['c'];

// ---------- Low stock ----------
$stmt = mysqli_prepare($conn,
    "SELECT id, name, stock_quantity FROM medicines WHERE stock_quantity < ? ORDER BY stock_quantity ASC, name");
mysqli_stmt_bind_param($stmt, "i", $lowStockThreshold);
mysqli_stmt_execute($stmt);
$lowStock = mysqli_stmt_get_result($stmt);

// ---------- Expiring soon (and already expired) ----------
$stmt = mysqli_prepare($conn,
    "SELECT id, name, expiry_date, stock_quantity, DATEDIFF(expiry_date, CURDATE()) AS days_left
     FROM medicines
     WHERE expiry_date <= CURDATE() + INTERVAL ? DAY
     ORDER BY expiry_date ASC");
mysqli_stmt_bind_param($stmt, "i", $expiryDays);
mysqli_stmt_execute($stmt);
$expiring = mysqli_stmt_get_result($stmt);

// ---------- Best sellers ----------
$bestSellers = mysqli_query($conn,
    "SELECT m.name, SUM(oi.quantity) AS total_sold, SUM(oi.quantity * oi.price_at_purchase) AS sales_value
     FROM order_items oi
     JOIN medicines m ON oi.medicine_id = m.id
     JOIN orders o ON oi.order_id = o.id
     WHERE o.prescription_status <> 'rejected'
     GROUP BY m.id, m.name
     ORDER BY total_sold DESC
     LIMIT 5");

$pageTitle = 'Dashboard';
include 'includes/admin_header.php';
?>

<h2 class="mb-1">Dashboard</h2>
<p class="text-muted mb-4">Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></p>

<!-- Summary cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Orders</div>
                <div class="fs-3 fw-bold" style="color: var(--dark-green);"><?php echo $totals['total_orders']; ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Revenue</div>
                <div class="fs-3 fw-bold" style="color: var(--dark-green);">Rs. <?php echo number_format($totals['total_revenue'], 2); ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Orders to Process</div>
                <div class="fs-3 fw-bold" style="color: var(--dark-green);"><?php echo $pendingOrders; ?></div>
                <a href="orders.php" class="btn btn-green btn-sm rounded-pill px-3 mt-2">View orders</a>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Prescriptions to Review</div>
                <div class="fs-3 fw-bold <?php echo $pendingRx > 0 ? 'text-warning' : ''; ?>"
                     <?php echo $pendingRx > 0 ? '' : 'style="color: var(--dark-green);"'; ?>><?php echo $pendingRx; ?></div>
                <a href="prescriptions.php" class="btn btn-green btn-sm rounded-pill px-3 mt-2">Review now</a>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Low stock -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3">
                <h5 class="mb-0">
                    <i class="fa-solid fa-triangle-exclamation text-warning me-2"></i>Low Stock
                    <small class="text-muted fs-6">(below <?php echo $lowStockThreshold; ?>)</small>
                </h5>
            </div>
            <div class="card-body table-responsive">
                <?php if (mysqli_num_rows($lowStock) === 0): ?>
                    <div class="alert alert-success mb-0">All medicines are well stocked.</div>
                <?php else: ?>
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Medicine</th><th>Stock</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php while ($m = mysqli_fetch_assoc($lowStock)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($m['name']); ?></td>
                                    <td>
                                        <?php if ($m['stock_quantity'] <= 0): ?>
                                            <span class="badge bg-danger">Out of stock</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark"><?php echo $m['stock_quantity']; ?> left</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="medicine_form.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-green">Restock</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Expiry alert -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3">
                <h5 class="mb-0">
                    <i class="fa-regular fa-calendar-xmark text-danger me-2"></i>Expiry Alert
                    <small class="text-muted fs-6">(within <?php echo $expiryDays; ?> days)</small>
                </h5>
            </div>
            <div class="card-body table-responsive">
                <?php if (mysqli_num_rows($expiring) === 0): ?>
                    <div class="alert alert-success mb-0">No medicines are close to expiry.</div>
                <?php else: ?>
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Medicine</th><th>Expiry</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php while ($m = mysqli_fetch_assoc($expiring)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($m['name']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($m['expiry_date'])); ?></td>
                                    <td>
                                        <?php if ($m['days_left'] < 0): ?>
                                            <span class="badge bg-danger">Expired</span>
                                        <?php elseif ($m['days_left'] == 0): ?>
                                            <span class="badge bg-danger">Expires today</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark"><?php echo $m['days_left']; ?> days left</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="medicine_form.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-green">Edit</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Sales report -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-0 pt-3">
        <h5 class="mb-0"><i class="fa-solid fa-chart-line me-2" style="color: var(--primary-green);"></i>Sales Report: Top 5 Best Sellers</h5>
    </div>
    <div class="card-body table-responsive">
        <?php if (mysqli_num_rows($bestSellers) === 0): ?>
            <div class="alert alert-info mb-0">No sales yet.</div>
        <?php else: ?>
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>#</th><th>Medicine</th><th>Units Sold</th><th class="text-end">Sales Value</th></tr>
                </thead>
                <tbody>
                    <?php $rank = 1; while ($b = mysqli_fetch_assoc($bestSellers)): ?>
                        <tr>
                            <td><?php echo $rank++; ?></td>
                            <td><?php echo htmlspecialchars($b['name']); ?></td>
                            <td><?php echo $b['total_sold']; ?></td>
                            <td class="text-end">Rs. <?php echo number_format($b['sales_value'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>