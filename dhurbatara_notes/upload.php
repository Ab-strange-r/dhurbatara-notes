<?php
require_once __DIR__ . '/includes/db_connect.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['name'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $title  = trim($_POST['title'] ?? '');
    $subject = trim($_POST['subject'] ?? '');

    // File upload validation configuration
    $allowedExtensions = ['pdf', 'pptx', 'docx']; // Only allowed file types
    $maxFileSize = 5 * 1024 * 1024; // 5 MB in bytes

    if ($name === '' || $email === '' || $title === '' || $subject === '') {
        $message = 'All fields are required.';
        $message_type = 'error';
    } elseif (!isset($_FILES['note_file']) || $_FILES['note_file']['error'] !== UPLOAD_ERR_OK) {
        $message = 'Please select a file to upload.';
        $message_type = 'error';
    } else {
        $file      = $_FILES['note_file'];
        $fileSize  = $file['size'];
        $fileName  = $file['name'];
        $fileTmp   = $file['tmp_name'];

        // Extract file extension
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        // Validate file extension
        if (!in_array($ext, $allowedExtensions, true)) {
            $message = 'Invalid file type. Only PDF, PPTX, and DOCX files are allowed.';
            $message_type = 'error';
        } elseif ($fileSize > $maxFileSize) {
            $message = 'File is too large. Maximum allowed size is 5 MB.';
            $message_type = 'error';
        } else {
            // Sanitize the original filename to avoid special characters
            $safeName = preg_replace('/[^A-Za-z0-9_\.-]/', '_', $fileName);
            // Create a unique filename to avoid conflicts
            $newFileName = time() . '_' . $safeName;

            $uploadDir = __DIR__ . '/uploads/';
            $destPath = $uploadDir . $newFileName;

            // Move uploaded file to the uploads directory
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            if (move_uploaded_file($fileTmp, $destPath)) {
                // Insert or find user (simple user creation without password for uploaders)
                $stmtUser = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                $stmtUser->bind_param('s', $email);
                $stmtUser->execute();
                $stmtUser->bind_result($existingUserId);

                $userId = null;
                if ($stmtUser->fetch()) {
                    $userId = $existingUserId;
                }
                $stmtUser->close();

                if ($userId === null) {
                    $role = 'user';
                    $emptyPassword = '';
                    $stmtInsertUser = $conn->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
                    $stmtInsertUser->bind_param('ssss', $name, $email, $emptyPassword, $role);
                    $stmtInsertUser->execute();
                    $userId = $stmtInsertUser->insert_id;
                    $stmtInsertUser->close();
                }

                // Insert note record with status "pending" (needs admin approval)
                $status = 'pending';
                $downloads = 0;
                $stmtNote = $conn->prepare(
                    'INSERT INTO notes (title, subject, file_name, uploaded_by, status, downloads, upload_date)
                     VALUES (?, ?, ?, ?, ?, ?, NOW())'
                );
                $stmtNote->bind_param('sssisi', $title, $subject, $newFileName, $userId, $status, $downloads);
                $stmtNote->execute();
                $stmtNote->close();

                $message = 'Note uploaded successfully! It will be visible after admin approval.';
                $message_type = 'success';
            } else {
                $message = 'Failed to move uploaded file. Please check folder permissions.';
                $message_type = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upload Notes - Dhurbatara Notes</title>
    <link rel="stylesheet" href="css/style.css?v=3">
</head>
<body>
<header>
    <div class="wrapper">
        <h1><img src="images/logo.png" alt="Logo" class="logo">Dhurbatara Notes Sharing Site</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="upload.php">Upload Notes</a>
            <a href="search.php">Search Notes</a>
            <a href="admin/login.php">Admin Login</a>
        </nav>
    </div>
</header>

<div class="wrapper">
    <main>
        <h2 class="page-title">Upload Your Study Notes</h2>

        <?php if ($message !== ''): ?>
            <div class="alert <?php echo $message_type === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form action="upload.php" method="post" enctype="multipart/form-data" class="upload-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="name">Your Name</label>
                    <input type="text" id="name" name="name" placeholder="Enter your full name" required>
                </div>
                <div class="form-group">
                    <label for="email">Your Email</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email address" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="title">Note Title</label>
                    <input type="text" id="title" name="title" placeholder="e.g., Advanced Algorithms" required>
                </div>
                <div class="form-group">
                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="subject" placeholder="e.g., Computer Science" required>
                </div>
            </div>
            <div class="form-group">
                <label for="note_file">Upload File (PDF, PPTX, DOCX only, max 5 MB)</label>
                <!-- make the wrapper a label so clicking anywhere opens the file dialog -->
                <label class="file-input-wrapper" for="note_file">
                    <input type="file" id="note_file" name="note_file" required accept=".pdf,.pptx,.docx">
                    <span class="file-input-label" id="file-name">📁 Choose file or drag & drop</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-large">✅ Upload Note</button>
        </form>

        <div class="info-box mt-3">
            <strong>📋 Upload Process:</strong> Your notes are reviewed by our admin team before becoming public. After approval, they will appear on the home page and be searchable by all students.
        </div>
    </main>

    <footer>
        &copy; <?php echo date('Y'); ?> Dhurbatara Notes Sharing Site. All rights reserved.
    </footer>
</div>

<!-- small script to make file chooser and label clearer -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var fileInput = document.getElementById('note_file');
        var fileNameSpan = document.getElementById('file-name');

        fileInput.addEventListener('change', function() {
            if (fileInput.files.length > 0) {
                fileNameSpan.textContent = fileInput.files[0].name;
            } else {
                fileNameSpan.textContent = '📁 Choose file or drag & drop';
            }
        });

        // optionally support dragover styling
        var wrapper = document.querySelector('.file-input-wrapper');
        wrapper.addEventListener('dragover', function(e) {
            e.preventDefault();
            wrapper.classList.add('dragover');
        });
        wrapper.addEventListener('dragleave', function() {
            wrapper.classList.remove('dragover');
        });
        wrapper.addEventListener('drop', function(e) {
            e.preventDefault();
            wrapper.classList.remove('dragover');
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                fileInput.dispatchEvent(new Event('change'));
            }
        });
    });
</script>
</body>
</html>

