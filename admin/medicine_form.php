<?php
require_once 'includes/auth.php';
require_once '../config/db.php';

$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];

$med = [
    'name' => '', 'description' => '', 'category_id' => 0, 'price' => '',
    'stock_quantity' => '', 'expiry_date' => '', 'requires_prescription' => 0, 'image' => null
];

// Edit mode: load the existing medicine
if ($isEdit) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM medicines WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$existing) {
        $_SESSION['admin_msg'] = ['danger', 'Medicine not found.'];
        header("Location: medicines.php");
        exit;
    }
    $med = $existing;
}

$oldImage = $med['image'];
$categories = mysqli_query($conn, "SELECT id, name FROM categories ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $priceRaw = trim($_POST['price'] ?? '');
    $stockRaw = trim($_POST['stock_quantity'] ?? '');
    $expiry = trim($_POST['expiry_date'] ?? '');
    $rx = isset($_POST['requires_prescription']) ? 1 : 0;

    // Keep what the admin typed if validation fails
    $med['name'] = $name;
    $med['description'] = $description;
    $med['category_id'] = $categoryId;
    $med['price'] = $priceRaw;
    $med['stock_quantity'] = $stockRaw;
    $med['expiry_date'] = $expiry;
    $med['requires_prescription'] = $rx;

    // Validation
    if ($name === '' || strlen($name) > 150) {
        $errors[] = "Name is required (max 150 characters).";
    }

    $stmt = mysqli_prepare($conn, "SELECT id FROM categories WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $categoryId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) === 0) {
        $errors[] = "Please choose a valid category.";
    }

    if (!is_numeric($priceRaw) || (float)$priceRaw < 0) {
        $errors[] = "Price must be a number, zero or more.";
    }

    if (filter_var($stockRaw, FILTER_VALIDATE_INT) === false || (int)$stockRaw < 0) {
        $errors[] = "Stock must be a whole number, zero or more.";
    }

    if ($expiry !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $expiry);
        if (!$d || $d->format('Y-m-d') !== $expiry) {
            $errors[] = "Expiry date is not valid.";
        }
    }

    // Image upload (optional)
    $newImage = null;
    $tmpPath = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Image upload failed. Please try again.";
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) ||
                !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'])) {
                $errors[] = "Image must be a JPG, PNG or WEBP file.";
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = "Image must be under 2 MB.";
            } else {
                $tmpPath = $file['tmp_name'];
                $newImage = 'med_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            }
        }
    }

    // Save
    if (empty($errors)) {
        $uploadDir = __DIR__ . '/../uploads/medicines/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        if ($newImage && !move_uploaded_file($tmpPath, $uploadDir . $newImage)) {
            $errors[] = "Could not save the image file.";
        } else {
            $price = (float)$priceRaw;
            $stock = (int)$stockRaw;
            $expiryVal = ($expiry === '') ? null : $expiry;
            $imageVal = $newImage ?? $oldImage;

            if ($isEdit) {
                $stmt = mysqli_prepare($conn,
                    "UPDATE medicines SET name = ?, description = ?, category_id = ?, price = ?,
                            stock_quantity = ?, expiry_date = ?, requires_prescription = ?, image = ?
                     WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "ssidisisi",
                    $name, $description, $categoryId, $price, $stock, $expiryVal, $rx, $imageVal, $id);
            } else {
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO medicines (name, description, category_id, price, stock_quantity, expiry_date, requires_prescription, image)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "ssidisis",
                    $name, $description, $categoryId, $price, $stock, $expiryVal, $rx, $imageVal);
            }

            if (mysqli_stmt_execute($stmt)) {
                // Remove the replaced image from disk
                if ($newImage && $oldImage) {
                    $oldPath = $uploadDir . $oldImage;
                    if (file_exists($oldPath)) {
                        unlink($oldPath);
                    }
                }
                $_SESSION['admin_msg'] = ['success', $isEdit ? 'Medicine updated.' : 'Medicine added.'];
                header("Location: medicines.php");
                exit;
            } else {
                // Database failed: remove the file we just saved
                if ($newImage && file_exists($uploadDir . $newImage)) {
                    unlink($uploadDir . $newImage);
                }
                $errors[] = "Could not save the medicine: " . mysqli_error($conn);
            }
        }
    }
}

$pageTitle = $isEdit ? 'Edit Medicine' : 'Add Medicine';
include 'includes/admin_header.php';
?>

<a href="medicines.php" class="text-decoration-none">&larr; Back to medicines</a>
<h2 class="mt-2 mb-3"><?php echo $pageTitle; ?></h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
            <div><?php echo htmlspecialchars($error); ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm" style="max-width: 800px;">
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-8 mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" maxlength="150"
                           value="<?php echo htmlspecialchars($med['name']); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Choose...</option>
                        <?php while ($c = mysqli_fetch_assoc($categories)): ?>
                            <option value="<?php echo $c['id']; ?>"
                                <?php echo ((int)$med['category_id'] === (int)$c['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($med['description'] ?? ''); ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Price (Rs.)</label>
                    <input type="number" name="price" class="form-control" step="0.01" min="0"
                           value="<?php echo htmlspecialchars($med['price']); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Stock Quantity</label>
                    <input type="number" name="stock_quantity" class="form-control" min="0"
                           value="<?php echo htmlspecialchars($med['stock_quantity']); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Expiry Date</label>
                    <input type="date" name="expiry_date" class="form-control"
                           value="<?php echo htmlspecialchars($med['expiry_date'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-check mb-3">
                <input type="checkbox" name="requires_prescription" id="rx" class="form-check-input"
                       <?php echo $med['requires_prescription'] ? 'checked' : ''; ?>>
                <label for="rx" class="form-check-label">Requires prescription</label>
            </div>

            <div class="mb-3">
                <label class="form-label">Image (JPG, PNG or WEBP, max 2 MB)</label>
                <?php if (!empty($oldImage)): ?>
                    <div class="mb-2">
                        <img src="/ghouri_pharmacy/uploads/medicines/<?php echo htmlspecialchars($oldImage); ?>"
                             alt="" style="height: 90px; object-fit: contain;" class="border rounded p-1">
                        <div class="form-text">Current image. Choose a file only if you want to replace it.</div>
                    </div>
                <?php endif; ?>
                <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <button type="submit" class="btn btn-green px-4"><?php echo $isEdit ? 'Save Changes' : 'Add Medicine'; ?></button>
            <a href="medicines.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>