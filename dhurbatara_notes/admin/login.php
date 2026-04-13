<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

$message = '';

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $message = 'Please enter email and password.';
    } else {
        // Simple admin authentication (password stored in plain text for demo purposes)
        $stmt = $conn->prepare('SELECT id, name, password FROM users WHERE email = ? AND role = "admin" LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();
        $stmt->close();

        if ($admin && $password === $admin['password']) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            header('Location: dashboard.php');
            exit;
        } else {
            $message = 'Invalid admin credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login - Dhurbatara Notes</title>
    <link rel="stylesheet" href="../css/style.css?v=3">
</head>
<body>
<header>
    <div class="wrapper">
        <h1><img src="../images/logo.png" alt="Logo" class="logo">Dhurbatara Notes - Admin Panel</h1>
        <nav>
            <a href="../index.php">Back to Site</a>
        </nav>
    </div>
</header>

<div class="wrapper">
    <main>
        <h2 class="page-title">Admin Login</h2>

        <?php if ($message !== ''): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="post" class="login-form">
            <div class="form-group">
                <label for="email">Admin Email</label>
                <input type="email" id="email" name="email" placeholder="admin@shrish.com" required>
            </div>
            <div class="form-group">
                <label for="password">Admin Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-large">🔐 Login</button>
        </form>
    </main>

    <footer>
        &copy; <?php echo date('Y'); ?> Dhurbatara Notes Sharing Site. All rights reserved.
    </footer>
</div>
</body>
</html>

