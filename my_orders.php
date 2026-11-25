<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php?required=1");
    exit;
}

$customerId = (int)$_SESSION['customer_id'];

// Only this customer's orders
$stmt = mysqli_prepare($conn,
    "SELECT id, total_amount, status, prescription_status, created_at
     FROM orders WHERE customer_id = ? ORDER BY created_at DESC, id DESC");
mysqli_stmt_bind_param($stmt, "i", $customerId);
mysqli_stmt_execute($stmt);
$orders = mysqli_stmt_get_result($stmt);

$statusColors = [
    'pending' => 'secondary',
    'processing' => 'info',
    'shipped' => 'primary',
    'delivered' => 'success'
];
$rxLabels = [
    'not_required' => ['No prescription needed', 'light text-dark'],
    'pending' => ['Pending Prescription Review', 'warning text-dark'],
    'approved' => ['Prescription Approved', 'success'],
    'rejected' => ['Prescription Rejected', 'danger']
];

$pageTitle = 'My Orders';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container mt-4 mb-5">
    <h2 class="mb-3">My Orders</h2>

    <?php if (mysqli_num_rows($orders) === 0): ?>
        <div class="alert alert-info">You have not placed any orders yet.</div>
        <a href="medicines.php" class="btn btn-green">Browse Medicines</a>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Prescription</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($o = mysqli_fetch_assoc($orders)): ?>
                        <tr>
                            <td>#<?php echo $o['id']; ?></td>
                            <td><?php echo date('d M Y, h:i A', strtotime($o['created_at'])); ?></td>
                            <td>Rs. <?php echo number_format($o['total_amount'], 2); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $statusColors[$o['status']] ?? 'secondary'; ?>">
                                    <?php echo ucfirst($o['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php $rx = $rxLabels[$o['prescription_status']]; ?>
                                <span class="badge bg-<?php echo $rx[1]; ?>"><?php echo $rx[0]; ?></span>
                            </td>
                            <td>
                                <a href="order_detail.php?id=<?php echo $o['id']; ?>" class="btn btn-outline-green btn-sm">View</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>