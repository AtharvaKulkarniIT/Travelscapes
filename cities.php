<?php
require_once __DIR__ . '/includes/database.php';

$allowedRegions = ['North', 'South', 'East', 'West', 'Central', 'North-East', 'North-West'];
$allowedSeasons = ['Winter', 'Summer', 'Monsoon', 'Spring', 'Autumn'];
$allowedDays = ['3', '5', '7'];
$readFilter = function ($key, $allowed) {
    if (!isset($_POST[$key]) || !is_array($_POST[$key])) {
        return [];
    }

    $values = array_values(array_filter($_POST[$key], 'is_string'));
    return array_values(array_intersect($allowed, $values));
};

$selectedRegions = $readFilter('region', $allowedRegions);
$selectedSeasons = $readFilter('season', $allowedSeasons);
$selectedDays = $readFilter('days', $allowedDays);
$conditions = [];
$parameters = [];
$types = '';

foreach ([
    ['region', $selectedRegions, 's'],
    ['season', $selectedSeasons, 's'],
    ['days', $selectedDays, 'i'],
] as [$column, $values, $type]) {
    if (!$values) {
        continue;
    }
    $conditions[] = $column . ' IN (' . implode(',', array_fill(0, count($values), '?')) . ')';
    foreach ($values as $value) {
        $parameters[] = $type === 'i' ? (int) $value : $value;
        $types .= $type;
    }
}

$sql = 'SELECT cityid, city, region, season, days, cost FROM cities';
if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY city';
$stmt = $conn->prepare($sql);
if ($parameters) {
    $bindArguments = [$types];
    foreach ($parameters as $key => $value) {
        $bindArguments[] = &$parameters[$key];
    }
    call_user_func_array([$stmt, 'bind_param'], $bindArguments);
}
$stmt->execute();
$cities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Travel packages | Travelscapes</title>
    <link rel="stylesheet" href="<?= h(app_url('css/cities.css')) ?>">
    <link rel="stylesheet" href="<?= h(app_url('css/responsive.css')) ?>">
</head>
<body>
    <header class="navbar">
        <a class="logo" href="<?= h(app_url('home.php')) ?>">Travelscapes</a>
        <a href="<?= h(app_url('Login/login.php')) ?>">Sign in to book</a>
    </header>
    <main class="content-container">
        <h1>Find your next trip</h1>
        <form method="post" action="<?= h(app_url('cities.php')) ?>" class="filter-form">
            <div class="filter-box">
                <fieldset>
                    <legend>Region</legend>
                    <?php foreach ($allowedRegions as $region): ?>
                        <label><input type="checkbox" name="region[]" value="<?= h($region) ?>" <?= in_array($region, $selectedRegions, true) ? 'checked' : '' ?>> <?= h($region) ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <fieldset>
                    <legend>Season</legend>
                    <?php foreach ($allowedSeasons as $season): ?>
                        <label><input type="checkbox" name="season[]" value="<?= h($season) ?>" <?= in_array($season, $selectedSeasons, true) ? 'checked' : '' ?>> <?= h($season) ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <fieldset>
                    <legend>Duration</legend>
                    <?php foreach ($allowedDays as $days): ?>
                        <label><input type="checkbox" name="days[]" value="<?= h($days) ?>" <?= in_array($days, $selectedDays, true) ? 'checked' : '' ?>> <?= h($days) ?> days</label>
                    <?php endforeach; ?>
                </fieldset>
            </div>
            <button type="submit">Apply filters</button>
        </form>

        <div class="table-scroll">
            <table>
                <thead><tr><th>Destination</th><th>Region</th><th>Best season</th><th>Days</th><th>From</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($cities as $city): ?>
                    <tr>
                        <td><?= h($city['city']) ?></td>
                        <td><?= h($city['region']) ?></td>
                        <td><?= h($city['season']) ?></td>
                        <td><?= (int) $city['days'] ?></td>
                        <td>₹<?= number_format((int) $city['cost']) ?></td>
                        <td><a class="view-button" href="<?= h(app_url('viewjourney.php?city_id=' . (int) $city['cityid'])) ?>">Explore</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$cities): ?><tr><td colspan="6">No destinations match those filters.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
    <footer><p>&copy; <?= date('Y') ?> Travelscapes</p></footer>
</body>
</html>
