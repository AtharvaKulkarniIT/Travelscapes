<?php
require_once __DIR__ . '/includes/database.php';

$cityId = filter_input(INPUT_GET, 'city_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$cityId) {
    http_response_code(400);
    exit('A valid destination is required.');
}

$stmt = $conn->prepare('SELECT cityid, city FROM cities WHERE cityid = ?');
$stmt->bind_param('i', $cityId);
$stmt->execute();
$city = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$city) {
    http_response_code(404);
    exit('Destination not found.');
}

$selectedCost = isset($_POST['cost']) && is_string($_POST['cost']) ? $_POST['cost'] : 'all';
$selectedRating = isset($_POST['ratings']) && is_string($_POST['ratings']) ? $_POST['ratings'] : 'all';
$costFilters = [
    'less' => ['cost < ?', [3000]],
    'between' => ['cost BETWEEN ? AND ?', [3000, 6000]],
    'above' => ['cost > ?', [6000]],
];
$ratingFilters = [
    'below' => ['ratings < ?', [3]],
    'above' => ['ratings >= ?', [3]],
];
$conditions = ['cityid = ?'];
$parameters = [$cityId];
$types = 'i';

if (isset($costFilters[$selectedCost])) {
    $conditions[] = $costFilters[$selectedCost][0];
    foreach ($costFilters[$selectedCost][1] as $value) {
        $parameters[] = $value;
        $types .= 'i';
    }
}
if (isset($ratingFilters[$selectedRating])) {
    $conditions[] = $ratingFilters[$selectedRating][0];
    foreach ($ratingFilters[$selectedRating][1] as $value) {
        $parameters[] = $value;
        $types .= 'i';
    }
}

$stmt = $conn->prepare(
    'SELECT hotelid, hotel, cost, amenities, ratings
     FROM hotels WHERE ' . implode(' AND ', $conditions) . ' ORDER BY cost, hotel'
);
$bindArguments = [$types];
foreach ($parameters as $key => $value) {
    $bindArguments[] = &$parameters[$key];
}
call_user_func_array([$stmt, 'bind_param'], $bindArguments);
$stmt->execute();
$hotels = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hotels in <?= h($city['city']) ?> | Travelscapes</title>
    <link rel="stylesheet" href="<?= h(app_url('css/hotels.css')) ?>">
    <link rel="stylesheet" href="<?= h(app_url('css/responsive.css')) ?>">
</head>
<body>
    <header class="navbar"><a class="logo" href="<?= h(app_url('home.php')) ?>">Travelscapes</a></header>
    <main class="content-container">
        <h1>Stay in <?= h($city['city']) ?></h1>
        <form method="post" action="<?= h(app_url('view_hotels.php?city_id=' . (int) $cityId)) ?>" class="filter-container">
            <label class="filter-select">Price
                <select name="cost">
                    <option value="all" <?= $selectedCost === 'all' ? 'selected' : '' ?>>Any price</option>
                    <option value="less" <?= $selectedCost === 'less' ? 'selected' : '' ?>>Under ₹3,000</option>
                    <option value="between" <?= $selectedCost === 'between' ? 'selected' : '' ?>>₹3,000–₹6,000</option>
                    <option value="above" <?= $selectedCost === 'above' ? 'selected' : '' ?>>Over ₹6,000</option>
                </select>
            </label>
            <label class="filter-select">Rating
                <select name="ratings">
                    <option value="all" <?= $selectedRating === 'all' ? 'selected' : '' ?>>Any rating</option>
                    <option value="below" <?= $selectedRating === 'below' ? 'selected' : '' ?>>Below 3</option>
                    <option value="above" <?= $selectedRating === 'above' ? 'selected' : '' ?>>3 and above</option>
                </select>
            </label>
            <button type="submit">Apply filters</button>
        </form>

        <div class="table-scroll">
            <table>
                <thead><tr><th>Hotel</th><th>Amenities</th><th>Price/night</th><th>Rating</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($hotels as $hotel): ?>
                    <tr>
                        <td><?= h($hotel['hotel']) ?></td>
                        <td><?= nl2br(h($hotel['amenities'] ?: 'No amenities listed')) ?></td>
                        <td>₹<?= number_format((float) $hotel['cost'], 2) ?></td>
                        <td><?= $hotel['ratings'] === null ? 'Not rated' : (int) $hotel['ratings'] . ' / 5' ?></td>
                        <td><a class="book-button" href="<?= h(app_url('bookingform.php?hotel_id=' . (int) $hotel['hotelid'])) ?>">Book this stay</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$hotels): ?><tr><td colspan="5">No hotels match those filters.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="<?= h(app_url('viewjourney.php?city_id=' . (int) $cityId)) ?>">Back to destination</a>
    </main>
    <footer><p>&copy; <?= date('Y') ?> Travelscapes</p></footer>
</body>
</html>
