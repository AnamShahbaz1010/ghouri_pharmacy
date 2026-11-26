<?php
require_once 'includes/auth.php';
require_once '../config/db.php';

$validStatuses = ['pending', 'processing', 'shipped', 'delivered'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';

    if (!in_array($newStatus, $validStatuses, true)) {
        $_SESSION['admin_msg'] = ['danger', 'Invalid status.'];
    } else {
        $stmt = mysqli_prepare($conn, "SELECT prescription_status FROM orders WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$order) {
            $_SESSION['admin_msg'] = ['danger', 'Order not found.'];
        } elseif ($newStatus !== 'pending' && $order['prescription_status'] === 'pending') {
            $_SESSION['admin_msg'] = ['danger', 'Approve the prescription first before processing this order.'];
        } elseif ($newStatus !== 'pending' && $order['prescription_status'] === 'rejected') {
            $_SESSION['admin_msg'] = ['danger', 'This order\'s prescription was rejected, so it cannot be processed.'];
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $newStatus, $id);
            mysqli_stmt_execute($stmt);
            $_SESSION['admin_msg'] = ['success', "Order #$id status updated to " . ucfirst($newStatus) . "."];
        }
    }
    header("Location: orders.php");
    exit;
}

$orders = mysqli_query($conn,
    "SELECT o.id, o.total_amount, o.delivery_address, o.status, o.prescription_status, o.created_at,
            c.full_name, c.phone,
            GROUP_CONCAT(CONCAT(m.name, ' x', oi.quantity) SEPARATOR ', ') AS items
     FROM orders o
     JOIN customers c ON o.customer_id = c.id
     LEFT JOIN order_items oi ON oi.order_id = o.id
     LEFT JOIN medicines m ON oi.medicine_id = m.id
     GROUP BY o.id, o.total_amount, o.delivery_address, o.status, o.prescription_status, o.created_at, c.full_name, c.phone
     ORDER BY o.created_at DESC, o.id DESC");

$rxBadges = [
    'not_required' => ['No Rx', 'light text-dark'],
    'pending'      => ['Rx Pending', 'warning text-dark'],
    'approved'     => ['Rx Approved', 'success'],
    'rejected'     => ['Rx Rejected', 'danger'],
];

$flash = $_SESSION['admin_msg'] ?? null;
unset($_SESSION['admin_msg']);

$pageTitle = 'Orders';
include 'includes/admin_header.php';
?>

<h2 class="mb-3">Orders</h2>

<?php if ($flash): ?>
    <div class="alert alert-<?php echo $flash[0]; ?>"><?php echo htmlspecialchars($flash[1]); ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Date</th>
                    <th>Prescription</th>
                    <th style="min-width: 230px;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($orders) === 0): ?>
                    <tr><td colspan="7" class="text-center text-muted">No orders yet.</td></tr>
                <?php endif; ?>

                <?php while ($o = mysqli_fetch_assoc($orders)): ?>
                    <?php
                        $locked = in_array($o['prescription_status'], ['pending', 'rejected'], true);
                        $rx = $rxBadges[$o['prescription_status']];
                    ?>
                    <tr>
                        <td>#<?php echo $o['id']; ?></td>
                        <td>
                            <?php echo htmlspecialchars($o['full_name']); ?><br>
                            <small class="text-muted"><?php echo htmlspecialchars($o['phone'] ?? ''); ?></small>
                        </td>
                        <td style="max-width: 260px;">
                            <small><?php echo htmlspecialchars($o['items'] ?? ''); ?></small><br>
                            <small class="text-muted"><?php echo htmlspecialchars($o['delivery_address']); ?></small>
                        </td>
                        <td>Rs. <?php echo number_format($o['total_amount'], 2); ?></td>
                        <td><?php echo date('d M Y, h:i A', strtotime($o['created_at'])); ?></td>
                        <td><span class="badge bg-<?php echo $rx[1]; ?>"><?php echo $rx[0]; ?></span></td>
                        <td>
                            <form method="POST" action="orders.php" class="d-flex gap-2">
                                <input type="hidden" name="id" value="<?php echo $o['id']; ?>">
                                <select name="status" class="form-select form-select-sm" <?php echo $locked ? 'disabled' : ''; ?>>
                                    <?php foreach ($validStatuses as $s): ?>
                                        <option value="<?php echo $s; ?>" <?php echo $o['status'] === $s ? 'selected' : ''; ?>>
                                            <?php echo ucfirst($s); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-sm btn-green" <?php echo $locked ? 'disabled' : ''; ?>>Update</button>
                            </form>
                            <?php if ($o['prescription_status'] === 'pending'): ?>
                                <small class="text-muted">Waiting for prescription review</small>
                            <?php elseif ($o['prescription_status'] === 'rejected'): ?>
                                <small class="text-danger">Prescription rejected</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>