<?php
require_once 'includes/auth.php';
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['approve', 'reject'], true)) {
        $newStatus = ($action === 'approve') ? 'approved' : 'rejected';

        // Only pending prescriptions can be reviewed
        $stmt = mysqli_prepare($conn,
            "UPDATE orders SET prescription_status = ? WHERE id = ? AND prescription_status = 'pending'");
        mysqli_stmt_bind_param($stmt, "si", $newStatus, $id);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $_SESSION['admin_msg'] = ['success', "Prescription for order #$id $newStatus."];
        } else {
            $_SESSION['admin_msg'] = ['danger', 'This prescription was already reviewed or does not exist.'];
        }
    }
    header("Location: prescriptions.php");
    exit;
}

$rows = mysqli_query($conn,
    "SELECT o.id, o.created_at, o.prescription_status, o.prescription_file,
            c.full_name,
            GROUP_CONCAT(CONCAT(m.name, ' x', oi.quantity) SEPARATOR ', ') AS items
     FROM orders o
     JOIN customers c ON o.customer_id = c.id
     LEFT JOIN order_items oi ON oi.order_id = o.id
     LEFT JOIN medicines m ON oi.medicine_id = m.id
     WHERE o.prescription_status IN ('pending', 'approved', 'rejected')
     GROUP BY o.id, o.created_at, o.prescription_status, o.prescription_file, c.full_name
     ORDER BY (o.prescription_status = 'pending') DESC, o.created_at DESC");

$flash = $_SESSION['admin_msg'] ?? null;
unset($_SESSION['admin_msg']);

$pageTitle = 'Prescriptions';
include 'includes/admin_header.php';
?>

<h2 class="mb-3">Prescription Review</h2>

<?php if ($flash): ?>
    <div class="alert alert-<?php echo $flash[0]; ?>"><?php echo htmlspecialchars($flash[1]); ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($rows) === 0): ?>
                    <tr><td colspan="6" class="text-center text-muted">No prescriptions uploaded yet.</td></tr>
                <?php endif; ?>

                <?php while ($r = mysqli_fetch_assoc($rows)): ?>
                    <tr>
                        <td>#<?php echo $r['id']; ?></td>
                        <td><?php echo htmlspecialchars($r['full_name']); ?></td>
                        <td><small><?php echo htmlspecialchars($r['items'] ?? ''); ?></small></td>
                        <td><?php echo date('d M Y, h:i A', strtotime($r['created_at'])); ?></td>
                        <td>
                            <?php if ($r['prescription_status'] === 'pending'): ?>
                                <span class="badge bg-warning text-dark">Pending</span>
                            <?php elseif ($r['prescription_status'] === 'approved'): ?>
                                <span class="badge bg-success">Approved</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Rejected</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if (!empty($r['prescription_file'])): ?>
                                <a href="view_prescription.php?id=<?php echo $r['id']; ?>" target="_blank"
                                   class="btn btn-sm btn-outline-secondary">View File</a>
                            <?php endif; ?>

                            <?php if ($r['prescription_status'] === 'pending'): ?>
                                <form method="POST" action="prescriptions.php" class="d-inline">
                                    <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                    <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">Approve</button>
                                    <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger"
                                            onclick="return confirm('Reject this prescription?');">Reject</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>