<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/../includes/database.php';

$result = $conn->query('SELECT usersid, usersEmail, usersuid FROM login ORDER BY usersid');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Users | Travelscapes</title>
    <link rel="stylesheet" href="../css/adminviewusers.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body>
    <main class="content-container">
        <a href="admindashboard.php">Back to dashboard</a>
        <h1>User accounts</h1>
        <div class="table-scroll">
            <table>
                <thead><tr><th>User ID</th><th>Email</th><th>Username</th></tr></thead>
                <tbody>
                <?php while ($user = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int) $user['usersid'] ?></td>
                        <td><?= h($user['usersEmail']) ?></td>
                        <td><?= h($user['usersuid']) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
