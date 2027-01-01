<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/../includes/database.php';

$result = $conn->query('SELECT srno, Admin_Name FROM admin_login ORDER BY Admin_Name');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administrators | Travelscapes</title>
    <link rel="stylesheet" href="../css/adminusers.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body>
    <a href="admindashboard.php" class="back-button">Back to dashboard</a>
    <main class="table-container">
        <h1>Administrators</h1>
        <p>Total administrators: <?= (int) $result->num_rows ?></p>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>ID</th><th>Admin name</th></tr></thead>
                <tbody>
                <?php while ($admin = $result->fetch_assoc()): ?>
                    <tr><td><?= (int) $admin['srno'] ?></td><td><?= h($admin['Admin_Name']) ?></td></tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
