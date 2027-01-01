<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_user();
require_once __DIR__ . '/includes/database.php';

$hotelId = filter_input(INPUT_GET, 'hotel_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$hotelId) {
    http_response_code(400);
    exit('A valid hotel is required.');
}

$stmt = $conn->prepare(
    'SELECT h.hotelid, h.hotel, h.cost AS hotel_cost, ROUND(h.cost * 100) AS hotel_cost_minor,
            c.cityid, c.city, c.days, c.cost AS package_cost,
            (ROUND(h.cost * 100) + c.cost * c.days * 100) AS per_traveler_minor
     FROM hotels h
     INNER JOIN cities c ON c.cityid = h.cityid
     WHERE h.hotelid = ?'
);
$stmt->bind_param('i', $hotelId);
$stmt->execute();
$hotel = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$hotel) {
    http_response_code(404);
    exit('The selected hotel could not be found.');
}

$_SESSION['checkout_nonce'] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book <?= h($hotel['city']) ?> | Travelscapes</title>
    <link rel="stylesheet" href="<?= h(app_url('css/booking.css')) ?>">
</head>
<body>
    <main class="booking-shell">
        <a class="brand" href="<?= h(app_url('home.php')) ?>">Travelscapes</a>
        <section class="booking-card">
            <p class="eyebrow">YOUR NEXT ADVENTURE</p>
            <h1>Book <?= h($hotel['city']) ?></h1>
            <p class="subtitle"><?= h($hotel['hotel']) ?> · <?= (int) $hotel['days'] ?> days</p>

            <dl class="price-breakdown">
                <div><dt>Travel package</dt><dd>₹<?= number_format((int) $hotel['package_cost'], 2) ?></dd></div>
                <div><dt>Accommodation (<?= (int) $hotel['days'] ?> nights)</dt><dd>₹<?= number_format(((int) $hotel['hotel_cost_minor'] * (int) $hotel['days']) / 100, 2) ?></dd></div>
                <div class="price-total"><dt>Price per traveler</dt><dd>₹<?= number_format((int) $hotel['per_traveler_minor'] / 100, 2) ?></dd></div>
            </dl>

            <?php if (isset($_GET['error'])): ?>
                <p class="form-error" role="alert">We couldn't start checkout. Please review your booking and try again.</p>
            <?php endif; ?>

            <form method="post" action="<?= h(app_url('payments/create-checkout-session.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="checkout_nonce" value="<?= h($_SESSION['checkout_nonce']) ?>">
                <input type="hidden" name="hotel_id" value="<?= (int) $hotel['hotelid'] ?>">
                <label for="travelers">Number of travelers</label>
                <input id="travelers" name="travelers" type="number" min="1" max="8" value="1" required>
                <p class="secure-note">Payment is securely processed by Stripe. Final pricing is verified on our server.</p>
                <button type="submit">Continue to secure payment</button>
            </form>
        </section>
    </main>
</body>
</html>
