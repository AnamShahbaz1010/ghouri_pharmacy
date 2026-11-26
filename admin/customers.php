<?php
require_once 'includes/auth.php';
require_once '../config/db.php';

$customers = mysqli_query($conn,
    "SELECT c.id, c.full_name, c.email, c.phone, c.address, c.created_at, COUNT(o.id) AS order_count
     FROM customers c
     LEFT JOIN orders o ON o.customer_id = c.id
     GROUP BY c.id, c.full_name, c.email, c.phone, c.address, c.created_at
     ORDER BY c.created_at DESC");

$pageTitle = 'Customers';
include 'includes/admin_header.php';
?>

<h2 class="mb-3">Registered Customers</h2>

<div class="card border-0 shadow-sm">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Orders</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($customers) === 0): ?>
                    <tr><td colspan="7" class="text-center text-muted">No customers yet.</td></tr>
                <?php endif; ?>
                <?php while ($c = mysqli_fetch_assoc($customers)): ?>
                    <tr>
                        <td><?php echo $c['id']; ?></td>
                        <td><?php echo htmlspecialchars($c['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($c['email']); ?></td>
                        <td><?php echo htmlspecialchars($c['phone'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($c['address'] ?? ''); ?></td>
                        <td><?php echo $c['order_count']; ?></td>
                        <td><?php echo date('d M Y', strtotime($c['created_at'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>