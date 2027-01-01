<?php
require_once __DIR__ . '/../includes/auth.php';
require_user();
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/stripe.php';

$sessionId = isset($_GET['session_id']) ? (string) $_GET['session_id'] : '';
if (!preg_match('/^cs_(test|live)_[A-Za-z0-9]+$/', $sessionId)) {
    http_response_code(400);
    exit('Invalid checkout session.');
}

$userId = (int) $_SESSION['usersid'];
$stmt = $conn->prepare(
    'SELECT booking_id, amount_minor, currency, status
     FROM bookings
     WHERE stripe_checkout_session_id = ? AND user_id = ?'
);
$stmt->bind_param('si', $sessionId, $userId);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}

$paymentVerified = false;
try {
    $session = stripe_api_request('GET', '/v1/checkout/sessions/' . rawurlencode($sessionId));
    $paymentVerified = isset($session['id'], $session['payment_status'], $session['amount_total'], $session['currency'], $session['metadata']['booking_id'])
        && $session['id'] === $sessionId
        && $session['payment_status'] === 'paid'
        && strtolower($session['currency']) === $booking['currency']
        && (int) $session['amount_total'] === (int) $booking['amount_minor']
        && (string) $session['metadata']['booking_id'] === (string) $booking['booking_id'];
} catch (RuntimeException $exception) {
    error_log('Checkout verification failed for booking ' . $booking['booking_id'] . ': ' . $exception->getMessage());
}

if ($paymentVerified && $booking['status'] !== 'paid') {
    $stmt = $conn->prepare(
        "UPDATE bookings SET status = 'paid'
         WHERE booking_id = ? AND user_id = ? AND stripe_checkout_session_id = ?"
    );
    $stmt->bind_param('iis', $booking['booking_id'], $userId, $sessionId);
    $stmt->execute();
    $stmt->close();
    $booking['status'] = 'paid';
}

$confirmed = $paymentVerified || $booking['status'] === 'paid';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $confirmed ? 'Booking confirmed' : 'Payment pending' ?> | Travelscapes</title>
    <link rel="stylesheet" href="<?= h(app_url('css/booking.css')) ?>">
</head>
<body>
    <main class="booking-shell">
        <a class="brand" href="<?= h(app_url('home.php')) ?>">Travelscapes</a>
        <section class="booking-card" role="status">
            <p class="eyebrow">BOOKING #<?= (int) $booking['booking_id'] ?></p>
            <h1><?= $confirmed ? 'Your trip is confirmed' : 'Payment is not confirmed yet' ?></h1>
            <p class="subtitle">
                <?= $confirmed
                    ? 'Stripe has verified your payment. Your booking is confirmed.'
                    : 'We have not received verified payment confirmation. Please check your Stripe receipt or try checkout again.' ?>
            </p>
            <a class="brand" href="<?= h(app_url('cities.php')) ?>">Explore more trips</a>
        </section>
    </main>
</body>
</html>
