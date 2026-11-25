<?php
require_once 'includes/auth.php';
require_once '../config/db.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');

    // ADD or EDIT: validate the name
    if ($action === 'add' || $action === 'edit') {
        if ($name === '') {
            $errors[] = "Category name is required.";
        } elseif (strlen($name) > 100) {
            $errors[] = "Category name must be 100 characters or less.";
        } else {
            // duplicate check (ignore the category being edited)
            $stmt = mysqli_prepare($conn, "SELECT id FROM categories WHERE name = ? AND id != ?");
            mysqli_stmt_bind_param($stmt, "si", $name, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) > 0) {
                $errors[] = "A category with this name already exists.";
            }
        }
    }

    if (empty($errors)) {
        if ($action === 'add') {
            $stmt = mysqli_prepare($conn, "INSERT INTO categories (name) VALUES (?)");
            mysqli_stmt_bind_param($stmt, "s", $name);
            mysqli_stmt_execute($stmt);
            $_SESSION['admin_msg'] = ['success', 'Category added.'];
            header("Location: categories.php");
            exit;

        } elseif ($action === 'edit' && $id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE categories SET name = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $name, $id);
            mysqli_stmt_execute($stmt);
            $_SESSION['admin_msg'] = ['success', 'Category updated.'];
            header("Location: categories.php");
            exit;

        } elseif ($action === 'delete' && $id > 0) {
            // block delete while medicines still use this category
            $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM medicines WHERE category_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['c'];

            if ($count > 0) {
                $_SESSION['admin_msg'] = ['danger', "Cannot delete: $count medicine(s) still use this category. Move or delete them first."];
            } else {
                $stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                $_SESSION['admin_msg'] = ['success', 'Category deleted.'];
            }
            header("Location: categories.php");
            exit;
        }
    }
}

// Edit mode: load the category being edited
$editCat = null;
$editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $stmt = mysqli_prepare($conn, "SELECT id, name FROM categories WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $editId);
    mysqli_stmt_execute($stmt);
    $editCat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}
// If the edit form failed validation, keep what the admin typed
if (!empty($errors) && ($_POST['action'] ?? '') === 'edit') {
    $editCat = ['id' => (int)$_POST['id'], 'name' => trim($_POST['name'] ?? '')];
}

// List with a medicine count per category
$categories = mysqli_query($conn,
    "SELECT c.id, c.name, COUNT(m.id) AS med_count
     FROM categories c
     LEFT JOIN medicines m ON m.category_id = c.id
     GROUP BY c.id, c.name
     ORDER BY c.name");

$flash = $_SESSION['admin_msg'] ?? null;
unset($_SESSION['admin_msg']);

$pageTitle = 'Categories';
include 'includes/admin_header.php';
?>

<h2 class="mb-3">Categories</h2>

<?php if ($flash): ?>
    <div class="alert alert-<?php echo $flash[0]; ?>"><?php echo htmlspecialchars($flash[1]); ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
            <div><?php echo htmlspecialchars($error); ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Add / Edit form -->
    <div class="col-md-4 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="mb-3"><?php echo $editCat ? 'Edit Category' : 'Add Category'; ?></h5>
                <form method="POST" action="categories.php">
                    <input type="hidden" name="action" value="<?php echo $editCat ? 'edit' : 'add'; ?>">
                    <?php if ($editCat): ?>
                        <input type="hidden" name="id" value="<?php echo $editCat['id']; ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Category Name</label>
                        <input type="text" name="name" class="form-control" maxlength="100"
                               value="<?php echo $editCat ? htmlspecialchars($editCat['name']) : ''; ?>" required>
                    </div>
                    <button type="submit" class="btn btn-green w-100">
                        <?php echo $editCat ? 'Save Changes' : 'Add Category'; ?>
                    </button>
                    <?php if ($editCat): ?>
                        <a href="categories.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- List -->
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Medicines</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($categories) === 0): ?>
                            <tr><td colspan="4" class="text-center text-muted">No categories yet.</td></tr>
                        <?php endif; ?>
                        <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                            <tr>
                                <td><?php echo $cat['id']; ?></td>
                                <td><?php echo htmlspecialchars($cat['name']); ?></td>
                                <td><?php echo $cat['med_count']; ?></td>
                                <td class="text-end">
                                    <a href="categories.php?edit=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-green">Edit</a>
                                    <form method="POST" action="categories.php" class="d-inline"
                                          onsubmit="return confirm('Delete this category?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>