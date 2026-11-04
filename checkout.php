<?php
require_once 'config/db.php';
session_start();

class StockException extends Exception {}

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php?required=1");
    exit;
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header("Location: cart.php");
    exit;
}

$customerId = (int)$_SESSION['customer_id'];
$errors = [];

// 1. Load cart items from the database
$items = [];
$total = 0;
$needsPrescription = false;

foreach ($cart as $medId => $qty) {
    $stmt = mysqli_prepare($conn, "SELECT id, name, price, stock_quantity, requires_prescription FROM medicines WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $medId);
    mysqli_stmt_execute($stmt);
    $med = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$med) {
        unset($_SESSION['cart'][$medId]);
        continue;
    }

    $med['qty'] = (int)$qty;
    $med['subtotal'] = $med['price'] * $qty;
    $total += $med['subtotal'];
    if ($med['requires_prescription']) {
        $needsPrescription = true;
    }
    $items[] = $med;
}

if (empty($items)) {
    header("Location: cart.php");
    exit;
}

// 2. Pre-fill the address from the customer's profile
$stmt = mysqli_prepare($conn, "SELECT address FROM customers WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $customerId);
mysqli_stmt_execute($stmt);
$cust = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$address = $cust['address'] ?? '';

// 3. Handle the form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = trim($_POST['delivery_address'] ?? '');

    if ($address === '') {
        $errors[] = "Please enter a delivery address.";
    }

    // Stock check for every item
    foreach ($items as $item) {
        if ($item['qty'] > $item['stock_quantity']) {
            $errors[] = "Only " . $item['stock_quantity'] . " of " . $item['name'] . " available. Please update your cart.";
        }
    }

    // Prescription upload (only when needed)
    $savedFile = null;
    $tmpPath = null;
    $ext = '';

    if ($needsPrescription) {
        if (!isset($_FILES['prescription']) || $_FILES['prescription']['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = "Please upload your prescription.";
        } elseif ($_FILES['prescription']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Prescription upload failed. Please try again.";
        } else {
            $file = $_FILES['prescription'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf']) ||
                !in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'])) {
                $errors[] = "Prescription must be a JPG, PNG or PDF file.";
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $errors[] = "Prescription file must be under 5 MB.";
            } else {
                $tmpPath = $file['tmp_name'];
                $savedFile = 'rx_' . $customerId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            }
        }
    }

    // 4. Place the order
    if (empty($errors)) {
           $uploadDir = __DIR__ . '/uploads/prescriptions/';
   if (!is_dir($uploadDir)) {
       mkdir($uploadDir, 0777, true);
   }
   $destPath = $uploadDir . $savedFile;

        if ($savedFile && !move_uploaded_file($tmpPath, $destPath)) {
            $errors[] = "Could not save the prescription file.";
        } else {
            try {
                mysqli_begin_transaction($conn);

                $prescriptionStatus = $savedFile ? 'pending' : 'not_required';

                $stmt = mysqli_prepare($conn,
                    "INSERT INTO orders (customer_id, total_amount, delivery_address, prescription_status, prescription_file)
                     VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "idsss", $customerId, $total, $address, $prescriptionStatus, $savedFile);
                mysqli_stmt_execute($stmt);
                $orderId = mysqli_insert_id($conn);

                $itemStmt = mysqli_prepare($conn,
                    "INSERT INTO order_items (order_id, medicine_id, quantity, price_at_purchase) VALUES (?, ?, ?, ?)");
                $stockStmt = mysqli_prepare($conn,
                    "UPDATE medicines SET stock_quantity = stock_quantity - ? WHERE id = ? AND stock_quantity >= ?");

                foreach ($items as $item) {
                    mysqli_stmt_bind_param($itemStmt, "iiid", $orderId, $item['id'], $item['qty'], $item['price']);
                    mysqli_stmt_execute($itemStmt);

                    mysqli_stmt_bind_param($stockStmt, "iii", $item['qty'], $item['id'], $item['qty']);
                    mysqli_stmt_execute($stockStmt);

                    if (mysqli_stmt_affected_rows($stockStmt) === 0) {
                        throw new StockException("Sorry, " . $item['name'] . " just went out of stock. Please update your cart.");
                    }
                }

                mysqli_commit($conn);

                unset($_SESSION['cart']);
                header("Location: order_success.php?id=" . $orderId);
                exit;

            } catch (Exception $e) {
                mysqli_rollback($conn);
                if ($savedFile && file_exists($destPath)) {
                    unlink($destPath);
                }
                $errors[] = ($e instanceof StockException)
                    ? $e->getMessage()
                    : "Something went wrong while placing your order. Please try again.";
            }
        }
    }
}

$pageTitle = 'Checkout';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container mt-4 mb-5">
    <h2 class="mb-3">Checkout</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <div><?php echo htmlspecialchars($error); ?></div>
            <?php endforeach; ?>
            <a href="cart.php" class="alert-link">Back to cart</a>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Order summary -->
        <div class="col-md-6 mb-4">
            <h5>Order Summary</h5>
            <table class="table">
                <thead class="table-light">
                    <tr><th>Medicine</th><th>Qty</th><th class="text-end">Subtotal</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($item['name']); ?>
                                <?php if ($item['requires_prescription']): ?>
                                    <span class="badge bg-warning text-dark">Rx</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $item['qty']; ?></td>
                            <td class="text-end">Rs. <?php echo number_format($item['subtotal'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2" class="text-end">Total</th>
                        <th class="text-end" style="color: var(--primary-green);">Rs. <?php echo number_format($total, 2); ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Checkout form -->
        <div class="col-md-6">
            <h5>Delivery Details</h5>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label">Delivery Address</label>
                    <textarea name="delivery_address" class="form-control" rows="3" maxlength="255" required><?php echo htmlspecialchars($address); ?></textarea>
                </div>

                <?php if ($needsPrescription): ?>
                    <div class="mb-3">
                        <div class="alert alert-warning py-2">
                            <i class="fa-solid fa-file-prescription me-2"></i>
                            Your order has a medicine that requires a prescription.
                        </div>
                        <label class="form-label">Upload Prescription (JPG, PNG or PDF, max 5 MB)</label>
                        <input type="file" name="prescription" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-green w-100">Place Order</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>