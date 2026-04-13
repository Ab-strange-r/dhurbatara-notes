<?php
require_once __DIR__ . '/includes/db_connect.php';

// Fetch all approved notes sorted alphabetically by title
$sql = "
    SELECT n.*, u.name AS uploader_name,
           IFNULL(f.likes,0) AS likes, IFNULL(f.dislikes,0) AS dislikes
    FROM notes n
    LEFT JOIN users u ON n.uploaded_by = u.id
    LEFT JOIN note_feedback f ON n.id = f.note_id
    WHERE n.status = 'approved'
    ORDER BY n.title ASC
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dhurbatara Notes Sharing Site</title>
    <link rel="stylesheet" href="css/style.css?v=4">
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
        <h2 class="page-title">Available Notes</h2>

        <p class="mb-2">
            A simple and smart platform for students to explore, download, and share study notes. Built with efficient algorithms to organize resources and improve the learning experience.
        </p>

        <form action="search.php" method="get" class="mt-3 mb-3">
            <div class="form-group">
                <label for="q">Search notes</label>
                <input type="text" id="q" name="q" placeholder="Enter note title or subject" required>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>

        <?php if ($result && $result->num_rows > 0): ?>
            <div class="notes-grid">
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="note-card">
                        <?php
                            $fileExt = strtolower(pathinfo($row['file_name'], PATHINFO_EXTENSION));
                            $fileIcon = ['pdf' => '📕', 'pptx' => '📊', 'docx' => '📄'][$fileExt] ?? '📄';
                            $filePath = __DIR__ . '/uploads/' . $row['file_name'];
                            $fileSize = file_exists($filePath) ? filesize($filePath) : 0;
                            $fileSizeFormatted = $fileSize > 1048576 ? round($fileSize / 1048576, 1) . ' MB' : round($fileSize / 1024, 1) . ' KB';
                        ?>
                        <div class="note-header">
                            <div class="note-icon file-icon-large"><?php echo $fileIcon; ?></div>
                            <div class="note-title-section">
                                <h3 class="note-title"><?php echo htmlspecialchars($row['title']); ?></h3>
                                <span class="note-subject"><?php echo htmlspecialchars($row['subject']); ?></span>
                            </div>
                        </div>
                        <div class="file-info-box">
                            <div class="file-type-badge"><?php echo strtoupper($fileExt); ?></div>
                            <div class="file-size"><?php echo $fileSizeFormatted; ?></div>
                        </div>
                        <div class="note-meta">
                            <div class="meta-item">
                                <span class="meta-label">📝 Author:</span>
                                <span class="meta-value"><?php echo htmlspecialchars($row['uploader_name'] ?? 'Unknown'); ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">📅 Uploaded:</span>
                                <span class="meta-value"><?php echo htmlspecialchars($row['upload_date']); ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">⬇️ Downloads:</span>
                                <span class="meta-value"><?php echo (int)$row['downloads']; ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">👍 Likes:</span>
                                <span class="meta-value"><?php echo (int)$row['likes']; ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">👎 Dislikes:</span>
                                <span class="meta-value"><?php echo (int)$row['dislikes']; ?></span>
                            </div>
                        </div>
                        <div class="button-group">
                            <button type="button" class="btn btn-secondary" onclick="showPreview(<?php echo (int)$row['id']; ?>, '<?php echo htmlspecialchars($row['title']); ?>', '<?php echo $fileExt; ?>', '<?php echo $fileSizeFormatted; ?>', '<?php echo htmlspecialchars($row['uploader_name'] ?? 'Unknown'); ?>', '<?php echo $row['file_name']; ?>')">Preview</button>
                            <a class="btn btn-primary" href="download.php?id=<?php echo (int)$row['id']; ?>">Download</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="info-box">
                <p>No notes are available yet. <a href="upload.php" style="color: var(--accent); text-decoration: underline;">Be the first to upload a note</a>!</p>
            </div>
        <?php endif; ?>
    </main>

    <!-- File Preview Modal -->
    <div id="previewModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closePreview()">&times;</span>
            <div class="modal-header">
                <h2 id="previewTitle"></h2>
            </div>
            <div class="modal-body">
                <div class="preview-icon"></div>
                <div class="preview-info">
                    <p><strong>File Type:</strong> <span id="previewFileType"></span></p>
                    <p><strong>File Size:</strong> <span id="previewFileSize"></span></p>
                    <p><strong>Author:</strong> <span id="previewAuthor"></span></p>
                </div>
                <p id="previewUnsupported" class="info-box" style="display: none;">
                    ⚠️ Preview not available for this file type. Please download the note to view it.
                </p>
                <div class="feedback-section">
                    <button type="button" class="btn btn-small" id="likeBtn">👍 <span id="likeCount">0</span></button>
                    <button type="button" class="btn btn-small" id="dislikeBtn">👎 <span id="dislikeCount">0</span></button>
                </div>
                <div class="preview-frame-wrapper">
                    <iframe id="previewFrame" src="" frameborder="0"></iframe>
                </div>
                <div class="comments-section">
                    <h4>Comments</h4>
                    <div id="commentsList"></div>
                    <form id="commentForm">
                        <input type="text" id="commentName" placeholder="Your name" required>
                        <textarea id="commentText" placeholder="Write a comment..." required></textarea>
                        <button type="submit" class="btn btn-primary btn-small">Post Comment</button>
                    </form>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closePreview()">Close</button>
                <a id="downloadBtn" class="btn btn-primary" href="#">Download</a>
            </div>
        </div>
    </div>

    <script>
        function showPreview(id, title, fileType, fileSize, author, fileName) {
            document.getElementById('previewTitle').textContent = title;
            document.getElementById('previewFileType').textContent = fileType.toUpperCase();
            document.getElementById('previewFileSize').textContent = fileSize;
            document.getElementById('previewAuthor').textContent = author;
            document.getElementById('downloadBtn').href = 'download.php?id=' + id;
            
            // Show file type abbreviation instead of emoji
            document.querySelector('.preview-icon').textContent = fileType.toUpperCase();
            document.querySelector('.preview-icon').style.fontSize = '3rem';
            document.querySelector('.preview-icon').style.textAlign = 'center';
            document.querySelector('.preview-icon').style.marginBottom = '1.5rem';
            
            // choose preview source: direct file for PDFs; for others try Microsoft viewer if accessible
            const fileUrl = 'uploads/' + encodeURIComponent(fileName);
            const frame = document.getElementById('previewFrame');
            const unsupportedMsg = document.getElementById('previewUnsupported');
            if (fileType.toLowerCase() === 'pdf') {
                frame.src = fileUrl;
                frame.style.display = 'block';
                unsupportedMsg.style.display = 'none';
            } else {
                const host = window.location.hostname;
                if (host === 'localhost' || host === '127.0.0.1') {
                    frame.src = '';
                    frame.style.display = 'none';
                    unsupportedMsg.style.display = 'block';
                } else {
                    const officeUrl = 'https://view.officeapps.live.com/op/view.aspx?src=' +
                        encodeURIComponent(window.location.origin + '/dhurbatara_notes/' + fileUrl);
                    frame.src = officeUrl;
                    frame.style.display = 'block';
                    unsupportedMsg.style.display = 'none';
                }
            }
            
            // feedback/comments load and handlers
            loadFeedback(id);
            loadComments(id);
            setupCommentForm(id);
            document.getElementById('likeBtn').onclick = () => vote(id, 'like');
            document.getElementById('dislikeBtn').onclick = () => vote(id, 'dislike');
            
            document.getElementById('previewModal').style.display = 'block';
        }
        
        function closePreview() {
            document.getElementById('previewModal').style.display = 'none';
            document.getElementById('previewFrame').src = '';
        }
        
        function loadFeedback(noteId) {
            fetch('feedback.php?note_id=' + noteId)
                .then(r => r.json())
                .then(data => {
                    document.getElementById('likeCount').textContent = data.likes;
                    document.getElementById('dislikeCount').textContent = data.dislikes;
                });
        }

        function vote(noteId, action) {
            fetch('feedback.php', {
                method: 'POST',
                body: new URLSearchParams({ note_id: noteId, action: action })
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('likeCount').textContent = data.likes;
                        document.getElementById('dislikeCount').textContent = data.dislikes;
                    }
                });
        }

        function loadComments(noteId) {
            fetch('comments.php?note_id=' + noteId)
                .then(r => r.json())
                .then(arr => {
                    const container = document.getElementById('commentsList');
                    container.innerHTML = '';
                    arr.forEach(c => {
                        const div = document.createElement('div');
                        div.className = 'comment-item';
                        div.innerHTML = '<strong>' + escapeHtml(c.name) + '</strong> <em>' + c.created_at + '</em><p>' + escapeHtml(c.comment) + '</p>';
                        container.appendChild(div);
                    });
                });
        }

        function setupCommentForm(noteId) {
            const form = document.getElementById('commentForm');
            form.onsubmit = function (e) {
                e.preventDefault();
                const name = document.getElementById('commentName').value.trim();
                const comment = document.getElementById('commentText').value.trim();
                if (!name || !comment) return;
                fetch('comments.php', {
                    method: 'POST',
                    body: new URLSearchParams({ note_id: noteId, name: name, comment: comment })
                })
                    .then(r => r.json())
                    .then(resp => {
                        if (resp.success) {
                            form.reset();
                            loadComments(noteId);
                        } else {
                            alert(resp.message);
                        }
                    });
            };
        }

        function escapeHtml(text) {
            return text.replace(/[&<>\"']/g, function (m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '\"': '&quot;', "'": '&#39;' }[m];
            });
        }

        window.onclick = function(event) {
            const modal = document.getElementById('previewModal');
            if (event.target == modal) {
                closePreview();
            }
        }
    </script>

    <footer>
        &copy; <?php echo date('Y'); ?> Dhurbatara Notes Sharing Site. All rights reserved.
    </footer>
</div>
</body>
</html>