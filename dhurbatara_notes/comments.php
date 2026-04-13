<?php
require_once __DIR__ . '/includes/db_connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $noteId = isset($_GET['note_id']) ? (int)$_GET['note_id'] : 0;
    if ($noteId <= 0) {
        echo json_encode([]);
        exit;
    }
    $stmt = $conn->prepare('SELECT name, comment, created_at FROM comments WHERE note_id = ? ORDER BY created_at DESC');
    $stmt->bind_param('i', $noteId);
    $stmt->execute();
    $res = $stmt->get_result();
    $comments = [];
    while ($r = $res->fetch_assoc()) {
        $comments[] = $r;
    }
    echo json_encode($comments);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $noteId = isset($_POST['note_id']) ? (int)$_POST['note_id'] : 0;
    $name = trim($_POST['name'] ?? '');
    $comment = trim($_POST['comment'] ?? '');

    if ($noteId <= 0 || $name === '' || $comment === '') {
        echo json_encode(['success' => false, 'message' => 'All fields required']);
        exit;
    }

    $stmt = $conn->prepare('INSERT INTO comments (note_id, name, comment) VALUES (?, ?, ?)');
    $stmt->bind_param('iss', $noteId, $name, $comment);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false]);
