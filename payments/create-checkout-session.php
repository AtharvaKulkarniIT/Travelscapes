<?php
require_once __DIR__ . '/../includes/auth.php';
require_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('cities.php'));
    exit();
}

verify_csrf();
$checkoutNonce = isset($_POST['checkout_nonce']) && is_string($_POST['checkout_nonce']) ? $_POST['checkout_nonce'] : '';
if (empty($_SESSION['checkout_nonce']) || !hash_equals($_SESSION['checkout_nonce'], $checkoutNonce)) {
    http_response_code(403);
    exit('Invalid checkout request.');
}
unset($_SESSION['checkout_nonce']);
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/stripe.php';
$hotelId = filter_input(INPUT_POST, 'hotel_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$travelers = filter_input(INPUT_POST, 'travelers', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 8]]);
if (!$hotelId || !$travelers) {
    header('Location: ' . app_url('cities.php'));
    exit();
}

$stmt = $conn->prepare(
    'SELECT h.hotelid, h.hotel, c.cityid, c.city, c.days, l.usersEmail,
            (ROUND(h.cost * 100) + c.cost * c.days * 100) AS per_traveler_minor
     FROM hotels h
     INNER JOIN cities c ON c.cityid = h.cityid
     INNER JOIN login l ON l.usersid = ?
     WHERE h.hotelid = ?'
);
$userId = (int) $_SESSION['usersid'];
$stmt->bind_param('ii', $userId, $hotelId);
$stmt->execute();
$bookingDetails = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$bookingDetails) {
    http_response_code(404);
    exit('The selected hotel could not be found.');
}

$amountMinor = (int) $bookingDetails['per_traveler_minor'] * $travelers;
if ($amountMinor < 1 || $amountMinor > 9999999900) {
    http_response_code(422);
    exit('The booking total is outside the supported payment range.');
}

$stmt = $conn->prepare(
    "INSERT INTO bookings (user_id, hotel_id, city_id, travelers, amount_minor, status)
     VALUES (?, ?, ?, ?, ?, 'pending')"
);
$stmt->bind_param('iiiii', $userId, $hotelId, $bookingDetails['cityid'], $travelers, $amountMinor);
$stmt->execute();
$bookingId = $stmt->insert_id;
$stmt->close();

try {
    $session = stripe_api_request('POST', '/v1/checkout/sessions', [
        'mode' => 'payment',
        'success_url' => app_absolute_url('payments/success.php?session_id={CHECKOUT_SESSION_ID}'),
        'cancel_url' => app_absolute_url('bookingform.php?hotel_id=' . $hotelId),
        'client_reference_id' => (string) $bookingId,
        'customer_email' => $bookingDetails['usersEmail'],
        'line_items' => [[
            'price_data' => [
                'currency' => 'inr',
                'unit_amount' => $amountMinor,
                'product_data' => [
                    'name' => $bookingDetails['city'] . ' travel package',
                    'description' => $bookingDetails['hotel'] . ' · ' . $travelers . ' traveler(s)',
                ],
            ],
            'quantity' => 1,
        ]],
        'metadata' => [
            'booking_id' => (string) $bookingId,
        ],
    ], 'travelscapes-booking-' . $bookingId);

    $checkoutUrl = isset($session['url']) ? $session['url'] : '';
    $checkoutParts = $checkoutUrl ? parse_url($checkoutUrl) : false;
    if (
        empty($session['id'])
        || $checkoutParts === false
        || !isset($checkoutParts['scheme'], $checkoutParts['host'])
        || $checkoutParts['scheme'] !== 'https'
        || strtolower($checkoutParts['host']) !== 'checkout.stripe.com'
        || isset($checkoutParts['user'])
        || isset($checkoutParts['pass'])
    ) {
        throw new RuntimeException('Stripe did not return a valid checkout session.');
    }

    $stmt = $conn->prepare('UPDATE bookings SET stripe_checkout_session_id = ? WHERE booking_id = ? AND user_id = ?');
    $stmt->bind_param('sii', $session['id'], $bookingId, $userId);
    $stmt->execute();
    $stmt->close();

    header('Location: ' . $checkoutUrl, true, 303);
    exit();
} catch (RuntimeException $exception) {
    error_log('Checkout creation failed for booking ' . $bookingId . ': ' . $exception->getMessage());
    $stmt = $conn->prepare("UPDATE bookings SET status = 'cancelled' WHERE booking_id = ? AND user_id = ? AND status = 'pending'");
    $stmt->bind_param('ii', $bookingId, $userId);
    $stmt->execute();
    $stmt->close();
    header('Location: ' . app_url('bookingform.php?hotel_id=' . $hotelId . '&error=checkout'), true, 303);
    exit();
}
