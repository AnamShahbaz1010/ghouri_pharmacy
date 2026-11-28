<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php?required=1");
    exit;
}

$orderId = (int)($_GET['id'] ?? 0);
$customerId = (int)$_SESSION['customer_id'];

// The customer_id condition stops people viewing other customers' orders
$stmt = mysqli_prepare($conn,
    "SELECT id, total_amount, delivery_address, status, prescription_status, created_at
     FROM orders WHERE id = ? AND customer_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $orderId, $customerId);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$items = null;
if ($order) {
    $stmt = mysqli_prepare($conn,
        "SELECT oi.quantity, oi.price_at_purchase, m.name
         FROM order_items oi
         JOIN medicines m ON oi.medicine_id = m.id
         WHERE oi.order_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $orderId);
    mysqli_stmt_execute($stmt);
    $items = mysqli_stmt_get_result($stmt);
}

$rxLabels = [
    'not_required' => 'No prescription needed',
    'pending' => 'Pending Prescription Review',
    'approved' => 'Prescription Approved',
    'rejected' => 'Prescription Rejected'
];

$pageTitle = 'Order Details';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container mt-4 mb-5">
    <a href="my_orders.php" class="btn btn-outline-green btn-sm rounded-pill px-3">
    <i class="fa-solid fa-arrow-left me-2"></i>Back to My Orders
</a>

    <?php if (!$order): ?>
        <div class="alert alert-warning mt-3">Order not found.</div>
    <?php else: ?>
        <h2 class="mt-3">Order #<?php echo $order['id']; ?></h2>

        <div class="row mb-4">
            <div class="col-md-6">
                <p class="mb-1"><strong>Date:</strong> <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></p>
                <p class="mb-1"><strong>Status:</strong> <?php echo ucfirst($order['status']); ?></p>
                <p class="mb-1"><strong>Prescription:</strong> <?php echo $rxLabels[$order['prescription_status']]; ?></p>
            </div>
            <div class="col-md-6">
                <p class="mb-1"><strong>Delivery address:</strong><br>
                    <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>
            </div>
        </div>

        <?php if ($order['prescription_status'] === 'pending'): ?>
            <div class="alert alert-warning">Your order will be processed after your prescription is approved.</div>
        <?php elseif ($order['prescription_status'] === 'rejected'): ?>
            <div class="alert alert-danger">Your prescription was rejected. Please contact the pharmacy.</div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Medicine</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($item = mysqli_fetch_assoc($items)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td>Rs. <?php echo number_format($item['price_at_purchase'], 2); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td class="text-end">Rs. <?php echo number_format($item['price_at_purchase'] * $item['quantity'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Total</th>
                        <th class="text-end" style="color: var(--primary-green);">Rs. <?php echo number_format($order['total_amount'], 2); ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>