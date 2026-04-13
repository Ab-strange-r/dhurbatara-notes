<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$message_type = '';

// Handle note actions: approve, reject, delete, update (edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['note_id'])) {
    $action = $_POST['action'];
    $noteId = (int)$_POST['note_id'];

    if ($action === 'update') {
        $newTitle = trim($_POST['title'] ?? '');
        $newSubject = trim($_POST['subject'] ?? '');

        if ($newTitle === '' || $newSubject === '') {
            $message = 'Title and Subject cannot be empty when editing.';
            $message_type = 'error';
        } else {
            $stmt = $conn->prepare('UPDATE notes SET title = ?, subject = ? WHERE id = ?');
            $stmt->bind_param('ssi', $newTitle, $newSubject, $noteId);
            $stmt->execute();
            $stmt->close();

            $message = 'Note updated successfully.';
            $message_type = 'success';
        }
    } elseif ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE notes SET status = 'approved' WHERE id = ?");
        $stmt->bind_param('i', $noteId);
        $stmt->execute();
        $stmt->close();

        $message = 'Note approved.';
        $message_type = 'success';
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE notes SET status = 'rejected' WHERE id = ?");
        $stmt->bind_param('i', $noteId);
        $stmt->execute();
        $stmt->close();

        $message = 'Note rejected.';
        $message_type = 'success';
    } elseif ($action === 'delete') {
        // First, delete the file from disk if it exists
        $stmt = $conn->prepare('SELECT file_name FROM notes WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $noteId);
        $stmt->execute();
        $res = $stmt->get_result();
        $note = $res->fetch_assoc();
        $stmt->close();

        if ($note) {
            $filePath = __DIR__ . '/../uploads/' . $note['file_name'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            // Delete the note record from the database
            $stmtDel = $conn->prepare('DELETE FROM notes WHERE id = ?');
            $stmtDel->bind_param('i', $noteId);
            $stmtDel->execute();
            $stmtDel->close();

            $message = 'Note and file deleted successfully.';
            $message_type = 'success';
        } else {
            $message = 'Note not found.';
            $message_type = 'error';
        }
    }
}

// Fetch all notes (for management)
$sql = "
    SELECT n.*, u.name AS uploader_name, u.email AS uploader_email
    FROM notes n
    LEFT JOIN users u ON n.uploaded_by = u.id
    ORDER BY n.upload_date DESC
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Notes - Dhurbatara Notes</title>
    <link rel="stylesheet" href="../css/style.css?v=3">
</head>
<body>
<header>
    <div class="wrapper">
        <h1><img src="../images/logo.png" alt="Logo" class="logo">Dhurbatara Notes - Admin Panel</h1>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="manage_notes.php">Manage Notes</a>
            <a href="dashboard.php?logout=1">Logout (<?php echo htmlspecialchars($_SESSION['admin_name']); ?>)</a>
        </nav>
    </div>
</header>

<div class="wrapper">
    <main>
        <h2 class="page-title">Manage Notes</h2>

        <?php if ($message !== ''): ?>
            <div class="alert <?php echo $message_type === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($result && $result->num_rows > 0): ?>
            <table>
                <thead>
                <tr>
                    <th>Title</th>
                    <th>Subject</th>
                    <th>Uploader</th>
                    <th>Status</th>
                    <th>Downloads</th>
                    <th>Upload Date</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <form method="post" style="display: inline-block;">
                                <input type="hidden" name="note_id" value="<?php echo (int)$row['id']; ?>">
                                <input type="text" name="title"
                                       value="<?php echo htmlspecialchars($row['title']); ?>" style="width: 150px;">
                        </td>
                        <td>
                                <input type="text" name="subject"
                                       value="<?php echo htmlspecialchars($row['subject']); ?>" style="width: 150px;">
                        </td>
                        <td>
                            <?php echo htmlspecialchars($row['uploader_name'] ?? 'Unknown'); ?><br>
                            <small><?php echo htmlspecialchars($row['uploader_email'] ?? ''); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($row['status']); ?></td>
                        <td><?php echo (int)$row['downloads']; ?></td>
                        <td><?php echo htmlspecialchars($row['upload_date']); ?></td>
                        <td>
                                <button type="submit" name="action" value="update"
                                        class="btn btn-secondary btn-small">Save</button>
                            </form>

                            <form method="post" style="display: inline-block; margin-top: 5px;">
                                <input type="hidden" name="note_id" value="<?php echo (int)$row['id']; ?>">
                                <button type="submit" name="action" value="approve"
                                        class="btn btn-primary btn-small">Approve</button>
                                <button type="submit" name="action" value="reject"
                                        class="btn btn-secondary btn-small">Reject</button>
                                <button type="submit" name="action" value="delete"
                                        class="btn btn-danger btn-small"
                                        onclick="return confirm('Are you sure you want to delete this note and its file?');">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No notes found.</p>
        <?php endif; ?>
    </main>

    <footer>
        &copy; <?php echo date('Y'); ?> Dhurbatara Notes Sharing Site. All rights reserved.
    </footer>
</div>
</body>
</html>

