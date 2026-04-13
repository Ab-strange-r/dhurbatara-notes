<?php
require_once __DIR__ . '/includes/db_connect.php';

// Validate note ID
$noteId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($noteId <= 0) {
    die('Invalid download request.');
}

// Fetch note information (only approved notes can be downloaded)
$stmt = $conn->prepare('SELECT * FROM notes WHERE id = ? AND status = "approved" LIMIT 1');
$stmt->bind_param('i', $noteId);
$stmt->execute();
$result = $stmt->get_result();
$note = $result->fetch_assoc();
$stmt->close();

if (!$note) {
    die('Note not found or not approved.');
}

$filePath = __DIR__ . '/uploads/' . $note['file_name'];

if (!file_exists($filePath)) {
    die('File does not exist on the server.');
}

// Increment the download counter
$stmtUpdate = $conn->prepare('UPDATE notes SET downloads = downloads + 1 WHERE id = ?');
$stmtUpdate->bind_param('i', $noteId);
$stmtUpdate->execute();
$stmtUpdate->close();

// Send file to the browser for download
$fileNameForDownload = basename($note['file_name']);

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $fileNameForDownload . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filePath));

// Read the file and send it to the user
readfile($filePath);
exit;
