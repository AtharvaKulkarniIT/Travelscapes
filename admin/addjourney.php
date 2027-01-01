<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/../includes/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: addjourney-form.php');
    exit();
}

verify_csrf();
$city = isset($_POST['city']) && is_string($_POST['city']) ? trim($_POST['city']) : '';
$region = isset($_POST['region']) && is_string($_POST['region']) ? trim($_POST['region']) : '';
$season = isset($_POST['season']) && is_string($_POST['season']) ? trim($_POST['season']) : '';
$days = filter_input(INPUT_POST, 'days', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 30]]);
$cost = filter_input(INPUT_POST, 'cost', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99999999]]);
$allowedRegions = ['North', 'South', 'East', 'West', 'Central', 'North-East', 'North-West'];
$allowedSeasons = ['Winter', 'Summer', 'Monsoon', 'Spring', 'Autumn'];

if ($city === '' || strlen($city) > 255 || !in_array($region, $allowedRegions, true) || !in_array($season, $allowedSeasons, true) || !$days || !$cost) {
    http_response_code(422);
    exit('Enter a valid city, region, season, duration, and package price.');
}

$stmt = $conn->prepare('INSERT INTO cities (city, region, season, days, cost) VALUES (?, ?, ?, ?, ?)');
$stmt->bind_param('sssii', $city, $region, $season, $days, $cost);
$stmt->execute();
$stmt->close();

header('Location: adminviewjourneys.php');
exit();
