<?php
require_once __DIR__ . '/includes/database.php';

$cityId = filter_input(INPUT_GET, 'city_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$cityId) {
    http_response_code(400);
    exit('A valid destination is required.');
}

$stmt = $conn->prepare('SELECT cityid, city, region, season, days, cost FROM cities WHERE cityid = ?');
$stmt->bind_param('i', $cityId);
$stmt->execute();
$city = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$city) {
    http_response_code(404);
    exit('Destination not found.');
}

$imageFiles = [
    'chennai' => 'Chennai.jpg',
    'goa' => 'goa.jpg',
    'kerala' => 'kerala.jpg',
    'ladakh' => 'Ladakh.jpg',
    'manali' => 'Manali.jpg',
    'mumbai' => 'Mumbai.jpg',
    'pune' => 'Pune.jpg',
    'rajasthan' => 'Rajasthan.jpg',
    'sikkim' => 'sikkim.jpg',
];
$imageFile = isset($imageFiles[strtolower($city['city'])]) ? $imageFiles[strtolower($city['city'])] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($city['city']) ?> trip | Travelscapes</title>
    <link rel="stylesheet" href="<?= h(app_url('css/viewjourney.css')) ?>">
    <link rel="stylesheet" href="<?= h(app_url('css/responsive.css')) ?>">
</head>
<body>
    <header class="navbar"><a class="logo" href="<?= h(app_url('home.php')) ?>">Travelscapes</a></header>
    <main class="content-container">
        <h1><?= h($city['city']) ?></h1>
        <article class="city-card">
            <?php if ($imageFile !== ''): ?>
                <div class="city-images">
                    <img src="<?= h(app_url('Places/' . rawurlencode($imageFile))) ?>" alt="<?= h($city['city']) ?> landscape">
                </div>
            <?php endif; ?>
            <div class="city-details">
                <p><strong>Region:</strong> <?= h($city['region']) ?></p>
                <p><strong>Best season:</strong> <?= h($city['season']) ?></p>
                <p><strong>Trip length:</strong> <?= (int) $city['days'] ?> days</p>
                <p><strong>Package:</strong> ₹<?= number_format((int) $city['cost']) ?> per traveler</p>
            </div>
            <div class="view-hotels-button">
                <a class="view-button" href="<?= h(app_url('view_hotels.php?city_id=' . (int) $city['cityid'])) ?>">Choose a hotel</a>
            </div>
        </article>
        <a href="<?= h(app_url('cities.php')) ?>">Back to destinations</a>
    </main>
    <footer><p>&copy; <?= date('Y') ?> Travelscapes</p></footer>
</body>
</html>
