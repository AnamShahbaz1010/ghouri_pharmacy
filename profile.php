<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php?required=1");
    exit;
}

$customerId = (int)$_SESSION['customer_id'];
$errors = [];
$success = false;

// Update on submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($full_name === '') {
        $errors[] = "Name is required.";
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "UPDATE customers SET full_name = ?, phone = ?, address = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sssi", $full_name, $phone, $address, $customerId);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['customer_name'] = $full_name;   // keeps the navbar name up to date
            $success = true;
        } else {
            $errors[] = "Could not update your profile. Please try again.";
        }
    }
}

// Load current data to pre-fill the form
$stmt = mysqli_prepare($conn, "SELECT full_name, email, phone, address FROM customers WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $customerId);
mysqli_stmt_execute($stmt);
$customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$pageTitle = 'My Profile';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container mt-4 mb-5" style="max-width: 500px;">
    <h2 class="mb-3">My Profile</h2>

    <?php if ($success): ?>
        <div class="alert alert-success">Profile updated successfully.</div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <div><?php echo htmlspecialchars($error); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($customer['full_name']); ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Email (cannot be changed)</label>
            <input type="email" class="form-control" value="<?php echo htmlspecialchars($customer['email']); ?>" disabled>
        </div>
        <div class="mb-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Address</label>
            <input type="text" name="address" class="form-control" maxlength="255" value="<?php echo htmlspecialchars($customer['address'] ?? ''); ?>">
        </div>
        <button type="submit" class="btn btn-green w-100">Save Changes</button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>