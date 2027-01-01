<?php
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/stripe.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit();
}

$payload = file_get_contents('php://input', false, null, 0, 1000001);
if ($payload === false) {
    http_response_code(400);
    exit();
}
try {
    $event = stripe_webhook_event($payload, isset($_SERVER['HTTP_STRIPE_SIGNATURE']) ? $_SERVER['HTTP_STRIPE_SIGNATURE'] : '');
} catch (RuntimeException $exception) {
    error_log('Rejected Stripe webhook: ' . $exception->getMessage());
    http_response_code(400);
    exit();
}

if (in_array($event['type'], ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
    $session = $event['data']['object'];
    if ($event['type'] === 'checkout.session.completed' && isset($session['payment_status']) && $session['payment_status'] !== 'paid') {
        http_response_code(200);
        echo 'ok';
        exit();
    }

    if (
        isset($session['payment_status'], $session['currency'], $session['amount_total'], $session['id'], $session['metadata']['booking_id'])
        && $session['payment_status'] === 'paid'
        && strtolower($session['currency']) === 'inr'
        && ctype_digit((string) $session['metadata']['booking_id'])
    ) {
        $bookingId = (int) $session['metadata']['booking_id'];
        $stmt = $conn->prepare(
            'SELECT amount_minor, currency
             FROM bookings
             WHERE booking_id = ? AND stripe_checkout_session_id = ?'
        );
        $stmt->bind_param('is', $bookingId, $session['id']);
        $stmt->execute();
        $booking = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($booking && $booking['currency'] === 'inr' && (int) $session['amount_total'] === (int) $booking['amount_minor']) {
            $stmt = $conn->prepare(
                "UPDATE bookings SET status = 'paid'
                 WHERE booking_id = ? AND stripe_checkout_session_id = ?"
            );
            $stmt->bind_param('is', $bookingId, $session['id']);
            $stmt->execute();
            $stmt->close();
        } else {
            error_log('Stripe webhook amount/session mismatch for booking ' . $bookingId . '.');
            http_response_code(400);
            exit();
        }
    } else {
        error_log('Stripe webhook did not include a valid paid checkout session.');
        http_response_code(400);
        exit();
    }
}

if ($event['type'] === 'checkout.session.expired') {
    $session = $event['data']['object'];
    if (isset($session['id'], $session['metadata']['booking_id']) && ctype_digit((string) $session['metadata']['booking_id'])) {
        $bookingId = (int) $session['metadata']['booking_id'];
        $stmt = $conn->prepare(
            "UPDATE bookings SET status = 'cancelled'
             WHERE booking_id = ? AND stripe_checkout_session_id = ? AND status = 'pending'"
        );
        $stmt->bind_param('is', $bookingId, $session['id']);
        $stmt->execute();
        $stmt->close();
    } else {
        http_response_code(400);
        exit();
    }
}

http_response_code(200);
echo 'ok';
