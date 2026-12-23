<?php
include("includes/db.php");

if (!isset($_GET['id']) || (int)$_GET['id'] <= 0) {
    http_response_code(400);
    die("Invalid download request.");
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT id, title, image_path FROM wallpapers WHERE id = ? AND status = 'published' LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows !== 1) {
    http_response_code(404);
    die("Wallpaper not found.");
}

$wallpaper = $result->fetch_assoc();
$filePath = __DIR__ . "/" . $wallpaper['image_path'];

if (!file_exists($filePath) || !is_file($filePath)) {
    http_response_code(404);
    die("File not found.");
}

// Download count update
$updateStmt = $conn->prepare("UPDATE wallpapers SET downloads = downloads + 1 WHERE id = ?");
$updateStmt->bind_param("i", $id);
$updateStmt->execute();

// Safe filename
$originalExtension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$safeTitle = strtolower(trim($wallpaper['title']));
$safeTitle = preg_replace('/[^a-z0-9\s-]/', '', $safeTitle);
$safeTitle = preg_replace('/[\s-]+/', '-', $safeTitle);
$safeTitle = trim($safeTitle, '-');

if ($safeTitle === '') {
    $safeTitle = 'wallpaper-' . $id;
}

$downloadFileName = $safeTitle . '.' . $originalExtension;

// MIME type detect
$mimeTypes = [
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp'
];

$contentType = isset($mimeTypes[$originalExtension]) ? $mimeTypes[$originalExtension] : 'application/octet-stream';

// Clear output buffer
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Description: File Transfer');
header('Content-Type: ' . $contentType);
header('Content-Disposition: attachment; filename="' . $downloadFileName . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filePath));

readfile($filePath);
exit;
?>