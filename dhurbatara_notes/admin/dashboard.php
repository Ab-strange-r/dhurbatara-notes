<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Fetch basic statistics for admin dashboard
$totalNotes = 0;
$pendingNotes = 0;
$approvedNotes = 0;
$rejectedNotes = 0;
$totalDownloads = 0;

$res = $conn->query('SELECT COUNT(*) AS cnt FROM notes');
if ($res && $row = $res->fetch_assoc()) {
    $totalNotes = (int)$row['cnt'];
}

$res = $conn->query("SELECT COUNT(*) AS cnt FROM notes WHERE status = 'pending'");
if ($res && $row = $res->fetch_assoc()) {
    $pendingNotes = (int)$row['cnt'];
}

$res = $conn->query("SELECT COUNT(*) AS cnt FROM notes WHERE status = 'approved'");
if ($res && $row = $res->fetch_assoc()) {
    $approvedNotes = (int)$row['cnt'];
}

$res = $conn->query("SELECT COUNT(*) AS cnt FROM notes WHERE status = 'rejected'");
if ($res && $row = $res->fetch_assoc()) {
    $rejectedNotes = (int)$row['cnt'];
}

$res = $conn->query('SELECT SUM(downloads) AS total_downloads FROM notes');
if ($res) {
    $row = $res->fetch_assoc();
    if ($row && $row['total_downloads'] !== null) {
        $totalDownloads = (int)$row['total_downloads'];
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Dhurbatara Notes</title>
    <link rel="stylesheet" href="../css/style.css?v=3">
</head>
<body>
<header>
    <div class="wrapper">
        <h1><img src="../images/logo.png" alt="Logo" class="logo">Dhurbatara Notes - Admin Panel</h1>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="manage_notes.php">Manage Notes</a>
            <a href="?logout=1">Logout (<?php echo htmlspecialchars($_SESSION['admin_name']); ?>)</a>
        </nav>
    </div>
</header>

<div class="wrapper">
    <main>
        <h2 class="page-title">Dashboard</h2>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>📊 Total Notes</h3>
                <p><?php echo $totalNotes; ?></p>
            </div>
            <div class="stat-card">
                <h3>⏳ Pending Approval</h3>
                <p><?php echo $pendingNotes; ?></p>
            </div>
            <div class="stat-card">
                <h3>✅ Approved Notes</h3>
                <p><?php echo $approvedNotes; ?></p>
            </div>
            <div class="stat-card">
                <h3>❌ Rejected Notes</h3>
                <p><?php echo $rejectedNotes; ?></p>
            </div>
            <div class="stat-card">
                <h3>⬇️ Total Downloads</h3>
                <p><?php echo $totalDownloads; ?></p>
            </div>
        </div>

        <div class="info-box mt-3">
            <strong>📋 Admin Dashboard:</strong> Review and manage all uploaded notes from the <strong>Manage Notes</strong> section. Approve submissions to make them visible to students, reject inappropriate content, or delete files as needed. Track download statistics and user activity.
        </div>
    </main>

    <footer>
        &copy; <?php echo date('Y'); ?> Dhurbatara Notes Sharing Site. All rights reserved.
    </footer>
</div>
</body>
</html>

