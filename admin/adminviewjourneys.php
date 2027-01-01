<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/../includes/database.php';

$regions = ['North', 'South', 'East', 'West', 'Central', 'North-East', 'North-West'];
$seasons = ['Winter', 'Summer', 'Monsoon', 'Spring', 'Autumn'];
$daysOptions = ['3', '5', '7'];
$selectedRegions = [];
$selectedSeasons = [];
$selectedDays = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    verify_csrf();
    $deleteId = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$deleteId) {
        http_response_code(400);
        exit('Invalid journey.');
    }

    $stmt = $conn->prepare('DELETE FROM cities WHERE cityid = ?');
    $stmt->bind_param('i', $deleteId);
    $stmt->execute();
    $_SESSION['journey_notice'] = $stmt->affected_rows === 1 ? 'Journey deleted.' : 'Journey not found.';
    $stmt->close();
    header('Location: adminviewjourneys.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $regionInput = isset($_POST['region']) && is_array($_POST['region']) ? array_values(array_filter($_POST['region'], 'is_string')) : [];
    $seasonInput = isset($_POST['season']) && is_array($_POST['season']) ? array_values(array_filter($_POST['season'], 'is_string')) : [];
    $daysInput = isset($_POST['days']) && is_array($_POST['days']) ? array_values(array_filter($_POST['days'], 'is_string')) : [];
    $selectedRegions = array_values(array_intersect($regions, $regionInput));
    $selectedSeasons = array_values(array_intersect($seasons, $seasonInput));
    $selectedDays = array_values(array_intersect($daysOptions, $daysInput));
}

$conditions = [];
$parameters = [];
$types = '';
foreach ([
    ['region', $selectedRegions],
    ['season', $selectedSeasons],
    ['days', $selectedDays],
] as [$column, $values]) {
    if (!$values) {
        continue;
    }
    $conditions[] = $column . ' IN (' . implode(',', array_fill(0, count($values), '?')) . ')';
    foreach ($values as $value) {
        $parameters[] = $column === 'days' ? (int) $value : $value;
        $types .= $column === 'days' ? 'i' : 's';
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
$journeys = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$notice = isset($_SESSION['journey_notice']) ? (string) $_SESSION['journey_notice'] : '';
unset($_SESSION['journey_notice']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Journeys | Travelscapes</title>
    <link rel="stylesheet" href="../css/adminviewjourneys.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body>
    <main class="content-container">
        <a class="back" href="admindashboard.php">Back to dashboard</a>
        <h1>City journeys</h1>
        <?php if ($notice !== ''): ?><p role="status"><?= h($notice) ?></p><?php endif; ?>
        <form method="post" action="adminviewjourneys.php" class="filter-form">
            <h2>Filter journeys</h2>
            <div class="filter-box">
                <fieldset>
                    <legend>Region</legend>
                    <?php foreach ($regions as $region): ?>
                        <label><input type="checkbox" name="region[]" value="<?= h($region) ?>" <?= in_array($region, $selectedRegions, true) ? 'checked' : '' ?>> <?= h($region) ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <fieldset>
                    <legend>Season</legend>
                    <?php foreach ($seasons as $season): ?>
                        <label><input type="checkbox" name="season[]" value="<?= h($season) ?>" <?= in_array($season, $selectedSeasons, true) ? 'checked' : '' ?>> <?= h($season) ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <fieldset>
                    <legend>Days</legend>
                    <?php foreach ($daysOptions as $days): ?>
                        <label><input type="checkbox" name="days[]" value="<?= h($days) ?>" <?= in_array($days, $selectedDays, true) ? 'checked' : '' ?>> <?= h($days) ?></label>
                    <?php endforeach; ?>
                </fieldset>
            </div>
            <button type="submit">Apply filters</button>
        </form>

        <div class="table-scroll">
            <table>
                <thead><tr><th>ID</th><th>City</th><th>Region</th><th>Season</th><th>Days</th><th>Package price</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($journeys as $journey): ?>
                    <tr>
                        <td><?= (int) $journey['cityid'] ?></td>
                        <td><?= h($journey['city']) ?></td>
                        <td><?= h($journey['region']) ?></td>
                        <td><?= h($journey['season']) ?></td>
                        <td><?= (int) $journey['days'] ?></td>
                        <td>₹<?= number_format((int) $journey['cost']) ?></td>
                        <td>
                            <form method="post" action="adminviewjourneys.php" onsubmit="return confirm('Delete this journey?');">
                                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                <input type="hidden" name="delete_id" value="<?= (int) $journey['cityid'] ?>">
                                <button type="submit" class="delete-button">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$journeys): ?><tr><td colspan="7">No journeys match these filters.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="addjourney-form.php" class="insert-button">Add journey</a>
    </main>
</body>
</html>
