<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add journey | Travelscapes</title>
    <link rel="stylesheet" href="../css/addjourney.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body>
    <main class="content-container">
        <a href="adminviewjourneys.php">Back to journeys</a>
        <h1>Add journey</h1>
        <form method="post" action="addjourney.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <label for="city">City</label>
            <input type="text" id="city" name="city" maxlength="255" required>
            <label for="region">Region</label>
            <select id="region" name="region" required>
                <option value="">Select a region</option>
                <?php foreach (['North', 'South', 'East', 'West', 'Central', 'North-East', 'North-West'] as $region): ?>
                    <option value="<?= h($region) ?>"><?= h($region) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="season">Season</label>
            <select id="season" name="season" required>
                <option value="">Select a season</option>
                <?php foreach (['Winter', 'Summer', 'Monsoon', 'Spring', 'Autumn'] as $season): ?>
                    <option value="<?= h($season) ?>"><?= h($season) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="days">Days</label>
            <input type="number" id="days" name="days" min="1" max="30" required>
            <label for="cost">Package price (INR)</label>
            <input type="number" id="cost" name="cost" min="1" max="99999999" required>
            <button type="submit">Save journey</button>
        </form>
    </main>
</body>
</html>
