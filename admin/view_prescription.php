<?php
require_once 'includes/auth.php';
require_once '../config/db.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT prescription_file FROM orders WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$file = $row['prescription_file'] ?? null;
if (!$file) {
    http_response_code(404);
    exit('No prescription file for this order.');
}

$path = __DIR__ . '/../uploads/prescriptions/' . basename($file);
if (!is_file($path)) {
    http_response_code(404);
    exit('File not found on the server.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . basename($path) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;