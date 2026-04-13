<?php
require_once __DIR__ . '/includes/db_connect.php';
header('Content-Type: application/json');

// handle GET to return counts
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $noteId = isset($_GET['note_id']) ? (int)$_GET['note_id'] : 0;
    if ($noteId <= 0) {
        echo json_encode(['likes' => 0, 'dislikes' => 0]);
        exit;
    }

    $stmt = $conn->prepare('SELECT likes, dislikes FROM note_feedback WHERE note_id = ?');
    $stmt->bind_param('i', $noteId);
    $stmt->execute();
    $stmt->bind_result($likes, $dislikes);
    if (!$stmt->fetch()) {
        $likes = 0;
        $dislikes = 0;
    }
    $stmt->close();

    echo json_encode(['likes' => $likes, 'dislikes' => $dislikes]);
    exit;
}

// only POST remains below
$noteId = isset($_POST['note_id']) ? (int)$_POST['note_id'] : 0;
$action = $_POST['action'] ?? '';

if ($noteId <= 0 || !in_array($action, ['like', 'dislike'], true)) {
    echo json_encode(['success' => false]);
    exit;
}

// ensure feedback row exists
$stmt = $conn->prepare('INSERT INTO note_feedback (note_id, likes, dislikes) VALUES (?, 0, 0)
    ON DUPLICATE KEY UPDATE note_id = note_id');
$stmt->bind_param('i', $noteId);
$stmt->execute();
$stmt->close();

if ($action === 'like') {
    $stmt = $conn->prepare('UPDATE note_feedback SET likes = likes + 1 WHERE note_id = ?');
} else {
    $stmt = $conn->prepare('UPDATE note_feedback SET dislikes = dislikes + 1 WHERE note_id = ?');
}
$stmt->bind_param('i', $noteId);
$stmt->execute();
$stmt->close();

// fetch updated counts
$stmt = $conn->prepare('SELECT likes, dislikes FROM note_feedback WHERE note_id = ?');
$stmt->bind_param('i', $noteId);
$stmt->execute();
$stmt->bind_result($likes, $dislikes);
$stmt->fetch();
$stmt->close();

echo json_encode(['success' => true, 'likes' => $likes, 'dislikes' => $dislikes]);
