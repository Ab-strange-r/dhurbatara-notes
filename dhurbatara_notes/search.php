<?php
require_once __DIR__ . '/includes/db_connect.php';

// Helper function implementing Binary Search on notes by title.
// Notes array must already be sorted alphabetically by title.
// Time complexity of binary search is O(log n).
function binarySearchNotesByTitle(array $notes, string $searchTitle): int
{
    // Convert the search title to lowercase and trim spaces for case-insensitive comparison
    $searchTitle = strtolower(trim($searchTitle));

    // low and high define the current search range within the array
    $low = 0;                         // Start index of range
    $high = count($notes) - 1;        // End index of range

    // Repeat while there is a valid range to search
    while ($low <= $high) {
        // Find the middle index of the current range
        // Using intdiv to get an integer index
        $mid = intdiv($low + $high, 2);

        // Get the title at the middle index (also lowercase for case-insensitive comparison)
        $midTitle = strtolower($notes[$mid]['title']);

        // Step 1: Check if the middle element is exactly the one we are searching for
        if ($midTitle === $searchTitle) {
            // Found the target note; return its index in the array
            return $mid;
        }

        // Step 2: If search title is alphabetically smaller than mid title,
        // we know the target (if it exists) must be in the left half.
        if ($searchTitle < $midTitle) {
            // Narrow the search range to the left half by moving 'high'
            $high = $mid - 1;
        } else {
            // Step 3: Otherwise, the target must be in the right half.
            // Narrow the search range to the right half by moving 'low'
            $low = $mid + 1;
        }
    }

    // If we exit the loop, the element is not present in the array
    return -1;
}

$query = trim($_GET['q'] ?? '');
$searchBy = $_GET['search_by'] ?? 'title'; // 'title' or 'subject'
$results = [];
$binarySearchIndex = -1;
$usedBinarySearch = false;

if ($query !== '') {
    // Always fetch all approved notes sorted by title so that Binary Search can be applied on titles.
    $sql = "
        SELECT n.*, u.name AS uploader_name, 
               IFNULL(f.likes,0) AS likes, IFNULL(f.dislikes,0) AS dislikes
        FROM notes n
        LEFT JOIN users u ON n.uploaded_by = u.id
        LEFT JOIN note_feedback f ON n.id = f.note_id
        WHERE n.status = 'approved'
        ORDER BY n.title ASC
    ";
    $res = $conn->query($sql);

    $allNotes = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $allNotes[] = $row;
        }
    }

    if ($searchBy === 'title') {
        // Use Binary Search on titles (array is already sorted by title).
        $usedBinarySearch = true;
        $binarySearchIndex = binarySearchNotesByTitle($allNotes, $query);

        if ($binarySearchIndex !== -1) {
            // We found exactly one matching note by title
            $results[] = $allNotes[$binarySearchIndex];
        } else {
            // No exact title match found; optionally, we can also show "closest" matches using a simple filter
            foreach ($allNotes as $note) {
                if (stripos($note['title'], $query) !== false) {
                    $results[] = $note;
                }
            }
        }
    } else {
        // Search by subject using a simple linear scan (O(n))
        // (Main focus for Binary Search is the title search above)
        foreach ($allNotes as $note) {
            if (stripos($note['subject'], $query) !== false) {
                $results[] = $note;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search Notes - Dhurbatara Notes</title>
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
        <h2 class="page-title">Search Notes</h2>

        <form action="search.php" method="get" class="mb-3">
            <div class="form-group">
                <label for="q">Enter note title or subject</label>
                <input type="text" id="q" name="q"
                       value="<?php echo htmlspecialchars($query); ?>"
                       placeholder="e.g. Data Structures, Physics Notes" required>
            </div>
            <div class="form-group">
                <span>Search by:</span>
                <div class="radio-group">
                    <label>
                        <input type="radio" name="search_by" value="title"
                            <?php echo $searchBy === 'title' ? 'checked' : ''; ?>>
                        Title (Binary Search)
                    </label>
                    <label>
                        <input type="radio" name="search_by" value="subject"
                            <?php echo $searchBy === 'subject' ? 'checked' : ''; ?>>
                        Subject (Linear Search)
                    </label>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">🔍 Search</button>
        </form>

        <?php if ($query !== ''): ?>
            <h3 class="mt-3 mb-2">Results for "<?php echo htmlspecialchars($query); ?>"</h3>

            <?php if (count($results) > 0): ?>
                <div class="notes-grid">
                    <?php foreach ($results as $row): ?>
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
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="info-box">
                    <p>❌ No matching notes found. Try different keywords.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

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
                    <!-- feedback buttons -->
                    <div class="feedback-section">
                        <button type="button" class="btn btn-small" id="likeBtn">👍 <span id="likeCount">0</span></button>
                        <button type="button" class="btn btn-small" id="dislikeBtn">👎 <span id="dislikeCount">0</span></button>
                    </div>
                    <div class="preview-frame-wrapper">
                        <iframe id="previewFrame" src="" frameborder="0"></iframe>
                    </div>
                    <!-- comments area -->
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
                
                // show type abbreviation instead of emoji icon
                document.querySelector('.preview-icon').textContent = fileType.toUpperCase();
                document.querySelector('.preview-icon').style.fontSize = '3rem';
                document.querySelector('.preview-icon').style.textAlign = 'center';
                document.querySelector('.preview-icon').style.marginBottom = '1.5rem';
                
                // choose preview source: direct file for PDFs; for others try Microsoft viewer if accessible
                const fileUrl = 'uploads/' + encodeURIComponent(fileName);
                const frame = document.getElementById('previewFrame');
                const unsupportedMsg = document.getElementById('previewUnsupported');
                if (fileType.toLowerCase() === 'pdf') {
                    // browser can natively show PDF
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
                
                // load feedback counts & comments
                loadFeedback(id);
                loadComments(id);
                setupCommentForm(id);
                document.getElementById('likeBtn').onclick = () => vote(id, 'like');
                document.getElementById('dislikeBtn').onclick = () => vote(id, 'dislike');

                document.getElementById('previewModal').style.display = 'block';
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
                return text.replace(/[&<>"']/g, function (m) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
                });
            }
            
            function closePreview() {
                document.getElementById('previewModal').style.display = 'none';
                document.getElementById('previewFrame').src = '';
            }
            
            window.onclick = function(event) {
                const modal = document.getElementById('previewModal');
                if (event.target == modal) {
                    closePreview();
                }
            }
        </script>

        <div class="info-box mt-4">
            <strong>Search Results:</strong> Found <?php echo count($results); ?> matching notes.
        </div>
    </main>

    <footer>
        &copy; <?php echo date('Y'); ?> Dhurbatara Notes Sharing Site. All rights reserved.
    </footer>
</div>
</body>
</html>

