<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . app_url('admin/admindashboard.php'));
    exit();
}

$loginFailed = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    require_once __DIR__ . '/../includes/database.php';

    $adminName = isset($_POST['AdminName']) && is_string($_POST['AdminName']) ? trim($_POST['AdminName']) : '';
    $password = isset($_POST['AdminPassword']) && is_string($_POST['AdminPassword']) ? $_POST['AdminPassword'] : '';
    if ($adminName !== '' && $password !== '') {
        $stmt = $conn->prepare('SELECT srno, Admin_Name, Admin_Password FROM admin_login WHERE Admin_Name = ? LIMIT 1');
        $stmt->bind_param('s', $adminName);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin && password_verify($password, $admin['Admin_Password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (string) $admin['srno'];
            $_SESSION['AdminLoginId'] = $admin['Admin_Name'];
            header('Location: ' . app_url('admin/admindashboard.php'));
            exit();
        }
    }
    $loginFailed = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin Login | Travelscapes</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="<?= h(app_url('css/adminlogin.css')) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
</head>
<body>
    <main class="login-form">
        <a href="<?= h(app_url('home.php')) ?>" class="back-button">Back to Home</a>
        <h1>Admin Login</h1>
        <?php if ($loginFailed): ?><p role="alert">The username or password is incorrect.</p><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <div class="input-field">
                <i class="bi bi-person-circle" aria-hidden="true"></i>
                <input type="text" placeholder="Admin Username" name="AdminName" autocomplete="username" required>
            </div>
            <div class="input-field">
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                <input type="password" placeholder="Password" name="AdminPassword" autocomplete="current-password" required>
            </div>
            <button type="submit">Sign In</button>
        </form>
    </main>
</body>
</html>
