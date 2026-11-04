<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php?required=1");
    exit;
}

$orderId = (int)($_GET['id'] ?? 0);
$customerId = (int)$_SESSION['customer_id'];

// Only the owner can see this order
$stmt = mysqli_prepare($conn, "SELECT id, total_amount, delivery_address, status, prescription_status FROM orders WHERE id = ? AND customer_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $orderId, $customerId);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$pageTitle = 'Order Confirmation';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container mt-5 mb-5" style="max-width: 600px;">
    <?php if (!$order): ?>
        <div class="alert alert-warning">Order not found.</div>
        <a href="medicines.php" class="btn btn-green">Browse Medicines</a>
    <?php else: ?>
        <div class="text-center mb-4">
            <i class="fa-solid fa-circle-check fa-4x" style="color: var(--primary-green);"></i>
            <h2 class="mt-3">Order Placed!</h2>
            <p class="text-muted">Thank you for shopping with Ghouri Pharmacy.</p>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body">
                <p class="mb-1"><strong>Order number:</strong> #<?php echo $order['id']; ?></p>
                <p class="mb-1"><strong>Total:</strong> Rs. <?php echo number_format($order['total_amount'], 2); ?></p>
                <p class="mb-1"><strong>Delivery address:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
                <p class="mb-0"><strong>Status:</strong> <?php echo ucfirst($order['status']); ?></p>

                <?php if ($order['prescription_status'] === 'pending'): ?>
                    <div class="alert alert-warning mt-3 mb-0">
                        Your prescription is pending review. We will process your order once it is approved.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="text-center mt-4">
            <a href="medicines.php" class="btn btn-green">Continue Shopping</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>