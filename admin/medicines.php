<?php
require_once 'includes/auth.php';
require_once '../config/db.php';

// Delete (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['id'] ?? 0);

    // Medicines that appear in past orders can't be deleted (order history would break)
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM order_items WHERE medicine_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['c'];

    if ($count > 0) {
        $_SESSION['admin_msg'] = ['danger', "Cannot delete: this medicine appears in $count past order item(s). Set its stock to 0 instead."];
    } else {
        $stmt = mysqli_prepare($conn, "SELECT image FROM medicines WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($row) {
            $stmt = mysqli_prepare($conn, "DELETE FROM medicines WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            if (!empty($row['image'])) {
                $path = __DIR__ . '/../uploads/medicines/' . $row['image'];
                if (file_exists($path)) {
                    unlink($path);
                }
            }
            $_SESSION['admin_msg'] = ['success', 'Medicine deleted.'];
        }
    }
    header("Location: medicines.php");
    exit;
}

$medicines = mysqli_query($conn,
    "SELECT m.id, m.name, m.price, m.stock_quantity, m.expiry_date, m.requires_prescription, m.image,
            c.name AS category_name
     FROM medicines m
     JOIN categories c ON m.category_id = c.id
     ORDER BY m.name");

$flash = $_SESSION['admin_msg'] ?? null;
unset($_SESSION['admin_msg']);

$pageTitle = 'Medicines';
include 'includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Medicines</h2>
    <a href="medicine_form.php" class="btn btn-green"><i class="fa-solid fa-plus me-1"></i>Add Medicine</a>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?php echo $flash[0]; ?>"><?php echo htmlspecialchars($flash[1]); ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Expiry</th>
                    <th>Rx</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($medicines) === 0): ?>
                    <tr><td colspan="8" class="text-center text-muted">No medicines yet.</td></tr>
                <?php endif; ?>
                <?php while ($m = mysqli_fetch_assoc($medicines)): ?>
                    <tr>
                        <td>
                            <?php if (!empty($m['image'])): ?>
                                <img src="/ghouri_pharmacy/uploads/medicines/<?php echo htmlspecialchars($m['image']); ?>"
                                     alt="" style="width: 50px; height: 50px; object-fit: contain;">
                            <?php else: ?>
                                <i class="fa-solid fa-pills fa-lg text-muted"></i>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($m['name']); ?></td>
                        <td><?php echo htmlspecialchars($m['category_name']); ?></td>
                        <td>Rs. <?php echo number_format($m['price'], 2); ?></td>
                        <td>
                            <?php if ($m['stock_quantity'] <= 0): ?>
                                <span class="badge bg-danger">0</span>
                            <?php elseif ($m['stock_quantity'] < 10): ?>
                                <span class="badge bg-warning text-dark"><?php echo $m['stock_quantity']; ?></span>
                            <?php else: ?>
                                <?php echo $m['stock_quantity']; ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $m['expiry_date'] ? date('d M Y', strtotime($m['expiry_date'])) : '-'; ?></td>
                        <td><?php echo $m['requires_prescription'] ? '<span class="badge bg-warning text-dark">Rx</span>' : '-'; ?></td>
                        <td class="text-end text-nowrap">
                            <a href="medicine_form.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-green">Edit</a>
                            <form method="POST" action="medicines.php" class="d-inline"
                                  onsubmit="return confirm('Delete this medicine?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $m['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>